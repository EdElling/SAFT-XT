<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\RowAccess\PersonRecords;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterCompiler;
use App\DynamicData\RowAccess\RowFilterContext;
use App\DynamicData\RowAccess\RowRule;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionQuery;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use App\Reports\Dialects\QueryDialectResolver;
use App\Reports\ReportExpression;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Konformität der Formelsprache (docs/concept/FORMULA_SPEC.md, Abschnitt 12): jeder Fall aus
 * tests/Fixtures/formula-conformance.json wird im Feldkontext (PHP, Evaluator) und – wo erlaubt – im
 * Auswertungskontext (SQL, ReportExpression auf der Datenbank des Testlaufs) gerechnet und exakt verglichen; der Kontext
 * „bulk“ (Sammeländerung) rechnet streng: Division durch 0 ist ein Fehler (Schlüssel „error“); der Kontext „row“
 * (Zeilenrecht, B-020 Z2a) übersetzt die Formel über den RowFilterCompiler in eine Abfrage: ausgewählt heisst 1.
 * Läuft in der CI auf PostgreSQL, MySQL und MariaDB. Fälle mit today() halten die Uhr auf ihren Schlüssel „today“ an
 * (Vorgabe 2026-03-15, now() ist 12:00:00 dieses Tages) und rechnen im Feldkontext wie die Sammeländerung, die today()
 * und now() als einziger Feldkontext erlaubt. Fälle mit „type“ (date, datetime; B-167) haben ein Datum als Ergebnis und
 * vergleichen es genau als Text. Felder „m.…“ (B-166) liegen im Haupt-Datensatz, auf den die Verknüpfung m zeigt; sie
 * rechnet der Feldkontext über den Recalculator, die Sammeländerung über BulkFormula und die Auswertung über einen Join (B-166 E2).
 */
class FormulaConformanceTest extends DynamicDataTestCase
{
    private const string FIXTURE = __DIR__.'/../../Fixtures/formula-conformance.json';

    private const array NUMERIC = ['a', 'b', 'c', 'i'];

    /** Datumsfelder (FORMULA_SPEC Abschnitt 14): Feld => date bzw. datetime. */
    private const array DATES = ['d' => 'date', 'e' => 'date', 'z' => 'datetime'];

    private const string TODAY = '2026-03-15';

    /** Felder des Haupt-Datensatzes (Verknüpfung m, FORMULA_SPEC Abschnitt 15). */
    private const array MASTER = ['m.a', 'm.d', 'm.s', 'm.t'];

    /** Felder des eigenen Datensatzes der Person für me() (B-020 Z4) und „m.me“: der Haupt-Datensatz ist es selbst. */
    private const array OWN = ['me.a', 'me.s', 'me.t', 'm.me'];

    /** Rolle für has_role() (B-020 Z4); Fälle nennen in „roles“ die Rollen der Person. */
    private const string ROLE = 'Konform';

    private CustomTable $table;

