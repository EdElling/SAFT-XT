<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\FieldRuleException;
use App\Commands\Messages\MailFailures;
use App\Commands\Records\RecordUpdateWhere;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionQuery;
use App\DynamicData\Write\RecordVersion;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\DescribesParameters;
use App\Work\StepOutcome;
use App\Work\Types\BulkRecordsWork;
use App\Work\WorkRegistry;
use App\Work\WorkStep;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Führt ein Stück einer Instanz aus (ARCHITECTURE Nr. 48, PROCESSES.md §5.3, §7.3, §7.4, §8): von der Position bis zum
 * nächsten Wartepunkt (Vorschau) oder zum Ende, solange das Zeitbudget der Arbeit reicht.
 *
 * - Akteur ist die **deklarierte Wirkung** der freigegebenen Version (Nr. 49); nur hier entsteht er (Architekturtest).
 *   Gelesen wird ohne Zeilenrechte der Person, nur auf den deklarierten Tabellen (scope system in read-sites.json).
 *   Ein **persönlicher Lauf** handelt als seine Eigentümerin mit ihren Tabellen- und Zeilenrechten (Nr. 51).
 * - `select` friert die Treffer mit ihrer Version ein (genau gezählt, auch bei Nachfilter); `preview` hält die Instanz an
 *   („wartet“), bis die Person bestätigt (ProcessService::confirm()).
 * - `foreach` läuft je Treffer in **einer** Transaktion auf beiden Verbindungen; die Zeile in process_steps entsteht in
 *   derselben Transaktion und ist das Journal: Ein wiederholtes Stück überspringt fertige Treffer (Idempotenz). Ein
 *   inzwischen geänderter Treffer scheitert (optimistische Sperre wie BulkRecordsWork). Fehler je Treffer nach
 *   `on_error`: weiter, anhalten oder abbrechen.
 * - Grenzen der Instanz zählt der ProcessBudget; erreicht, geht die Instanz auf „angehalten“.
 */
final class ProcessRunner
{
    /** Sekunden, die ein Treffer mindestens noch haben soll, bevor der nächste beginnt. */
    private const float RESERVE = 1.0;

    /** Dasselbe für Läufe mit document.generate: ein PDF zu rendern dauert länger (B-142 P1b.2). */
    private const float RESERVE_DOCUMENTS = 5.0;

    /** Code der Protokollzeile, wenn eine abgewartete Arbeit nicht erledigt ist (B-142 P4.3, Nr. 93). */
    public const string WORK_FAILED = 'processes.work_failed';

    private float $reserve = self::RESERVE;

    /** Probelauf (ProcessTrial): Der Aufrufer rollt alles zurück; Mitteilungen und Dokumente beschreiben nur. */
    private bool $trial = false;

    public function __construct(
        private readonly CommandExecutor $executor,
        private readonly ProcessExpressions $expressions,
        private readonly RecordWriter $writer,
        private readonly CustomTableLookup $lookup,
        private readonly SelectionQuery $selections,
        private readonly ProcessFiles $files,
        private readonly ProcessFlow $flow,
        private readonly ProcessCalls $calls,
    ) {}

    public function advance(ProcessInstance $instance, WorkStep $step): StepOutcome
    {
        $instance->refresh();

        if ($instance->status !== ProcessInstance::RUNNING) {
            return StepOutcome::finished((string) ($instance->message ?? __('processes.status.'.$instance->status)));
        }

        $version = $instance->process_version;

        if ($version === null && ! $instance->isAdHoc()) {
            throw new BusinessRuleException(__('processes.errors.version_missing'), 'processes.version_missing');
        }

        // Vor jedem Stück (B-225, Nr. 83): Gilt die Freigabe eines Laufs für alle nicht mehr, wird er inaktiv und die
        // Instanz festgehalten – auch wenn kein Auslöser die Änderung gemeldet hat.
        if (($held = $this->holdWithoutApproval($instance, $version)) !== null) {
            return $held;
        }

        // Persönlicher Lauf (Nr. 116): Ohne aktive Eigentümerin mit ihrem Recht liefe das Stück ohne Person und damit ohne
        // Zeilenrechte. Er hält an; die Eigentümerin setzt ihn fort, solange er nicht verfallen ist.
        if (($problem = PersonalAutomations::problem($instance)) !== null) {
            return $this->stop($instance, ProcessInstance::PAUSED, (string) __('processes.messages.'.$problem));
        }

        $document = $instance->document();
        // Ein Prozess (B-142 P3.1, Nr. 86) rechnet je Stück mit dem heutigen Datum: Er kann Wochen gewartet haben. Ein
        // Lauf rechnet durchgehend mit seinem Start.
        $process = ($document['kind'] ?? null) === ProcessFormat::PROCESS;
        $moment = $process ? CarbonImmutable::now() : CarbonImmutable::parse($instance->started_at ?? now());
        $budget = ProcessBudget::fromLimits((array) $instance->limits, self::usage($instance));
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;
        // Einmalige Ausführung (Nr. 65, 117): als die freigebende Person; persönlicher Lauf (Nr. 51): als seine
        // Eigentümerin mit ihren Rechten (die Arbeit läuft als sie, Nr. 19); sonst die deklarierte Wirkung.
        $context = match (true) {
            $instance->fromAssistant() => CommandContext::forAssistant($user, (int) $instance->app_id, $instance->run(), $moment, $budget, $this->trial),
            $instance->actsAsPerson() => CommandContext::forPersonal($user, (int) $instance->app_id, $instance->run(), $moment, $budget, $this->trial),
            default => CommandContext::forDeclaredEffect($user, (int) $instance->app_id, $version?->approvedEffect() ?? DeclaredEffect::fromArray([]), $instance->run(), $moment, $budget, approver: $version?->approved_by),
        };
        $scope = $this->scope($instance, $document);

        if ($process) {
            $recordTable = $instance->record_table_id === null ? null : $instance->recordTable?->loadMissing('fields');

            // Der Datensatz des Prozesses hängt an einer Tabelle, die es nicht mehr gibt: wie ein fehlender Datensatz.
            if ($instance->record_key !== null && $recordTable === null) {
                return $this->stop($instance, ProcessInstance::CANCELLED, (string) __('processes.messages.record_gone'));
            }

            $outcome = $this->flow->advance($this, $instance, $document, $scope, $context, $budget, $recordTable, $step);

            // Neu abonniert (`wait when`, B-142 P3.2): Daten- und Hauptverbindung committen nacheinander. Ein
            // Schreibvorgang, der dazwischen an der Sperre des Datensatzes vorbeikam, sah das Abonnement noch nicht –
            // darum einmal nachprüfen; die Sperre des Stücks wartet auf seinen Commit.
            if ($this->flow->subscribed() && $this->reopen($instance)) {
                $outcome = $this->flow->advance($this, $instance, $document, $this->scope($instance, $document), $context, $budget, $recordTable, $step);
            }

            return $outcome;
        }

        $steps = array_values((array) ($document['steps'] ?? []));
        $position = (array) $instance->position;
        $index = (int) ($position['index'] ?? 0);
        $done = 0;
        $this->reserve = ProcessFormat::uses($steps, ProcessFormat::DOCUMENT) ? self::RESERVE_DOCUMENTS : self::RESERVE;

        // Geweckt nach einer abgewarteten Arbeit unter „Zuerst“ (B-142 P4.3, Nr. 93): Ergebnis übernehmen, dann weiter.
        if (($position['wait'] ?? null) === 'work' && ($position['woken'] ?? null) === 'work') {
            $completed = $this->workCompleted((array) ($steps[$index] ?? []), $instance, $scope, $budget, '', (int) ($position['work'] ?? 0));
            app(ProcessWaits::class)->release($instance);
            $instance->update(['counters' => [...$instance->counter(), ...$budget->used()]]);

            if ($completed['failed']) {
                return $this->stop($instance, ProcessInstance::FAILED, $completed['message']);
            }

            $index++;
            $instance->update(['position' => ['index' => $index, 'hit' => 0]]);
        }

        while ($index < count($steps)) {
            $block = (array) $steps[$index];

            switch ($block['block']) {
                case ProcessFormat::SELECT:
                    $this->select($instance, $block, $scope, $moment);
                    break;

                case ProcessFormat::PREVIEW:
                    // Nach Zeitplan (B-142 P1b.1): `schedule.preview: skip` läuft ohne Bestätigung weiter (im Protokoll
                    // vermerkt), sonst wartet die Instanz und die Verwaltung bzw. die Eigentümerin erfährt es.
                    if ($instance->scheduled() && (((array) ($document['schedule'] ?? []))['preview'] ?? ProcessFormat::PREVIEW_WAIT) === ProcessFormat::PREVIEW_SKIP) {
                        if (! $this->journaled($instance, (string) $block['id'], '')) {
                            $this->journal($instance, (string) $block['id'], '', null, ProcessStep::SKIPPED, ['count' => count($instance->hitVersions())], code: 'processes.preview_scheduled');
                        }

                        break;
                    }

                    $instance->update(['status' => ProcessInstance::WAITING, 'position' => ['index' => $index, 'hit' => 0], 'expires_at' => ProcessExpiry::deadline($instance)]);

                    if ($instance->scheduled()) {
                        ProcessNotices::waitingForConfirmation($instance);
                    }

                    return StepOutcome::finished(__('processes.messages.preview_ready', ['count' => count($instance->hitVersions())]));

                case ProcessFormat::FOREACH:
                    $outcome = $this->foreach($instance, $block, $scope, $context, $budget, $step, $done);

                    if ($outcome !== null) {
                        return $outcome;
                    }

                    break;

                default:
                    $outcome = $this->topLevel($instance, $block, $scope, $context, $budget);

                    if ($outcome !== null) {
                        return $outcome;
                    }
            }

            $index++;
            $instance->update(['position' => ['index' => $index, 'hit' => 0]]);

            if ($step->remaining() < $this->reserve && $index < count($steps)) {
                return StepOutcome::continue([], $done);
            }
        }

        $this->assemble($instance, $steps);
        $counters = $instance->counter();
        $message = match ($counters['hits'] ?? null) {
            null => __('processes.messages.done_plain'),
            0 => __('processes.messages.done_no_hits'),
            default => __('processes.messages.done', [
                'processed' => $counters['processed'] ?? 0,
                'failed' => $counters['failed'] ?? 0,
                'skipped' => $counters['skipped'] ?? 0,
            ]),
        };
        $instance->update(['status' => ProcessInstance::DONE, 'finished_at' => now(), 'message' => $message]);

        return StepOutcome::finished($message, ['processed' => $counters['processed'] ?? 0, 'failed' => $counters['failed'] ?? 0], $done);
    }

