<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\Apps\CurrentApp;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteContext;
use App\DynamicData\Write\WriteOptions;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Work\Types\RecomputeWork;
use App\Work\WorkService;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Berechnete Felder ausrechnen: beim Speichern eines Datensatzes (DynamicRecord), für die Master-Datensätze
 * eines geänderten Kind-Datensatzes (Summen & Co.), für die Datensätze, die Felder eines geänderten Haupt-Datensatzes
 * lesen (B-166), und für alle Datensätze einer Tabelle, z. B. nach dem Ändern einer Formel oder per Befehl.
 */
final class Recalculator
{
    /** Schutz vor Endlosschleifen bei fehlerhaften Daten (z. B. Kreis in einer Baumstruktur). */
    private const int MAX_DEPTH = 20;

    private int $depth = 0;

    /** Tiefe der Nachführung über Felder des Haupt-Datensatzes (Ketten über berechnete Felder, B-166). */
    private static int $following = 0;

    /**
     * Vorab gelesene Haupt-Datensätze eines Blocks (recomputeBlock): Tabelle => Schlüssel => Datensatz oder null.
     *
     * @var array<string, array<string, DynamicRecord|null>>
     */
    private array $preloaded = [];

    public function __construct(private readonly Evaluator $evaluator) {}

    /**
     * Berechnete Felder des Datensatzes setzen (in Rechenreihenfolge).
     *
     * @param  array<string, array{ast: array<string, mixed>, scale: int, result?: string|null}>  $computed
     */
    public function apply(DynamicRecord $record, array $computed): void
    {
        $aggregate = static fn (array $node): mixed => self::aggregate($node, $record->getKey());
        $read = $this->reader($record, $computed);

        foreach ($computed as $name => $definition) {
            $value = $this->evaluator->evaluate($definition['ast'], $read, $aggregate);

            // Ergebnis Datum (B-167): der Text 'JJJJ-MM-TT[ HH:MM:SS]' geht in die Spalte, bei Datum ohne Uhrzeit (die
            // Prüfung lässt keine zu; ein Feld der Formel kann aber später Datum und Uhrzeit werden). Gerundet wird nur
            // eine Zahl.
            if (in_array($definition['result'] ?? null, [FormulaAnalyzer::DATE, FormulaAnalyzer::DATETIME], true)) {
                $date = $value !== null && Evaluator::isDateValue($value) ? $value : null;
                $record->setAttribute($name, $date !== null && $definition['result'] === FormulaAnalyzer::DATE ? substr($date, 0, 10) : $date);

                continue;
            }

            $value = Evaluator::round($value, $definition['scale']);
            $record->setAttribute($name, $value === null ? null : ($definition['scale'] === 0 ? (int) $value : $value));
        }
    }

    /**
     * Werte für den Evaluator: Felder des Datensatzes, bei „verknüpfung.feld“ Felder des Haupt-Datensatzes (B-166). Den
     * Haupt-Datensatz liest SAFT je Verknüpfung einmal, ohne Zeilenrecht und mit Papierkorb (FORMULA_SPEC Abschnitt 15).
     *
     * @param  array<string, array{ast: array<string, mixed>}>  $computed
     * @return Closure(string): mixed
     */
    public function reader(DynamicRecord $record, array $computed): Closure
    {
        $tables = [];

        foreach ($computed as $definition) {
            foreach (FormulaAnalyzer::masters($definition['ast']) as $master) {
                $tables[$master['relation']] = $master['table'];
            }
        }

        $masters = [];

        return function (string $name) use ($record, $tables, &$masters): mixed {
            if (! str_contains($name, '.')) {
                return $record->getAttribute($name);
            }

            [$relation, $field] = explode('.', $name, 2);

            if (! array_key_exists($relation, $masters)) {
                $masters[$relation] = $this->master($tables[$relation] ?? null, $record->getAttribute($relation));
            }

            return $masters[$relation]?->getAttribute($field);
        };
    }

    /** Haupt-Datensatz über den Wert einer Verknüpfung; null bei leerer Verknüpfung oder fehlendem Datensatz. */
    private function master(?string $table, mixed $key): ?DynamicRecord
    {
        if ($table === null || $key === null || $key === '') {
            return null;
        }

        if (isset($this->preloaded[$table]) && array_key_exists((string) $key, $this->preloaded[$table])) {
            return $this->preloaded[$table][(string) $key];
        }

        try {
            $master = DynamicRecord::forTableName($table)->newQuery()->withoutRowAccess()->withTrashed()->find($key);
        } catch (ModelNotFoundException) {
            return null;
        }

        return $master instanceof DynamicRecord ? $master : null;
    }

