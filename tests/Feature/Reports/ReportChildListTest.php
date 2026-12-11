<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\DynamicRecord;
use App\DynamicData\Export\ExportFormat;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Reports\Export\ReportExporter;
use App\Reports\InvalidReportException;
use App\Reports\ReportDefinition;
use App\Reports\ReportResult;
use App\Reports\ReportRunner;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Werte der Kind-Datensätze als Liste in einer Spalte (B-239, ARCHITECTURE Nr. 74): je Spalte eine Unterabfrage, ohne
 * Vervielfachung der Zeilen, ohne gelöschte und nicht sichtbare Kinder, leere Werte weggelassen, ohne Wiederholung,
 * aufsteigend, gekappt; nur in Listen und nicht in Filtern. Läuft auf allen drei Datenbanken.
 */
#[CoversReadSite('app/Reports/ReportQuery.php')]
class ReportChildListTest extends DynamicDataTestCase
{
    /** @var array<string, int> */
    private array $orders = [];

    /** @var array<string, DynamicRecord> */
    private array $records = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());

        $this->service()->createTable(['name' => 'artikel', 'label' => 'Artikel'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'positionen', 'label' => 'Positionen'], [
            ['name' => 'bestellung_id', 'label' => 'Bestellung', 'type' => 'relation', 'options' => ['table' => 'bestellungen', 'display_field' => 'nummer']],
            ['name' => 'artikel_id', 'label' => 'Artikel', 'type' => 'relation', 'options' => ['table' => 'artikel', 'display_field' => 'name']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
            ['name' => 'preis', 'label' => 'Preis', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'geliefert', 'label' => 'Geliefert', 'type' => 'date'],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'notizen', 'label' => 'Notizen'], [
            ['name' => 'bestellung_id', 'label' => 'Bestellung', 'type' => 'relation', 'options' => ['table' => 'bestellungen', 'display_field' => 'nummer']],
            ['name' => 'text', 'label' => 'Text', 'type' => 'string'],
        ]);

        $writer = app(RecordWriter::class);
        $artikel = [];

        foreach (['Schraube', 'Mutter', 'Dübel'] as $name) {
            $this->records[$name] = $writer->create($this->lookup('artikel'), ['name' => $name]);
            $artikel[$name] = $this->records[$name]->id;
        }

        foreach (['B-1', 'B-2', 'B-3'] as $nummer) {
            $this->orders[$nummer] = $writer->create($this->lookup('bestellungen'), ['nummer' => $nummer])->id;
        }

        foreach ([
            ['B-1', 'Schraube', 10, '1234.50', '2026-03-02', 'eilig'],
            ['B-1', 'Mutter', 9, '2.00', '2026-03-01', null],
            ['B-1', 'Schraube', 10, '1234.50', null, ''],
            ['B-2', 'Dübel', 1, '0.10', null, 'Lager'],
        ] as [$order, $name, $menge, $preis, $geliefert, $bemerkung]) {
            $this->records[$order.' '.$name] = $writer->create($this->lookup('positionen'), ['bestellung_id' => $this->orders[$order], 'artikel_id' => $artikel[$name], 'menge' => $menge, 'preis' => $preis, 'geliefert' => $geliefert, 'bemerkung' => $bemerkung]);
        }

        foreach ([['B-1', 'Anruf'], ['B-1', 'Mahnung'], ['B-2', 'Anruf']] as [$order, $text]) {
            $this->records[$order.' '.$text] = $writer->create($this->lookup('notizen'), ['bestellung_id' => $this->orders[$order], 'text' => $text]);
        }
    }

    private function lookup(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /**
     * Feld aus Kind-Datensätzen: $via = Verknüpfungsfeld der Kind-Tabelle, $path ab der Kind-Tabelle.
     *
     * @param  list<string>  $path
     * @return array<string, mixed>
     */
    private function child(string $key, string $via, string $field, array $path = []): array
    {
        $id = fn (string $qualified): int => $this->fieldId(...explode('.', $qualified));

        return ['key' => $key, 'child' => $id($via), 'path' => array_map($id, $path), 'field' => $id($field)];
    }

    /** @return array<string, mixed> */
    private function number(): array
    {
        return ['key' => 'n', 'path' => [], 'field' => $this->fieldId('bestellungen', 'nummer')];
    }

    /**
     * @param  list<array<string, mixed>>  $children
     * @param  array<string, mixed>  $extra
     */
    private function report(array $children, array $extra = [], ?User $user = null): ReportResult
    {
        return app(ReportRunner::class)->run(ReportDefinition::fromArray([
            'base' => $this->lookup('bestellungen')->id,
            'fields' => [$this->number(), ...$children],
            'sort' => [['key' => 'n', 'dir' => 'asc']],
            ...$extra,
        ]), $user ?? auth()->user());
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function byNumber(array $rows, string $key): array
    {
        return array_column($rows, $key, 'n');
    }

    public function test_child_values_as_one_column_per_parent_without_repetition_and_sorted(): void
    {
        $result = $this->report([
            $this->child('a', 'positionen.bestellung_id', 'artikel.name', ['positionen.artikel_id']),
            $this->child('m', 'positionen.bestellung_id', 'positionen.menge'),
            $this->child('p', 'positionen.bestellung_id', 'positionen.preis'),
            $this->child('g', 'positionen.bestellung_id', 'positionen.geliefert'),
            $this->child('b', 'positionen.bestellung_id', 'positionen.bemerkung'),
        ]);

        $this->assertCount(3, $result->rows, 'eine Zeile je Bestellung');
        $this->assertSame(['B-1' => 'Mutter, Schraube', 'B-2' => 'Dübel', 'B-3' => null], $this->byNumber($result->rows, 'a'));
        // Zahlen nach dem Wert sortiert (9 vor 10), nicht als Text.
        $this->assertSame('9, 10', $this->byNumber($result->rows, 'm')['B-1']);
        $this->assertSame('2,00, 1.234,50', $this->byNumber($result->rows, 'p')['B-1']);
        $this->assertSame('01.03.2026, 02.03.2026', $this->byNumber($result->rows, 'g')['B-1']);
        // Leere Werte (NULL und '') fallen weg.
        $this->assertSame(['B-1' => 'eilig', 'B-2' => 'Lager', 'B-3' => null], $this->byNumber($result->rows, 'b'));
        $this->assertSame('Positionen › Artikel › Name', $result->column('a')->label);
    }

    public function test_relation_value_shows_its_display_fields(): void
    {
        $result = $this->report([$this->child('a', 'positionen.bestellung_id', 'positionen.artikel_id')]);

        $this->assertSame('Mutter, Schraube', $this->byNumber($result->rows, 'a')['B-1']);
    }

    public function test_two_child_tables_do_not_multiply_rows_or_values(): void
    {
        $result = $this->report(
            [$this->child('m', 'positionen.bestellung_id', 'positionen.menge'), $this->child('t', 'notizen.bestellung_id', 'notizen.text')],
            ['sort' => [['key' => 't', 'dir' => 'desc']]],
        );

        $this->assertSame(['B-1', 'B-2', 'B-3'], array_column($result->rows, 'n'), 'absteigend, ohne Notiz zuletzt (Nr. 73)');
        $this->assertSame(['B-1' => 'Anruf, Mahnung', 'B-2' => 'Anruf', 'B-3' => null], $this->byNumber($result->rows, 't'));
        $this->assertSame('9, 10', $this->byNumber($result->rows, 'm')['B-1']);
    }

    public function test_deleted_children_are_left_out(): void
    {
        app(RecordWriter::class)->delete($this->records['B-1 Mahnung']);
        app(RecordWriter::class)->delete($this->records['B-1 Mutter']);

        $result = $this->report([
            $this->child('t', 'notizen.bestellung_id', 'notizen.text'),
            $this->child('a', 'positionen.bestellung_id', 'artikel.name', ['positionen.artikel_id']),
        ]);

        $this->assertSame('Anruf', $this->byNumber($result->rows, 't')['B-1']);
        $this->assertSame('Schraube', $this->byNumber($result->rows, 'a')['B-1']);
    }

    public function test_row_access_of_the_child_table(): void
    {
        $role = Role::query()->create(['name' => 'Innendienst', 'guard_name' => 'web']);
        $role->givePermissionTo(array_map(static fn (string $table): string => DataPermissions::name($table, 'view'), ['artikel', 'bestellungen', 'positionen', 'notizen']));
        $notizen = $this->lookup('notizen');
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $notizen->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile("text = 'Anruf'", $notizen)]);
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        $result = $this->report([$this->child('t', 'notizen.bestellung_id', 'notizen.text')], user: $user);

        $this->assertSame(['B-1' => 'Anruf', 'B-2' => 'Anruf', 'B-3' => null], $this->byNumber($result->rows, 't'));
    }

    public function test_person_without_read_access_on_the_child_table_cannot_run_it(): void
    {
        $role = Role::query()->create(['name' => 'Nur Bestellungen', 'guard_name' => 'web']);
        $role->givePermissionTo(DataPermissions::name('bestellungen', 'view'));
        $user = User::factory()->create()->assignRole($role);

        $this->expectException(InvalidReportException::class);
        $this->report([$this->child('t', 'notizen.bestellung_id', 'notizen.text')], user: $user);
    }

    public function test_long_lists_are_capped(): void
    {
        config(['reports.list_values' => 1]);

        $result = $this->report([$this->child('t', 'notizen.bestellung_id', 'notizen.text')]);

        $this->assertSame('Anruf … (+1)', $this->byNumber($result->rows, 't')['B-1']);
    }

    public function test_export_writes_the_list_as_text(): void
    {
        $path = app(ReportExporter::class)->write($this->report([$this->child('p', 'positionen.bestellung_id', 'positionen.preis')]), ExportFormat::Csv, 'Liste');
        $lines = array_map('trim', file($path) ?: []);
        unlink($path);

        $this->assertStringContainsString('B-1;"2,00, 1.234,50"', $lines[1]);
    }

    public function test_child_values_only_in_lists_and_not_in_filters(): void
    {
        $child = $this->child('t', 'notizen.bestellung_id', 'notizen.text');

        foreach ([
            'child_not_list' => ['groups' => ['t'], 'measures' => [['key' => 'c', 'field' => null, 'agg' => 'count']], 'sort' => []],
            'child_filter' => ['filters' => [['field' => 't', 'op' => 'eq', 'value' => 'Anruf']]],
        ] as $code => $extra) {
            try {
                $this->report([$child], $extra);
                $this->fail($code);
            } catch (InvalidReportException $e) {
                $this->assertContains(__('reports.errors.'.$code, ['label' => 'Notizen › Text']), $e->errors, $code);
            }
        }
    }

    public function test_child_must_point_to_the_base_table(): void
    {
        $this->expectException(InvalidReportException::class);

        // Positionen › Artikel zeigt nicht auf Bestellungen.
        $this->report([$this->child('a', 'positionen.artikel_id', 'positionen.menge')]);
    }
}