    /**
     * Vorschlag des Assistenten (Nr. 65): die Auswahl (erster Block) jetzt einfrieren, wie beim Start; danach steht die
     * Instanz hinter der Auswahl und wartet auf die Freigabe.
     *
     * @throws BusinessRuleException
     */
    public function freeze(ProcessInstance $instance): void
    {
        $document = $instance->document();
        $block = (array) (((array) ($document['steps'] ?? []))[0] ?? []);

        if (($block['block'] ?? null) !== ProcessFormat::SELECT) {
            throw new BusinessRuleException(__('processes.validation.proposal_select_first'), 'processes.proposal_select_first');
        }

        $this->select($instance, $block, $this->scope($instance, $document), CarbonImmutable::parse($instance->started_at ?? now()));
        $instance->update(['position' => ['index' => 1, 'hit' => 0]]);
    }

    /**
     * Probelauf eines Vorschlags (ProcessTrial, nur innerhalb von RecordWriter::trial()): die Schritte für die ersten
     * $sample Treffer bis zum Ende, Mitteilungen und Dokumente nur beschrieben. Liefert Zählungen und Fehler als Code und
     * Feld (Nr. 53, ohne Werte) sowie die geschriebenen Datensätze.
     *
     * @return array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>}
     */
    public function trial(ProcessInstance $instance, int $sample): array
    {
        $hits = array_slice($instance->hitVersions(), 0, $sample, true);
        $instance->update(['status' => ProcessInstance::RUNNING, 'hits' => $hits, 'deselected' => [], 'counters' => []]);
        $this->trial = true;

        try {
            $this->advance($instance, new WorkStep([], [], microtime(true) + 3600, 'work/trial'));
        } finally {
            $this->trial = false;
        }

        $instance->refresh();
        $steps = ProcessStep::query()->where('process_instance_id', $instance->id)->get(['block', 'hit', 'command', 'status', 'output', 'error_code', 'error_field']);
        $errors = [];
        $records = 0;

        $mails = 0;
        $files = [];
        $sending = ProcessFormat::sendingDocuments((array) ($instance->document()['steps'] ?? []));

        foreach ($steps as $row) {
            $output = (array) ($row->output ?? []);

            if ($row->status === ProcessStep::FAILED) {
                $id = $row->error_code."\0".$row->error_field;
                $errors[$id] ??= ['code' => (string) $row->error_code, 'field' => $row->error_field, 'count' => 0];
                $errors[$id]['count']++;
            } elseif ($row->status === ProcessStep::DONE && in_array($row->command, ProcessUndo::RECORD_COMMANDS, true)) {
                $records += count(ProcessUndo::records($output));
            }

            if ($row->status !== ProcessStep::DONE) {
                continue;
            }

            // Was hinausginge und welche Dateien entstünden (B-051 P6a.2b): gezählt, nicht versandt und nicht behalten.
            if ($row->command === ProcessFormat::MAIL) {
                $mails += (int) ($output['recipients'] ?? 0);
            } elseif ($row->command === ProcessFormat::DOCUMENT && in_array((string) $row->block, $sending, true)) {
                $mails++;
            } elseif ($row->command === ProcessFormat::REPORT_RUN && is_string($output['file'] ?? null)) {
                $files[] = ['block' => (string) $row->block, 'kind' => ProcessFiles::REPORT, 'name' => $output['file'], 'count' => (int) ($output['count'] ?? 0)];
            } elseif ($row->command === ProcessFormat::EXPORT_START) {
                $files[] = ['block' => (string) $row->block, 'kind' => ProcessFiles::EXPORT, 'name' => (string) ($output['table'] ?? ''), 'count' => (int) ($output['count'] ?? 0)];
            }
        }

        // Der Probelauf behält keine Datei (B-051 P6a.2b): Auswertungen legt er wie echt im Ordner der Instanz ab.
        ProcessFiles::disk()->deleteDirectory(ProcessFiles::directory($instance));
        $counters = $instance->counter();

        return [
            'tried' => count($hits),
            'ok' => (int) ($counters['processed'] ?? 0),
            'failed' => (int) ($counters['failed'] ?? 0),
            'records' => $records,
            'stopped' => $instance->status !== ProcessInstance::DONE,
            // Ein Prozess (B-051 P6a.2a) hält im Probelauf am ersten Wartepunkt: Weiter prüft der Probelauf nicht.
            'waiting' => $instance->status === ProcessInstance::WAITING,
            'errors' => array_values($errors),
            'mails' => $mails,
            'files' => $files,
        ];
    }

    /**
     * Treffer einfrieren: Schlüssel => Version, genau gezählt (Vorfilter in der Datenbank, Nachfilter in PHP), dazu die
     * Anzahl, die die startende Person nicht sieht (Vorschau, Entscheid 1).
     *
     * @param  array<string, mixed>  $block
     *
     * @throws BusinessRuleException
     */
    private function select(ProcessInstance $instance, array $block, ProcessScope $scope, CarbonImmutable $moment): void
    {
        if ($this->journaled($instance, (string) $block['id'], '')) {
            return;
        }

        [$table, $hits] = $this->hits($instance, $block, $scope, $moment);
        $visible = $this->countVisible($table, array_keys($hits));
        $name = (string) $block['as'];
        $variables = (array) ($instance->variables ?? []);
        $variables[$name] = ['kind' => 'hits', 'table' => $table->name, 'count' => count($hits)];
        $variables['_table'] = $table->name;

        $this->writer->batch(function () use ($instance, $block, $hits, $visible, $variables): void {
            $this->journal($instance, (string) $block['id'], '', null, ProcessStep::DONE, ['count' => count($hits), 'hidden' => count($hits) - $visible]);
            $instance->update([
                'hits' => $hits,
                'hidden_hits' => count($hits) - $visible,
                'variables' => $variables,
                'counters' => [...$instance->counter(), 'hits' => count($hits)],
            ]);
        });
        $scope->withHits($name, $table, count($hits));
    }

    /**
     * Auswahl in einem Prozess (B-142 P3.4a, ProcessFlow): eine eigene Transaktion; die Menge ersetzt die vorige in `hits`
     * und steht als Variable bereit, die Position rückt hinter den Block. Mit der deklarierten Wirkung ohne Zeilenrechte.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $next  Position nach dem Block
     *
     * @throws BusinessRuleException
     */
    public function selectInProcess(ProcessInstance $instance, array $block, ProcessScope $scope, CarbonImmutable $moment, array $next): void
    {
        [$table, $hits] = $this->hits($instance, $block, $scope, $moment);
        $name = (string) $block['as'];
        $variables = (array) ($instance->variables ?? []);
        $variables[$name] = ['kind' => 'hits', 'table' => $table->name, 'count' => count($hits)];

        $this->writer->batch(function () use ($instance, $block, $hits, $variables, $next): void {
            $this->journal($instance, (string) $block['id'], '', null, ProcessStep::DONE, ['count' => count($hits)]);
            $instance->update(['hits' => $hits, 'deselected' => [], 'variables' => $variables, 'position' => $next]);
        });
        $scope->withHits($name, $table, count($hits));
    }

