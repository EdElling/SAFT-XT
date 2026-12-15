<?php

declare(strict_types=1);

namespace App\DynamicData\Bulk;

use App\DynamicData\Undo\FieldNameHistory;
use App\DynamicData\Undo\UndoLog;
use App\DynamicData\Undo\UndoSource;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Work\Types\BulkRecordsWork;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Rücknahme einer Sammelaktion (B-133 S3, BULK_EDIT.md §13): liest je Block die Einträge des Laufs aus dem
 * Änderungsprotokoll (Kennung „run“, über den Index auf subject_type/subject_id) und ordnet jeden Datensatz ein.
 *
 * - Ändern: Stehen in allen Feldern der Sammeländerung noch die geschriebenen Werte, kommen die alten zurück. Weicht ein
 *   Feld ab, ist der Datensatz seither geändert und bleibt ganz stehen. Stehen schon die alten Werte da, ist er schon
 *   zurück. Andere Felder zählen nicht (Frage 2). Je Datensatz gilt der alte Wert aus dem ersten und der neue aus dem
 *   letzten Eintrag des Laufs (Frage 14).
 * - Löschen: im Papierkorb → wiederherstellen; nicht mehr im Papierkorb → schon zurück.
 * - Wiederherstellen: nicht im Papierkorb → erneut löschen; im Papierkorb → schon zurück.
 *
 * Quelle der gemeinsamen Arbeit „Rücknahme“ (UndoWork, Nr. 50): handelt als die Person, schreibt mit Herkunft „bulk“
 * und einer neuen Kennung und legt am Ende den Kopf der Rücknahme an.
 */
final class BulkUndo implements UndoSource
{
    public const string REVERT = UndoSource::REVERT;

    public const string ALREADY = UndoSource::ALREADY;

    public const string CHANGED = UndoSource::CHANGED;

    public const string NOT_LOGGED = UndoSource::NOT_LOGGED;

    public const string GONE = UndoSource::GONE;

    /** So viele Datensätze ordnet die Vorschau ein (wie BulkPreview::SCAN). */
    public const int SCAN = 500;

    /** So viele Beispiele zeigt die Vorschau. */
    public const int EXAMPLES = 10;

    /** @var array<string, array{0: string|null, 1: string|null}>|null Felder des Kopfs: heutiger Name, Grund */
    private ?array $resolved = null;

    public function __construct(public readonly BulkChangeHead $head, public readonly CustomTable $table) {}

    /**
     * Vorschau für die Bestätigung (BULK_EDIT.md §13, Nachtrag): die ersten SCAN Datensätze einordnen, ohne zu
     * schreiben; Zählungen je Einordnung und die ersten EXAMPLES Datensätze mit den Werten nach der Rücknahme.
     * Prüfungen (Pflicht, Regeln, Plugins) laufen erst in der Rücknahme selbst.
     *
     * @return array{counts: array<string, int>, examples: list<array{record: DynamicRecord|null, id: int|string, status: string, values: array<string, mixed>}>, total: int, partial: bool}
     */
    public function preview(): array
    {
        $all = $this->head->recordIds();
        $counts = array_fill_keys([self::REVERT, self::ALREADY, self::CHANGED, self::NOT_LOGGED, self::GONE], 0);
        $examples = [];

        foreach (array_chunk(array_slice($all, 0, self::SCAN), 100) as $chunk) {
            $records = DynamicRecord::forTable($this->table)->newQuery()->withTrashed()->whereKey($chunk)->get()
                ->keyBy(static fn (DynamicRecord $record): string => (string) $record->getKey());
            $logged = $this->logged($chunk);

            foreach ($chunk as $id) {
                $record = $records->get((string) $id);
                [$status, $values] = $this->classify($record, $logged[(string) $id] ?? null);
                $counts[$status]++;

                if (count($examples) < self::EXAMPLES) {
                    $examples[] = ['record' => $record, 'id' => $id, 'status' => $status, 'values' => $values];
                }
            }
        }

        return ['counts' => $counts, 'examples' => $examples, 'total' => count($all), 'partial' => count($all) > self::SCAN];
    }