    private User $person;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service()->createTable(['name' => 'formel_konformitaet_haupt', 'label' => 'Formel-Konformität Haupt'], [
            ['name' => 'a', 'label' => 'A', 'type' => 'decimal', 'options' => ['precision' => 18, 'scale' => 6]],
            ['name' => 'd', 'label' => 'D', 'type' => 'date'],
            ['name' => 's', 'label' => 'S', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'erledigt']]]],
            ['name' => 't', 'label' => 'T', 'type' => 'string'],
            // Personen-Tabelle für me() (B-020 Z4).
            ['name' => 'u', 'label' => 'U', 'type' => 'user'],
        ]);
        $this->person = User::factory()->create();
        Role::query()->create(['name' => self::ROLE, 'guard_name' => 'web']);
        $this->table = $this->service()->createTable(['name' => 'formel_konformitaet', 'label' => 'Formel-Konformität'], [
            ['name' => 'a', 'label' => 'A', 'type' => 'decimal', 'options' => ['precision' => 18, 'scale' => 6]],
            ['name' => 'b', 'label' => 'B', 'type' => 'decimal', 'options' => ['precision' => 18, 'scale' => 6]],
            ['name' => 'c', 'label' => 'C', 'type' => 'decimal', 'options' => ['precision' => 18, 'scale' => 6]],
            ['name' => 'i', 'label' => 'I', 'type' => 'integer'],
            ['name' => 't', 'label' => 'T', 'type' => 'string'],
            ['name' => 's', 'label' => 'S', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'erledigt']]]],
            ['name' => 'd', 'label' => 'D', 'type' => 'date'],
            ['name' => 'e', 'label' => 'E', 'type' => 'date'],
            ['name' => 'z', 'label' => 'Z', 'type' => 'datetime'],
            ['name' => 'j', 'label' => 'J', 'type' => 'boolean'],
            ['name' => 'm', 'label' => 'M', 'type' => 'relation', 'options' => ['table' => 'formel_konformitaet_haupt', 'display_field' => 't']],
            // Auswahl (Abschnitt 16): ein berechnetes Feld gilt dort als gespeicherte Spalte.
            ['name' => 'k', 'label' => 'K', 'type' => 'computed', 'options' => ['result' => 'decimal', 'precision' => 18, 'scale' => 6, 'formula' => 'a * 2']],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private static function cases(): array
    {
        return json_decode((string) file_get_contents(self::FIXTURE), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @param  array<string, mixed>  $case */
    private function record(array $case): DynamicRecord
    {
        // today() des Falls, mittags in der Zeitzone der Anwendung.
        $this->travelTo(CarbonImmutable::parse(($case['today'] ?? self::TODAY).' 12:00:00', (string) config('app.timezone')));
        $values = $case['fields'];

        if (array_key_exists('j', $values)) {
            $values['j'] = (bool) (int) $values['j'];
        }

        // Felder „m.…“: Haupt-Datensatz anlegen und verknüpfen; ohne sie bleibt die Verknüpfung leer.
        $master = [];
        $own = [];

        foreach ($values as $key => $value) {
            if (str_starts_with($key, 'm.')) {
                $master[substr($key, 2)] = $value;
                unset($values[$key]);
            } elseif (str_starts_with($key, 'me.')) {
                $own[substr($key, 3)] = $value;
                unset($values[$key]);
            }
        }

        // Eigener Datensatz der Person (me(), B-020 Z4): je Fall höchstens einer, frühere gehören ihr nicht mehr.
        DynamicRecord::forTableName('formel_konformitaet_haupt')->newQuery()->withoutRowAccess()->whereNotNull('u')->update(['u' => null]);

        if ($own !== []) {
            DynamicRecord::forTableName('formel_konformitaet_haupt')->create([...$own, 'u' => $this->person->id]);
        }

        if (isset($master['me'])) {
            unset($master['me']);
            $master['u'] = $this->person->id;
        }

        if ($master !== []) {
            $values['m'] = DynamicRecord::forTableName('formel_konformitaet_haupt')->create($master)->getKey();
        }

        return DynamicRecord::forTable($this->table)->create($values);
    }

    /** @param  array<string, mixed>  $case */
    private function same(array $case, ?string $actual): bool
    {
        $expected = $case['expected'];

        if ($expected === null || $actual === null || isset($case['type'])) {
            return $expected === $actual;
        }

        return bccomp($expected, $actual, (int) $case['scale']) === 0;
    }

    /**
     * Ergebnis in PHP: eine Zahl gerundet auf die Skala des Falls, ein Datum so, wie es ins Feld ginge.
     *
     * @param  array<string, mixed>  $case
     */
    private static function outcome(array $case, ?string $value): ?string
    {
        return isset($case['type']) ? $value : Evaluator::round($value, (int) $case['scale']);
    }

    /**
     * Der Ergebnistyp, den die Prüfung bestimmt, passt zum Fall (number ohne „type“).
     *
     * @param  array<string, mixed>  $case
     * @return list<string>
     */
    private static function typeFailures(array $case, string $type, string $context): array
    {
        return $type === ($case['type'] ?? FormulaAnalyzer::NUMBER) ? [] : [sprintf('%s: %s bestimmt Typ %s statt %s', $case['formula'], $context, $type, $case['type'] ?? FormulaAnalyzer::NUMBER)];
    }

    public function test_field_context_matches_the_specification(): void
    {
        $fields = $this->table->fields->keyBy('name')->all();
        $analyzer = app(FormulaAnalyzer::class);
        $failures = [];

        foreach (self::cases() as $case) {
            if (! in_array('field', $case['contexts'], true)) {
                continue;
            }

            $record = $this->record($case);
            $compiled = $analyzer->compile($case['formula'], $fields, 'ergebnis', $this->table->name, allowToday: true);
            $actual = self::outcome($case, (new Evaluator)->evaluate($compiled['ast'], app(Recalculator::class)->reader($record, [['ast' => $compiled['ast']]])));
            $failures = [...$failures, ...self::typeFailures($case, $compiled['type'], 'PHP')];

            if (! $this->same($case, $actual)) {
                $failures[] = sprintf('%s mit %s: erwartet %s, PHP liefert %s (%s)', $case['formula'], json_encode($case['fields']), $case['expected'] ?? 'leer', $actual ?? 'leer', $case['note'] ?? '');
            }
        }

        $this->assertSame([], $failures, "Feldkontext weicht von FORMULA_SPEC.md ab:\n- ".implode("\n- ", $failures));
    }

    public function test_bulk_context_matches_the_specification(): void
    {
        $fields = $this->table->fields->keyBy('name')->all();
        $analyzer = app(FormulaAnalyzer::class);
        $failures = [];

        foreach (self::cases() as $case) {
            if (! in_array('bulk', $case['contexts'], true)) {
                continue;
            }

            $record = $this->record($case);
            $compiled = $analyzer->compile($case['formula'], $fields, '', $this->table->name, allowToday: true);

            try {
                // Über die Sammeländerung, damit Felder des Haupt-Datensatzes (m.…) gelesen werden wie dort.
                $actual = self::outcome($case, BulkFormula::evaluate($compiled['ast'], $record));
                $error = null;
            } catch (FormulaException $e) {
                $actual = null;
                $error = $e->errorCode === 'dynamic.formula.division_by_zero' ? 'division_by_zero' : $e->errorCode;
            }

            if ($error !== ($case['error'] ?? null) || ! $this->same($case, $actual)) {
                $failures[] = sprintf('%s mit %s: erwartet %s, PHP liefert %s (%s)', $case['formula'], json_encode($case['fields']), $case['error'] ?? $case['expected'] ?? 'leer', $error ?? $actual ?? 'leer', $case['note'] ?? '');
            }
        }

        $this->assertSame([], $failures, "Kontext Sammeländerung weicht von FORMULA_SPEC.md ab:\n- ".implode("\n- ", $failures));
    }

    public function test_report_context_matches_the_specification(): void
    {
        $connection = app(DynamicDataNamespace::class)->connection();
        $dialect = app(QueryDialectResolver::class)->for($connection);
        $grammar = $connection->getQueryGrammar();
        $qualified = app(DynamicDataNamespace::class)->qualify($this->table->name);
        $master = app(DynamicDataNamespace::class)->qualify('formel_konformitaet_haupt');
        $names = [...self::NUMERIC, ...array_keys(self::DATES)];
        // Felder des Haupt-Datensatzes sind in Auswertungen Felder mit Pfad über einen Join (FORMULA_SPEC §15).
        $keys = [...array_combine($names, $names), 'm.a' => 'm.a', 'm.d' => 'm.d'];
        $date = static fn (string $key): ?string => self::DATES[$key] ?? ($key === 'm.d' ? 'date' : null);
        $failures = [];

        foreach (self::cases() as $case) {
            if (! in_array('report', $case['contexts'], true)) {
                continue;
            }

            $record = $this->record($case);
            // Auswertungen schreiben Felder als [Name]; die Datenbank rundet auf die Skala der Spalte (ein Datum nicht).
            $text = preg_replace('/(?<![.\w])(m\.[ad]|'.implode('|', $names).')\b/', '[$1]', $case['formula']);
            $tree = ReportExpression::parse(isset($case['type']) ? $text : 'round('.$text.', '.(int) $case['scale'].')', $keys);
            $problems = ReportExpression::problems($tree, static fn (string $key): bool => in_array($key, [...self::NUMERIC, 'm.a'], true), static fn (string $key): string => $key, $date);
            $failures = [...$failures, ...self::typeFailures($case, ReportExpression::type($tree, $date), 'SQL')];

            if ($problems !== []) {
                $failures[] = sprintf('%s: in Auswertungen abgelehnt (%s)', $case['formula'], implode('; ', $problems));

                continue;
            }

            $sql = ReportExpression::sql($tree, static fn (string $key): string => $grammar->wrap(str_contains($key, '.') ? $key : 't.'.$key), $dialect, $date);
            $value = $connection->table($qualified.' as t')->leftJoin($master.' as m', 'm.id', '=', 't.m')->where('t.id', $record->getKey())->value(DB::raw($sql));
            // Ein Datum liest der Test wie ein Datumsfeld: 'JJJJ-MM-TT', mit Uhrzeit nur, wenn sie nicht 00:00:00 ist.
            $actual = $value === null ? null : (isset($case['type']) ? Evaluator::value((string) $value) : (string) $value);

            if (! $this->same($case, $actual)) {
                $failures[] = sprintf('%s mit %s: erwartet %s, %s liefert %s (%s)', $case['formula'], json_encode($case['fields']), $case['expected'] ?? 'leer', $connection->getDriverName(), $actual ?? 'leer', $case['note'] ?? '');
            }
        }

        $this->assertSame([], $failures, "Auswertungskontext weicht von FORMULA_SPEC.md ab:\n- ".implode("\n- ", $failures));
    }

    public function test_row_context_matches_the_specification(): void
    {
        $table = $this->table->fresh('fields');
        $model = DynamicRecord::forTable($table);
        $failures = [];

        foreach (self::cases() as $case) {
            if (! in_array('row', $case['contexts'], true)) {
                continue;
            }

            $record = $this->record($case);
            $tree = app(RowFilterAnalyzer::class)->compile($case['formula'], $table);
            // Person mit ihren Rollen (has_role) und ihrem eigenen Datensatz (me), B-020 Z4.
            $context = new RowFilterContext(
                (int) $this->person->id,
                static fn (): RowRule => RowRule::all(),
                roleIds: Role::query()->whereIn('name', (array) ($case['roles'] ?? []))->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all(),
                meValues: static fn (int $userId, CustomTable $own, CustomField $user, ?CustomField $field): array => app(PersonRecords::class)->values($userId, $own, $user, $field),
            );
            $filter = app(RowFilterCompiler::class)->prepare($table, $tree, $context);
            $query = $model->newQuery()->whereKey($record->getKey());
            $query->where(static fn ($q) => $filter($q, $model->getTable()));
            $actual = $query->exists() ? '1' : '0';

            if ($case['expected'] !== $actual) {
                $failures[] = sprintf('%s mit %s: erwartet %s, %s wählt %s (%s)', $case['formula'], json_encode($case['fields']), $case['expected'], $model->getConnection()->getDriverName(), $actual, $case['note'] ?? '');
            }
        }

        $this->assertSame([], $failures, "Kontext Zeilenrecht weicht von FORMULA_SPEC.md ab:\n- ".implode("\n- ", $failures));
    }

    /**
     * Kontext Auswahl (B-142 P1a.1, Abschnitt 16): Vorfilter in der Datenbank, dann Nachfilter in PHP – auf dem
     * Datensatz des Falls. Lässt sich die Formel ganz in PHP rechnen, muss der Evaluator allein dasselbe ergeben (PHP ist
     * die Referenz, Nr. 52); „class“ nennt die erwartete Klasse.
     */
    public function test_select_context_matches_the_specification(): void
    {
        $table = $this->table->fresh('fields');
        $fields = $table->fields->keyBy('name')->all();
        $failures = [];

        foreach (self::cases() as $case) {
            if (! in_array('select', $case['contexts'], true)) {
                continue;
            }

            $record = $this->record($case);
            $selection = app(SelectionAnalyzer::class)->analyze($table, $case['formula'], asPerson: false, moment: CarbonImmutable::now());
            $query = app(SelectionQuery::class);
            $candidate = $query->query($selection)->whereKey($record->getKey())->first();
            $actual = $candidate !== null && $query->matches($selection, $candidate) ? '1' : '0';
            $driver = DynamicRecord::forTable($table)->getConnection()->getDriverName();

            if ($case['expected'] !== $actual) {
                $failures[] = sprintf('%s mit %s: erwartet %s, %s wählt %s (%s)', $case['formula'], json_encode($case['fields']), $case['expected'], $driver, $actual, $case['note'] ?? '');
            }

            if (isset($case['class']) && $case['class'] !== $selection->class()->value) {
                $failures[] = sprintf('%s: Klasse %s statt %s', $case['formula'], $selection->class()->value, $case['class']);
            }

            // Referenz: ganz in PHP, wo die Formel ohne Bausteine des Vorfilters auskommt.
            if (preg_match('/\b(isblank|exists|user)\(|\b[a-z_]+\.[a-z_]+\.[a-z_]+/', $case['formula']) === 1) {
                continue;
            }

            $ast = app(FormulaAnalyzer::class)->compile($case['formula'], $fields, '', $table->name, allowToday: true)['ast'];
            $php = (new Evaluator)->evaluateCondition($ast, app(Recalculator::class)->reader($record->fresh() ?? $record, [['ast' => $ast]])) ? '1' : '0';

            if ($php !== $actual) {
                $failures[] = sprintf('%s mit %s: PHP allein %s, Vor- und Nachfilter %s (%s)', $case['formula'], json_encode($case['fields']), $php, $actual, $case['note'] ?? '');
            }
        }

        $this->assertSame([], $failures, "Kontext Auswahl weicht von FORMULA_SPEC.md ab:\n- ".implode("\n- ", $failures));
    }

    public function test_every_case_names_only_known_contexts_and_fields(): void
    {
        foreach (self::cases() as $case) {
            $this->assertSame([], array_diff($case['contexts'], ['field', 'report', 'bulk', 'row', 'select']), $case['formula']);

            if (in_array('row', $case['contexts'], true) || in_array('select', $case['contexts'], true)) {
                $this->assertContains($case['expected'], ['0', '1'], 'In den Kontexten Zeilenrecht und Auswahl ist ein Datensatz ausgewählt (1) oder nicht (0): '.$case['formula']);
            }

            $this->assertContains($case['class'] ?? 'mixed', ['translatable', 'mixed', 'php'], 'class ist translatable, mixed oder php: '.$case['formula']);
            $this->assertTrue(! isset($case['class']) || in_array('select', $case['contexts'], true), 'class gibt es nur im Kontext Auswahl: '.$case['formula']);

            $this->assertSame([], array_diff(array_keys($case['fields']), ['a', 'b', 'c', 'i', 't', 's', 'd', 'e', 'z', 'j', ...self::MASTER, ...self::OWN]), $case['formula']);
            $this->assertTrue(array_intersect(array_keys($case['fields']), self::OWN) === [] && ! isset($case['roles']) || $case['contexts'] === ['row'], 'Eigener Datensatz und Rollen gibt es nur im Zeilenrecht: '.$case['formula']);
            $this->assertTrue(! str_contains($case['formula'], 'm.') || ! in_array('row', $case['contexts'], true), 'Im Zeilenrecht sind Felder des Haupt-Datensatzes Pfade (Abschnitt 13), keine Fälle hier: '.$case['formula']);
            $this->assertTrue(! isset($case['today']) || FormulaAnalyzer::isDate($case['today']), 'today ist ein Datum JJJJ-MM-TT: '.$case['formula']);
            $this->assertTrue(! isset($case['error']) || $case['contexts'] === ['bulk'], 'Fehler gibt es nur im Kontext Sammeländerung: '.$case['formula']);
            $this->assertContains($case['type'] ?? 'date', ['date', 'datetime'], 'type ist date oder datetime: '.$case['formula']);
            $this->assertTrue(! isset($case['type']) || ! in_array('row', $case['contexts'], true), 'Im Zeilenrecht gibt es kein Ergebnis Datum: '.$case['formula']);

            if (in_array('report', $case['contexts'], true)) {
                $this->assertSame([], array_diff(array_keys($case['fields']), [...self::NUMERIC, ...array_keys(self::DATES), ...self::MASTER]), 'Auswertungen kennen nur Zahl- und Datumsfelder: '.$case['formula']);
            }
        }
    }
}