    /**
     * Haupt-Datensätze eines Blocks in einer Abfrage je Verknüpfung lesen, statt je Datensatz.
     *
     * @param  iterable<DynamicRecord>  $records
     * @param  array<string, array{ast: array<string, mixed>}>  $computed
     */
    private function preload(iterable $records, array $computed): void
    {
        $this->preloaded = [];
        $relations = [];

        foreach ($computed as $definition) {
            foreach (FormulaAnalyzer::masters($definition['ast']) as $master) {
                $relations[$master['relation']] = $master['table'];
            }
        }

        foreach ($relations as $relation => $table) {
            $keys = [];

            foreach ($records as $record) {
                $key = $record->getAttribute($relation);

                if ($key !== null && $key !== '') {
                    $keys[(string) $key] = $key;
                }
            }

            if ($keys === []) {
                continue;
            }

            try {
                $model = DynamicRecord::forTableName($table);
            } catch (ModelNotFoundException) {
                continue;
            }

            $found = $model->newQuery()->withoutRowAccess()->withTrashed()->whereIn($model->getKeyName(), array_values($keys))->get()->keyBy(static fn (DynamicRecord $r): string => (string) $r->getKey());

            foreach (array_keys($keys) as $key) {
                $this->preloaded[$table][$key] = $found->get($key);
            }
        }
    }

    /**
     * Summe & Co. über die nicht gelöschten Kind-Datensätze. Ein neuer Datensatz hat noch keine.
     *
     * @param  array<string, mixed>  $node
     */
    public static function aggregate(array $node, mixed $key): mixed
    {
        $function = (string) $node['agg'];

        if ($key === null) {
            return in_array($function, ['sum', 'count'], true) ? 0 : null;
        }

        try {
            $query = DynamicRecord::forTableName((string) $node['table'])->newQuery()->withoutRowAccess()->where((string) $node['via'], $key);
        } catch (ModelNotFoundException) {
            return null;
        }

        if ($function === 'count') {
            return $query->count();
        }

        // Einzelnes Feld: die Datenbank fasst zusammen. Ausdruck: je Kind-Datensatz exakt rechnen.
        return isset($node['expr'])
            ? self::fold($function, $query->get()->map(static fn (DynamicRecord $child): ?string => (new Evaluator)->evaluate(
                (array) $node['expr'],
                static fn (string $field): mixed => $child->getAttribute($field),
            ))->filter(static fn (?string $v): bool => $v !== null)->values()->all())
            : $query->{$function}((string) $node['field']);
    }

    /**
     * Ergebnisse je Kind-Datensatz zusammenfassen; leere zählen wie in SQL nicht mit.
     *
     * @param  list<string>  $values
     */
    private static function fold(string $function, array $values): ?string
    {
        if ($values === []) {
            return $function === 'sum' ? '0' : null;
        }

        // min und max gehen auch über Datumswerte (B-167); sum und avg nur über Zahlen (FormulaAnalyzer).
        return match ($function) {
            'sum' => array_reduce($values, static fn (string $carry, string $v): string => bcadd($carry, $v, 12), '0'),
            'avg' => bcdiv(array_reduce($values, static fn (string $carry, string $v): string => bcadd($carry, $v, 12), '0'), (string) count($values), 12),
            'min' => array_reduce($values, static fn (?string $carry, string $v): string => $carry === null || Evaluator::order($v, $carry) < 0 ? $v : $carry),
            'max' => array_reduce($values, static fn (?string $carry, string $v): string => $carry === null || Evaluator::order($v, $carry) > 0 ? $v : $carry),
            default => null,
        };
    }

    /**
     * Ein Kind-Datensatz wurde gespeichert, gelöscht oder wiederhergestellt: betroffene Master-Datensätze
     * neu berechnen (beim Wechsel der Verknüpfung der alte und der neue). Deren Speichern setzt sich nach
     * oben fort.
     *
     * @param  list<array{table: string, via: string}>  $dependents
     */
    public function propagate(DynamicRecord $child, array $dependents): void
    {
        if ($dependents === [] || $this->depth >= self::MAX_DEPTH) {
            return;
        }

        $this->depth++;

        try {
            foreach ($dependents as $dependent) {
                $keys = array_unique(array_filter([$child->getAttribute($dependent['via']), $child->getOriginal($dependent['via'])], static fn (mixed $k): bool => $k !== null));

                foreach ($keys as $key) {
                    $parent = DynamicRecord::forTableName($dependent['table'])->newQuery()->withoutRowAccess()->withTrashed()->find($key);

                    if ($parent instanceof DynamicRecord) {
                        $parent->recalculate();

                        if ($parent->isDirty()) {
                            // Summen setzt SAFT, nicht die Person: ohne Zeilenrecht (B-020 Z3a, Nr. 39).
                            app(RecordWriter::class)->save($parent, WriteContext::options()->nested()->withoutRowAccessCheck());
                        }
                    }
                }
            }
        } finally {
            $this->depth--;
        }
    }

