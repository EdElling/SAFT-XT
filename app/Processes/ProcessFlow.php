<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandContext;
use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Support\AppLocale;
use App\Support\Translations;
use App\Work\StepOutcome;
use App\Work\WorkStep;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Gang durch einen Prozess (Art „process“, B-142 P3.1, ARCHITECTURE Nr. 86, PROCESSES.md §6.2, §7.3, §7.4): führt **ein
 * Stück** aus, von der Position bis zum nächsten Wartepunkt oder zum Ende.
 *
 * - **Ein Stück, eine Transaktion** auf beiden Verbindungen (RecordWriter::batch()): Befehle, Schrittprotokoll und der
 *   neue Zustand der Instanz entstehen zusammen. Scheitert ein Befehl, ist das ganze Stück zurückgerollt; die Instanz
 *   endet „fehlgeschlagen“ an der Position, an der das Stück begann.
 * - **Position als Pfad** im Baum der Blöcke (`[2, "else", 0]`: dritter Block, Zweig „sonst“, erster Block darin), damit
 *   ein Wartepunkt auch in einem Zweig stehen kann.
 * - **`wait`** (`until`, `for`): Die Instanz geht auf „wartet“ mit `wake_at`; geweckt wird sie von der Aufgabenart
 *   „Prozesse fortsetzen“ (ProcessService::wake()). Eine Zeit in der Vergangenheit hält nicht an.
 * - **`wait when`** (B-142 P3.2, Nr. 87): Bedingung an einem Datensatz, mit Frist (`timeout`) und Zweig `on_timeout`.
 *   Das Stück sperrt den Datensatz, wertet aus und abonniert ihn in derselben Transaktion (ProcessWaits); jede Änderung
 *   am Datensatz prüft die Bedingung neu. Erfüllt → weiter; Frist erreicht → `on_timeout` und danach hinter dem
 *   Wartepunkt weiter, ohne `on_timeout` endet die Instanz „fehlgeschlagen“.
 * - **Datensatz des Prozesses** (`trigger.on: record`): je Stück frisch gelesen, ohne Zeilenrechte (deklarierte
 *   Wirkung); Felder ohne Vorsatz wie in `foreach`, dazu `@record`. Gibt es ihn nicht mehr (gelöscht, Papierkorb),
 *   endet die Instanz „abgebrochen“.
 * - Den Akteur (deklarierte Wirkung) und den Bereich der Variablen liefert der ProcessRunner, der auch die Befehle
 *   ausführt; hier steht nur der Gang.
 */
final class ProcessFlow
{
    /** Code der Protokollzeile eines Wartepunkts, dessen Zeit schon vorbei war. */
    public const string WAIT_ELAPSED = 'processes.wait_elapsed';

    /** Code der Protokollzeile eines Blocks `fail`. */
    public const string FAILED_BY_BLOCK = 'processes.failed_by_block';

    /** Code der Protokollzeile eines Wartepunkts auf einen Datensatz, dessen Bedingung beim Erreichen schon galt. */
    public const string WAIT_MET = 'processes.wait_met';

    /** Code der Protokollzeile eines Wartepunkts, dessen Frist ablief, bevor die Bedingung galt. */
    public const string WAIT_TIMEOUT = 'processes.wait_timeout';

    /** Code der Protokollzeile: Der Datensatz des Prozesses bzw. des Wartepunkts ist nicht mehr vorhanden. */
    public const string RECORD_GONE = 'processes.record_gone';

    /** Code der Protokollzeile einer Wiederholung, die ihre Höchstzahl an Durchgängen erreicht hat. */
    public const string REPEAT_MAX = 'processes.repeat_max';

    /** Code der Protokollzeile eines Unterprozesses, der nicht „fertig“ endete. */
    public const string CALL_FAILED = 'processes.call_failed';

    /** Hat das letzte Stück einen Datensatz neu abonniert? Dann prüft der ProcessRunner gleich nach dem Commit nach. */
    private bool $subscribed = false;

    /** Durchgänge der laufenden Wiederholungen für das Protokoll (passOf()). */
    private string $pass = '';

    public function __construct(
        private readonly ProcessExpressions $expressions,
        private readonly RecordWriter $writer,
        private readonly ProcessWaits $waits,
        private readonly ProcessTriggers $triggers,
        private readonly CustomTableLookup $lookup,
        private readonly ProcessCalls $calls,
    ) {}