    public static function of(int $headId, CustomTable $table): self
    {
        $head = BulkChangeHead::query()->find($headId);

        if ($head === null || $head->custom_table_id !== $table->id) {
            throw new BusinessRuleException(__('work.bulk.undo.missing'), 'bulk.undo_missing');
        }

        return new self($head, $table);
    }

    /** @return list<string> Felder der Sammeländerung unter ihrem heutigen Namen, soweit es sie noch gibt und sie aktiv sind */
    public function fields(): array
    {
        return array_values(array_filter(array_map(static fn (array $field): ?string => $field[1] === null ? $field[0] : null, $this->resolved())));
    }

    /**
     * Felder der Sammeländerung, die nicht zurückgehen, weil es sie nicht mehr gibt oder sie inaktiv sind.
     *
     * @return array<string, string> Tabelle.Feld => Grund (FieldNameHistory::GONE, INACTIVE)
     */
    public function lostFields(): array
    {
        $lost = [];

        foreach ($this->head->operation === BulkChangeHead::UPDATE ? $this->resolved() : [] as $name => [$current, $reason]) {
            if ($reason !== null) {
                $lost[$this->table->name.'.'.($current ?? $name)] = $reason;
            }
        }

        return $lost;
    }

    /**
     * Der Kopf nennt die Felder beim Namen zur Zeit der Sammeländerung; zugeordnet wird wie im Änderungsprotokoll über
     * die Feldgeschichte (B-284, ARCHITECTURE Nr. 102), bezogen auf den ersten Eintrag des Laufs.
     *
     * @return array<string, array{0: string|null, 1: string|null}>
     */
    private function resolved(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $first = Activity::query()
            ->select(['id', 'created_at'])
            ->where('subject_type', DynamicRecord::MORPH_PREFIX.$this->table->name)
            ->whereIn('subject_id', array_slice($this->head->recordIds(), 0, 100))
            ->where('properties->run', $this->head->run)
            ->orderBy('id')
            ->first();
        $history = $first === null ? null : FieldNameHistory::since($this->table, (int) $first->id);
        $resolved = [];

        foreach ($this->head->fieldNames() as $name) {
            $field = $this->table->fields->firstWhere('name', $name);
            $resolved[$name] = $history?->resolve($name, (int) $first->id, $first->created_at)
                ?? match (true) {
                    ! $field instanceof CustomField => [null, FieldNameHistory::GONE],
                    default => [$name, $field->is_active ? null : FieldNameHistory::INACTIVE],
                };
        }

        return $this->resolved = $resolved;
    }

    /**
     * Einträge des Laufs zu den Datensätzen eines Blocks: Schlüssel => alte Werte (erster Eintrag), neue Werte
     * (letzter Eintrag), Ereignisse.
     *
     * @param  list<int|string>  $ids
     * @return array<string, array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}>
     */
    public function logged(array $ids): array
    {
        return UndoLog::logged($this->table, $ids, $this->head->run);
    }