    /**
     * Am Haupt-Datensatz haben sich Felder geändert: Datensätze, die sie in Formeln lesen (B-166), neu berechnen. Bis
     * dynamic_data.follow_limit Datensätze (Vorgabe BLOCK) sofort über den RecordWriter – protokolliert wie Summen; jeder
     * führt seinerseits nach –, darüber nach dem Commit als Arbeit „Berechnete Felder neu berechnen“. Datensätze im
     * Papierkorb rechnet erst das Wiederherstellen neu.
     *
     * @param  list<array{table: string, via: string, fields: list<string>}>  $followers
     * @param  list<string>  $changed  geänderte Felder des Haupt-Datensatzes
     */
    public function follow(DynamicRecord $master, array $followers, array $changed): void
    {
        if ($followers === [] || $changed === [] || self::$following >= self::MAX_DEPTH) {
            return;
        }

        self::$following++;

        try {
            foreach ($followers as $follower) {
                if (array_intersect($follower['fields'], $changed) === []) {
                    continue;
                }

                try {
                    $model = DynamicRecord::forTableName($follower['table']);
                } catch (ModelNotFoundException) {
                    continue;
                }

                $query = $model->newQuery()->withoutRowAccess()->where($follower['via'], $master->getKey());

                if ((clone $query)->count() > (int) config('dynamic_data.follow_limit', self::BLOCK)) {
                    $this->followLater($follower, $master->getKey());

                    continue;
                }

                foreach ($query->orderBy($model->getKeyName())->get() as $record) {
                    /** @var DynamicRecord $record */
                    $record->recalculate();

                    if ($record->isDirty()) {
                        // Werte des Haupt-Datensatzes setzt SAFT, nicht die Person: ohne Zeilenrecht (wie Summen, Nr. 39).
                        app(RecordWriter::class)->save($record, WriteContext::options()->nested()->withoutRowAccessCheck());
                    }
                }
            }
        } finally {
            self::$following--;
        }
    }

    /**
     * Viele Datensätze zeigen auf den Haupt-Datensatz: nach dem Commit als Arbeit, nur diese Datensätze und danach die
     * abhängigen Tabellen.
     *
     * @param  array{table: string, via: string, fields: list<string>}  $follower
     */
    private function followLater(array $follower, mixed $key): void
    {
        $user = auth()->user() instanceof User ? auth()->user() : null;
        $parameters = ['tables' => [$follower['table']], 'filter' => ['table' => $follower['table'], 'via' => $follower['via'], 'key' => $key]];

        WriteContext::afterCommit(static function () use ($parameters, $user): void {
            app(WorkService::class)->start(RecomputeWork::KEY, $parameters, $user, app(CurrentApp::class)->id($user));
        });
    }

    /** Datensätze je Block (eine Transaktion je Block). */
    public const int BLOCK = 500;

    /**
     * Alle Datensätze einer Tabelle neu berechnen (auch gelöschte), danach die Tabellen, die über sie summieren –
     * synchron, für Seeder und Konsole. Der Table-Designer startet stattdessen die Arbeit „Berechnete Felder neu
     * berechnen“ (Fundament 2, F3b), die dieselben Blöcke über recomputeBlock() abarbeitet.
     *
     * @param  array<string, true>  $done  bereits berechnete Tabellen
     * @return int Zahl der geänderten Datensätze
     */
    public function recomputeTable(CustomTable $table, array &$done = []): int
    {
        $changed = 0;

        foreach ($this->recomputeOrder([$table], $done) as $next) {
            $after = 0;

            do {
                $block = $this->recomputeBlock($next, $after);
                $changed += $block['changed'];
                $after = $block['last_id'];
            } while ($block['count'] === self::BLOCK);
        }

        return $changed;
    }

    /**
     * Reihenfolge der Nachberechnung: jede Tabelle, gefolgt von den Tabellen, die über sie summieren oder ihre Felder als
     * Haupt-Datensatz lesen (B-166), rekursiv, jede nur einmal.
     *
     * @param  iterable<CustomTable>  $tables
     * @param  array<string, true>  $done  bereits berechnete bzw. eingereihte Tabellen
     * @return list<CustomTable>
     */
    public function recomputeOrder(iterable $tables, array &$done = []): array
    {
        $order = [];

        foreach ($tables as $table) {
            if (isset($done[$table->name])) {
                continue;
            }

            $done[$table->name] = true;
            $order[] = $table;
            array_push($order, ...$this->recomputeOrder([...self::parentsOf($table->name), ...self::readersOf($table->name)], $done));
        }

        return $order;
    }

