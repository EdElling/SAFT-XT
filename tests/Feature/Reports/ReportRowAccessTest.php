<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Reports\Links\ReportLinks;
use App\Reports\ReportDefinition;
use App\Reports\ReportResult;
use App\Reports\ReportRunner;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Zeilenrechte in Auswertungen (B-020 Z2c, ARCHITECTURE Nr. 37, ROW_ACCESS.md §7): jede beteiligte Tabelle mit der
 * Einschränkung der Person – die Basis im WHERE (Anzahl, Summe, Gruppen), Joins in der ON-Bedingung (ein nicht
 * sichtbarer Master ergibt leere Spalten, die Zeile bleibt), Kreuztabellen; die Bezeichnung eines Verknüpfungsfelds
 * bleibt (Frage 1). Dazu die Abdeckung einer Verknüpfung für Auswertungen (ReportLinks). Läuft auf allen drei
 * Datenbanken.
 */
#[CoversReadSite('app/Reports/ReportQuery.php')]
#[CoversReadSite('app/Reports/Links/ReportLinks.php')]
class ReportRowAccessTest extends DynamicDataTestCase
{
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
        ]);
        $this->service()->createTable(['name' => 'positionen', 'label' => 'Positionen'], [
            ['name' => 'bestellung_id', 'label' => 'Bestellung', 'type' => 'relation', 'options' => ['table' => 'bestellungen', 'display_field' => 'nummer']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
        ]);

        $writer = app(RecordWriter::class);
        $kunden = $this->lookup('kunden');
        $kunde = [];

        foreach (['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west'] as $firma => $region) {
            $kunde[$firma] = $writer->create($kunden, ['firma' => $firma, 'region' => $region])->id;
        }

        $bestellung = [];

        foreach ([['B-1', 'Ost AG', 'offen', '100.00'], ['B-2', 'West AG', 'offen', '50.00'], ['B-3', 'Ost GmbH', 'bezahlt', '20.00'], ['B-4', null, 'bezahlt', '5.00']] as [$nummer, $firma, $status, $betrag]) {
            $bestellung[$nummer] = $writer->create($this->lookup('bestellungen'), ['nummer' => $nummer, 'kunde_id' => $firma === null ? null : $kunde[$firma], 'status' => $status, 'betrag' => $betrag])->id;
        }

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
     * Person mit Leserecht auf alle drei Tabellen und Einschränkungen (Formeltext je Tabelle).
     *
     * @param  array<string, string>  $restrictions
     */
    private function person(array $restrictions): User
    {
        $role = Role::query()->create(['name' => 'Vertrieb', 'guard_name' => 'web']);
        $role->givePermissionTo(array_map(static fn (string $table): string => DataPermissions::name($table, 'view'), ['kunden', 'bestellungen', 'positionen']));

        foreach ($restrictions as $table => $formula) {
            $custom = $this->lookup($table);
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $custom->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom)]);
        }

        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /** @param  array<string, mixed>  $definition */
    private function report(array $definition, ?User $user = null): ReportResult
    {
        return app(ReportRunner::class)->run(ReportDefinition::fromArray($definition), $user ?? auth()->user());
    }

    /**
     * @param  list<string>  $path
     * @return array<string, mixed>
     */
    private function ref(string $key, string $field, array $path = []): array
    {
        $id = fn (string $qualified): int => $this->fieldId(...explode('.', $qualified));

        return ['key' => $key, 'path' => array_map($id, $path), 'field' => $id($field)];
    }

    public function test_base_table_is_filtered_in_list_count_and_sum(): void
    {
        $list = ['base' => $this->lookup('kunden')->id, 'fields' => [$this->ref('f', 'kunden.firma')], 'sort' => [['key' => 'f', 'dir' => 'asc']]];
        $totals = [
            'base' => $this->lookup('bestellungen')->id,
            'fields' => [$this->ref('b', 'bestellungen.betrag')],
            'measures' => [['key' => 'n', 'field' => null, 'agg' => 'count'], ['key' => 's', 'field' => 'b', 'agg' => 'sum']],
        ];

        $this->assertSame(['Ost AG', 'Ost GmbH', 'West AG'], array_column($this->report($list)->rows, 'f'), 'Super-Admin sieht alle');

        $this->person(['kunden' => "region = 'ost'", 'bestellungen' => 'betrag > 30']);
        $this->assertSame(['Ost AG', 'Ost GmbH'], array_column($this->report($list)->rows, 'f'));
        $this->assertEquals([['n' => 2, 's' => 150.0]], $this->report($totals)->rows);
    }

    public function test_hidden_master_gives_empty_columns_and_the_row_stays(): void
    {
        $this->person(['kunden' => "region = 'ost'"]);

        $result = $this->report([
            'base' => $this->lookup('bestellungen')->id,
            'fields' => [$this->ref('n', 'bestellungen.nummer'), $this->ref('r', 'kunden.region', ['bestellungen.kunde_id']), $this->ref('k', 'bestellungen.kunde_id')],
            'sort' => [['key' => 'n', 'dir' => 'asc']],
        ]);
        $rows = $result->rows;

        $this->assertSame(['B-1', 'B-2', 'B-3', 'B-4'], array_column($rows, 'n'));
        $this->assertSame(['ost', null, 'ost', null], array_column($rows, 'r'));
        // Die Bezeichnung des Verknüpfungsfelds bleibt, auch für den nicht sichtbaren Kunden (ROW_ACCESS.md Frage 1).
        $this->assertSame(['Ost AG', 'West AG', 'Ost GmbH'], array_values($result->column('k')->display));
    }

    /** Ein Feld des Haupt-Datensatzes in einer Formel (B-166 E2, FORMULA_SPEC §15) folgt dem Zeilenrecht wie die Spalte. */
    public function test_formula_over_a_hidden_master_field_is_empty(): void
    {
        $this->person(['bestellungen' => "status = 'offen'"]);

        $result = $this->report([
            'base' => $this->lookup('positionen')->id,
            'fields' => [$this->ref('m', 'positionen.menge'), $this->ref('b', 'bestellungen.betrag', ['positionen.bestellung_id'])],
            'show' => ['m', 'wert'],
            'expressions' => [['key' => 'wert', 'expr' => ['op' => '*', 'left' => ['field' => 'm'], 'right' => ['field' => 'b']], 'label' => 'Wert', 'scale' => 2]],
            'sort' => [['key' => 'm', 'dir' => 'asc']],
        ]);

        $this->assertSame(['100.00', '100.00', null], array_map(static fn (mixed $v): ?string => $v === null ? null : number_format((float) $v, 2, '.', ''), array_column($result->rows, 'wert')));
    }

    public function test_groups_and_crosstab_count_only_visible_masters(): void
    {
        $this->person(['kunden' => "region = 'ost'"]);

        $grouped = $this->report([
            'base' => $this->lookup('bestellungen')->id,
            'fields' => [$this->ref('r', 'kunden.region', ['bestellungen.kunde_id']), $this->ref('b', 'bestellungen.betrag')],
            'groups' => ['r'],
            'measures' => [['key' => 's', 'field' => 'b', 'agg' => 'sum'], ['key' => 'n', 'field' => 'r', 'agg' => 'count']],
            'sort' => [['key' => 's', 'dir' => 'desc']],
        ])->rows;
        $this->assertEquals([['r' => 'ost', 's' => 120.0, 'n' => 2], ['r' => null, 's' => 55.0, 'n' => 0]], $grouped);

        $cross = $this->report([
            'base' => $this->lookup('bestellungen')->id,
            'fields' => [$this->ref('st', 'bestellungen.status'), $this->ref('r', 'kunden.region', ['bestellungen.kunde_id']), $this->ref('b', 'bestellungen.betrag')],
            'groups' => ['st'],
            'columns' => ['r'],
            'measures' => [['key' => 's', 'field' => 'b', 'agg' => 'sum']],
            'visual' => ['type' => 'crosstab'],
        ])->crossTab();
        $this->assertSame(['ost', null], $cross->columnValues);
        $offen = $cross->rows[array_search(['offen'], array_column($cross->rows, 'keys'), true)];
        $this->assertEquals(100.0, $cross->cell($offen, 'ost', 's'));
        $this->assertEquals(50.0, $cross->cell($offen, null, 's'));
    }

    public function test_restriction_with_path_in_the_on_condition_keeps_bindings_in_order(): void
    {
        // Pfad in der Einschränkung der verknüpften Tabelle: Unterabfrage mit gebundenem Wert in der ON-Bedingung,
        // danach ein Filter mit eigenem Wert.
        $this->person(['bestellungen' => "kunde_id.region = 'ost'"]);

        $rows = $this->report([
            'base' => $this->lookup('positionen')->id,
            'fields' => [$this->ref('m', 'positionen.menge'), $this->ref('n', 'bestellungen.nummer', ['positionen.bestellung_id'])],
            'filters' => [['field' => 'm', 'op' => 'gte', 'value' => 1]],
            'sort' => [['key' => 'm', 'dir' => 'asc']],
        ])->rows;

        $this->assertSame([['m' => 1, 'n' => 'B-1'], ['m' => 2, 'n' => null], ['m' => 3, 'n' => 'B-3']], $rows);
    }

    public function test_coverage_of_a_report_link_counts_what_the_person_sees(): void
    {
        $links = app(ReportLinks::class);
        $field = $this->lookup('bestellungen')->fields->firstWhere('name', 'kunde_id');
        $this->assertSame(['total' => 3, 'matched' => 3], $links->coverage($this->lookup('bestellungen'), $field, $this->lookup('kunden'), 'id'));

        $this->person(['kunden' => "region = 'ost'", 'bestellungen' => 'betrag > 30']);
        $this->assertSame(['total' => 2, 'matched' => 1], $links->coverage($this->lookup('bestellungen'), $field, $this->lookup('kunden'), 'id'));
    }
}