    /**
     * Einordnung eines Datensatzes und, bei REVERT und Ändern, die alten Werte in der Form der Datenbank.
     *
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}|null  $logged
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function classify(?DynamicRecord $record, ?array $logged): array
    {
        if ($record === null) {
            return [self::GONE, []];
        }

        return match ($this->head->operation) {
            BulkChangeHead::DELETE => [$logged === null || ! in_array('deleted', $logged['events'], true) ? self::NOT_LOGGED : ($record->trashed() ? self::REVERT : self::ALREADY), []],
            BulkChangeHead::RESTORE => [$logged === null || ! in_array('restored', $logged['events'], true) ? self::NOT_LOGGED : ($record->trashed() ? self::ALREADY : self::REVERT), []],
            default => $this->classifyUpdate($record, $logged),
        };
    }

    /**
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}|null  $logged
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function classifyUpdate(DynamicRecord $record, ?array $logged): array
    {
        $fields = array_values(array_filter($this->fields(), static fn (string $f): bool => $logged !== null && array_key_exists($f, $logged['new'])));

        if ($fields === []) {
            return [self::NOT_LOGGED, []];
        }

        [$written, $reverted, $old] = UndoLog::compare($record, $fields, $logged);

        return match (true) {
            $written => [self::REVERT, $old],
            $reverted => [self::ALREADY, []],
            default => [self::CHANGED, []],
        };
    }

    public function runs(): array
    {
        return [$this->run()];
    }

    public function run(): string
    {
        return $this->head->run;
    }

    public function items(): array
    {
        // Folgeänderungen der Regeln unter der Kennung (B-142 P2.2, PROCESSES.md Frage 27) zuerst, dann die Sammeländerung.
        $followUps = array_map(static fn (array $pair): array => ['table' => $pair[0], 'id' => $pair[1]], array_values(UndoLog::ruleFollowUps($this->run())));

        return [...$followUps, ...array_map(fn (int|string $id): array => ['table' => $this->table->name, 'id' => $id], BulkRecordsWork::ids(['record_ids' => $this->head->recordIds()]))];
    }

    /** Im Namen der Person (nur Datensätze, die sie sieht, ROW_ACCESS.md §7), mit Papierkorb. */
    public function load(CustomTable $table, array $ids): Collection
    {
        return DynamicRecord::forTable($table)->newQuery()->withTrashed()->whereKey($ids)->get()->keyBy(static fn (DynamicRecord $record): int|string => $record->getKey());
    }

    public function assess(CustomTable $table, ?DynamicRecord $record, ?array $logged): array
    {
        // Folgeänderung einer Regel in einer anderen Tabelle: wie ein Lauf nach erstem und letztem Ereignis.
        if ($table->name !== $this->table->name) {
            return UndoLog::classify($table, $record, $logged);
        }

        [$status, $values] = $this->classify($record, $logged);

        return [$status, $status === self::REVERT ? match ($this->head->operation) {
            BulkChangeHead::DELETE => self::RESTORE,
            BulkChangeHead::RESTORE => self::DELETE,
            default => self::UPDATE,
        } : null, $values];
    }

    public function allows(?User $user): bool
    {
        return BulkChangeAccess::canUndo($user, $this->head);
    }

    /** Ohne Regeln (B-142 P2.2, Frage 27): Die Rücknahme stellt einen früheren Stand her, auch den, den Regeln schrieben. */
    public function writeOptions(string $run): WriteOptions
    {
        return WriteOptions::bulk($run)->withoutRules();
    }

    public function undoFields(CustomTable $table): array
    {
        return $table->name === $this->table->name ? $this->fields() : UndoLog::activeFields($table);
    }

    public function complete(string $run, array $result, array $reverted): void
    {
        $ids = $reverted[$this->table->name] ?? [];

        if ($ids === []) {
            return;
        }

        // Unter den heutigen Feldnamen (B-284): So heissen die Felder in den Einträgen dieser Rücknahme.
        $changes = [];

        foreach ((array) $this->head->field_changes as $name => $change) {
            [$current, $reason] = $this->resolved()[(string) $name] ?? [(string) $name, null];

            if ($reason === null && $current !== null) {
                $changes[$current] = $change;
            }
        }

        $head = BulkChangeHead::recordRun($run, $this->table, $this->head->inverseOperation(), $ids, $changes, $result, $this->head);
        $this->head->forceFill(['undone_by_id' => $head->id])->save();
    }

    public function notes(): string
    {
        // Felder, die nicht zurückgehen, nennt die Arbeit (UndoWork, lostFields()).
        return '';
    }

    public function undoRun(): string
    {
        return BulkRecordsWork::RUN_PREFIX.Str::uuid();
    }

    public function describe(): string
    {
        return $this->table->name.': '.__('work.bulk.undo.label').' '.implode(', ', $this->head->fieldNames());
    }
}