    /**
     * Einen Block Datensätze (nach ID, ab $afterId) neu berechnen, in einer Transaktion – ohne Protokoll und ohne neuen
     * Änderungszeitpunkt, denn Auslöser ist die Formel, nicht eine Änderung am Datensatz. Grundlage von
     * recomputeTable() und der Arbeit „Berechnete Felder neu berechnen“ (Fundament 2, F3a).
     *
     * @param  array{via: string, key: mixed}|null  $filter  nur Datensätze, deren Verknüpfung via auf key zeigt (B-166)
     * @return array{count: int, changed: int, last_id: int}
     */
    public function recomputeBlock(CustomTable $table, int $afterId, int $limit = self::BLOCK, ?array $filter = null): array
    {
        if ($afterId === 0) {
            DynamicRecord::forget();
        }

        $model = DynamicRecord::forTable($table->loadMissing('fields'));
        $records = $model->newQuery()->withoutRowAccess()->withTrashed()
            ->when($filter !== null, fn ($query) => $query->where((string) $filter['via'], $filter['key']))
            ->where($model->getKeyName(), '>', $afterId)->orderBy($model->getKeyName())->limit($limit)->get();
        $writer = app(RecordWriter::class);
        $computed = $model->definition()->computed ?? [];
        $changed = 0;
        $this->preload($records, $computed);

        // Ein Block je Transaktion; der Writer schreibt ohne Phasen, Protokoll und Zeitstempel.
        try {
            $writer->batch(function () use ($records, $writer, $computed, &$changed): void {
                foreach ($records as $record) {
                    /** @var DynamicRecord $record */
                    $this->apply($record, $computed);

                    if ($record->isDirty()) {
                        $writer->persist($record);
                        $changed++;
                    }
                }
            }, WriteOptions::defaults()->withOrigin(WriteOptions::RECOMPUTE));
        } finally {
            $this->preloaded = [];
        }

        return ['count' => $records->count(), 'changed' => $changed, 'last_id' => (int) ($records->last()?->getKey() ?? $afterId)];
    }

    /**
     * Tabellen mit berechneten Feldern, die über diese Tabelle summieren (zählen, …), mit der Verknüpfung.
     *
     * @return list<array{table: string, via: string}>
     */
    public static function dependentsOf(string $table): array
    {
        $dependents = [];

        foreach (self::computedFields() as $field) {
            if (! $field->is_active || ! $field->custom_table instanceof CustomTable) {
                continue;
            }

            foreach (FormulaAnalyzer::aggregates((array) ($field->optionsArray()['ast'] ?? [])) as $aggregate) {
                if ($aggregate['table'] === $table) {
                    $dependents[$field->custom_table->name.'|'.$aggregate['via']] = ['table' => $field->custom_table->name, 'via' => $aggregate['via']];
                }
            }
        }

        return array_values($dependents);
    }

    /**
     * Tabellen mit berechneten Feldern, die Felder dieser Tabelle als Haupt-Datensatz lesen (B-166): Verknüpfung und
     * gelesene Felder. Grundlage von TableDefinition::$followers.
     *
     * @return list<array{table: string, via: string, fields: list<string>}>
     */
    public static function followersOf(string $table): array
    {
        $followers = [];

        foreach (self::computedFields() as $field) {
            if (! $field->is_active || ! $field->custom_table instanceof CustomTable) {
                continue;
            }

            foreach (FormulaAnalyzer::masters((array) ($field->optionsArray()['ast'] ?? [])) as $master) {
                if ($master['table'] === $table) {
                    $key = $field->custom_table->name.'|'.$master['relation'];
                    $followers[$key] ??= ['table' => $field->custom_table->name, 'via' => $master['relation'], 'fields' => []];
                    $followers[$key]['fields'] = array_values(array_unique([...$followers[$key]['fields'], $master['field']]));
                }
            }
        }

        return array_values($followers);
    }

    /**
     * @return list<CustomTable>
     */
    private static function readersOf(string $table): array
    {
        $names = array_unique(array_column(self::followersOf($table), 'table'));

        return CustomTable::query()->with('fields')->whereIn('name', $names)->get()->all();
    }

    /**
     * Berechnete Felder je Request einmal laden (B-150): jede Tabellendefinition fragt sonst neu.
     *
     * @return iterable<CustomField>
     */
    private static function computedFields(): iterable
    {
        return app(CustomTableLookup::class)->remember('computed-fields', static fn () => CustomField::query()
            ->with('custom_table')->where('type', FieldType::Computed->value)->get());
    }

    /**
     * @return list<CustomTable>
     */
    private static function parentsOf(string $table): array
    {
        $names = array_unique(array_column(self::dependentsOf($table), 'table'));

        return CustomTable::query()->with('fields')->whereIn('name', $names)->get()->all();
    }
}
