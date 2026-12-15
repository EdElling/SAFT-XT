<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\DynamicData\Bulk\BulkUndo;
use App\DynamicData\Undo\UndoLog;
use App\DynamicData\Undo\UndoSource;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordVersion;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\StaleRecordException;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessUndo;
use App\Work\CleansUp;
use App\Work\DescribesProgress;
use App\Work\ReportsPhaseProgress;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use App\Work\WritesRecords;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Arbeit „Rücknahme“ (ARCHITECTURE Nr. 28, 50): nimmt die Änderungen einer Kennung zurück, für den Kopf einer
 * Sammeländerung (BulkUndo) wie für eine Instanz eines Laufs (ProcessUndo), über mehrere Tabellen.
 *
 * 1. Prüfphase (Blöcke zu BLOCK, je Block eine Tabelle): je Datensatz einordnen (UndoSource::assess()); zurückzunehmende
 *    im Probelauf speichern, löschen oder wiederherstellen. Wer die Prüfung nicht besteht, wird mit Grund gemerkt.
 * 2. Schreibphase: erneut einordnen (inzwischen geändert?), dann mit der Version aus der Prüfphase zurückschreiben; je
 *    Datensatz ein Sicherungspunkt, damit ein Fehler nur ihn überspringt (kein „alles oder nichts“). Vor dem Commit
 *    steht im Journal, was abort() zurücknehmen müsste.
 * 3. Am Ende hält die Quelle das Ergebnis fest (Kopf der Rücknahme bzw. Vermerk an der Instanz).
 *
 * Parameter: source (bulk|process), id (Kopf bzw. Instanz).
 */
