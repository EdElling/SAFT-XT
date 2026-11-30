<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\RowAccess\RowAccess;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\WorkItem;
use App\Plugins\Api\Saft;
use App\Work\Types\BulkRecordsWork;
use App\Work\WorkService;
use Closure;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RestrictsRows;

/**
 * Phase „Zeilenrecht“ im Schreibweg (B-020 Z3a, ARCHITECTURE Nr. 39, ROW_ACCESS.md §6, §6.1): gespeicherter Stand vor
 * Ändern, Löschen und Wiederherstellen, neuer Stand nach Anlegen und Ändern, Verknüpfungsziel sichtbar, Klammerung je
 * Rolle, Ausnahmen (Summen, System-Herkünfte, Plugin-API ohne Rechteprüfung) und die Wege Import, Sammeländerung und
 * Rückgängig. Eine Person der Region Ost darf nur Kunden der Region und Bestellungen ab 50 bearbeiten.
 */
class RowAccessWriteTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $kunden;

    private CustomTable $bestellungen;

    /** @var array<string, DynamicRecord> */
    private array $kunde = [];

    /** @var array<string, DynamicRecord> */
    private array $bestellung = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden', 'bulk_enabled' => true], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
        ]);
        $this->bestellungen = $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen', 'import_enabled' => true], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
        ]);
        $this->service()->addField($this->kunden->fresh(), ['name' => 'umsatz', 'label' => 'Umsatz', 'type' => 'computed', 'options' => ['result' => 'decimal', 'precision' => 12, 'scale' => 2, 'formula' => 'sum(bestellungen.betrag)']]);
        $this->kunden = $this->kunden->fresh('fields');
        $this->bestellungen = $this->bestellungen->fresh('fields');

        foreach (['Ost AG' => ['ost', 1], 'Ost GmbH' => ['ost', 5], 'West AG' => ['west', 1]] as $firma => [$region, $stufe]) {
            $this->kunde[$firma] = $this->writer()->create($this->kunden, ['firma' => $firma, 'region' => $region, 'stufe' => $stufe]);
        }

        foreach ([['B-1', 'Ost AG', '100.00'], ['B-2', 'West AG', '100.00'], ['B-3', 'Ost AG', '20.00']] as [$nummer, $firma, $betrag]) {
            $this->bestellung[$nummer] = $this->writer()->create($this->bestellungen, ['nummer' => $nummer, 'kunde_id' => $this->kunde[$firma]->id, 'betrag' => $betrag]);
        }
    }

    public function test_changing_and_deleting_need_the_stored_state_to_meet_the_rule(): void
    {
        $this->ost(['view', 'update', 'delete']);

        $this->writer()->update($this->find($this->kunde['Ost AG']), ['bemerkung' => 'geprüft'], WriteOptions::ui());
        $this->assertSame('geprüft', $this->raw($this->kunden, $this->kunde['Ost AG'], 'bemerkung'));

        // Den Datensatz hält die Oberfläche schon nicht bereit (Z2b); der Writer prüft trotzdem selbst.
        $this->assertCode('row_access.denied', fn () => $this->writer()->update($this->kunde['West AG'], ['bemerkung' => 'x'], WriteOptions::ui()));
        $this->assertCode('row_access.denied', fn () => $this->writer()->delete($this->kunde['West AG'], WriteOptions::ui()));
        $this->assertNull($this->raw($this->kunden, $this->kunde['West AG'], 'bemerkung'));
        $this->assertNull($this->raw($this->kunden, $this->kunde['West AG'], 'deleted_at'));
    }

    public function test_a_record_cannot_be_moved_out_of_ones_own_view(): void
    {
        $this->ost(['view', 'update']);

        $this->assertCode('row_access.left_view', fn () => $this->writer()->update($this->find($this->kunde['Ost AG']), ['region' => 'west', 'bemerkung' => 'übergeben'], WriteOptions::ui()));

        $this->assertSame(['ost', null], [$this->raw($this->kunden, $this->kunde['Ost AG'], 'region'), $this->raw($this->kunden, $this->kunde['Ost AG'], 'bemerkung')], 'Zurückgerollt.');
    }

    public function test_a_new_record_must_meet_the_rule(): void
    {
        $this->ost(['view'], ['view', 'create']);

        $this->writer()->create($this->bestellungen, ['nummer' => 'B-8', 'kunde_id' => $this->kunde['Ost AG']->id, 'betrag' => '70.00'], WriteOptions::ui());
        $this->assertCode('row_access.left_view', fn () => $this->writer()->create($this->bestellungen, ['nummer' => 'B-9', 'kunde_id' => $this->kunde['Ost AG']->id, 'betrag' => '10.00'], WriteOptions::ui()));

        $this->assertSame(['B-1', 'B-2', 'B-3', 'B-8'], $this->column($this->bestellungen, 'nummer'));
    }

    public function test_a_linked_record_must_be_visible(): void
    {
        $this->ost(['view'], ['view', 'create', 'update']);

        $this->assertCode('row_access.target_hidden', fn () => $this->writer()->create($this->bestellungen, ['nummer' => 'B-9', 'kunde_id' => $this->kunde['West AG']->id, 'betrag' => '70.00'], WriteOptions::ui()));
        $this->assertCode('row_access.target_hidden', fn () => $this->writer()->update($this->find($this->bestellung['B-1'], $this->bestellungen), ['kunde_id' => $this->kunde['West AG']->id], WriteOptions::ui()));

        // Unverändert bleibt eine Verknüpfung gültig, ohne Recht *sehen* auf die Zieltabelle wird nicht gefiltert (Z2b-i).
        $this->writer()->update($this->find($this->bestellung['B-1'], $this->bestellungen), ['betrag' => '90.00'], WriteOptions::ui());
        $this->ost([], ['view', 'create']);
        $this->writer()->create($this->bestellungen, ['nummer' => 'B-9', 'kunde_id' => $this->kunde['West AG']->id, 'betrag' => '70.00'], WriteOptions::ui());
        $this->assertSame(['B-1', 'B-2', 'B-3', 'B-9'], $this->column($this->bestellungen, 'nummer'));
    }

    public function test_roles_are_bracketed_per_action(): void
    {
        // Rolle A ändert Kunden der Region Ost, Rolle B sieht alle: Die Person sieht alle, ändert nur Ost (Nr. 39).
        $this->actingAsRestricted(
            $this->restrictedRole('Ost ändern', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'update']]),
            $this->restrictedRole('Alle sehen', [], ['kunden' => ['view']]),
        );
        $this->assertSame(3, DynamicRecord::forTable($this->kunden)->newQuery()->count());
        $this->writer()->update($this->find($this->kunde['Ost AG']), ['bemerkung' => 'ok'], WriteOptions::ui());
        $this->assertCode('row_access.denied', fn () => $this->writer()->update($this->find($this->kunde['West AG']), ['bemerkung' => 'x'], WriteOptions::ui()));

        // Getrennt für update und delete: *ändern* mit Stufe unter 3 über die eine Rolle, Löschen ohne Einschränkung über
        // die andere.
        $updating = $this->restrictedRole('Ändern bis Stufe 2', [], ['kunden' => ['view', 'update']]);
        $this->change($updating, 'stufe < 3');
        $this->actingAsRestricted($updating, $this->restrictedRole('Löschen', [], ['kunden' => ['view', 'delete']]));

        $this->assertCode('row_access.denied', fn () => $this->writer()->update($this->find($this->kunde['Ost GmbH']), ['bemerkung' => 'x'], WriteOptions::ui()));
        $this->assertCode('row_access.left_view', fn () => $this->writer()->update($this->find($this->kunde['Ost AG']), ['stufe' => 4], WriteOptions::ui()));
        $this->writer()->delete($this->find($this->kunde['Ost GmbH']), WriteOptions::ui());
        $this->assertNotNull($this->raw($this->kunden, $this->kunde['Ost GmbH'], 'deleted_at'));
    }

    public function test_recycle_bin_checks_restore_like_change_and_force_delete_like_delete(): void
    {
        $this->actingAs($this->superAdmin());
        $this->writer()->delete($this->bestellung['B-2']);
        $this->writer()->delete($this->kunde['West AG']);
        $this->ost(['view', 'update', 'delete']);
        $this->writer()->delete($this->find($this->kunde['Ost GmbH']), WriteOptions::ui());

        $west = $this->trashed($this->kunde['West AG']);
        $this->assertCode('row_access.denied', fn () => $this->writer()->restore($west, WriteOptions::ui()));
        $this->assertCode('row_access.denied', fn () => $this->writer()->forceDelete($this->trashed($this->kunde['West AG']), WriteOptions::ui()));
        $this->assertNotNull($this->raw($this->kunden, $this->kunde['West AG'], 'deleted_at'));

        $this->writer()->restore($this->trashed($this->kunde['Ost GmbH']), WriteOptions::ui());
        $this->assertNull($this->raw($this->kunden, $this->kunde['Ost GmbH'], 'deleted_at'));
    }

    public function test_sums_system_origins_and_plugins_without_authorization_are_exempt(): void
    {
        // Bestellung B-2 gehört West AG, die die Person nicht ändern darf; die Summe im Master setzt SAFT.
        $this->actingAsRestricted($this->restrictedRole('Bestellungen', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'update'], 'bestellungen' => ['view', 'update']]));
        $this->writer()->update($this->find($this->bestellung['B-2'], $this->bestellungen), ['betrag' => '120.00'], WriteOptions::ui());
        $this->assertSame('120.00', $this->raw($this->kunden, $this->kunde['West AG'], 'umsatz'));

        $this->writer()->update($this->kunde['West AG'], ['bemerkung' => 'Demo'], WriteOptions::seed());
        $this->writer()->update($this->kunde['West AG'], ['bemerkung' => 'System'], WriteOptions::ui()->withoutRowAccessCheck());
        $this->assertSame('System', $this->raw($this->kunden, $this->kunde['West AG'], 'bemerkung'));
        $this->assertFalse(WriteOptions::seed()->checksRowAccess());
        $this->assertFalse(WriteOptions::ui()->withoutRowAccessCheck()->nested()->checksRowAccess(), 'Verschachtelte erben die Ausnahme.');
    }

    public function test_plugin_api_checks_row_access_unless_authorization_is_off(): void
    {
        $this->ost(['view', 'update']);

        $this->assertCode('row_access.left_view', fn () => Saft::table('kunden')->update($this->kunde['Ost AG']->id, ['region' => 'west']));
        // Den Datensatz findet die Plugin-API nur ohne Rechteprüfung; dann schreibt sie auch ohne Zeilenrecht.
        Saft::table('kunden')->withoutAuthorization()->update($this->kunde['West AG']->id, ['bemerkung' => 'Plugin']);

        $this->assertSame(['ost', 'Plugin'], [$this->raw($this->kunden, $this->kunde['Ost AG'], 'region'), $this->raw($this->kunden, $this->kunde['West AG'], 'bemerkung')]);
    }

    public function test_import_fails_the_block_and_names_the_row(): void
    {
        $this->ost(['view'], ['view', 'create', 'import']);
        $path = (string) tempnam(sys_get_temp_dir(), 'saft-test-');
        file_put_contents($path, "Nummer;Kunde;Betrag\nB-8;Ost AG;70\nB-9;Ost AG;10\n");

        $item = $this->importRecords($this->bestellungen, $path, 'bestellungen.csv');
        unlink($path);

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('Zeile 3: '.__('row_access.write.left_view_create'), (string) $item->message);
        $this->assertSame(['B-1', 'B-2', 'B-3'], $this->column($this->bestellungen, 'nummer'), 'Der Block ist zurückgerollt.');
    }

    public function test_bulk_edit_reports_records_that_would_leave_the_view_and_changes_nothing(): void
    {
        $this->ost(['view', 'update']);

        $item = $this->bulk(['region' => ['op' => 'set', 'value' => 'west']], [$this->kunde['Ost AG']->id, $this->kunde['Ost GmbH']->id]);

        $this->assertSame(WorkItem::FAILED, $item->status, (string) $item->message);
        $this->assertStringContainsString(__('row_access.write.left_view_update'), (string) $item->message);
        $this->assertSame(['ost', 'ost', 'west'], $this->column($this->kunden, 'region'));
    }

    public function test_bulk_undo_keeps_records_that_would_leave_the_view_and_reports_them(): void
    {
        // Die Verwaltung holt West AG in die Region Ost; die Person der Region darf das nicht zurücknehmen.
        $this->actingAs($this->superAdmin());
        $run = (string) $this->bulk(['region' => ['op' => 'set', 'value' => 'ost'], 'bemerkung' => ['op' => 'set', 'value' => 'neu']], [$this->kunde['Ost AG']->id, $this->kunde['West AG']->id])->result['run'];
        $head = BulkChangeHead::query()->where('run', $run)->firstOrFail();
        $this->ost(['view', 'update'], permissions: ['activity_log.view']);

        $undo = $this->bulk($head->field_changes ?? [], $head->recordIds(), $head->id);

        $this->assertSame(WorkItem::DONE, $undo->status, (string) $undo->message);
        $this->assertSame([1, 1], [(int) $undo->result['reverted'], (int) $undo->result['failed']], (string) $undo->message);
        $this->assertStringContainsString(__('row_access.write.left_view_update'), (string) $undo->message);
        $this->assertSame([null, 'neu'], [$this->raw($this->kunden, $this->kunde['Ost AG'], 'bemerkung'), $this->raw($this->kunden, $this->kunde['West AG'], 'bemerkung')]);
    }

    public function test_only_restricted_people_pay_one_query_per_check(): void
    {
        $this->actingAsRestricted($this->restrictedRole('Alle', [], ['kunden' => ['view', 'update']]));
        $this->assertCount(0, $this->checks(fn () => $this->writer()->update($this->find($this->kunde['West AG']), ['bemerkung' => 'x'], WriteOptions::ui())), 'Eine Rolle lässt alles zu.');

        $this->ost(['view', 'update']);
        $this->assertCount(2, $this->checks(fn () => $this->writer()->update($this->find($this->kunde['Ost AG']), ['bemerkung' => 'x'], WriteOptions::ui())), 'Vorher und nachher.');
    }

    /** @return list<string> Abfragen der Phase (exists) auf app_data während des Schreibens */
    private function checks(Closure $write): array
    {
        $connection = DB::connection('app_data');
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $write();
        } finally {
            $connection->disableQueryLog();
        }

        return array_values(array_filter(array_column($connection->getQueryLog(), 'query'), static fn (string $query): bool => str_contains(strtolower($query), 'select exists')));
    }

    /**
     * @param  list<string>  $kunden
     * @param  list<string>  $bestellungen
     * @param  list<string>  $permissions
     */
    private function ost(array $kunden = ['view'], array $bestellungen = ['view'], array $permissions = []): User
    {
        return $this->actingAsRestricted($this->restrictedRole('Ost '.uniqid(), ['kunden' => "region = 'ost'", 'bestellungen' => 'betrag >= 50'], array_filter(['kunden' => $kunden, 'bestellungen' => $bestellungen]), $permissions));
    }

    private function change(Role $role, string $formula): void
    {
        $table = app(CustomTableLookup::class)->byName('kunden');
        RowRestriction::query()->updateOrCreate(['role_id' => $role->id, 'custom_table_id' => $table->id], [
            'change_filter' => app(RowFilterAnalyzer::class)->compile($formula, $table),
        ]);
        app(RowAccess::class)->flush();
    }

    /** @param  array<string, array<string, mixed>>  $changes */
    private function bulk(array $changes, array $ids, ?int $undoOf = null): WorkItem
    {
        return app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, array_filter([
            'table_id' => $this->kunden->id, 'changes' => $changes, 'locked' => [], 'record_ids' => $ids, 'dry_run' => false, 'undo_of' => $undoOf,
        ], static fn (mixed $value): bool => $value !== null), auth()->user());
    }

    private function assertCode(string $code, Closure $write): void
    {
        try {
            $write();
        } catch (BusinessRuleException $e) {
            $this->assertSame($code, $e->errorCode, $e->getMessage());

            return;
        }

        $this->fail("Erwartet: {$code}");
    }

    private function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    /** Frisch gelesen, ohne Zeilenrechte (wie ihn die Oberfläche nach dem Öffnen hält). */
    private function find(DynamicRecord $record, ?CustomTable $table = null): DynamicRecord
    {
        return DynamicRecord::forTable($table ?? $this->kunden)->newQuery()->withoutRowAccess()->findOrFail($record->getKey());
    }

    private function trashed(DynamicRecord $record): DynamicRecord
    {
        return DynamicRecord::forTable($this->kunden)->newQuery()->withoutRowAccess()->withTrashed()->findOrFail($record->getKey());
    }

    private function raw(CustomTable $table, DynamicRecord $record, string $column): mixed
    {
        return DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify($table->name))->where('id', $record->getKey())->value($column);
    }

    /** @return list<string> */
    private function column(CustomTable $table, string $column): array
    {
        return DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify($table->name))->whereNull('deleted_at')->orderBy('id')
            ->pluck($column)->map(static fn (mixed $value): string => (string) $value)->all();
    }
}