    /**
     * Je Treffer der letzten Auswahl eine Transaktion (B-142 P3.4a, PROCESSES.md §7.4): die Schritte in `do` (Befehle,
     * Entscheidungen, Unterprozesse ohne Warten), Fortschritt in `position.hit`, Anhalten und Abbrechen wirken vor dem
     * nächsten Treffer. `on_error` wie bei Läufen; ein Fehler bei einem Treffer lässt die anderen bestehen. Null = alle
     * Treffer verarbeitet, sonst das Ende dieses Arbeitsschritts.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $position  Position am Block (mit `hit`)
     */
    public function foreachInProcess(ProcessInstance $instance, array $block, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, ?WorkStep $step, array $position): ?StepOutcome
    {
        $variable = (array) (((array) $instance->variables)[ltrim((string) $block['in'], '@')] ?? []);
        $table = $this->table((string) ($variable['table'] ?? ''));
        $keys = array_keys($instance->hitVersions());
        $onError = (string) ($block['on_error'] ?? 'continue');
        $id = (string) $block['id'];

        for ($i = (int) ($position['hit'] ?? 0); $i < count($keys); $i++) {
            if ($step !== null && $step->remaining() < self::RESERVE) {
                return StepOutcome::continue([]);
            }

            if (($status = ProcessInstance::query()->whereKey($instance->id)->value('status')) !== ProcessInstance::RUNNING) {
                return StepOutcome::finished(__('processes.status.'.$status));
            }

            $key = (string) $keys[$i];
            $next = [...$position, 'hit' => $i + 1];
            $before = $budget->used();
            $started = microtime(true);

            try {
                $this->writer->batch(function () use ($instance, $block, $scope, $context, $table, $key, $id, $next, $budget, $started): void {
                    $record = $this->records($table, $instance->actsAsPerson())->find($key)
                        ?? throw new BusinessRuleException(__('processes.errors.hit_missing'), 'processes.hit_missing');
                    $hitScope = $scope->fork();

                    if (is_string($block['as'] ?? null)) {
                        $hitScope->withRecord($block['as'], $table, $record->getKey(), $record);
                    }

                    $this->blocks((array) $block['do'], $instance, $hitScope, $context, $table, $record, $key);
                    $this->journal($instance, $id, $key, null, ProcessStep::DONE, null, $started);
                    $instance->update(['position' => $next, 'counters' => [...self::count($instance, 'processed'), ...$budget->used()]]);
                }, $context->writeOptions());
            } catch (Throwable $e) {
                $budget->reset($before);
                $instance->refresh();
                [$code, $field] = self::classify($e);

                if ($code === 'processes.limit_reached') {
                    $instance->update(['position' => [...$position, 'hit' => $i]]);
                    $outcome = $this->stop($instance, ProcessInstance::PAUSED, $e->getMessage());
                    $this->unattended($instance);

                    return $outcome;
                }

                $this->writer->batch(function () use ($instance, $id, $key, $next, $code, $field, $started): void {
                    $this->journal($instance, $id, $key, null, ProcessStep::FAILED, null, $started, $code, $field);
                    $instance->update(['position' => $next, 'counters' => self::count($instance, 'failed')]);
                });

                if ($onError === 'pause' || $onError === 'fail') {
                    $outcome = $this->stop($instance, $onError === 'pause' ? ProcessInstance::PAUSED : ProcessInstance::FAILED, __('processes.messages.hit_failed', ['message' => $e->getMessage()]));
                    $this->unattended($instance);

                    return $outcome;
                }
            }
        }

        return null;
    }

    /** Ein Prozess bleibt stehen, ohne dass jemand zusieht: Mitteilung wie im ProcessFlow (Nr. 86 Punkt 6). */
    private function unattended(ProcessInstance $instance): void
    {
        if (! auth()->check() || $instance->triggered() || $instance->origin === ProcessInstance::CALL) {
            ProcessNotices::stoppedUnattended($instance);
        }
    }

    /**
     * Treffer einer Auswahl mit ihrer Version, sortiert; höchstens so viele wie eine Sammeländerung.
     *
     * @param  array<string, mixed>  $block
     * @return array{0: CustomTable, 1: array<string, string>}
     *
     * @throws BusinessRuleException
     */
    private function hits(ProcessInstance $instance, array $block, ProcessScope $scope, CarbonImmutable $moment): array
    {
        $table = $this->table((string) $block['table']);
        $where = trim((string) ($block['where'] ?? ''));
        $personal = $instance->actsAsPerson();

        try {
            $selection = $where === '' ? null : $this->expressions->selection($table, $where, $scope, $moment, $personal);
            // Deklarierte Wirkung: die ganze Grundtabelle; persönlich: was die Eigentümerin sieht. SelectionQuery ebenso.
            $query = $selection === null ? $this->records($table, $personal) : $this->selections->query($selection);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'processes.invalid_selection', previous: $e);
        }

        foreach ((array) ($block['order'] ?? []) as $order) {
            $query->orderBy(ltrim((string) $order, '-'), str_starts_with((string) $order, '-') ? 'desc' : 'asc');
        }

        $query->orderBy($query->getModel()->getKeyName());
        $max = BulkRecordsWork::max();
        $hits = [];
        $masters = [];

        foreach ($query->cursor() as $record) {
            if ($selection !== null && $selection->post !== [] && ! $this->selections->matches($selection, $record, $masters)) {
                continue;
            }

            $hits[(string) $record->getKey()] = RecordVersion::of($record);

            if ($max > 0 && count($hits) > $max) {
                throw new BusinessRuleException(__('processes.errors.too_many_hits', ['max' => $max]), 'processes.too_many_hits');
            }
        }