final readonly class UndoWork implements CleansUp, DescribesProgress, ReportsPhaseProgress, WorkType, WritesRecords
{
    public const string KEY = 'undo';

    public const string BULK = 'bulk';

    public const string PROCESS = 'process';

    public const int BLOCK = 100;

    private const string CHECK = 'check';

    private const string WRITE = 'write';

    public function __construct(private RecordWriter $writer, private RecordChecker $checker) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.undo');
    }

    /** Quelle aus den Parametern; null, wenn Kopf oder Instanz fehlen. */
    public static function source(array $parameters): ?UndoSource
    {
        $id = (int) ($parameters['id'] ?? 0);

        return match ($parameters['source'] ?? null) {
            self::BULK => ($head = BulkChangeHead::query()->with('custom_table.fields')->find($id)) !== null && $head->custom_table instanceof CustomTable ? new BulkUndo($head, $head->custom_table) : null,
            self::PROCESS => ($instance = ProcessInstance::query()->find($id)) !== null ? new ProcessUndo($instance) : null,
            default => null,
        };
    }

    public function describe(array $parameters): string
    {
        return self::source($parameters)?->describe() ?? '–';
    }

    public function prepare(array $parameters): WorkPlan
    {
        $source = self::source($parameters) ?? throw new BusinessRuleException(__('work.bulk.undo.missing'), 'bulk.undo_missing');

        return self::plan($source);
    }

    /** Anfangszustand: Kennung der Rücknahme, Anzahl, Phase. */
    public static function plan(UndoSource $source): WorkPlan
    {
        $count = count($source->items());

        return new WorkPlan(['run' => $source->undoRun(), 'count' => $count, 'phase' => self::CHECK, 'index' => 0, 'errors' => [], 'failed' => 0, 'counts' => []], 2 * $count);
    }

    public function progress(array $state, int $done, ?int $total): ?string
    {
        if ($state === []) {
            return null;
        }

        return __(($state['phase'] ?? self::CHECK) === self::CHECK ? 'work.bulk.checking' : 'work.bulk.writing', [
            'done' => number_format((int) ($state['index'] ?? 0), 0, '.', "'"),
            'total' => number_format((int) ($state['count'] ?? 0), 0, '.', "'"),
        ]);
    }

    public function phaseProgress(array $state, int $done, ?int $total): ?array
    {
        return $state === [] ? null : [(int) ($state['index'] ?? 0), (int) ($state['count'] ?? 0)];
    }

    public function step(WorkStep $step): StepOutcome
    {
        $source = self::source($step->parameters) ?? throw new BusinessRuleException(__('work.bulk.undo.missing'), 'bulk.undo_missing');

        return $this->advance($source, $step);
    }

    /** Einen Schritt der Rücknahme ausführen (auch für ältere Arbeiten „Sammeländerung“ mit undo_of). */
    public function advance(UndoSource $source, WorkStep $step): StepOutcome
    {
        $user = auth()->user();

        $user = $user instanceof User ? $user : null;

        if ($source instanceof ProcessUndo && ($problem = $source->problem($user)) !== null) {
            throw new BusinessRuleException(__('processes.undo.errors.'.$problem), 'processes.undo_'.$problem);
        }

        if (! $source->allows($user)) {
            throw new BusinessRuleException(__('work.bulk.undo.not_allowed'), 'bulk.undo_not_allowed');
        }

        // Nichts an Datensätzen zurückzunehmen (etwa nur Strukturbefehle, B-142 P4.4): gleich abschliessen.
        if ((int) ($step->state['count'] ?? 0) === 0) {
            return $this->finish($source, $step->state, [], 0, [], [], 0);
        }

        return ($step->state['phase'] ?? self::CHECK) === self::WRITE ? $this->write($step, $source) : $this->check($step, $source);
    }

    /**
     * Abbruch oder Fehler in der Schreibphase: das Journal der fertigen Blöcke rückwärts zurücknehmen, ohne
     * Plugin-Ereignisse; Datensätze, die inzwischen jemand anders geändert hat, bleiben und stehen im Systemprotokoll.
     */
    public function abort(WorkStep $step, string $status, string $message): void
    {
        $source = self::source($step->parameters);
        $blocks = (int) ($step->state['blocks'] ?? 0);

        if ($source === null || ($step->state['phase'] ?? self::CHECK) !== self::WRITE || $blocks === 0) {
            return;
        }

        $options = $source->writeOptions((string) $step->state['run'])->withoutPluginEvents();

        for ($block = $blocks - 1; $block >= 0; $block--) {
            $entries = array_reverse(self::readJson($step, "journal-{$block}.json"));

            $this->writer->batch(function () use ($source, $entries, $options, $step): void {
                foreach ($entries as $entry) {
                    $table = CustomTable::query()->with('fields')->where('name', (string) $entry['table'])->first();
                    $record = $table === null ? null : $source->load($table, [$entry['id']])->first();

                    if ($table === null || $record === null) {
                        continue;
                    }

                    if (isset($entry['op'])) {
                        match (true) {
                            $entry['op'] === UndoSource::RESTORE && ! $record->trashed() => $this->writer->delete($record, $options),
                            $entry['op'] === UndoSource::DELETE && $record->trashed() => $this->writer->restore($record, $options),
                            default => null,
                        };

                        continue;
                    }

                    if ($record->trashed() || ! BulkRecordsWork::sameValues($table, $record, (array) $entry['new'])) {
                        Log::warning('Rücknahme: Datensatz nicht zurückgesetzt, inzwischen geändert', ['table' => $table->name, 'id' => $entry['id'], 'run' => $step->state['run'] ?? null]);

                        continue;
                    }

                    $this->writer->update($record, (array) $entry['old'], $options);
                }
            }, $options);
        }
    }

    /** Prüfphase: einordnen und zurückzunehmende im Probelauf schreiben; Gescheiterte mit Grund merken. */
    private function check(WorkStep $step, UndoSource $source): StepOutcome
    {
        $state = $step->state;
        [$table, $chunk] = $this->chunk($source, (int) $state['index']);

        // Tabelle inzwischen gelöscht (B-284): Ihre Datensätze gibt es nicht mehr; die Schreibphase zählt sie.
        if ($table === null) {
            return $this->checked($step, $state, $chunk, [], (array) $state['errors'], (int) $state['failed']);
        }

        $records = $source->load($table, $chunk);
        $logged = UndoLog::logged($table, $chunk, $source->runs());
        $options = $source->writeOptions((string) $state['run']);
        $errors = (array) $state['errors'];
        $failed = (int) $state['failed'];
        $versions = [];

        $this->writer->trial(function () use ($table, $chunk, $records, $logged, $source, $options, &$versions, &$errors, &$failed): void {
            foreach ($chunk as $id) {
                $record = $records->get($id);
                [$status, $action, $values] = $source->assess($table, $record, $logged[(string) $id] ?? null);

                if ($status !== UndoSource::REVERT || $record === null || $action === null) {
                    continue;
                }

                $problems = $values !== [] ? $this->checker->check($table, $values, $record, references: true) : [];
                $message = $problems === [] ? null : implode(' · ', array_map(
                    static fn (array $problem): string => ($problem[0] === null ? '' : $problem[0]->label.': ').$problem[1],
                    $problems,
                ));
                $version = RecordVersion::of($record);

                if ($message === null) {
                    try {
                        $this->writer->savepoint(fn () => $this->revert($record, $action, $values, $options));
                    } catch (BusinessRuleException $e) {
                        // Löschsperre beim Zurücknehmen einer Anlage (B-142 P1b.2): Die Kinder hat meist derselbe Lauf
                        // angelegt, und sie kommen in der Reihenfolge der Quelle vorher zurück (ProcessUndo::items()).
                        // Ob die Sperre dann noch greift, zeigt erst die Schreibphase; dort wird ein Rest gemeldet.
                        $message = $action === UndoSource::DELETE && $e->errorCode === 'dynamic.has_details' ? null : $e->getMessage();
                    } catch (QueryException $e) {
                        report($e);
                        $message = __('work.bulk.database_error');
                    }
                }

                if ($message !== null) {
                    $failed++;
                    $versions[self::entryKey($table, $id)] = false;

                    if (count($errors) < BulkRecordsWork::MAX_ERRORS) {
                        $errors[] = $table->label.' '.BulkRecordsWork::title($table, $record).': '.$message;
                    }

                    continue;
                }

                $versions[self::entryKey($table, $id)] = $version;
            }
        }, $options);

        return $this->checked($step, $state, $chunk, $versions, $errors, $failed);
    }

    /**
     * Block der Prüfphase abschliessen: Versionen ablegen, weiter oder in die Schreibphase.
     *
     * @param  array<string, mixed>  $state
     * @param  list<int|string>  $chunk
     * @param  array<string, string|false>  $versions
     * @param  list<string>  $errors
     */
    private function checked(WorkStep $step, array $state, array $chunk, array $versions, array $errors, int $failed): StepOutcome
    {
        self::writeJson($step, 'versions-'.self::block($state).'.json', $versions);
        $index = (int) $state['index'] + count($chunk);
        $state = [...$state, 'index' => $index, 'errors' => $errors, 'failed' => $failed, 'blocks' => self::block($state) + 1];

        return $index < (int) $state['count']
            ? StepOutcome::continue($state, count($chunk))
            : StepOutcome::continue([...$state, 'phase' => self::WRITE, 'index' => 0, 'blocks' => 0, 'counts' => [], 'reverted' => [], 'lost' => []], count($chunk));
    }

    /** Schreibphase: erneut einordnen und mit der Version aus der Prüfphase zurückschreiben. */
    private function write(WorkStep $step, UndoSource $source): StepOutcome
    {
        $state = $step->state;
        $block = self::block($state);
        [$table, $chunk] = $this->chunk($source, (int) $state['index']);
        $counts = (array) ($state['counts'] ?? []);
        $errors = (array) $state['errors'];
        $failed = (int) $state['failed'];
        $reverted = (array) ($state['reverted'] ?? []);
        $lost = (array) ($state['lost'] ?? []);
        $journal = [];

        // Tabelle inzwischen gelöscht (B-284): Ihre Datensätze gibt es nicht mehr, der Rest geht zurück.
        if ($table === null) {
            $counts[UndoSource::GONE] = (int) ($counts[UndoSource::GONE] ?? 0) + count($chunk);
        }

        $records = $table === null ? collect() : $source->load($table, $chunk);
        $logged = $table === null ? [] : UndoLog::logged($table, $chunk, $source->runs());
        $versions = self::readJson($step, "versions-{$block}.json");
        $options = $source->writeOptions((string) $state['run']);
        $fields = $table === null ? [] : $source->undoFields($table);
        $note = static function (string $message) use (&$errors): void {
            if (count($errors) < BulkRecordsWork::MAX_ERRORS) {
                $errors[] = $message;
            }
        };

        foreach ($table === null ? [] : $chunk as $id) {
            $version = $versions[self::entryKey($table, $id)] ?? null;

            // In der Prüfphase gescheitert: dort schon gezählt und gemeldet.
            if ($version === false) {
                continue;
            }

            $record = $records->get($id);
            [$status, $action, $values] = $source->assess($table, $record, $logged[(string) $id] ?? null);
            $lostHere = UndoLog::lost($logged[(string) $id] ?? null, $status, $action);

            // Zwischen Prüfung und Schreiben zurückzunehmen geworden oder geblieben, aber ohne geprüfte Version.
            if ($status === UndoSource::REVERT && $version === null) {
                $status = UndoSource::CHANGED;
            }

            if ($status !== UndoSource::REVERT || $record === null || $action === null) {
                $counts[$status] = (int) ($counts[$status] ?? 0) + 1;
                $lost = [...$lost, ...$lostHere];

                if ($status === UndoSource::CHANGED && $record !== null) {
                    $note(__('work.bulk.undo.changed_record', ['record' => $table->label.' '.BulkRecordsWork::title($table, $record)]));
                }

                continue;
            }

            $names = $fields === [] ? array_keys($values) : $fields;
            $old = array_intersect_key($record->getAttributes(), array_flip($names));

            try {
                $this->writer->savepoint(fn () => $this->revert($record, $action, $values, $options->expecting((string) $version)));
            } catch (StaleRecordException) {
                $counts[UndoSource::CHANGED] = (int) ($counts[UndoSource::CHANGED] ?? 0) + 1;
                $note(__('work.bulk.undo.changed_record', ['record' => $table->label.' '.BulkRecordsWork::title($table, $record)]));

                continue;
            } catch (BusinessRuleException $e) {
                $failed++;
                $note($table->label.' '.BulkRecordsWork::title($table, $record).': '.$e->getMessage());

                continue;
            }

            $journal[] = $action === UndoSource::UPDATE
                ? ['table' => $table->name, 'id' => $record->getKey(), 'old' => $old, 'new' => array_intersect_key($record->getAttributes(), array_flip($names))]
                : ['table' => $table->name, 'id' => $record->getKey(), 'op' => $action];
            $reverted[$table->name][] = $record->getKey();
            $counts[UndoSource::REVERT] = (int) ($counts[UndoSource::REVERT] ?? 0) + 1;
            $lost = [...$lost, ...$lostHere];
        }

        self::writeJson($step, "journal-{$block}.json", $journal);
        $index = (int) $state['index'] + count($chunk);
        $state = [...$state, 'index' => $index, 'counts' => $counts, 'errors' => $errors, 'failed' => $failed, 'reverted' => $reverted, 'lost' => $lost, 'blocks' => $block + 1];

        if ($index < (int) $state['count']) {
            return StepOutcome::continue($state, count($chunk));
        }

        return $this->finish($source, $state, $counts, $failed, $errors, $reverted, count($chunk));
    }

    /**
     * Ende der Rücknahme: Ergebnis festhalten (UndoSource::complete()) und melden. Auch ohne Datensätze, wenn eine Instanz
     * nur Strukturbefehle hatte (B-142 P4.4): Dann bleibt nur, was die Quelle selbst zurücknimmt.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, int>  $counts
     * @param  list<string>  $errors
     * @param  array<string, list<int|string>>  $reverted
     */
    private function finish(UndoSource $source, array $state, array $counts, int $failed, array $errors, array $reverted, int $chunk): StepOutcome
    {
        $done = (int) ($counts[UndoSource::REVERT] ?? 0);
        $result = [
            'reverted' => $done,
            'already' => (int) ($counts[UndoSource::ALREADY] ?? 0),
            'changed' => (int) ($counts[UndoSource::CHANGED] ?? 0),
            'failed' => $failed,
            'not_logged' => (int) ($counts[UndoSource::NOT_LOGGED] ?? 0),
            'gone' => (int) ($counts[UndoSource::GONE] ?? 0),
        ];
        $result['skipped'] = $result['changed'] + $failed + $result['not_logged'] + $result['gone'];
        // Felder, die es nicht mehr gibt oder die inaktiv sind (B-284): bleiben, wie sie sind, und werden genannt.
        $lost = [...(array) ($state['lost'] ?? []), ...($source instanceof BulkUndo ? $source->lostFields() : [])];
        ksort($lost);

        if ($lost !== []) {
            $result['lost_fields'] = $lost;
        }

        $source->complete((string) $state['run'], $result, $reverted);

        $message = trans_choice('work.bulk.undo.done', $done, ['count' => $done]);

        foreach (['already', 'changed', 'failed', 'not_logged', 'gone'] as $key) {
            if ($result[$key] > 0) {
                $message .= ' '.trans_choice("work.bulk.undo.{$key}", $result[$key], ['count' => $result[$key]]);
            }
        }

        $message .= implode('', array_map(static fn (string $note): string => ' '.$note, UndoLog::lostNotes($lost))).$source->notes();

        return StepOutcome::finished(
            $message.($errors === [] ? '' : "\n".implode("\n", $errors).($failed + $result['changed'] > count($errors) ? "\n…" : '')),
            [...$result, 'run' => $state['run'], ...($source instanceof BulkUndo ? ['undo_of' => $source->head->id] : [])],
            $chunk,
        );
    }

    /** @param  array<string, mixed>  $values  alte Werte (Ändern, Wiederherstellen mit geänderten Feldern) */
    private function revert(DynamicRecord $record, string $action, array $values, WriteOptions $options): void
    {
        match ($action) {
            UndoSource::DELETE => $this->writer->delete($record, $options),
            UndoSource::RESTORE => $this->restore($record, $values, $options),
            default => $this->writer->update($record, $values, $options),
        };
    }

    /** @param  array<string, mixed>  $values */
    private function restore(DynamicRecord $record, array $values, WriteOptions $options): void
    {
        $this->writer->restore($record, $options);

        if ($values !== []) {
            $this->writer->update($record, $values, $options->expecting(null));
        }
    }

    /**
     * Nächster Block ab $index: höchstens BLOCK Datensätze derselben Tabelle.
     *
     * @return array{0: CustomTable|null, 1: list<int|string>} ohne Tabelle, wenn es sie nicht mehr gibt
     */
    private function chunk(UndoSource $source, int $index): array
    {
        $items = array_slice($source->items(), $index, self::BLOCK);
        $name = (string) ($items[0]['table'] ?? '');
        $table = CustomTable::query()->with('fields')->where('name', $name)->first();
        $ids = [];

        foreach ($items as $item) {
            if ($item['table'] !== $name) {
                break;
            }

            $ids[] = $item['id'];
        }

        return [$table, $ids];
    }

    /** @param  array<string, mixed>  $state */
    private static function block(array $state): int
    {
        return (int) ($state['blocks'] ?? 0);
    }

    private static function entryKey(CustomTable $table, int|string $id): string
    {
        return $table->name.'|'.$id;
    }

    /** @param  array<mixed>  $data */
    private static function writeJson(WorkStep $step, string $file, array $data): void
    {
        file_put_contents($step->path($file), (string) json_encode($data, JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @return array<mixed> */
    private static function readJson(WorkStep $step, string $file): array
    {
        $path = $step->path($file);

        return is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];
    }
}
