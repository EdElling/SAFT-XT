<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionClass;
use App\DynamicData\Selection\SelectionQuery;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CoversReadSite;

/**
 * Auswahl (B-142 P1a.1, ARCHITECTURE Nr. 52, FORMULA_SPEC Abschnitt 16): Klassen und Gründe des Prüfers, ungültige
 * Auswahlen, Zählen mit Nachfilter und die Zeilenrechte der handelnden Person in der Grundtabelle, in Pfaden, in
 * exists() und in Feldern des Haupt-Datensatzes im Nachfilter; notexists() und isblank() auf Dateifeldern (B-226). Läuft
 * auf allen drei Datenbanken.
 */
#[CoversReadSite('app/DynamicData/Selection/SelectionQuery.php')]
class SelectionTest extends DynamicDataTestCase
{
    /** @var array<string, int|string> Nummer => Schlüssel */
    private array $bestellung = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());

        $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string'],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
        ]);
        $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'bezahlt']]]],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
            ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'file', 'options' => ['kinds' => ['pdf'], 'max_files' => 1]],
        ]);
        $this->service()->createTable(['name' => 'positionen', 'label' => 'Positionen'], [
            ['name' => 'bestellung_id', 'label' => 'Bestellung', 'type' => 'relation', 'options' => ['table' => 'bestellungen', 'display_field' => 'nummer']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
        ]);

        $writer = app(RecordWriter::class);
        $kunde = [];

        foreach (['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west'] as $firma => $region) {
            $kunde[$firma] = $writer->create($this->lookup('kunden'), ['firma' => $firma, 'region' => $region])->id;
        }

        $bestellung = [];

        foreach ([['B-1', 'Ost AG', 'offen', '100.00'], ['B-2', 'West AG', 'offen', '50.00'], ['B-3', 'Ost GmbH', 'bezahlt', '20.00'], ['B-4', null, 'bezahlt', '5.00']] as [$nummer, $firma, $status, $betrag]) {
            $bestellung[$nummer] = $writer->create($this->lookup('bestellungen'), ['nummer' => $nummer, 'kunde_id' => $firma === null ? null : $kunde[$firma], 'status' => $status, 'betrag' => $betrag])->id;
        }

        $this->bestellung = $bestellung;

        foreach ([['B-1', 1], ['B-2', 2], ['B-3', 3]] as [$nummer, $menge]) {
            $writer->create($this->lookup('positionen'), ['bestellung_id' => $bestellung[$nummer], 'menge' => $menge]);
        }
    }

    private function lookup(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /**
     * Person mit Leserecht auf die genannten Tabellen und Einschränkungen *sehen* (Formeltext je Tabelle).
     *
     * @param  array<string, string>  $restrictions
     * @param  list<string>  $tables
     */
    private function person(array $restrictions, array $tables = ['kunden', 'bestellungen', 'positionen']): User
    {
        $role = Role::query()->create(['name' => 'Vertrieb', 'guard_name' => 'web']);
        $role->givePermissionTo(array_map(static fn (string $table): string => DataPermissions::name($table, 'view'), $tables));

        foreach ($restrictions as $table => $formula) {
            $custom = $this->lookup($table);
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $custom->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom)]);
        }

        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /** Anzahl der Treffer im Namen der angemeldeten Person; null, wenn nur „höchstens“ bekannt ist. */
    private function hits(string $formula, string $table = 'bestellungen'): ?int
    {
        return app(SelectionQuery::class)->count(app(SelectionAnalyzer::class)->analyze($this->lookup($table), $formula))->exact;
    }

    private function error(string $formula): string
    {
        try {
            app(SelectionAnalyzer::class)->analyze($this->lookup('bestellungen'), $formula);
        } catch (FormulaException $e) {
            return $e->getMessage();
        }

        $this->fail('Keine Fehlermeldung für '.$formula);
    }

    public function test_the_analyzer_splits_at_and_and_names_the_class_and_reason(): void
    {
        $analyzer = app(SelectionAnalyzer::class);
        $table = $this->lookup('bestellungen');

        $this->assertSame(SelectionClass::Translatable, $analyzer->analyze($table, "status = 'offen' and kunde_id.region = 'ost'")->class());

        $mixed = $analyzer->analyze($table, "status = 'offen' and betrag * 2 > 150");
        $this->assertSame(SelectionClass::Mixed, $mixed->class());
        $this->assertSame('betrag * 2 > 150', $mixed->notes[0]['term']);
        $this->assertStringContainsString(__('data.selection.hints.arithmetic'), $mixed->notes[0]['reason']);
        // Feld rechts, Rechnung links: Der Grund bleibt das Rechnen, nicht der Typ des Feldes rechts.
        $this->assertStringContainsString(__('data.selection.hints.arithmetic'), $analyzer->analyze($table, 'betrag * 2 > betrag')->notes[0]['reason']);
        $this->assertSame(1, $this->hits("status = 'offen' and betrag * 2 > 150"));

        $php = $analyzer->analyze($table, 'days_between(datum, today()) > 30');
        $this->assertSame(SelectionClass::PhpOnly, $php->class());
        $this->assertStringContainsString('add_days(today(), -30)', $php->notes[0]['reason']);
    }

    public function test_invalid_selections_are_rejected_with_a_message(): void
    {
        $this->assertSame(__('data.selection.errors.empty'), $this->error('  '));
        $this->assertStringContainsString('Unbekanntes Feld „preis“', $this->error('preis > 1'));
        $this->assertStringContainsString('master', $this->error('master(kunde_id)'));
        // isblank, exists, user und lange Pfade nur im Vorfilter, nicht in einem Glied, das PHP rechnet.
        $this->assertStringContainsString('isblank(), exists(), notexists(), user()', $this->error('isblank(nummer) or betrag * 2 > 1'));
        // Zusammenfassungen über Kind-Datensätze sind für Personen gesperrt (B-210).
        $this->assertStringContainsString('berechnetes Feld', $this->error('count(positionen) > 1'));
    }

    public function test_a_relation_equals_a_fixed_key_in_the_database_also_inside_exists(): void
    {
        $analyzer = app(SelectionAnalyzer::class);
        $ost = (int) DynamicRecord::forTable($this->lookup('kunden'))->newQuery()->where('firma', 'Ost AG')->value('id');

        // Nr. 63: = und <> gegen einen festen Schlüssel, in der Datenbank gefiltert; in exists() ebenso.
        $this->assertSame(SelectionClass::Translatable, $analyzer->analyze($this->lookup('bestellungen'), 'kunde_id = '.$ost)->class());
        $this->assertSame(1, $this->hits('kunde_id = '.$ost));
        $this->assertSame(2, $this->hits('kunde_id <> '.$ost), 'Leer zählt nicht als ungleich (Leer-Regel).');
        $this->assertSame(1, $this->hits('exists(bestellungen, kunde_id = '.$ost.')', 'kunden'));
        $this->assertSame(1, $this->hits("exists(positionen, bestellung_id.kunde_id = {$ost})", 'bestellungen'));

        // Kein Vergleich der Grösse, kein Text als Ersatz für leer; in Zeilenrechten bleibt es beim Pfad.
        $this->assertStringContainsString('ist eine Verknüpfung', $this->error('exists(positionen, bestellung_id > 1)'));
        $this->expectException(FormulaException::class);
        app(RowFilterAnalyzer::class)->compile('kunde_id = '.$ost, $this->lookup('bestellungen'));
    }

    public function test_the_base_table_is_filtered_by_the_row_access_of_the_person(): void
    {
        $this->assertSame(3, $this->hits('betrag > 10'));

        $this->person(['bestellungen' => "status = 'offen'"]);
        $this->assertSame(2, $this->hits('betrag > 10'));
    }

    public function test_paths_and_exists_only_see_records_the_person_may_see(): void
    {
        $this->assertSame(1, $this->hits("kunde_id.region = 'west'"));
        $this->assertSame(3, $this->hits('exists(positionen, menge >= 1)'));

        $this->person(['kunden' => "region = 'ost'", 'positionen' => 'menge > 1']);

        // West AG ist nicht sichtbar: Die Zählung verrät nicht, dass es eine Bestellung dafür gibt.
        $this->assertSame(0, $this->hits("kunde_id.region = 'west'"));
        // Die Position von B-1 (Menge 1) ist nicht sichtbar.
        $this->assertSame(2, $this->hits('exists(positionen, menge >= 1)'));
    }

    public function test_master_fields_in_the_post_filter_read_with_the_row_access_of_the_person(): void
    {
        $formula = "kunde_id.firma = 'West AG' or betrag * 2 > 1000";
        $this->assertSame(SelectionClass::PhpOnly, app(SelectionAnalyzer::class)->analyze($this->lookup('bestellungen'), $formula)->class());
        $this->assertSame(1, $this->hits($formula));

        $this->person(['kunden' => "region = 'ost'"]);
        $this->assertSame(0, $this->hits($formula));
    }

    public function test_tables_the_person_may_not_see_make_the_selection_invalid(): void
    {
        $this->person([], ['kunden', 'bestellungen']);

        $this->assertSame(__('data.selection.errors.hidden_table', ['table' => 'Positionen']), $this->error('exists(positionen, menge > 0)'));
    }

    public function test_with_a_post_filter_the_count_is_exact_only_up_to_the_bulk_limit(): void
    {
        $formula = 'betrag > 0 and betrag * 2 > 30';
        $selection = app(SelectionAnalyzer::class)->analyze($this->lookup('bestellungen'), $formula);

        $this->assertSame(3, app(SelectionQuery::class)->count($selection)->exact);

        config(['dynamic_data.bulk_max' => 2]);
        $count = app(SelectionQuery::class)->count($selection);

        $this->assertFalse($count->isExact());
        $this->assertSame(4, $count->atMost);

        // 0 = ohne Grenze: immer genau.
        config(['dynamic_data.bulk_max' => 0]);
        $this->assertSame(3, app(SelectionQuery::class)->count($selection)->exact);
    }

    public function test_notexists_selects_records_without_a_matching_child_record(): void
    {
        $selection = app(SelectionAnalyzer::class)->analyze($this->lookup('bestellungen'), 'notexists(positionen, menge >= 1)');

        $this->assertSame(SelectionClass::Translatable, $selection->class(), 'ganz übersetzbar: Sprunglink möglich');
        $this->assertSame('notexists(positionen, menge >= 1)', RowFilterTree::print($selection->pre[0]));
        $this->assertSame(1, $this->hits('notexists(positionen, menge >= 1)'), 'nur B-4 hat keine Position');
        $this->assertSame(2, $this->hits('notexists(positionen, menge > 1)'));
        $this->assertSame(1, $this->hits("notexists(positionen, menge > 1) and status = 'offen'"));
        $this->assertSame(1, $this->hits('notexists(positionen, menge >= 1, bestellung_id)'));

        // Ein gelöschter Kind-Datensatz zählt nicht mehr (wie bei exists()).
        $writer = app(RecordWriter::class);
        $position = DynamicRecord::forTable($this->lookup('positionen'))->newQuery()->where('bestellung_id', $this->bestellung['B-2'])->sole();
        $writer->delete($position);
        $this->assertSame(2, $this->hits('notexists(positionen, menge >= 1)'));
    }

    public function test_notexists_counts_only_child_records_the_person_may_see(): void
    {
        $this->person(['positionen' => 'menge > 1']);

        // Die Position von B-1 (Menge 1) ist nicht sichtbar: B-1 gilt als ohne Position.
        $this->assertSame(2, $this->hits('notexists(positionen, menge >= 1)'));
    }

    public function test_isblank_on_a_file_field_means_no_file_attached(): void
    {
        Storage::fake('local');
        $table = $this->lookup('bestellungen');
        $field = $table->fields()->where('name', 'beleg')->firstOrFail();
        $file = app(RecordFiles::class)->store($table, $field, UploadedFile::fake()->create('rechnung.pdf', 1, 'application/pdf'));
        $record = DynamicRecord::forTable($table)->newQuery()->findOrFail($this->bestellung['B-1']);
        app(RecordWriter::class)->update($record, ['beleg' => [$file->toReference()]]);

        $this->assertSame(SelectionClass::Translatable, app(SelectionAnalyzer::class)->analyze($table, 'isblank(beleg)')->class());
        $this->assertSame(3, $this->hits('isblank(beleg)'));
        $this->assertSame(2, $this->hits('isblank(beleg) and betrag > 10'));

        app(RecordWriter::class)->update($record->fresh(), ['beleg' => null]);
        $this->assertSame(4, $this->hits('isblank(beleg)'), 'nach Entfernen der Datei wieder leer');
    }

    public function test_file_fields_and_notexists_have_their_limits(): void
    {
        // Ein Dateifeld nur mit isblank().
        $this->assertStringContainsString('isblank(beleg)', $this->error('beleg = 1'));
        // Anzahlen über Kind-Datensätze: Die Meldung nennt die Alternative.
        $this->assertStringContainsString('notexists(', $this->error('count(positionen) = 0'));
        $this->assertStringContainsString('notexists(), user()', $this->error('notexists(positionen, menge > 0) or betrag * 2 > 1'));

        // Im Zeilenrecht gibt es beides nicht.
        $rows = app(RowFilterAnalyzer::class);
        $table = $this->lookup('bestellungen');

        foreach (['notexists(positionen, menge > 0)', 'isblank(beleg)'] as $formula) {
            try {
                $rows->compile($formula, $table);
                $this->fail('Im Zeilenrecht angenommen: '.$formula);
            } catch (FormulaException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
