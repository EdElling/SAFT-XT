<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterCompiler;
use App\DynamicData\RowAccess\RowFilterContext;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\RowAccess\RowRule;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Einschränkung als Formel (B-020 Z2a, ARCHITECTURE Nr. 38): Analyzer (Teilmenge, Baum mit Feld-IDs) und
 * RowFilterCompiler (Query Builder) auf PostgreSQL, MySQL und MariaDB.
 */
class RowFilterCompilerTest extends DynamicDataTestCase
{
    private CustomTable $lehrpersonen;

    private CustomTable $kurse;

    private CustomTable $lektionen;

    private CustomTable $anmeldungen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lehrpersonen = $this->service()->createTable(['name' => 'lehrpersonen', 'label' => 'Lehrpersonen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
        ]);
        $this->service()->addField($this->lehrpersonen, ['name' => 'leitung', 'label' => 'Leitung', 'type' => 'relation', 'options' => ['table' => 'lehrpersonen', 'display_field' => 'name']]);
        $this->kurse = $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'lehrperson', 'label' => 'Lehrperson', 'type' => 'relation', 'options' => ['table' => 'lehrpersonen', 'display_field' => 'name']],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'archiviert']]]],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
            ['name' => 'beginn', 'label' => 'Beginn', 'type' => 'datetime'],
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'number', 'options' => ['pattern' => 'K-{0000}']],
            ['name' => 'notiz', 'label' => 'Notiz', 'type' => 'text'],
        ]);
        $this->lektionen = $this->service()->createTable(['name' => 'lektionen', 'label' => 'Lektionen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'thema', 'label' => 'Thema', 'type' => 'string'],
        ]);
        $this->anmeldungen = $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'teilnehmer', 'label' => 'Teilnehmer', 'type' => 'user'],
            ['name' => 'warteliste', 'label' => 'Warteliste', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
        ]);
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /** @param  array<string, mixed>  $values */
    private function record(CustomTable $table, array $values): int
    {
        $record = DynamicRecord::forTable($table);
        $record->forceFill($values)->save();

        return (int) $record->getKey();
    }

    /**
     * Schlüssel der Datensätze, die die Einschränkung zulässt.
     *
     * @return list<int>
     */
    private function visible(string $tableName, string $formula, ?int $userId = null, ?RowFilterContext $context = null): array
    {
        $table = $this->table($tableName);
        $tree = app(RowFilterAnalyzer::class)->compile($formula, $table);
        $filter = app(RowFilterCompiler::class)->prepare($table, $tree, $context ?? RowFilterContext::forUser($userId));
        $model = DynamicRecord::forTable($table);
        $query = $model->newQuery();
        $query->where(static fn ($q) => $filter($q, $model->getTable()));

        return $query->orderBy('id')->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
    }

    public function test_values_and_types(): void
    {
        $offen = $this->record($this->kurse, ['titel' => 'A', 'status' => 'offen', 'stufe' => 2, 'beginn' => '2026-03-01 10:00:00']);
        $archiviert = $this->record($this->kurse, ['titel' => 'B', 'status' => 'archiviert', 'stufe' => 5, 'beginn' => '2026-01-01 00:00:00']);
        $leer = $this->record($this->kurse, ['titel' => 'C']);

        $this->assertSame([$offen], $this->visible('kurse', "status = 'offen'"));
        $this->assertSame([$archiviert], $this->visible('kurse', "status <> 'offen'"));
        $this->assertSame([$leer], $this->visible('kurse', 'isblank(status)'));
        $this->assertSame([$archiviert], $this->visible('kurse', 'stufe >= 3'));
        $this->assertSame([$offen], $this->visible('kurse', '3 > stufe'), 'Wert links wird umgedreht');
        $this->assertSame([$offen], $this->visible('kurse', "beginn > '2026-01-01'"));
        $this->assertSame([$archiviert], $this->visible('kurse', "beginn = '2026-01-01'"));
        $this->assertSame([$offen], $this->visible('kurse', "beginn >= '2026-03-01 10:00:00'"));
        $this->assertSame([$offen, $leer], $this->visible('kurse', "status = 'offen' or isblank(stufe)"));
    }

    public function test_text_and_number_sequence_compare_without_case_directly_over_paths_and_in_exists(): void
    {
        $anna = $this->record($this->lehrpersonen, ['name' => 'Anna Muster']);
        $ben = $this->record($this->lehrpersonen, ['name' => 'Ben Beispiel']);
        $klavier = $this->record($this->kurse, ['titel' => 'Klavier Einzel 45', 'lehrperson' => $anna]);
        $gitarre = $this->record($this->kurse, ['titel' => 'Gitarre', 'lehrperson' => $ben]);
        $ohne = $this->record($this->kurse, ['stufe' => 1]);
        $this->record($this->lektionen, ['kurs' => $klavier, 'thema' => 'Tonleitern']);

        $this->assertSame([$klavier], $this->visible('kurse', "titel = 'KLAVIER einzel 45'"));
        $this->assertSame([$gitarre], $this->visible('kurse', "titel <> 'klavier einzel 45'"), 'Leer ist auch nicht „ungleich“.');
        $this->assertSame([$ohne], $this->visible('kurse', 'isblank(titel)'));
        // Nummern vergibt SAFT beim Speichern (K-0001, K-0002, …).
        $this->assertSame([$gitarre], $this->visible('kurse', "nummer = 'k-0002'"));
        $this->assertSame([$klavier], $this->visible('kurse', "lehrperson.name = 'anna muster'"));
        $this->assertSame([$klavier], $this->visible('kurse', "exists(lektionen, thema = 'TONLEITERN')"));
        $this->assertSame("lehrperson.name = 'anna muster'", RowFilterTree::print(app(RowFilterAnalyzer::class)->compile("lehrperson.name = 'anna muster'", $this->table('kurse'))), 'Der Wert bleibt, wie geschrieben.');
    }

    public function test_paths_over_several_levels_read_with_trash(): void
    {
        $anna = User::factory()->create();
        $ben = User::factory()->create();
        $lpAnna = $this->record($this->lehrpersonen, ['name' => 'Anna', 'benutzer' => $anna->id]);
        $lpBen = $this->record($this->lehrpersonen, ['name' => 'Ben', 'benutzer' => $ben->id]);
        $ohne = $this->record($this->lehrpersonen, ['name' => 'Ohne']);
        $kursAnna = $this->record($this->kurse, ['titel' => 'A', 'lehrperson' => $lpAnna]);
        $kursBen = $this->record($this->kurse, ['titel' => 'B', 'lehrperson' => $lpBen]);
        $kursOhne = $this->record($this->kurse, ['titel' => 'C', 'lehrperson' => $ohne]);
        $kursLeer = $this->record($this->kurse, ['titel' => 'D']);
        $lektionAnna = $this->record($this->lektionen, ['kurs' => $kursAnna, 'thema' => '1']);
        $this->record($this->lektionen, ['kurs' => $kursBen, 'thema' => '2']);

        $this->assertSame([$kursAnna], $this->visible('kurse', 'lehrperson.benutzer = user()', $anna->id));
        $this->assertSame([$lektionAnna], $this->visible('lektionen', 'kurs.lehrperson.benutzer = user()', $anna->id));
        $this->assertSame([$kursOhne, $kursLeer], $this->visible('kurse', 'isblank(lehrperson.benutzer)'), 'leer über einen Pfad: auch bei leerer Verknüpfung');

        // Liegt die Lehrperson im Papierkorb, besteht die Zuordnung weiter (Z2a-c).
        DynamicRecord::forTable($this->lehrpersonen)->newQuery()->whereKey($lpAnna)->update(['deleted_at' => now()]);
        $this->assertSame([$kursAnna], $this->visible('kurse', 'lehrperson.benutzer = user()', $anna->id));
    }

    public function test_user_and_system_columns(): void
    {
        $anna = User::factory()->create();
        $eigen = $this->record($this->kurse, ['titel' => 'A', 'created_by' => $anna->id, 'updated_by' => $anna->id]);
        $this->record($this->kurse, ['titel' => 'B', 'created_by' => $anna->id + 1]);

        $this->assertSame([$eigen], $this->visible('kurse', 'created_by = user()', $anna->id));
        $this->assertSame([], $this->visible('kurse', 'created_by = user()'), 'ohne Person ist user() leer (Z2a-g)');
        $this->assertSame([], $this->visible('kurse', 'created_by <> user()'), 'auch ungleich ist ohne Person nicht erfüllt');
        $this->assertCount(2, $this->visible('kurse', "created_at > '2000-01-01'"));
    }

    public function test_exists_reads_without_trash(): void
    {
        $anna = User::factory()->create();
        $kursA = $this->record($this->kurse, ['titel' => 'A']);
        $kursB = $this->record($this->kurse, ['titel' => 'B']);
        $this->record($this->anmeldungen, ['kurs' => $kursA, 'teilnehmer' => $anna->id]);
        $geloescht = $this->record($this->anmeldungen, ['kurs' => $kursB, 'teilnehmer' => $anna->id]);
        $this->record($this->anmeldungen, ['warteliste' => $kursB, 'teilnehmer' => $anna->id]);
        DynamicRecord::forTable($this->anmeldungen)->newQuery()->whereKey($geloescht)->update(['deleted_at' => now()]);

        $this->assertSame([$kursA], $this->visible('kurse', 'exists(anmeldungen, teilnehmer = user(), kurs)', $anna->id));
        $this->assertSame([$kursB], $this->visible('kurse', 'exists(anmeldungen, teilnehmer = user(), warteliste)', $anna->id));
    }

    public function test_master_follows_the_rule_of_the_master_table(): void
    {
        $kursA = $this->record($this->kurse, ['titel' => 'A', 'status' => 'offen']);
        $kursB = $this->record($this->kurse, ['titel' => 'B', 'status' => 'archiviert']);
        $lektionA = $this->record($this->lektionen, ['kurs' => $kursA]);
        $lektionB = $this->record($this->lektionen, ['kurs' => $kursB]);
        $this->record($this->lektionen, ['thema' => 'ohne Kurs']);

        $this->assertSame([$lektionA, $lektionB], $this->visible('lektionen', 'master(kurs)'), 'Master ohne Einschränkung: alle mit gesetztem Feld');

        $compiler = app(RowFilterCompiler::class);
        $offen = $compiler->prepare($this->table('kurse'), app(RowFilterAnalyzer::class)->compile("status = 'offen'", $this->table('kurse')), RowFilterContext::forUser(null));
        $chains = [];
        $context = new RowFilterContext(null, static function (CustomTable $table, array $chain) use ($offen, &$chains): RowRule {
            $chains[] = [$table->name, $chain];

            return RowRule::any([$offen]);
        });

        $this->assertSame([$lektionA], $this->visible('lektionen', 'master(kurs)', context: $context));
        $this->assertSame([['kurse', [(int) $this->lektionen->id]]], $chains);
        $this->assertSame([], $this->visible('lektionen', 'master(kurs)', context: new RowFilterContext(null, static fn (): RowRule => RowRule::none())));
    }

    public function test_master_chain_with_a_cycle_is_invalid_at_runtime(): void
    {
        $table = $this->table('lektionen');
        $tree = app(RowFilterAnalyzer::class)->compile('master(kurs)', $table);

        $this->expectException(FormulaException::class);
        app(RowFilterCompiler::class)->prepare($table, $tree, RowFilterContext::forUser(null), [(int) $this->kurse->id]);
    }

    public function test_tree_names_fields_by_id_and_survives_a_rename(): void
    {
        $table = $this->table('lektionen');
        $tree = app(RowFilterAnalyzer::class)->compile("kurs.lehrperson.benutzer = user() and kurs.status <> 'archiviert'", $table);

        $this->assertSame(['path_ids' => [$this->fieldId('lektionen', 'kurs'), $this->fieldId('kurse', 'lehrperson')], 'field_id' => $this->fieldId('lehrpersonen', 'benutzer')], $tree['left']['left']);
        $this->assertStringNotContainsString('benutzer', (string) json_encode($tree));

        $this->service()->updateField($this->kurse->fields()->where('name', 'lehrperson')->firstOrFail(), ['name' => 'lehrkraft']);

        $this->assertSame("kurs.lehrkraft.benutzer = user() and kurs.status <> 'archiviert'", RowFilterTree::print($tree));
        app(RowFilterCompiler::class)->prepare($this->table('lektionen'), $tree, RowFilterContext::forUser(1));
    }

    public function test_exists_and_master_print_back(): void
    {
        $formula = 'exists(anmeldungen, teilnehmer = user() and isblank(warteliste), kurs) or master(lehrperson) and isblank(stufe)';
        $tree = app(RowFilterAnalyzer::class)->compile($formula, $this->table('kurse'));

        $this->assertSame($formula, RowFilterTree::print($tree));
        $this->assertSame([(int) $this->anmeldungen->id], RowFilterTree::tableIds($tree));
    }

    public function test_an_unknown_field_makes_the_tree_invalid(): void
    {
        $this->expectException(FormulaException::class);
        app(RowFilterCompiler::class)->prepare($this->table('kurse'), ['op' => '=', 'left' => ['field_id' => 999999], 'right' => ['num' => '1']], RowFilterContext::forUser(null));
    }

    /** @return array<string, array{0: string, 1: string, 2: array<string, string>}> */
    public static function rejected(): array
    {
        return [
            'mehrzeiliger Text' => ["notiz = 'A'", 'field_type', ['field' => 'notiz']],
            'Text mit <' => ["titel < 'A'", 'operator', ['operator' => '<', 'field' => 'titel', 'allowed' => '= <>']],
            'Text ohne Anführungszeichen' => ['titel = 5', 'text', ['field' => 'titel']],
            'Text leer' => ["titel = ''", 'empty_text', ['field' => 'titel']],
            'Auswahl mit <' => ["status < 'offen'", 'operator', ['operator' => '<', 'field' => 'status', 'allowed' => '= <>']],
            'Auswahl anders geschrieben' => ["status = 'Offen'", 'choice', ['value' => 'Offen', 'field' => 'status', 'values' => 'offen, archiviert']],
            'Leertext' => ["status = ''", 'empty_text', ['field' => 'status']],
            'Ganzzahl mit Dezimalwert' => ['stufe > 2.5', 'integer', ['field' => 'stufe']],
            'Datum im falschen Format' => ["beginn > '1.3.2026'", 'datetime', ['field' => 'beginn']],
            'Verknüpfung mit fester ID' => ['lehrperson = 3', 'relation', ['field' => 'lehrperson']],
            'Person mit fester ID' => ['lehrperson.benutzer = 5', 'person', ['field' => 'lehrperson.benutzer']],
            'Feld gegen Feld' => ['stufe = stufe', 'integer', ['field' => 'stufe']],
            'Pfad über ein Feld ohne Verknüpfung' => ['titel.x = 1', 'not_relation', ['field' => 'titel', 'path' => 'titel.x']],
            'Rechnen im Vergleich' => ['stufe + 1 > 2', 'value_expected', []],
            'Rechnen als Bedingung' => ['stufe + 1', 'arithmetic', []],
            'Zahl als Bedingung' => ['stufe', 'condition_expected', []],
            'Summe' => ['sum(lektionen.kurs) > 1', 'value_expected', []],
            'Textfunktion' => ["contains(titel, 'a')", 'unknown_function', ['function' => 'contains']],
            'reserviert' => ["me('lehrpersonen')", 'reserved', ['function' => 'me']],
            'user() allein' => ['user()', 'user_position', []],
            'exists ohne Verknüpfung bei mehreren' => ['exists(anmeldungen, teilnehmer = user())', 'via_needed', ['table' => 'anmeldungen', 'parent' => 'kurse', 'relations' => 'kurs, warteliste']],
            'exists auf keine Kind-Tabelle' => ['exists(lehrpersonen, isblank(name))', 'unknown_child', ['table' => 'lehrpersonen', 'parent' => 'kurse']],
            'master ohne Verknüpfung' => ['master(stufe)', 'not_relation', ['field' => 'stufe', 'path' => 'master(stufe)']],
            'unbekanntes Feld' => ['gibts_nicht = 1', 'unknown_field', ['field' => 'gibts_nicht', 'table' => 'kurse']],
        ];
    }

    /** @param  array<string, string>  $parameters */
    #[DataProvider('rejected')]
    public function test_the_analyzer_rejects_what_is_not_allowed(string $formula, string $error, array $parameters): void
    {
        try {
            app(RowFilterAnalyzer::class)->compile($formula, $this->table('kurse'));
            $this->fail('nicht abgelehnt: '.$formula);
        } catch (FormulaException $e) {
            $this->assertStringContainsString(__('row_access.errors.'.$error, $parameters), $e->getMessage(), $formula);
        }
    }

    public function test_the_analyzer_reports_the_position(): void
    {
        $this->expectExceptionMessage(__('tables.formula.errors.at', ['position' => 24, 'message' => __('row_access.errors.choice', ['value' => 'Offen', 'field' => 'status', 'values' => 'offen, archiviert'])]));
        app(RowFilterAnalyzer::class)->compile("stufe = 1 and status = 'Offen'", $this->table('kurse'));
    }

    public function test_paths_are_limited_to_five_levels_and_master_cycles_are_rejected(): void
    {
        $this->expectExceptionMessage(__('row_access.errors.depth', ['max' => 5]));
        app(RowFilterAnalyzer::class)->compile('leitung.leitung.leitung.leitung.leitung.leitung.benutzer = user()', $this->table('lehrpersonen'));
    }

    public function test_master_self_reference_is_a_cycle(): void
    {
        $this->expectExceptionMessage(__('row_access.errors.cycle', ['tables' => 'lehrpersonen → lehrpersonen']));
        app(RowFilterAnalyzer::class)->compile('master(leitung)', $this->table('lehrpersonen'));
    }

    public function test_master_back_to_the_table_inside_exists_is_a_cycle(): void
    {
        $this->expectExceptionMessage(__('row_access.errors.cycle', ['tables' => 'kurse → kurse']));
        app(RowFilterAnalyzer::class)->compile('exists(anmeldungen, master(warteliste), kurs)', $this->table('kurse'));
    }

    public function test_master_cycle_over_two_tables_is_rejected(): void
    {
        // Lehrpersonen über eine Verknüpfung „kurs“ wie Kurse, Kurse wie Lehrpersonen: A ↔ B.
        $this->service()->addField($this->lehrpersonen, ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']]);
        $role = Role::query()->create(['name' => 'Lehrperson', 'guard_name' => 'web']);
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->lehrpersonen->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('master(kurs)', $this->table('lehrpersonen'))]);

        $this->expectExceptionMessage(__('row_access.errors.cycle', ['tables' => 'kurse → lehrpersonen → kurse']));
        app(RowFilterAnalyzer::class)->compile('master(lehrperson)', $this->table('kurse'));
    }
}
