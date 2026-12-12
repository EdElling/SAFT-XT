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
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Support\AppLocale;
use App\Support\Translations;
use App\Work\StepOutcome;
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

    /** Hat das letzte Stück einen Datensatz neu abonniert? Dann prüft der ProcessRunner gleich nach dem Commit nach. */
    private bool $subscribed = false;

    public function __construct(
        private readonly ProcessExpressions $expressions,
        private readonly RecordWriter $writer,
        private readonly ProcessWaits $waits,
        private readonly ProcessTriggers $triggers,
        private readonly CustomTableLookup $lookup,
    ) {}

    public function subscribed(): bool
    {
        return $this->subscribed;
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  CustomTable|null  $recordTable  Tabelle des Datensatzes des Prozesses (`trigger.on: record`)
     */
    public function advance(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?CustomTable $recordTable = null): StepOutcome
    {
        $this->subscribed = false;

        // Starts, die dieses Stück über Regeln auslöst, liegen eine Ebene tiefer (ProcessTriggers).
        return $this->triggers->within((int) $instance->depth, fn (): StepOutcome => $this->piece($runner, $instance, $document, $scope, $context, $budget, $recordTable));
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function piece(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?CustomTable $recordTable): StepOutcome
    {
        $steps = array_values((array) ($document['steps'] ?? []));
        $position = (array) $instance->position;
        $start = array_values((array) ($position['path'] ?? [0]));
        $current = null;

        $timedOut = false;

        try {
            $outcome = $this->writer->batch(function () use ($runner, $instance, $steps, $position, $start, $scope, $context, $budget, $recordTable, &$current, &$timedOut): StepOutcome {
                $path = $start;
                $hit = $this->record($instance, $recordTable, $scope);

                if ($recordTable !== null && $hit === null) {
                    return $this->gone($instance, $budget);
                }

                // Die Instanz wurde an diesem Wartepunkt geweckt: Er ist erledigt.
                $woken = is_string($position['woken'] ?? null) ? $position['woken'] : null;
                $variables = (array) ($instance->variables ?? []);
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

                        $path = array_slice($path, 0, -2);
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
                            $output = $runner->runBlock($block, $instance, $scope, $context, $recordTable, $hit);

                            // Ein angelegter Datensatz (`as`) bleibt über Wartepunkte als Variable erhalten.
                            if (isset($block['as'], $output['id'])) {
                                $variables[(string) $block['as']] = ['kind' => 'record', 'table' => (string) $block['table'], 'id' => $output['id']];
                            }

                            // Der Befehl kann den Datensatz des Prozesses geändert haben: spätere Blöcke sehen den neuen Stand.
                            if ($recordTable !== null) {
                                $hit = $this->record($instance, $recordTable, $scope) ?? $hit;
                            }
                    }

                    $path[count($path) - 1]++;
                }

                [$status, $message, $wake] = $end;
                $waiting = $status === ProcessInstance::WAITING;

                if ($extra === []) {
                    $this->waits->release($instance);
                }

                $instance->update([
                    'status' => $status,
                    'message' => $message,
                    'position' => $waiting ? ['path' => $path, 'wake' => $wake?->toIso8601String(), ...$extra] : ['path' => $path],
                    'wake_at' => $wake,
                    'variables' => $variables,
                    'counters' => [...$instance->counter(), ...$budget->used()],
                    'finished_at' => $waiting ? null : now(),
                    'expires_at' => null,
                ]);

                return StepOutcome::finished((string) $message);
            }, $context->writeOptions());

            // Frist ohne `on_timeout`: Die Instanz ist fehlgeschlagen, ohne dass ein Fehler flog. Niemand sieht zu.
            if ($timedOut && (! auth()->check() || $instance->triggered())) {
                ProcessNotices::stoppedUnattended($instance->refresh());
            }

            return $outcome;
        } catch (Throwable $e) {
            // Das Stück ist zurückgerollt, das Model im Speicher nicht.
            $instance->refresh();
            [$code, $field] = self::classify($e);
            $limit = $code === 'processes.limit_reached';
            $block = is_array($current) ? (string) ($current['id'] ?? '') : '';

            if ($block !== '' && ! ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', $block)->where('hit', '')->exists()) {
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
            // wissentlich gestartet (beim Speichern, aus einer Regel): Mitteilung in die Glocke.
            if (! auth()->check() || $instance->triggered()) {
                ProcessNotices::stoppedUnattended($instance);
            }

            return StepOutcome::finished($e->getMessage());
        }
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
    private function journal(ProcessInstance $instance, string $block, ?string $command, string $status, ?array $output, ?float $started = null, ?string $code = null, ?string $field = null): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => $block,
            'hit' => '',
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