        return [$table, $hits];
    }

    /**
     * Je Treffer eine Transaktion; null = weiter mit dem nächsten Block, sonst das Ende dieses Stücks.
     *
     * @param  array<string, mixed>  $block
     */
    private function foreach(ProcessInstance $instance, array $block, ProcessScope $scope, CommandContext $context, ProcessBudget $budget, WorkStep $step, int &$done): ?StepOutcome
    {
        $table = $this->table((string) (((array) $instance->variables)['_table'] ?? ''));
        $hits = $instance->hitVersions();
        $keys = array_keys($hits);
        $position = (array) $instance->position;
        $onError = (string) ($block['on_error'] ?? 'continue');
        $id = (string) $block['id'];

        for ($i = (int) ($position['hit'] ?? 0); $i < count($keys); $i++) {
            if ($step->remaining() < $this->reserve) {
                return StepOutcome::continue([], $done);
            }

            // Angehalten (process.pause, Knopf „Anhalten“) oder abgebrochen: wirkt vor dem nächsten Treffer.
            if (! $this->trial && ($status = ProcessInstance::query()->whereKey($instance->id)->value('status')) !== ProcessInstance::RUNNING) {
                return StepOutcome::finished(__('processes.status.'.$status));
            }

            $key = (string) $keys[$i];
            $next = ['index' => (int) ($position['index'] ?? 0), 'hit' => $i + 1];

            if ($this->journaled($instance, $id, $key)) {
                continue;
            }

            if (! $instance->includes($key)) {
                $this->writer->batch(function () use ($instance, $id, $key, $next): void {
                    $this->journal($instance, $id, $key, null, ProcessStep::SKIPPED, null);
                    $instance->update(['position' => $next, 'counters' => self::count($instance, 'skipped')]);
                });

                continue;
            }

            $before = $budget->used();
            $started = microtime(true);

            try {
                $this->writer->batch(function () use ($instance, $block, $scope, $context, $table, $key, $hits, $id, $next, $budget, $started): void {
                    $record = $this->records($table, $instance->actsAsPerson())->find($key)
                        ?? throw new BusinessRuleException(__('processes.errors.hit_missing'), 'processes.hit_missing');

                    if (RecordVersion::of($record) !== $hits[$key]) {
                        throw new BusinessRuleException(__('processes.errors.hit_changed'), 'processes.hit_changed');
                    }

                    // Mit `as` steht der Treffer als Datensatz-Variable bereit (@name, @name.feld; B-142 P1b.2).
                    $hitScope = $scope->fork();

                    if (is_string($block['as'] ?? null)) {
                        $hitScope->withRecord($block['as'], $table, $record->getKey(), $record);
                    }

                    $this->blocks((array) $block['do'], $instance, $hitScope, $context, $table, $record, $key);
                    $this->journal($instance, $id, $key, null, ProcessStep::DONE, null, $started);
                    $instance->update(['position' => $next, 'counters' => [...self::count($instance, 'processed'), ...$budget->used()]]);
                }, $context->writeOptions());
                $done++;
            } catch (Throwable $e) {
                $budget->reset($before);
                // Die Transaktion ist zurückgerollt, das Model im Speicher nicht: Zähler und Position neu lesen.
                $instance->refresh();
                [$code, $field] = self::classify($e);

                // Grenze erreicht: der Treffer bleibt offen und die Position stehen; nach dem Fortsetzen kommt er dran.
                if ($code === 'processes.limit_reached') {
                    $instance->update(['position' => ['index' => (int) ($position['index'] ?? 0), 'hit' => $i]]);

                    return $this->stop($instance, ProcessInstance::PAUSED, $e->getMessage());
                }

                $this->writer->batch(function () use ($instance, $id, $key, $next, $code, $field, $started): void {
                    $this->journal($instance, $id, $key, null, ProcessStep::FAILED, null, $started, $code, $field);
                    $instance->update(['position' => $next, 'counters' => self::count($instance, 'failed')]);
                });

                if ($onError === 'pause' || $onError === 'fail') {
                    return $this->stop($instance, $onError === 'pause' ? ProcessInstance::PAUSED : ProcessInstance::FAILED, __('processes.messages.hit_failed', ['message' => $e->getMessage()]));
                }
            }
        }

        return null;
    }

    /**
     * Befehl oder Entscheidung ausserhalb von foreach: eine Transaktion, einmal (Journal mit Treffer '').
     *
     * @param  array<string, mixed>  $block
     */
    private function topLevel(ProcessInstance $instance, array $block, ProcessScope $scope, CommandContext $context, ProcessBudget $budget): ?StepOutcome
    {
        $id = (string) $block['id'];

        if ($this->journaled($instance, $id, '')) {
            return null;
        }

        $before = $budget->used();
        $started = microtime(true);
        $waiting = null;

        try {
            $this->writer->batch(function () use ($instance, $block, $scope, $context, $id, $started, $budget, &$waiting): void {
                if ($block['block'] === ProcessFormat::IF) {
                    $this->blocks([$block], $instance, $scope, $context, null, null, '');
                    $this->journal($instance, $id, '', null, ProcessStep::DONE, null, $started);
                } else {
                    $output = $this->command($block, $instance, $scope, $context, null, null, '');

                    // Auf die Arbeit warten (`wait: true` unter „Zuerst“, B-142 P4.3, Nr. 93): in derselben Transaktion
                    // wartend, damit das Ende der Arbeit nach dem Commit die Instanz schon so findet.
                    if (isset($output['_await'])) {
                        $waiting = (string) __('processes.messages.waiting_work', ['work' => (string) ($output['_label'] ?? '')]);
                        $instance->update([
                            'status' => ProcessInstance::WAITING,
                            'message' => $waiting,
                            'position' => ['index' => (int) (((array) $instance->position)['index'] ?? 0), 'hit' => 0, 'wait' => 'work', 'work' => (int) $output['_await']],
                            'expires_at' => null,
                        ]);
                    }
                }

                $instance->update(['counters' => [...$instance->counter(), ...$budget->used()]]);
            }, $context->writeOptions());

            if ($waiting !== null) {
                return StepOutcome::finished($waiting);
            }
        } catch (Throwable $e) {
            $budget->reset($before);
            $instance->refresh();
            [$code, $field] = self::classify($e);
            $this->journal($instance, $id, '', $block['command'] ?? null, ProcessStep::FAILED, null, $started, $code, $field);

            return $this->stop($instance, $code === 'processes.limit_reached' ? ProcessInstance::PAUSED : ProcessInstance::FAILED, $e->getMessage());
        }

        return null;
    }

    /**
     * Blöcke eines Treffers (bzw. ohne Treffer) in der laufenden Transaktion.
     *
     * @param  list<mixed>  $blocks
     */
    private function blocks(array $blocks, ProcessInstance $instance, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit, string $key): void
    {
        foreach ($blocks as $block) {
            $block = (array) $block;

            if ($block['block'] === ProcessFormat::IF) {
                $branch = $this->expressions->condition((string) $block['condition'], $hitTable, $scope, $context->moment, $hit) ? 'then' : 'else';
                $this->blocks((array) ($block[$branch] ?? []), $instance, $scope, $context, $hitTable, $hit, $key);

                continue;
            }

            // Unterprozess je Treffer, ohne Warten (B-142 P3.4a, Frage 26): startet nach dem Commit des Treffers.
            if ($block['block'] === ProcessFormat::CALL) {
                $started = microtime(true);
                [$state, $callee] = $this->calls->start($block, $instance, $scope, $context, $hitTable, $hit);
                $this->journal($instance, (string) $block['id'], $key, null, $state === 'started' ? ProcessStep::DONE : ProcessStep::SKIPPED, ['instance' => $callee?->uuid], $started, $state === 'started' ? null : ProcessCalls::RUNNING);

                continue;
            }

            $this->command($block, $instance, $scope, $context, $hitTable, $hit, $key);
        }
    }

    /**
     * Befehlsblock eines Prozesses ausführen (ProcessFlow, B-142 P3.1): ohne Treffer, in der Transaktion des Stücks; mit
     * Protokollzeile. Liefert die Ausgabe des Befehls.
     *
     * @internal nur für ProcessFlow
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    public function runBlock(array $block, ProcessInstance $instance, ProcessScope $scope, CommandContext $context, ?CustomTable $recordTable = null, ?DynamicRecord $record = null, string $pass = ''): array
    {
        return $this->command($block, $instance, $scope, $context, $recordTable, $record, $pass);
    }

    /**
     * Wartende Instanz für eine Nachprüfung ihres Wartepunkts auf einen Datensatz öffnen (wie ProcessService::wake() mit
     * „record“): Das nächste Stück wertet die Bedingung neu aus und wartet weiter, wenn sie nicht gilt.
     */
    private function reopen(ProcessInstance $instance): bool
    {
        $instance->refresh();

        if (! $instance->waitsForRecord() || $instance->approval_hold !== null) {
            return false;
        }

        $position = [...(array) $instance->position, 'woken' => 'record'];
        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::WAITING)
            ->update(['status' => ProcessInstance::RUNNING, 'position' => json_encode($position)]);
        $instance->refresh();

        return $changed === 1;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed> Ausgabe des Befehls
     */
    private function command(array $block, ProcessInstance $instance, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit, string $key): array
    {
        $command = (string) $block['command'];
        $started = microtime(true);

        if ($command === ProcessFormat::CREATE_EACH) {
            $output = $this->createEach($block, $instance, $scope, $context, $hitTable, $hit);
            $this->journal($instance, (string) $block['id'], $key, $command, ProcessStep::DONE, $output, $started);

            return $output;
        }

        $input = match ($command) {
            'notify' => $this->notifyInput($block, $scope, $hitTable, $hit),
            ProcessFormat::MAIL => $this->mailInput($block, $scope, $hitTable, $hit),
            ProcessFormat::TASK => $this->taskInput($block, $scope, $context, $hitTable, $hit),
            ProcessFormat::DOCUMENT => $this->documentInput($block, $scope, $hitTable, $hit),
            ProcessFormat::REPORT_RUN => array_filter(['report' => (string) ($block['report'] ?? ''), 'format' => $block['format'] ?? null], static fn (mixed $v): bool => $v !== null),
            ProcessFormat::FILE_ATTACH, ProcessFormat::FILE_DETACH => $this->fileInput($block, $scope, $hitTable, $hit),
            ProcessFormat::EXPORT_START => array_filter([
                'table' => (string) ($block['table'] ?? ''),
                'where' => trim((string) ($block['where'] ?? '')) === '' ? '' : $this->expressions->bound((string) $block['where'], $scope),
                'fields' => isset($block['fields']) ? array_values((array) $block['fields']) : null,
                'format' => $block['format'] ?? null,
            ], static fn (mixed $v): bool => $v !== null),
            ProcessFormat::IMPORT_START => ['table' => (string) ($block['table'] ?? ''), 'from' => $this->importSource($block, $scope, $hitTable, $hit)],
            ProcessFormat::WORK_START => ['type' => (string) ($block['type'] ?? ''), 'params' => $this->workParams($block, $scope, $context, $hitTable, $hit)],
            ProcessFormat::REPORT_CREATE, ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE, ProcessFormat::MENU_CREATE, ProcessFormat::MENU_UPDATE => $this->structureInput($block, $scope, $hitTable, $hit),
            default => $this->recordInput($block, $scope, $context, $hitTable, $hit),
        };

        // Dateien aus Auswertungen (B-142 P4.2, Nr. 92) liegen im Ordner der Instanz; nur daraus nehmen file.attach und mail.
        $context = $context->withFolder(ProcessFiles::directory($instance));
        $reportPath = null;

        if ($command === ProcessFormat::REPORT_RUN && ($input['format'] ?? 'xlsx') !== 'none') {
            $reportPath = ProcessFiles::reportPath((string) $block['id'], $key, (string) ($input['format'] ?? 'xlsx'));
            $context = $context->withCollector(function (string $name, string $content) use ($instance, $reportPath): void {
                ProcessFiles::disk()->put(ProcessFiles::directory($instance).'/'.$reportPath, $content);
            });
        }

        // Fest gewählte Personen (B-262): nur, wer noch aktives Mitglied der App ist und die Tabelle des Bausteins sieht.
        if (in_array($command, ['notify', ProcessFormat::MAIL, ProcessFormat::TASK], true) && ($fixed = FixedRecipients::ids((array) ($block['to'] ?? []))) !== []) {
            $input['to']['users'] = array_values(array_unique([...(array) ($input['to']['users'] ?? []), ...app(FixedRecipients::class)->keep($fixed, (int) $instance->app_id, $this->recipientTable($command, $input, $hitTable))]));
        }

        // „starter“ ist die Person, die die Instanz gestartet hat (B-142 P3.3): Nach einem Wartepunkt handelt niemand
        // bzw. die Person, die eine Aufgabe erledigt hat (Nr. 88) – die Mitteilung geht trotzdem an die startende.
        if (($input['to']['starter'] ?? false) && $instance->user_id !== null && $context->user?->id !== $instance->user_id) {
            unset($input['to']['starter']);
            $input['to']['users'] = [...(array) ($input['to']['users'] ?? []), (int) $instance->user_id];
        }

        // Empfänger nur mit Sicht auf den Datensatz (B-291): der Treffer bzw. der Datensatz des Prozesses und jeder, den
        // Titel oder Text nennt.
        if (in_array($command, ['notify', ProcessFormat::MAIL], true)) {
            $context = $context->withAbout([
                ...($hitTable !== null && $hit !== null ? [['table' => $hitTable->name, 'id' => $hit->getKey()]] : []),
                ...$this->expressions->recordsIn($block['title'] ?? $block['subject'] ?? null, $scope),
                ...$this->expressions->recordsIn($block['text'] ?? null, $scope),
            ]);
        }

        // Sammeldatei (`collect`): das Dokument im Ordner der Instanz ablegen; zusammengefügt wird am Ende.
        if ($command === ProcessFormat::DOCUMENT && isset($block['collect'])) {
            $context = $context->withCollector(function (string $name, string $content) use ($instance, $block, $key): void {
                $this->files->put($instance, (string) $block['id'], $key, $content);
            });
        }

        // Versand, der nach dem Commit scheitert (B-142 P4.1, Nr. 91): Code an dieser Protokollzeile.
        if ($command === ProcessFormat::MAIL || ($command === ProcessFormat::DOCUMENT && ($input['send'] ?? false))) {
            $context = $context->withMailFailure(function (int $failed) use ($instance, $block, $key): void {
                $this->mailFailed($instance, (string) $block['id'], $key);
            });
        }

        $result = $this->executor->run($command, $input, $context);

        if (in_array($command, ['notify', ProcessFormat::MAIL], true) && ! $context->trial && $instance->process_definition !== null) {
            ProcessNotices::withoutRecipient($instance->process_definition, $block, $result->output);
        }

        if ($command === ProcessFormat::REPORT_RUN) {
            return $this->reportDone($block, $instance, $scope, $key, $result->output, $reportPath, $started);
        }

        if (in_array($command, ProcessFormat::WORK_COMMANDS, true)) {
            return $this->workStarted($block, $instance, $scope, $key, $result->output, $started);
        }

        if (in_array($command, ProcessFormat::STRUCTURE_COMMANDS, true)) {
            return $this->structureDone($block, $instance, $scope, $key, $result->output, $started);
        }

        if (isset($block['as'], $result->output['id'])) {
            $scope->withRecord((string) $block['as'], $this->table((string) $input['table']), $result->output['id']);
        }

        $this->journal($instance, (string) $block['id'], $key, $command, ProcessStep::DONE, $result->output, $started);

        return $result->output;
    }

    /**
     * Ergebnis von `report.run` (B-142 P4.2, Nr. 92): Protokoll ohne Zeilen (Zählungen und Dateiname), Datei als Eintrag
     * der Instanz (herunterladbar wie eine Sammeldatei), mit `as` die Variable `@name` (Anzahl, Datei, Pfad). Ausserhalb
     * eines foreach bleibt sie über Wartepunkte und Arbeitsschritte erhalten (`variables` der Instanz bzw. ProcessFlow).
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $output
     * @return array<string, mixed> Ausgabe für den Aufrufer, mit `_path` der Datei
     */
    private function reportDone(array $block, ProcessInstance $instance, ProcessScope $scope, string $key, array $output, ?string $path, float $started): array
    {
        $file = is_string($output['file'] ?? null) ? $output['file'] : null;
        $path = $file !== null ? $path : null;
        $values = ['count' => (int) $output['count'], 'file' => $file ?? '', 'path' => $path];

        if ($file !== null && $path !== null && ! $this->trial) {
            $files = array_values(array_filter((array) ($instance->files ?? []), static fn (mixed $entry): bool => ! (is_array($entry) && ($entry['path'] ?? null) === $path)));
            $files[] = ['kind' => ProcessFiles::REPORT, 'block' => (string) $block['id'], 'path' => $path, 'name' => $file, 'count' => (int) $output['count']];
            $instance->update(['files' => $files]);
        }

        if (is_string($block['as'] ?? null)) {
            $scope->withReport($block['as'], $values);

            if ($key === '' && ! $instance->isProcess()) {
                $instance->update(['variables' => [...(array) ($instance->variables ?? []), $block['as'] => ['kind' => 'report', ...$values]]]);
            }
        }

        $this->journal($instance, (string) $block['id'], $key, ProcessFormat::REPORT_RUN, ProcessStep::DONE, [
            'report' => $output['report'], 'count' => $output['count'], 'truncated' => $output['truncated'], 'file' => $file,
        ], $started);

        return [...$output, '_path' => $path];
    }

    /**
     * Strukturbefehl ausgeführt (B-142 P4.4, Nr. 94): Protokollzeile mit Fingerabdruck des Angelegten für die Rücknahme
     * (StructureUndo), mit `as` die Variable `@name` (`report`, `title` bzw. `menu`) wie das Ergebnis einer Aufgabe; unter
     * „Zuerst“ eines Laufs bleibt sie in `variables` der Instanz, in Prozessen über `_variable` (ProcessFlow).
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function structureDone(array $block, ProcessInstance $instance, ProcessScope $scope, string $key, array $output, float $started): array
    {
        $command = (string) $block['command'];
        $variable = null;

        if (is_string($block['as'] ?? null) && in_array($command, [ProcessFormat::REPORT_CREATE, ProcessFormat::MENU_CREATE], true)) {
            $types = $command === ProcessFormat::REPORT_CREATE ? ProcessFormat::REPORT_CREATED_RESULT : ProcessFormat::MENU_CREATED_RESULT;
            $values = $command === ProcessFormat::REPORT_CREATE
                ? ['report' => (string) ($output['report'] ?? ''), 'title' => (string) ($output['title'] ?? '')]
                : ['menu' => (string) ($output['menu'] ?? '')];
            $scope->withTask($block['as'], $types, $values);
            $variable = ['kind' => 'task', 'types' => $types, 'values' => $values];

            if ($key === '' && ! $instance->isProcess()) {
                $instance->update(['variables' => [...(array) ($instance->variables ?? []), $block['as'] => $variable]]);
            }
        }

        $this->journal($instance, (string) $block['id'], $key, $command, ProcessStep::DONE, StructureUndo::journalOutput($command, $output), $started);

        return [...$output, '_variable' => $variable];
    }

    /**
     * Eingabe eines Strukturbefehls: Texte mit Platzhaltern (Name, Beschreibung, Bezeichnung je Sprache), die Auswertung
     * eines Menüeintrags auch als `@name` aus `report.create` davor.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function structureInput(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $interpolate = fn (mixed $text): string => trim($this->expressions->interpolate((string) $text, $hitTable, $scope, $hit));
        $input = array_diff_key($block, array_flip(['id', 'block', 'command', 'as']));

        foreach (['name', 'description'] as $text) {
            if (isset($input[$text])) {
                $input[$text] = $interpolate($input[$text]);
            }
        }

        if (isset($input['label'])) {
            $input['label'] = is_array($input['label']) ? array_map($interpolate, $input['label']) : $interpolate($input['label']);
        }

        if (is_string($input['report'] ?? null) && str_starts_with($input['report'], '@') && ($block['command'] ?? null) === ProcessFormat::MENU_CREATE) {
            $input['report'] = $interpolate('{{'.$input['report'].'.report}}');

            // Im Probelauf legt report.create nichts an: Der Eintrag beschreibt sich dann ohne Ziel.
            if ($input['report'] === '' && $this->trial) {
                unset($input['report']);
            }
        }

        return $input;
    }

    /**
     * Arbeit gestartet (`export.start`, `import.start`, `work.start`, B-142 P4.3, Nr. 93). Mit `wait` (nur ausserhalb
     * von foreach) abonniert die Instanz das Ende der Arbeit; Protokoll und Variable folgen beim Aufwachen
     * (workCompleted()). Sonst gleich ins Protokoll, die Variable sagt „gestartet, nicht fertig“.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $output
     * @return array<string, mixed> Ausgabe des Befehls, mit `_await` (Kennung der Arbeit) und `_label` beim Warten bzw.
     *                              `_variable` (Eintrag für `variables`)
     */
    private function workStarted(array $block, ProcessInstance $instance, ProcessScope $scope, string $key, array $output, float $started): array
    {
        $item = is_string($output['work'] ?? null) ? WorkItem::query()->where('uuid', $output['work'])->first() : null;

        if (($block['wait'] ?? false) === true && $item !== null) {
            app(ProcessWaits::class)->subscribeWork($instance, (string) $block['id'], $item);

            return [...$output, '_await' => $item->id, '_label' => $item->typeLabel()];
        }

        $values = ['done' => false, 'status' => (string) ($output['status'] ?? ''), 'count' => (int) ($output['count'] ?? 0), 'file' => '', 'path' => null];
        $variable = $this->rememberWork($block, $instance, $scope, $key, $values);
        $this->journal($instance, (string) $block['id'], $key, (string) $block['command'], ProcessStep::DONE, [
            'work' => $output['work'] ?? null, 'status' => $values['status'], 'count' => $output['count'] ?? null,
        ], $started);

        return [...$output, '_variable' => $variable];
    }

    /**
     * Abgewartete Arbeit ist zu Ende (B-142 P4.3, Nr. 93): Ergebnis als Variable `@name` (done, status, count, file),
     * Datei eines Exports in den Ordner der Instanz (Eintrag `files` der Art „export“), Datensätze eines Imports gegen
     * die Grenze „Datensätze“, Protokollzeile. Ist die Arbeit nicht erledigt und nicht `on_error: continue`, scheitert
     * der Schritt (processes.work_failed); „Schritt wiederholen“ startet eine neue Arbeit.
     *
     * @internal für ProcessFlow
     *
     * @param  array<string, mixed>  $block
     * @return array{failed: bool, message: string, variable: array<string, mixed>|null}
     */
    public function workCompleted(array $block, ProcessInstance $instance, ProcessScope $scope, ProcessBudget $budget, string $key, int $workId): array
    {
        $item = $workId > 0 ? WorkItem::query()->find($workId) : null;
        $status = $item->status ?? WorkItem::CANCELLED;
        $done = $status === WorkItem::DONE;
        $result = (array) ($item->result ?? []);
        $count = (int) ($result['rows'] ?? $result['records'] ?? $item->done ?? 0);
        $values = ['done' => $done, 'status' => $status, 'count' => $count, 'file' => '', 'path' => null];
        $command = (string) ($block['command'] ?? '');

        if ($done && $item !== null && $command === ProcessFormat::EXPORT_START && ! $this->trial) {
            $adopted = ProcessFiles::adoptWork($instance, (string) $block['id'], $key, $item);

            if ($adopted !== null) {
                $values = [...$values, 'file' => $adopted['name'], 'path' => $adopted['path']];
                $files = array_values(array_filter((array) ($instance->files ?? []), static fn (mixed $entry): bool => ! (is_array($entry) && ($entry['path'] ?? null) === $adopted['path'])));
                $files[] = ['kind' => ProcessFiles::EXPORT, 'block' => (string) $block['id'], 'path' => $adopted['path'], 'name' => $adopted['name'], 'count' => $count];
                $instance->update(['files' => $files]);
            }
        }

        // Ein Import legt Datensätze an: Sie zählen wie die des Laufs (die Arbeit begrenzt sich beim Start auf den Rest).
        if ($done && $command === ProcessFormat::IMPORT_START && $count > 0) {
            $remaining = $budget->remaining(ProcessBudget::RECORDS);
            $budget->charge(ProcessBudget::RECORDS, $remaining === null ? $count : min($count, $remaining));
        }

        $variable = $this->rememberWork($block, $instance, $scope, $key, $values);
        $failed = ! $done && ($block['on_error'] ?? ProcessFormat::WORK_ON_ERROR[0]) !== 'continue';
        $this->journal($instance, (string) $block['id'], $key, $command, $failed ? ProcessStep::FAILED : ProcessStep::DONE, [
            'woken' => 'work', 'work' => $item?->uuid, 'status' => $status, 'count' => $count, 'file' => $values['file'] === '' ? null : $values['file'],
        ], null, $failed ? self::WORK_FAILED : null);

        $message = $failed ? (string) __('processes.messages.work_failed', [
            'work' => $item?->typeLabel() ?? '–',
            'status' => __('work.status.'.$status),
            'message' => (string) ($item->message ?? ''),
        ]) : '';

        return ['failed' => $failed, 'message' => trim($message), 'variable' => $variable];
    }

    /**
     * Variable `@name` einer gestarteten Arbeit: im Scope, ausserhalb eines foreach eines Laufs auch an der Instanz.
     *
     * @param  array<string, mixed>  $block
     * @param  array{done: bool, status: string, count: int, file: string, path: string|null}  $values
     * @return array<string, mixed>|null Eintrag für `variables`; null ohne `as`
     */
    private function rememberWork(array $block, ProcessInstance $instance, ProcessScope $scope, string $key, array $values): ?array
    {
        if (! is_string($block['as'] ?? null) || $block['as'] === '') {
            return null;
        }

        $export = ($block['command'] ?? null) === ProcessFormat::EXPORT_START;
        $scope->withWork($block['as'], $values, $export);
        $variable = ['kind' => 'work', ...$values, 'export' => $export];

        if ($key === '' && ! $instance->isProcess()) {
            $instance->update(['variables' => [...(array) ($instance->variables ?? []), $block['as'] => $variable]]);
        }

        return $variable;
    }

    /**
     * Quelle von `import.start`: Dateifeld eines Datensatzes wie bei `file.attach` mit `from`.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function importSource(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $from = (array) ($block['from'] ?? []);

        return [...$this->fileTarget($from, $scope, $hitTable, $hit), 'field' => (string) ($from['field'] ?? ''), ...(isset($from['name']) ? ['name' => (string) $from['name']] : [])];
    }

    /**
     * Parameter von `work.start`: je Parameter eine Formel, in den Typ des Schemas gebracht (WorkParams). Eine
     * unbekannte Art meldet der Befehl.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function workParams(array $block, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $type = app(WorkRegistry::class)->startable()[(string) ($block['type'] ?? '')] ?? null;

        return $type instanceof DescribesParameters
            ? app(WorkParams::class)->values($block, $type, $hitTable, $scope, $context->moment, $hit)
            : (array) ($block['params'] ?? []);
    }

    /**
     * Eingabe von `file.attach` und `file.detach` (B-142 P4.2): Ziel wie bei `record.update` (ohne Angabe der Treffer),
     * Feld, Quelle (`report` = Datei einer Auswertung im Ordner der Instanz, `from` = Dateifeld eines Datensatzes).
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function fileInput(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $input = [...$this->fileTarget($block, $scope, $hitTable, $hit), 'field' => (string) ($block['field'] ?? '')];

        if (($block['command'] ?? null) === ProcessFormat::FILE_DETACH) {
            return isset($block['name']) ? [...$input, 'name' => (string) $block['name']] : $input;
        }

        if (isset($block['report'])) {
            $file = $scope->reportFile(ltrim((string) $block['report'], '@'))
                ?? throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
            $input['process_file'] = $file['path'];
            $input['name'] = $file['file'];
        }

        if (is_array($block['from'] ?? null)) {
            $from = $block['from'];
            $input['from'] = [...$this->fileTarget($from, $scope, $hitTable, $hit), 'field' => (string) ($from['field'] ?? ''), ...(isset($from['name']) ? ['name' => (string) $from['name']] : [])];
        }

        return [...$input, 'replace' => (bool) ($block['replace'] ?? false)];
    }

    /**
     * Tabelle und Schlüssel eines Dateiblocks bzw. seiner Quelle: ohne Angabe der Treffer.
     *
     * @param  array<string, mixed>  $block
     * @return array{table: string, id: int|string}
     *
     * @throws FormulaException
     */
    private function fileTarget(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $table = isset($block['table']) ? $this->table((string) $block['table']) : $hitTable;

        if ($table === null) {
            throw new BusinessRuleException(__('processes.validation.table_required'), 'processes.table_required');
        }

        $id = isset($block['record'])
            ? $this->expressions->simple((string) $block['record'], $hitTable, $scope, $hit)
            : ($hit !== null && $hitTable?->id === $table->id ? $hit->getKey() : null);

        if ($id === null || $id === '') {
            throw new BusinessRuleException(__('commands.errors.record_not_found', ['table' => $table->label]), 'commands.record_not_found');
        }

        return ['table' => $table->name, 'id' => is_int($id) ? $id : (string) $id];
    }

    /**
     * `record.create_each` (PROCESSES.md §8.3, B-142 P1b.2): je Kind-Datensatz des Treffers (Verknüpfung auf ihn,
     * optional mit Bedingung im Kontext „Auswahl“) ein record.create in der Zieltabelle, danach ein record.update am Kind
     * (`then`, die Markierung gegen Doppelverarbeitung). Alles in der Transaktion des Treffers, über den Ausführer (Rechte,
     * Grenzen, Prüfregeln); höchstens commands.set_max Kinder (Frage 25). Die Kinder liest der Lauf wie seine Treffer:
     * mit deklarierter Wirkung ohne Zeilenrechte, persönlich mit denen der Eigentümerin.
     *
     * @param  array<string, mixed>  $block
     * @return array{count: int, records: list<array{table: string, id: int|string}>} für das Schrittprotokoll (Rücknahme)
     *
     * @throws FormulaException
     */
    private function createEach(array $block, ProcessInstance $instance, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        if ($hitTable === null || $hit === null) {
            throw new BusinessRuleException(__('processes.validation.create_each_position'), 'processes.create_each_position');
        }

        $children = $this->table((string) ($block['children'] ?? ''));
        $target = $this->table((string) ($block['table'] ?? ''));
        $via = ProcessFormat::childRelation($children, $hitTable, $block['via'] ?? null)
            ?? throw new BusinessRuleException(__('processes.validation.children_relation', ['children' => $children->name, 'table' => $hitTable->name]), 'processes.children_relation');
        $personal = $instance->actsAsPerson();
        $query = $this->records($children, $personal)->where($via, $hit->getKey());
        $where = trim((string) ($block['where'] ?? ''));
        $selection = null;

        if ($where !== '') {
            $selection = $this->expressions->selection($children, $where, $scope, $context->moment, $personal);
            $query = $this->selections->constrain($query, $selection);
        }

        $query->orderBy($query->getModel()->getKeyName());
        $max = RecordUpdateWhere::max();
        $list = [];
        $masters = [];

        foreach ($query->cursor() as $child) {
            if ($selection !== null && $selection->post !== [] && ! $this->selections->matches($selection, $child, $masters)) {
                continue;
            }

            $list[] = $child;

            if ($max > 0 && count($list) > $max) {
                throw new BusinessRuleException(__('commands.errors.set_too_many', ['max' => $max, 'table' => $children->label]), 'commands.set_too_many');
            }
        }

        $records = [];
        $then = (array) ($block['then'] ?? []);

        foreach ($list as $child) {
            $created = $this->executor->run('record.create', ['table' => $target->name, 'values' => $this->values((array) ($block['values'] ?? []), $target, $children, $scope, $context, $child)], $context);
            $records[] = ['table' => $target->name, 'id' => $created->output['id']];

            if ($then !== []) {
                $updated = $this->executor->run('record.update', ['table' => $children->name, 'id' => $child->getKey(), 'values' => $this->values($then, $children, $children, $scope, $context, $child)], $context);

                if ($updated->output['changed'] ?? false) {
                    $records[] = ['table' => $children->name, 'id' => $child->getKey()];
                }
            }
        }

        return ['count' => count($list), 'records' => $records];
    }

    /**
     * Eingabe eines Datensatz-Befehls: Tabelle (Vorgabe der Treffer), Schlüssel (Vorgabe der Treffer), Werte.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function recordInput(array $block, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $command = (string) $block['command'];
        $table = isset($block['table']) ? $this->table((string) $block['table']) : $hitTable;

        if ($table === null) {
            throw new BusinessRuleException(__('processes.validation.table_required'), 'processes.table_required');
        }

        $input = ['table' => $table->name];

        // Bedingung von update_where: feste Teile (param(), @name.feld) eingesetzt; prüfen und lesen tut der Befehl.
        if ($command === ProcessFormat::UPDATE_WHERE) {
            $input['where'] = $this->expressions->bound((string) ($block['where'] ?? ''), $scope);
        } elseif ($command !== 'record.create') {
            $input['id'] = isset($block['record'])
                ? $this->expressions->simple((string) $block['record'], $hitTable, $scope, $hit)
                : ($hit !== null && $hitTable?->id === $table->id ? $hit->getKey() : null);
        }

        if (in_array($command, ['record.create', 'record.update', ProcessFormat::UPDATE_WHERE], true)) {
            $input['values'] = $this->values((array) ($block['values'] ?? []), $table, $hitTable, $scope, $context, $hit);
        }

        return $input;
    }

    /**
     * Werte für Felder von $table, gerechnet im Kontext des Datensatzes $hit (Treffer bzw. Kind bei create_each).
     *
     * @param  array<mixed>  $expressions  Feld => Formel
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function values(array $expressions, CustomTable $table, ?CustomTable $hitTable, ProcessScope $scope, CommandContext $context, ?DynamicRecord $hit): array
    {
        $fields = $table->fields->keyBy('name');
        $values = [];

        foreach ($expressions as $name => $expression) {
            $field = $fields->get($name);

            if (! $field instanceof CustomField) {
                throw new FieldRuleException(__('commands.errors.unknown_field', ['field' => $name, 'table' => $table->label]), 'commands.unknown_field', (string) $name);
            }

            $values[(string) $name] = $this->expressions->value((string) $expression, $field, $hitTable, $scope, $context->moment, $hit);
        }

        return $values;
    }

    /**
     * Eingabe von document.generate: Vorlage, Datensatz (`record` oder der Treffer), Ablage.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function documentInput(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $id = isset($block['record']) ? $this->expressions->simple((string) $block['record'], $hitTable, $scope, $hit) : $hit?->getKey();

        if ($id === null || $id === '') {
            throw new BusinessRuleException(__('processes.validation.document_record'), 'processes.document_record');
        }

        return ['template' => (string) $block['template'], 'id' => is_int($id) ? $id : (string) $id, 'store' => (bool) ($block['store'] ?? false), 'send' => (bool) ($block['send'] ?? false)];
    }

    /**
     * Eingabe von `mail` (B-142 P4.1, Nr. 91): Empfänger wie `notify`, Adressen, Betreff, Text und Antwortadresse mit
     * eingesetzten Platzhaltern. Eine leere Adresse (z. B. Feld ohne Wert) fällt weg; bleibt niemand, scheitert der
     * Befehl, ausser die E-Mail geht auch an Personen (B-307).
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function mailInput(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $input = $this->notifyInput([...$block, 'title' => $block['subject'] ?? ''], $scope, $hitTable, $hit);
        $input['subject'] = $input['title'];
        unset($input['title']);
        $interpolate = fn (mixed $text): string => trim($this->expressions->interpolate((string) $text, $hitTable, $scope, $hit));
        $address = isset($block['to']['address']) ? $interpolate($block['to']['address']) : '';

        if ($address !== '') {
            $input['to']['addresses'] = [$address];
        }

        if (isset($block['reply_to']) && ($replyTo = $interpolate($block['reply_to'])) !== '') {
            $input['reply_to'] = $replyTo;
        }

        // Anhänge (B-142 P4.2): Dateien der Auswertungen davor; eine ohne Datei (format none) fällt weg.
        foreach ((array) ($block['attach'] ?? []) as $name) {
            $file = $scope->reportFile(ltrim((string) $name, '@'));

            if ($file !== null) {
                $input['attach'][] = ['process_file' => $file['path'], 'name' => $file['file']];
            }
        }

        return $input;
    }

    /**
     * Sammeldateien am Ende des Laufs (PROCESSES.md §8.3): je Block document.generate mit `collect` ein PDF oder ZIP im
     * Ordner der Instanz; ein schon zusammengefügter Block wird nicht wiederholt (fortgesetztes Stück).
     *
     * @param  list<mixed>  $steps
     */
    private function assemble(ProcessInstance $instance, array $steps): void
    {
        $files = array_values((array) ($instance->files ?? []));
        $assembled = array_column($files, 'block');

        foreach (ProcessFormat::blocksOf($steps, ProcessFormat::DOCUMENT) as $block) {
            if (! isset($block['collect']) || in_array($block['id'], $assembled, true)) {
                continue;
            }

            $file = $this->files->assemble($instance, (string) $block['id'], (string) $block['template'], (string) $block['collect']);

            if ($file !== null) {
                $files[] = $file;
            }
        }

        if ($files !== array_values((array) ($instance->files ?? []))) {
            $instance->update(['files' => $files]);
        }
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function notifyInput(array $block, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $to = (array) $block['to'];
        $target = [];

        if ($to['starter'] ?? false) {
            $target['starter'] = true;
        }

        if (isset($to['role'])) {
            $target['role'] = (string) $to['role'];
        }

        if (isset($to['user'])) {
            $user = $this->expressions->simple((string) $to['user'], $hitTable, $scope, $hit);
            $target['users'] = is_numeric($user) ? [(int) $user] : [];
        }

        $render = fn (mixed $text): mixed => is_array($text)
            ? array_map(fn (mixed $one): string => $this->expressions->interpolate((string) $one, $hitTable, $scope, $hit), $text)
            : $this->expressions->interpolate((string) $text, $hitTable, $scope, $hit);

        return ['to' => $target, 'title' => $render($block['title']), ...(isset($block['text']) ? ['text' => $render($block['text'])] : [])];
    }

    /**
     * Eingabe von `task.create` (B-142 P3.3): Empfänger und Texte wie `notify`, Bezug zum Datensatz aus `record` bzw. zum
     * Treffer oder Datensatz des Prozesses (B-298/E1), Frist aus `timeout` (Formel oder Dauer ab jetzt).
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function taskInput(array $block, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $input = $this->notifyInput($block, $scope, $hitTable, $hit);

        [$table, $key] = $this->flow->taskRecord($block, $scope, $hitTable, $hit);

        if ($table !== null && $key !== null) {
            $input['record'] = ['table' => $table->name, 'id' => $key];
        }

        if (isset($block['timeout'])) {
            $input['due'] = ProcessFlow::deadline($block['timeout'], $this->expressions, $scope, $context->moment, $hitTable, $hit)?->toIso8601String();
        }

        return array_filter($input, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Tabelle, die fest gewählte Personen sehen müssen: bei `task.create` mit Datensatz dessen Tabelle (B-298/E1), sonst
     * die des Bausteins.
     *
     * @param  array<string, mixed>  $input
     */
    private function recipientTable(string $command, array $input, ?CustomTable $hitTable): ?CustomTable
    {
        $name = $command === ProcessFormat::TASK ? ($input['record']['table'] ?? null) : null;

        return is_string($name) ? ($this->lookup->byName($name) ?? $hitTable) : $hitTable;
    }

    /** @param  array<string, mixed>  $document */
    private function scope(ProcessInstance $instance, array $document): ProcessScope
    {
        // Felder von Parameter-Datensätzen (B-234) liest eine handelnde Person mit ihren Zeilenrechten.
        $scope = new ProcessScope(asPerson: $instance->actsAsPerson());
        $params = (array) ($instance->params ?? []);

        foreach ((array) ($document['params'] ?? []) as $spec) {
            $scope->withParam((string) $spec['name'], (string) $spec['type'], $params[$spec['name']] ?? null, isset($spec['table']) ? (string) $spec['table'] : null);
        }

        foreach ((array) ($instance->variables ?? []) as $name => $variable) {
            // Ergebnis einer Aufgabe für Menschen (`human` mit `as`, B-142 P3.3): Werte ohne Tabelle.
            if (is_array($variable) && ($variable['kind'] ?? null) === 'task') {
                $scope->withTask((string) $name, (array) ($variable['types'] ?? []), (array) ($variable['values'] ?? []));

                continue;
            }

            // Ergebnis einer Auswertung (`report.run` mit `as`, B-142 P4.2): Anzahl, Datei und Pfad, ohne Tabelle.
            if (is_array($variable) && ($variable['kind'] ?? null) === 'report') {
                $scope->withReport((string) $name, ['count' => (int) ($variable['count'] ?? 0), 'file' => (string) ($variable['file'] ?? ''), 'path' => isset($variable['path']) ? (string) $variable['path'] : null]);

                continue;
            }

            // Ergebnis einer gestarteten Arbeit (B-142 P4.3): fertig, Zustand, Anzahl, Datei (bei einem Export mit Pfad).
            if (is_array($variable) && ($variable['kind'] ?? null) === 'work') {
                $scope->withWork((string) $name, [
                    'done' => (bool) ($variable['done'] ?? false), 'status' => (string) ($variable['status'] ?? ''), 'count' => (int) ($variable['count'] ?? 0),
                    'file' => (string) ($variable['file'] ?? ''), 'path' => isset($variable['path']) ? (string) $variable['path'] : null,
                ], (bool) ($variable['export'] ?? false));

                continue;
            }

            $table = is_array($variable) && is_string($variable['table'] ?? null) ? $this->lookup->byName($variable['table']) : null;

            if ($table === null) {
                continue;
            }

            // Menge einer Auswahl (Lauf) bzw. angelegter Datensatz eines Prozesses, der über einen Wartepunkt bleibt (P3.1).
            match ($variable['kind'] ?? null) {
                'hits' => $scope->withHits((string) $name, $table->loadMissing('fields'), (int) $variable['count']),
                'record' => $scope->withRecord((string) $name, $table->loadMissing('fields'), $variable['id'] ?? null),
                default => null,
            };
        }

        return $scope;
    }

    private function table(string $name): CustomTable
    {
        $table = $this->lookup->byName($name) ?? throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => $name]), 'commands.unknown_table');

        return $table->loadMissing('fields');
    }

    /**
     * Datensätze einer Tabelle für den Lauf: mit deklarierter Wirkung ohne Zeilenrechte (nur deklarierte Tabellen, Nr. 49),
     * persönlich mit den Zeilenrechten der Eigentümerin (Nr. 51).
     *
     * @return Builder<DynamicRecord>
     */
    private function records(CustomTable $table, bool $personal): Builder
    {
        if ($personal) {
            return DynamicRecord::forTable($table)->newQuery();
        }

        return DynamicRecord::forTable($table)->newQuery()->withoutRowAccess();
    }

    /**
     * Wie viele der Treffer die startende Person sieht (ihre Zeilenrechte).
     *
     * @param  list<int|string>  $keys
     */
    private function countVisible(CustomTable $table, array $keys): int
    {
        $model = DynamicRecord::forTable($table);
        $count = 0;

        foreach (array_chunk($keys, 1000) as $chunk) {
            $count += $model->newQuery()->whereIn($model->getKeyName(), $chunk)->count();
        }

        return $count;
    }

    private function journaled(ProcessInstance $instance, string $block, string $hit): bool
    {
        return ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', $block)->where('hit', $hit)->exists();
    }

    /**
     * Versand eines Schritts nach dem Commit gescheitert (Nr. 91): Die Zeile bleibt erledigt (sonst würde ein Fortsetzen
     * noch einmal versenden) und bekommt den Code; beim ersten Fehlschlag der Instanz eine Mitteilung.
     */
    private function mailFailed(ProcessInstance $instance, string $block, string $hit): void
    {
        $steps = ProcessStep::query()->where('process_instance_id', $instance->id);
        $first = ! (clone $steps)->where('error_code', MailFailures::CODE)->exists();
        (clone $steps)->where('block', $block)->where('hit', $hit)->where('attempt', $instance->attempt())->update(['error_code' => MailFailures::CODE]);

        if ($first) {
            ProcessNotices::mailsFailed($instance);
        }
    }

    /** @param  array<string, mixed>|null  $output */
    private function journal(ProcessInstance $instance, string $block, string $hit, ?string $command, string $status, ?array $output, ?float $started = null, ?string $code = null, ?string $field = null): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => $block,
            'hit' => $hit,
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

    /** Halt, wenn die Freigabe nicht mehr gilt; null = weiter. Nicht im Probelauf, nicht persönlich, nicht ad hoc. */
    private function holdWithoutApproval(ProcessInstance $instance, ?ProcessVersion $version): ?StepOutcome
    {
        $definition = $instance->process_definition;

        // Flüchtige Instanz (B-051 P6a.2a, Frage 34): Sie handelt als ihre Person; fehlen Konto oder Recht oder ist die
        // Laufzeit um, hält SAFT sie fest, statt mit fremden Rechten weiterzulaufen.
        if (! $this->trial && $instance->isAdHoc()) {
            $problem = $instance->approval_hold ?? AdHocActor::problem($instance);

            if ($problem === null) {
                return null;
            }

            AdHocActor::hold($instance, $problem);
            $instance->refresh();

            return StepOutcome::finished((string) $instance->message);
        }

        if ($this->trial || $version === null || $definition === null || $instance->isAdHoc() || $instance->isPersonal()) {
            return null;
        }

        // Erst hier aufgelöst: ProcessApproval braucht den ProcessValidator, der über Belege den Runner kennt.
        $approval = app(ProcessApproval::class);
        $problem = $instance->approval_hold ?? $approval->problem($version);

        if ($problem === null) {
            return null;
        }

        $approval->invalidate($definition, $problem);
        // War die Definition schon inaktiv (oder die Instanz neu), hält invalidate() sie nicht fest: hier nachholen.
        app(ApprovalHold::class)->hold($instance, $problem);
        $instance->refresh();

        return StepOutcome::finished((string) $instance->message);
    }

    private function stop(ProcessInstance $instance, string $status, string $message): StepOutcome
    {
        // Angehalten verfällt die Instanz nach der Wartezeit wie eine wartende Vorschau (B-223).
        $paused = $status === ProcessInstance::PAUSED;
        $instance->update(['status' => $status, 'message' => $message, 'finished_at' => $paused ? null : now(), 'expires_at' => $paused ? ProcessExpiry::deadline($instance) : null]);

        return StepOutcome::finished($message);
    }

    /** @return array<string, int> */
    private static function count(ProcessInstance $instance, string $counter): array
    {
        $counters = $instance->counter();
        $counters[$counter] = ($counters[$counter] ?? 0) + 1;

        return $counters;
    }

    /** @return array<string, int> */
    private static function usage(ProcessInstance $instance): array
    {
        $counters = $instance->counter();

        return array_intersect_key($counters, array_flip([ProcessBudget::RECORDS, ProcessBudget::NOTIFICATIONS, ProcessBudget::MAILS]));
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
            // Datenbankfehler eines Treffers (z. B. eindeutiger Index): Code ohne SQL, das Werte enthalten kann.
            $e instanceof QueryException => ['database', null],
            default => throw $e,
        };
    }
}
