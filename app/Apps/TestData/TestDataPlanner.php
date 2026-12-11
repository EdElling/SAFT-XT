<?php

declare(strict_types=1);

namespace App\Apps\TestData;

use App\DynamicData\DataAccess;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Validation\RecordChecker;
use App\Models\App;
use App\Models\AppTestDataRecord;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;

/**
 * Was SAFT im Schritt „Testdaten“ selbst rechnet (B-241, ARCHITECTURE Nr. 75): die Reihenfolge der Tabellen
 * (Verknüpfungsziele zuerst), welche Felder die KI füllt, welche SAFT setzt (Verknüpfungen, Personen, Nummernkreise),
 * warum eine Tabelle nicht geht, und die Prüfung einer Auswahl.
 */
final readonly class TestDataPlanner
{
    /** Vorgabe je Tabelle. */
    public const int DEFAULT_COUNT = 10;

    /** Höchstens so viele Testdatensätze je Tabelle (über alle Läufe). */
    public const int MAX_TABLE = 50;

    /** Höchstens so viele je Lauf. */
    public const int MAX_RUN = 300;

    /** Zeilen je Anfrage an die KI. */
    public const int CHUNK = 25;

    /** Gründe, warum eine Tabelle nicht wählbar ist. */
    public const string NO_RIGHT = 'no_right';

    public const string HAS_RECORDS = 'has_records';

    public const string NO_TARGET = 'no_target';

    public const string CYCLE = 'cycle';

    /** Höchstens so viele vorhandene Schlüssel eines Ziels. */
    private const int EXISTING_TARGETS = 200;

    public function __construct(private RecordChecker $checker) {}

    /**
     * Tabellen der App in der Reihenfolge der Erzeugung.
     *
     * @return list<array{table: CustomTable, test: int, reason: string|null, fields: list<CustomField>, relations: list<array{field: CustomField, target: string, in_app: bool}>, users: list<CustomField>}>
     */
    public function tables(App $app, User $user): array
    {
        $tables = CustomTable::query()->designer()->where('app_id', $app->id)->where('is_active', true)->with('fields')->orderBy('name')->get()->keyBy('name');
        $names = $tables->keys()->all();
        $entries = [];

        foreach ($tables as $name => $table) {
            $relations = [];
            $users = [];

            foreach ($this->checker->fields($table) as $field) {
                if ($field->type === FieldType::Relation) {
                    $target = (string) ($field->optionsArray()['table'] ?? '');
                    $relations[] = ['field' => $field, 'target' => $target, 'in_app' => in_array($target, $names, true)];
                } elseif ($field->type === FieldType::User) {
                    $users[] = $field;
                }
            }

            $entries[$name] = ['table' => $table, 'test' => self::testCount($table), 'reason' => null, 'fields' => $this->aiFields($table), 'relations' => $relations, 'users' => $users];
        }

        [$order, $cycle] = self::order($entries);
        $result = [];

        foreach ($order as $name) {
            $entry = $entries[$name];
            $entry['reason'] = in_array($name, $cycle, true) ? self::CYCLE : $this->reason($entry, $user);
            $result[] = $entry;
        }

        return $result;
    }

    /**
     * Felder, die die KI füllt: wie beim Import, ohne Verknüpfungen, Personen, Nummernkreise und übernommene Werte.
     *
     * @return list<CustomField>
     */
    public function aiFields(CustomTable $table): array
    {
        return array_values(array_filter($this->checker->fields($table), fn (CustomField $field): bool => ! in_array($field->type, [FieldType::Relation, FieldType::User, FieldType::Number], true)
            && ! $this->checker->hasDefault($table, $field)));
    }

    /**
     * Auswahl prüfen: Tabellenname => Anzahl.
     *
     * @param  array<string, int>  $selection
     * @return list<string> Probleme für die Anzeige
     */
    public function validate(App $app, User $user, array $selection): array
    {
        $selection = array_filter($selection, static fn (int $count): bool => $count > 0);

        if ($selection === []) {
            return [__('app_design.testdata.errors.empty')];
        }

        $problems = [];
        $entries = collect($this->tables($app, $user))->keyBy(static fn (array $e): string => $e['table']->name);

        if (array_sum($selection) > self::MAX_RUN) {
            $problems[] = __('app_design.testdata.errors.run_max', ['max' => self::MAX_RUN]);
        }

        foreach ($selection as $name => $count) {
            $entry = $entries->get($name);

            if ($entry === null) {
                $problems[] = __('app_design.testdata.errors.unknown', ['table' => $name]);

                continue;
            }

            $label = (string) $entry['table']->label;

            if ($entry['reason'] !== null) {
                $problems[] = $label.': '.__('app_design.testdata.reasons.'.$entry['reason']);

                continue;
            }

            if ($entry['test'] + $count > self::MAX_TABLE) {
                $problems[] = __('app_design.testdata.errors.table_max', ['table' => $label, 'max' => self::MAX_TABLE, 'left' => max(0, self::MAX_TABLE - $entry['test'])]);
            }

            foreach ($entry['relations'] as $relation) {
                $target = $entries->get($relation['target']);

                // Ein Ziel in der App ohne Testdaten und ohne vorhandene Datensätze muss mitgewählt werden.
                if ($relation['in_app'] && $relation['field']->is_required && $target !== null && ! isset($selection[$relation['target']]) && $this->targets($relation) === []) {
                    $problems[] = __('app_design.testdata.errors.target', ['table' => $label, 'target' => (string) $target['table']->label]);
                }
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * Schlüssel, auf die eine Verknüpfung zeigen darf: in der App zuerst Testdaten des Ziels; ohne sie (und ausserhalb
     * der App) vorhandene Datensätze, die die Person sieht, etwa die Stammdaten einer Nachschlagetabelle. Die KI sieht
     * keinen davon; „Testdaten entfernen“ löscht nur gekennzeichnete Datensätze.
     *
     * @param  array{field: CustomField, target: string, in_app: bool}  $relation
     * @return list<int|string>
     */
    public function targets(array $relation): array
    {
        $target = CustomTable::query()->where('name', $relation['target'])->first();

        if ($target === null) {
            return [];
        }

        $test = $relation['in_app'] ? AppTestDataRecord::query()->where('custom_table_id', $target->id)->orderBy('record_id')->pluck('record_id')->all() : [];

        return $test !== [] ? $test : DynamicRecord::forTable($target)->newQuery()->orderBy('id')->limit(self::EXISTING_TARGETS)->pluck('id')->all();
    }

    public static function testCount(CustomTable $table): int
    {
        return AppTestDataRecord::query()->where('custom_table_id', $table->id)->count();
    }

    /**
     * @param  array{table: CustomTable, test: int, relations: list<array{field: CustomField, target: string, in_app: bool}>}  $entry
     */
    private function reason(array $entry, User $user): ?string
    {
        $table = $entry['table'];

        if (! DataAccess::allows($user, $table, 'create')) {
            return self::NO_RIGHT;
        }

        // Keine Vermischung mit echten Daten: ausser Testdaten nichts, auch nicht im Papierkorb.
        if (DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->withTrashed()->count() > $entry['test']) {
            return self::HAS_RECORDS;
        }

        foreach ($entry['relations'] as $relation) {
            // Pflicht auf die eigene Tabelle: der erste Datensatz hätte kein Ziel.
            if ($relation['field']->is_required && $relation['target'] === $table->name) {
                return self::CYCLE;
            }

            if (! $relation['in_app'] && $relation['field']->is_required && $this->targets($relation) === []) {
                return self::NO_TARGET;
            }
        }

        return null;
    }

    /**
     * Reihenfolge: Ziele von Verknüpfungen zuerst. Bleibt ein Kreis, zählen zuerst nur noch Pflicht-Verknüpfungen;
     * Tabellen in einem Kreis aus Pflicht-Verknüpfungen kommen ans Ende und sind nicht wählbar.
     *
     * @param  array<string, array{relations: list<array{field: CustomField, target: string, in_app: bool}>}>  $entries
     * @return array{0: list<string>, 1: list<string>} Reihenfolge, Tabellen im Kreis
     */
    private static function order(array $entries): array
    {
        $deps = [];

        foreach ($entries as $name => $entry) {
            foreach ($entry['relations'] as $relation) {
                if ($relation['in_app'] && $relation['target'] !== $name) {
                    $deps[$name][$relation['target']] = ($deps[$name][$relation['target']] ?? false) || (bool) $relation['field']->is_required;
                }
            }
        }

        $order = [];
        $left = array_keys($entries);
        $requiredOnly = false;

        while ($left !== []) {
            $ready = array_values(array_filter($left, static function (string $name) use ($deps, $order, $requiredOnly): bool {
                foreach ($deps[$name] ?? [] as $target => $required) {
                    if (! in_array($target, $order, true) && ($required || ! $requiredOnly)) {
                        return false;
                    }
                }

                return true;
            }));

            if ($ready === []) {
                if ($requiredOnly) {
                    return [[...$order, ...$left], $left];
                }

                $requiredOnly = true;

                continue;
            }

            $order = [...$order, ...$ready];
            $left = array_values(array_diff($left, $ready));
            $requiredOnly = false;
        }

        return [$order, []];
    }
}