    public function subscribed(): bool
    {
        return $this->subscribed;
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  CustomTable|null  $recordTable  Tabelle des Datensatzes des Prozesses (`trigger.on: record`)
     */
    public function advance(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?CustomTable $recordTable = null, ?WorkStep $step = null): StepOutcome
    {
        $this->subscribed = false;

        // Starts, die dieses Stück über Regeln auslöst, liegen eine Ebene tiefer (ProcessTriggers).
        return $this->triggers->within((int) $instance->depth, function () use ($runner, $instance, $document, $scope, $context, $budget, $recordTable, $step): StepOutcome {
            // `select` und `foreach` (B-142 P3.4a) unterbrechen den Gang: Das Stück bis dahin ist committet, die Menge bzw.
            // jeder Treffer hat eine eigene Transaktion (§7.4); danach geht es mit einem neuen Stück weiter.
            while (true) {
                $outcome = $this->piece($runner, $instance, $document, $scope, $context, $budget, $recordTable);

                if ($outcome !== null) {
                    return $outcome;
                }

                $outcome = $this->segment($runner, $instance, $document, $scope, $context, $budget, $step);

                if ($outcome !== null) {
                    return $outcome;
                }

                if ($step !== null && $step->remaining() < 1.0) {
                    return StepOutcome::continue([]);
                }
            }
        });
    }

    /**
     * `select` bzw. `foreach` an der Position ausführen (B-142 P3.4a): null, wenn der Block erledigt ist und die Position
     * dahinter steht; sonst das Ende dieses Arbeitsschritts (Zeit um, angehalten, fehlgeschlagen).
     *
     * @param  array<string, mixed>  $document
     */
    private function segment(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?WorkStep $step): ?StepOutcome
    {
        $this->pass = '';
        $steps = array_values((array) ($document['steps'] ?? []));
        $position = (array) $instance->position;
        $path = array_values((array) ($position['path'] ?? [0]));
        $block = (array) self::listAt($steps, $path)[(int) $path[count($path) - 1]];
        $next = $position;
        unset($next['hit']);
        $next['path'][count($path) - 1]++;

        try {
            if ($block['block'] === ProcessFormat::SELECT) {
                $runner->selectInProcess($instance, $block, $scope, CarbonImmutable::now(), $next);

                return null;
            }

            $outcome = $runner->foreachInProcess($instance, $block, $scope, $context, $budget, $step, $position);

            if ($outcome === null) {
                $instance->update(['position' => $next]);
            }

            return $outcome;
        } catch (Throwable $e) {
            return $this->failed($instance, $e, $block);
        }
    }

    /**
     * Ein Stück: null, wenn es vor `select`/`foreach` endet (die Instanz läuft weiter, siehe segment()).
     *
     * @param  array<string, mixed>  $document
     */
    private function piece(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?CustomTable $recordTable): ?StepOutcome
    {
        $steps = array_values((array) ($document['steps'] ?? []));
        $position = (array) $instance->position;
        $start = array_values((array) ($position['path'] ?? [0]));
        $current = null;

        $timedOut = false;

        try {
            $outcome = $this->writer->batch(function () use ($runner, $instance, $steps, $position, $start, $scope, $context, $budget, $recordTable, &$current, &$timedOut): ?StepOutcome {
                $path = $start;
                $hit = $this->record($instance, $recordTable, $scope);

                if ($recordTable !== null && $hit === null) {
                    return $this->gone($instance, $budget);
                }

                // Die Instanz wurde an diesem Wartepunkt geweckt: Er ist erledigt.
                $woken = is_string($position['woken'] ?? null) ? $position['woken'] : null;
                $variables = (array) ($instance->variables ?? []);
                // Durchgang je laufender Wiederholung (`repeat`), über Wartepunkte hinweg.
                $loops = array_map('intval', (array) ($position['loops'] ?? []));
                $this->pass = self::passOf($loops);
                $end = null;
                $extra = [];

                while ($end === null) {
                    $list = self::listAt($steps, $path);
                    $index = (int) $path[count($path) - 1];

                    if ($index >= count($list)) {
                        // Ende der Liste: fertig, oder zurück in die Liste darüber, hinter das `if`.
                        if (count($path) === 1) {
                            $end = [ProcessInstance::DONE, __('processes.messages.process_done'), null];

                            break;
                        }

                        $outer = array_slice($path, 0, -2);
                        $parent = (array) self::listAt($steps, $outer)[(int) $outer[count($outer) - 1]];

                        // Ende eines Durchgangs einer Wiederholung: `until` prüfen, dann weiter, nochmals oder `on_max`.
                        if (($parent['block'] ?? null) === ProcessFormat::REPEAT && $path[count($path) - 2] === 'steps') {
                            $rid = (string) $parent['id'];
                            $pass = $loops[$rid] ?? 1;
                            $current = $parent;

                            if ($this->expressions->condition((string) $parent['until'], $recordTable, $scope, $context->moment, $hit)) {
                                unset($loops[$rid]);
                                $this->pass = self::passOf($loops);
                                $this->journal($instance, $rid, null, ProcessStep::DONE, ['passes' => $pass]);
                            } elseif ($pass >= (int) ($parent['max'] ?? ProcessFormat::REPEAT_MAX)) {
                                unset($loops[$rid]);
                                $this->pass = self::passOf($loops);
                                $this->journal($instance, $rid, null, ProcessStep::SKIPPED, ['passes' => $pass], null, self::REPEAT_MAX);

                                if (((array) ($parent['on_max'] ?? [])) !== []) {
                                    $path = [...$outer, 'on_max', 0];

                                    continue;
                                }

                                $end = [ProcessInstance::FAILED, __('processes.messages.repeat_max', ['max' => $pass]), null];
                                $timedOut = true;

                                break;
                            } else {
                                $loops[$rid] = $pass + 1;
                                $this->pass = self::passOf($loops);
                                $path = [...$outer, 'steps', 0];

                                continue;
                            }
                        }

                        $path = $outer;
                        $path[count($path) - 1]++;

                        continue;
                    }

                    $block = (array) $list[$index];
                    $id = (string) $block['id'];
                    $current = $block;
                    $started = microtime(true);

                    switch ($block['block']) {
                        case ProcessFormat::IF:
                            $branch = $this->expressions->condition((string) $block['condition'], $recordTable, $scope, $context->moment, $hit) ? 'then' : 'else';
                            $this->journal($instance, $id, null, ProcessStep::DONE, ['branch' => $branch], $started);

                            if (((array) ($block[$branch] ?? [])) !== []) {
                                $path = [...$path, $branch, 0];

                                continue 2;
                            }

                            break;

                        case ProcessFormat::WAIT:
                            if (isset($block['when'])) {
                                [$result, $deadline] = $this->waitWhen($instance, $block, $woken, $position, $scope, $context->moment, $recordTable, $hit, $started);
                                $woken = null;

                                if ($result === 'gone') {
                                    return $this->gone($instance, $budget);
                                }

                                if ($result === 'timeout') {
                                    if (((array) ($block['on_timeout'] ?? [])) !== []) {
                                        $path = [...$path, 'on_timeout', 0];

                                        continue 2;
                                    }

                                    $end = [ProcessInstance::FAILED, __('processes.messages.wait_timeout'), null];
                                    $timedOut = true;

                                    break 2;
                                }

                                if ($result === 'wait') {
                                    $end = [ProcessInstance::WAITING, $deadline === null
                                        ? __('processes.messages.waiting_record')
                                        : __('processes.messages.waiting_record_until', ['date' => AppLocale::dateTime($deadline) ?? '–']), $deadline];
                                    $extra = ['wait' => 'record'];

                                    break 2;
                                }

                                break;
                            }

                            if ($woken !== null) {
                                $this->journal($instance, $id, null, ProcessStep::DONE, ['woken' => $woken, 'at' => $position['wake'] ?? null]);
                                $woken = null;

                                break;
                            }

                            $wake = $this->wakeAt($block, $scope, $context->moment, $recordTable, $hit);

                            if ($wake === null || ! $wake->isFuture()) {
                                $this->journal($instance, $id, null, ProcessStep::SKIPPED, null, $started, self::WAIT_ELAPSED);

                                break;
                            }

                            $end = [ProcessInstance::WAITING, __('processes.messages.waiting_until', ['date' => AppLocale::dateTime($wake) ?? '–']), $wake];

                            break 2;

                        case ProcessFormat::HUMAN:
                            [$result, $deadline, $task] = $this->human($instance, $block, $woken, $position, $scope, $context->moment, $recordTable, $hit, $variables, $started);
                            $woken = null;

                            if ($result === 'timeout') {
                                $path = [...$path, 'on_timeout', 0];

                                continue 2;
                            }

                            if ($result === 'wait') {
                                $title = $task?->displayTitle() ?? '–';
                                $end = [ProcessInstance::WAITING, $deadline === null
                                    ? __('processes.messages.waiting_task', ['title' => $title])
                                    : __('processes.messages.waiting_task_until', ['title' => $title, 'date' => AppLocale::dateTime($deadline) ?? '–']), $deadline];
                                $extra = ['wait' => 'task', 'task' => $task?->id];

                                break 2;
                            }

                            break;

                        case ProcessFormat::REPEAT:
                            $loops[$id] = 1;
                            $this->pass = self::passOf($loops);
                            $path = [...$path, 'steps', 0];

                            continue 2;

                        case ProcessFormat::SELECT:
                        case ProcessFormat::FOREACH:
                            // Eigene Transaktionen (segment()): das Stück bis hierher abschliessen.
                            $end = [ProcessInstance::RUNNING, null, null];

                            break 2;

                        case ProcessFormat::CALL:
                            [$result, $callee] = $this->call($instance, $block, $woken, $position, $scope, $context, $recordTable, $hit, $variables, $started);
                            $woken = null;

                            if ($result === 'wait') {
                                $end = [ProcessInstance::WAITING, __('processes.messages.waiting_call', ['name' => $callee?->displayName() ?? '–']), null];
                                $extra = ['wait' => 'call', 'instance' => $callee?->id];

                                break 2;
                            }

                            if ($result === 'failed') {
                                $end = [ProcessInstance::FAILED, __('processes.messages.call_failed', ['name' => $callee?->displayName() ?? '–', 'status' => __('processes.status.'.($callee->status ?? ProcessInstance::CANCELLED))]), null];

                                break 2;
                            }

                            break;

                        case ProcessFormat::FAIL:
                            $message = $this->expressions->interpolate(Translations::pick(is_array($block['message']) || is_string($block['message']) ? $block['message'] : null), $recordTable, $scope, $hit);
                            $this->journal($instance, $id, null, ProcessStep::FAILED, null, $started, self::FAILED_BY_BLOCK);
                            $end = [ProcessInstance::FAILED, $message, null];

                            break 2;

                        case ProcessFormat::END:
                            $this->journal($instance, $id, null, ProcessStep::DONE, null, $started);
                            $end = [ProcessInstance::DONE, __('processes.messages.process_done'), null];

                            break 2;

                        default:
                            // Geweckt nach einer abgewarteten Arbeit (B-142 P4.3, Nr. 93): Ergebnis übernehmen.
                            if ($woken === 'work' && in_array($block['command'] ?? null, ProcessFormat::WORK_COMMANDS, true)) {
                                $completed = $runner->workCompleted($block, $instance, $scope, $budget, $this->pass, (int) ($position['work'] ?? 0));
                                $woken = null;

                                if ($completed['variable'] !== null) {
                                    $variables[(string) $block['as']] = $completed['variable'];
                                }

                                if ($completed['failed']) {
                                    $end = [ProcessInstance::FAILED, $completed['message'], null];

                                    break 2;
                                }

                                break;
                            }

                            $output = $runner->runBlock($block, $instance, $scope, $context, $recordTable, $hit, $this->pass);

                            // Auf die gestartete Arbeit warten (`wait: true`): ein Wartepunkt wie bei einem Unterprozess.
                            if (isset($output['_await'])) {
                                $end = [ProcessInstance::WAITING, __('processes.messages.waiting_work', ['work' => (string) ($output['_label'] ?? '')]), null];
                                $extra = ['wait' => 'work', 'work' => (int) $output['_await']];

                                break 2;
                            }

                            if (is_array($output['_variable'] ?? null) && is_string($block['as'] ?? null)) {
                                $variables[$block['as']] = $output['_variable'];
                            }

                            // Ein angelegter Datensatz (`as`) bleibt über Wartepunkte als Variable erhalten.
                            if (($block['command'] ?? null) === ProcessFormat::REPORT_RUN) {
                                // Ergebnis einer Auswertung (B-142 P4.2): Anzahl, Datei und Pfad im Ordner der Instanz.
                                if (is_string($block['as'] ?? null)) {
                                    $variables[$block['as']] = ['kind' => 'report', 'count' => (int) ($output['count'] ?? 0), 'file' => (string) ($output['file'] ?? ''), 'path' => $output['_path'] ?? null];
                                }
                            } elseif (isset($block['as'], $output['id'])) {
                                $variables[(string) $block['as']] = ['kind' => 'record', 'table' => (string) $block['table'], 'id' => $output['id']];
                            }

                            // Der Befehl kann den Datensatz des Prozesses und andere gelesene Datensätze geändert haben:
                            // spätere Blöcke sehen den neuen Stand.
                            $scope->forgetRecords();

                            if ($recordTable !== null) {
                                $hit = $this->record($instance, $recordTable, $scope) ?? $hit;
                            }
                    }

                    $path[count($path) - 1]++;
                }

                [$status, $message, $wake] = $end;
                $waiting = $status === ProcessInstance::WAITING;
                $running = $status === ProcessInstance::RUNNING;
                $keep = $loops === [] ? [] : ['loops' => $loops];

                if (! in_array($extra['wait'] ?? null, ['record', 'work'], true)) {
                    $this->waits->release($instance);
                }

                $instance->update([
                    'status' => $status,
                    'message' => $message,
                    'position' => $waiting ? ['path' => $path, 'wake' => $wake?->toIso8601String(), ...$keep, ...$extra] : ['path' => $path, ...$keep],
                    'wake_at' => $wake,
                    'variables' => $variables,
                    'counters' => [...$instance->counter(), ...$budget->used()],
                    'finished_at' => $waiting || $running ? null : now(),
                    'expires_at' => null,
                ]);

                return $running ? null : StepOutcome::finished((string) $message);
            }, $context->writeOptions());

            // Frist ohne `on_timeout` bzw. Wiederholung ohne `on_max`: Die Instanz ist fehlgeschlagen, ohne dass ein Fehler
            // flog. Niemand sieht zu.
            if ($timedOut && self::unattended($instance)) {
                ProcessNotices::stoppedUnattended($instance->refresh());
            }

            return $outcome;
        } catch (Throwable $e) {
            return $this->failed($instance, $e, $current);
        }
    }

    /**
     * Das Stück bzw. die Auswahl ist gescheitert und zurückgerollt: Zustand „fehlgeschlagen“ (an einer Grenze
     * „angehalten“), Protokollzeile, Mitteilung, wenn niemand zusieht.
     *
     * @throws Throwable unerwartete Fehler
     */
    private function failed(ProcessInstance $instance, Throwable $e, mixed $current): StepOutcome
    {
        // Das Stück ist zurückgerollt, das Model im Speicher nicht.
        $instance->refresh();
        [$code, $field] = self::classify($e);
        $limit = $code === 'processes.limit_reached';
        $block = is_array($current) ? (string) ($current['id'] ?? '') : '';

        // Fehlt der Person einer flüchtigen Instanz nach einem Wartepunkt ein Recht für den Schritt (B-051 P6a.2b, F5),
        // hält SAFT fest wie bei fehlendem Recht auf den Assistenten, statt scheitern zu lassen; „Fortführen“ wiederholt
        // das Stück, sobald das Recht wieder gilt. Vor dem ersten Wartepunkt hat die Person eben freigegeben: Fehler.
        if ($code === 'authorization' && $instance->isAdHoc() && $instance->approved_at !== null && AdHocActor::waited($instance)) {
            // Keine Protokollzeile: Beim Fortführen läuft derselbe Versuch des Schritts noch einmal.
            $instance->update(['status' => ProcessInstance::RUNNING]);
            AdHocActor::hold($instance, AdHocActor::STEP_RIGHTS);

            if ($block !== '') {
                $instance->refresh()->update(['message' => trim($instance->message.' '.__('processes.messages.adhoc_step', ['step' => $block]))]);
            }

            return StepOutcome::finished((string) $instance->refresh()->message);
        }

        if ($block !== '') {
            $this->journal($instance, $block, is_array($current) ? ($current['command'] ?? null) : null, ProcessStep::FAILED, null, null, $code, $field);
        }

        $instance->update([
            'status' => $limit ? ProcessInstance::PAUSED : ProcessInstance::FAILED,
            'message' => $e->getMessage(),
            'finished_at' => $limit ? null : now(),
            'expires_at' => null,
        ]);

        $this->waits->release($instance);

        // Niemand sieht zu (geweckt von der Aufgabe, die Arbeit läuft ohne Person) bzw. niemand hat die Instanz
        // wissentlich gestartet (beim Speichern, aus einer Regel, als Unterprozess): Mitteilung in die Glocke.
        if (self::unattended($instance)) {
            ProcessNotices::stoppedUnattended($instance);
        }

        return StepOutcome::finished($e->getMessage());
    }

    /** Sieht niemand zu, wenn die Instanz stehen bleibt? */
    private static function unattended(ProcessInstance $instance): bool
    {
        return ! auth()->check() || $instance->triggered() || $instance->origin === ProcessInstance::CALL;
    }

    /**
     * Block `call` (B-142 P3.4a): beim Erreichen den Unterprozess anlegen (ProcessCalls); mit `wait` warten, bis er endet.
     * Zurück am Wartepunkt: Ergebnis als Variable (`as`), „fehlgeschlagen“, wenn er nicht fertig wurde und `on_error`
     * nicht `continue` ist. Ist für den Datensatz schon eine Instanz offen, wartet der Aufrufer nicht.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $variables
     * @return array{0: 'continue'|'wait'|'failed', 1: ProcessInstance|null}
     *
     * @throws FormulaException|BusinessRuleException
     */
    private function call(ProcessInstance $instance, array $block, ?string $woken, array $position, ProcessScope $scope, CommandContext $context, ?CustomTable $recordTable, ?DynamicRecord $hit, array &$variables, float $started): array
    {
        $id = (string) $block['id'];
        $remember = function (bool $done, string $status, bool $started) use ($block, $scope, &$variables): void {
            if (isset($block['as'])) {
                $values = ['done' => $done, 'status' => $status, 'started' => $started];
                $variables[(string) $block['as']] = ['kind' => 'task', 'types' => ProcessFormat::CALL_RESULT, 'values' => $values];
                $scope->withTask((string) $block['as'], ProcessFormat::CALL_RESULT, $values);
            }
        };

        // Geweckt am Wartepunkt des Unterprozesses (dessen Ende, Weckzeit nach Sperre): Ist er zu Ende?
        if ($woken !== null && isset($position['instance'])) {
            $callee = ProcessInstance::query()->find((int) $position['instance']);

            if ($callee !== null && $callee->isOpen()) {
                return ['wait', $callee];
            }

            $status = $callee->status ?? ProcessInstance::CANCELLED;
            $done = $status === ProcessInstance::DONE;
            $remember($done, $status, true);
            $this->journal($instance, $id, null, $done ? ProcessStep::DONE : ProcessStep::FAILED, ['woken' => 'call', 'instance' => $callee?->uuid, 'status' => $status], null, $done ? null : self::CALL_FAILED);

            return [$done || ($block['on_error'] ?? 'fail') === 'continue' ? 'continue' : 'failed', $callee];
        }

        [$state, $callee] = $this->calls->start($block, $instance, $scope, $context, $recordTable, $hit);

        if ($state === 'running') {
            $remember(false, (string) ($callee->status ?? ProcessInstance::RUNNING), false);
            $this->journal($instance, $id, null, ProcessStep::SKIPPED, ['instance' => $callee?->uuid], $started, ProcessCalls::RUNNING);

            return ['continue', $callee];
        }

        if ($block['wait'] ?? true) {
            return ['wait', $callee];
        }

        $remember(false, ProcessInstance::RUNNING, true);
        $this->journal($instance, $id, null, ProcessStep::DONE, ['instance' => $callee?->uuid], $started);

        return ['continue', $callee];
    }

    /**
     * Weckzeit eines Blocks `wait`: `until` als Formel, `for` ab jetzt.
     *
     * @param  array<string, mixed>  $block
     *
     * @throws FormulaException
     */
    private function wakeAt(array $block, ProcessScope $scope, CarbonImmutable $moment, ?CustomTable $recordTable = null, ?DynamicRecord $hit = null, string $until = 'until', string $for = 'for'): ?CarbonImmutable
    {
        if (is_string($block[$until] ?? null)) {
            return $this->expressions->moment($block[$until], $scope, $moment, $recordTable, $hit);
        }

        $for = (array) ($block[$for] ?? []);
        $unit = (string) array_key_first($for);
        $amount = (int) ($for[$unit] ?? 0);

        return match ($unit) {
            'minutes' => $moment->addMinutes($amount),
            'hours' => $moment->addHours($amount),
            'days' => $moment->addDays($amount),
            default => throw new BusinessRuleException(__('processes.validation.wait_for'), 'processes.wait_for'),
        };
    }

    /**
     * Block `human` (B-142 P3.3, ARCHITECTURE Nr. 88): beim Erreichen die Aufgabe anlegen und warten; geweckt durch das
     * Erledigen weiter mit dem Ergebnis (`as`), durch die Frist mit `on_timeout` (Aufgabe „abgelaufen“) bzw. ohne mit einer
     * Erinnerung, die Aufgabe bleibt dann offen und die Instanz wartet ohne Frist weiter.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $variables
     * @return array{0: 'continue'|'timeout'|'wait', 1: CarbonImmutable|null, 2: HumanTask|null}
     *
     * @throws FormulaException|BusinessRuleException
     */
    private function human(ProcessInstance $instance, array $block, ?string $woken, array $position, ProcessScope $scope, CarbonImmutable $moment, ?CustomTable $recordTable, ?DynamicRecord $hit, array &$variables, float $started): array
    {
        $id = (string) $block['id'];
        $task = $woken === null || ! isset($position['task']) ? null : HumanTask::query()->find((int) $position['task']);

        if ($task === null) {
            $deadline = isset($block['timeout']) ? self::deadline($block['timeout'], $this->expressions, $scope, $moment, $recordTable, $hit) : null;

            return ['wait', $deadline, $this->openTask($instance, $block, $scope, $recordTable, $hit, $deadline)];
        }

        if ($task->status === HumanTask::DONE) {
            $result = (array) ($task->result ?? []);
            $outcome = match ($task->kind) {
                HumanTask::APPROVE => ($result['approved'] ?? false) ? 'approved' : 'rejected',
                HumanTask::CONFIRM => 'confirmed',
                default => 'entered',
            };
            // Im Protokoll wer und wie, ohne Werte (Nr. 53).
            $this->journal($instance, $id, null, ProcessStep::DONE, ['woken' => 'task', 'by' => $task->completed_by, 'outcome' => $outcome]);

            if (isset($block['as'])) {
                $types = $task->kind === HumanTask::APPROVE ? ProcessFormat::APPROVE_RESULT
                    : ($task->kind === HumanTask::CONFIRM ? ProcessFormat::CONFIRM_RESULT : collect((array) ($task->fields ?? []))->filter(static fn (mixed $field): bool => is_array($field))->mapWithKeys(static fn (array $field): array => [(string) $field['name'] => (string) $field['type']])->all());
                $variables[(string) $block['as']] = ['kind' => 'task', 'types' => $types, 'values' => $result];
                $scope->withTask((string) $block['as'], $types, $result);
            }

            return ['continue', null, $task];
        }

        if (! $task->isOpen()) {
            throw new BusinessRuleException(__('human_tasks.errors.not_open'), 'tasks.not_open');
        }

        $deadline = is_string($position['wake'] ?? null) ? CarbonImmutable::parse($position['wake']) : null;

        // Frist erreicht: mit `on_timeout` dessen Zweig, sonst einmal erinnern und ohne Frist weiter warten.
        if ($woken === 'time' && $deadline !== null && ! $deadline->isFuture()) {
            if (((array) ($block['on_timeout'] ?? [])) !== []) {
                app(HumanTasks::class)->expire($task);
                $this->journal($instance, $id, null, ProcessStep::SKIPPED, null, $started, self::WAIT_TIMEOUT);

                return ['timeout', null, $task];
            }

            app(HumanTasks::class)->remind($task);

            return ['wait', null, $task];
        }

        return ['wait', $deadline, $task];
    }

    /**
     * Aufgabe eines Blocks `human` anlegen: Empfänger wie `notify` (`starter` ist die startende Person), Titel und Text je
     * Sprache mit eingesetzten Platzhaltern, Bezug zum Datensatz des Prozesses.
     *
     * @param  array<string, mixed>  $block
     *
     * @throws FormulaException|BusinessRuleException
     */
    private function openTask(ProcessInstance $instance, array $block, ProcessScope $scope, ?CustomTable $recordTable, ?DynamicRecord $hit, ?CarbonImmutable $deadline): HumanTask
    {
        $to = (array) $block['to'];
        $target = array_filter(['starter' => (bool) ($to['starter'] ?? false), 'role' => isset($to['role']) ? (string) $to['role'] : null]);

        if (isset($to['user'])) {
            $user = $this->expressions->simple((string) $to['user'], $recordTable, $scope, $hit);
            $target['users'] = is_numeric($user) ? [(int) $user] : [];
        }

        [$taskTable, $taskKey] = $this->taskRecord($block, $scope, $recordTable, $hit);

        // Fest gewählte Personen (B-262): ein Pool wie eine Rolle; nur, wer noch aktives Mitglied ist und die Tabelle der
        // Aufgabe sieht.
        if (($fixed = FixedRecipients::ids($to)) !== []) {
            $target['users'] = array_values(array_unique([...($target['users'] ?? []), ...app(FixedRecipients::class)->keep($fixed, (int) $instance->app_id, $taskTable ?? $recordTable)]));
        }

        $render = fn (mixed $text): array => is_array($text)
            ? array_map(fn (mixed $one): string => $this->expressions->interpolate((string) $one, $recordTable, $scope, $hit), $text)
            : [AppLocale::default() => $this->expressions->interpolate((string) $text, $recordTable, $scope, $hit)];
        $tasks = app(HumanTasks::class);
        [$roleId, $users] = $tasks->resolve($target, $instance->app_id, $instance->user_id);

        return $tasks->open([
            'app_id' => $instance->app_id,
            'process_instance_id' => $instance->id,
            'block' => (string) $block['id'],
            'kind' => (string) $block['kind'],
            'title' => $render($block['title']),
            'text' => isset($block['text']) ? $render($block['text']) : null,
            'fields' => $block['kind'] === HumanTask::INPUT ? array_values((array) ($block['fields'] ?? [])) : null,
            'record_table_id' => $taskKey === null ? null : $taskTable?->id,
            'record_key' => $taskKey === null || $taskTable === null ? null : (string) $taskKey,
            'due_at' => $deadline,
        ], $roleId, $users);
    }

    /**
     * Datensatz einer Aufgabe (`human`, `task.create`; B-298/E1, Nr. 110): `record` des Blocks (`param(x)`, `@name`) hat
     * Vorrang vor dem Treffer bzw. dem Datensatz des Prozesses. Ist er leer, entsteht die Aufgabe ohne Datensatz.
     *
     * @param  array<string, mixed>  $block
     * @return array{0: CustomTable|null, 1: int|string|null}
     *
     * @throws FormulaException
     */
    public function taskRecord(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        if (! isset($block['record'])) {
            return [$hit === null ? null : $hitTable, $hit?->getKey()];
        }

        [$name, $key] = $this->expressions->recordOf((string) $block['record'], $scope);
        $table = $name === null || $key === null ? null : $this->lookup->byName($name);

        return [$table, $table === null ? null : $key];
    }

    /**
     * Frist `timeout` (Block `human`, Befehl `task.create`): Formel mit Ergebnis Datum oder Zeitpunkt, oder Dauer
     * `{ "minutes" | "hours" | "days": n }` ab $moment.
     *
     * @param  CustomTable|null  $table  Tabelle des Treffers bzw. Datensatzes des Prozesses
     *
     * @throws FormulaException|BusinessRuleException
     */
    public static function deadline(mixed $timeout, ProcessExpressions $expressions, ProcessScope $scope, CarbonImmutable $moment, ?CustomTable $table = null, ?DynamicRecord $hit = null): ?CarbonImmutable
    {
        if (is_string($timeout)) {
            return $expressions->moment($timeout, $scope, $moment, $table, $hit);
        }

        $for = (array) $timeout;
        $unit = (string) array_key_first($for);
        $amount = (int) ($for[$unit] ?? 0);

        return match ($unit) {
            'minutes' => $moment->addMinutes($amount),
            'hours' => $moment->addHours($amount),
            'days' => $moment->addDays($amount),
            default => throw new BusinessRuleException(__('processes.validation.wait_for'), 'processes.wait_for'),
        };
    }

    /**
     * `wait when` auswerten: den Datensatz sperren, die Bedingung rechnen, sonst abonnieren. Die Sperre hält bis zum
     * Commit des Stücks, damit keine Änderung zwischen Prüfen und Abonnieren verloren geht.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $position
     * @return array{0: 'continue'|'timeout'|'wait'|'gone', 1: CarbonImmutable|null} Ergebnis und Frist
     *
     * @throws FormulaException
     */
    private function waitWhen(ProcessInstance $instance, array $block, ?string $woken, array $position, ProcessScope $scope, CarbonImmutable $moment, ?CustomTable $recordTable, ?DynamicRecord $hit, float $started): array
    {
        $id = (string) $block['id'];

        // „Jetzt fortsetzen“: als wäre die Bedingung erfüllt.
        if ($woken === 'manual') {
            $this->journal($instance, $id, null, ProcessStep::DONE, ['woken' => $woken]);

            return ['continue', null];
        }

        [$table, $key] = [$recordTable, $hit?->getKey()];

        if (isset($block['record'])) {
            [$name, $key] = $this->expressions->recordOf((string) $block['record'], $scope);
            $table = $name === null ? null : $this->lookup->byName($name)?->loadMissing('fields');
        }

        if ($table === null) {
            throw new BusinessRuleException(__('processes.validation.wait_record_required'), 'processes.wait_record_required');
        }

        // Lesestelle scope system (read-sites.json): der Prozess liest mit seiner Wirkung, nicht mit einer Person.
        $record = $key === null ? null : DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->lockForUpdate()->find($key);

        if ($record === null) {
            return ['gone', null];
        }

        if ($this->expressions->condition((string) $block['when'], $table, $scope, $moment, $record)) {
            $woken === null
                ? $this->journal($instance, $id, null, ProcessStep::SKIPPED, null, $started, self::WAIT_MET)
                : $this->journal($instance, $id, null, ProcessStep::DONE, ['woken' => 'record']);

            return ['continue', null];
        }

        // Beim Erreichen die Frist rechnen; danach gilt die gespeicherte (ein `for` zählt ab dem Erreichen).
        $deadline = $woken === null
            ? (isset($block['timeout']) ? $this->wakeAt($block, $scope, $moment, $recordTable, $hit, 'timeout', 'timeout') : null)
            : (is_string($position['wake'] ?? null) ? CarbonImmutable::parse($position['wake']) : null);

        if ($deadline !== null && ! $deadline->isFuture()) {
            $this->journal($instance, $id, null, ProcessStep::SKIPPED, null, $started, self::WAIT_TIMEOUT);

            return ['timeout', null];
        }

        $this->subscribed = $this->subscribed || $woken === null;
        $this->waits->subscribe($instance, $id, $table, $record->getKey());

        return ['wait', $deadline];
    }

    /**
     * Datensatz des Prozesses frisch lesen und als `@record` in den Bereich stellen; null ohne Datensatz bzw. wenn es
     * ihn nicht mehr gibt.
     */
    private function record(ProcessInstance $instance, ?CustomTable $table, ProcessScope $scope): ?DynamicRecord
    {
        if ($table === null || $instance->record_key === null) {
            return null;
        }

        // Lesestelle scope system (read-sites.json): der Prozess liest mit seiner Wirkung, nicht mit einer Person.
        $record = DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->find($instance->record_key);

        if ($record !== null) {
            $scope->withRecord(ProcessFormat::RECORD_VARIABLE, $table, $record->getKey(), $record);
        }

        return $record;
    }

    /** Der Datensatz ist nicht mehr vorhanden (gelöscht, Papierkorb): Die Instanz endet „abgebrochen“. */
    private function gone(ProcessInstance $instance, ProcessBudget $budget): StepOutcome
    {
        $message = (string) __('processes.messages.record_gone');
        $this->waits->release($instance);
        $this->journal($instance, '~record', null, ProcessStep::SKIPPED, null, null, self::RECORD_GONE);
        $instance->update([
            'status' => ProcessInstance::CANCELLED,
            'message' => $message,
            'wake_at' => null,
            'counters' => [...$instance->counter(), ...$budget->used()],
            'finished_at' => now(),
            'expires_at' => null,
        ]);

        return StepOutcome::finished($message);
    }

    /**
     * Liste der Blöcke, in der der letzte Index des Pfads zählt.
     *
     * @param  list<mixed>  $steps
     * @param  list<int|string>  $path
     * @return list<mixed>
     */
    private static function listAt(array $steps, array $path): array
    {
        $list = $steps;

        for ($i = 0; $i + 2 < count($path); $i += 2) {
            $block = (array) ($list[(int) $path[$i]] ?? []);
            $list = array_values((array) ($block[(string) $path[$i + 1]] ?? []));
        }

        return $list;
    }

    /** @param  array<string, mixed>|null  $output */
    /**
     * Durchgänge der laufenden Wiederholungen als Kennung im Protokoll (`hit`), z. B. „mahnen:2“: Jeder Durchgang
     * protokolliert seine Blöcke eigens.
     *
     * @param  array<string, int>  $loops
     */
    private static function passOf(array $loops): string
    {
        return mb_substr(implode(',', array_map(static fn (string $id, int $pass): string => $id.':'.$pass, array_keys($loops), $loops)), 0, 64);
    }

    private function journal(ProcessInstance $instance, string $block, ?string $command, string $status, ?array $output, ?float $started = null, ?string $code = null, ?string $field = null): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => $block,
            'hit' => $this->pass,
            'attempt' => $instance->attempt(),
            'command' => $command,
            'status' => $status,
            'output' => $output,
            'error_code' => $code === null ? null : mb_substr($code, 0, 64),
            'error_field' => $field === null || $field === '' ? null : mb_substr($field, 0, 64),
            'duration_ms' => $started === null ? 0 : (int) round((microtime(true) - $started) * 1000),
            'created_at' => now(),
        ]);
    }

    /**
     * Code und Feld eines Fehlers für das Protokoll (ohne Werte, Nr. 53); unerwartete Fehler gehen weiter und lassen die
     * Arbeit scheitern.
     *
     * @return array{0: string, 1: string|null}
     *
     * @throws Throwable
     */
    private static function classify(Throwable $e): array
    {
        return match (true) {
            $e instanceof FieldRuleException => [$e->errorCode, $e->field],
            $e instanceof BusinessRuleException => [$e->errorCode, null],
            $e instanceof ValidationException => ['validation', (string) array_key_first($e->errors())],
            $e instanceof AuthorizationException => ['authorization', null],
            $e instanceof FormulaException => ['formula', null],
            $e instanceof QueryException => ['database', null],
            default => throw $e,
        };
    }
}
