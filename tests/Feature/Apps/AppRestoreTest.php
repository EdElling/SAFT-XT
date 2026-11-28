<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Apps\Backup\AppRestores;
use App\DynamicData\DataAccess;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\History\HistoryUndo;
use App\DynamicData\History\RecordHistory;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Apps\Pages\AppBackupsPage;
use App\Models\Activity;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Models\WorkItem;
use App\Reports\ReportDefinition;
use App\Reports\ReportPresenter;
use App\Work\Types\AppRestoreWork;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** App wiederherstellen aus „saft-appdata/1“ (B-141 W2, ARCHITECTURE Nr. 34). */
class AppRestoreTest extends DynamicDataTestCase
{
    private App $shop;

    private App $hr;

    private CustomTable $customers;

    private CustomTable $orders;

    private CustomTable $staff;

    private User $admin;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->storage = sys_get_temp_dir().'/saft-app-restore-'.uniqid();
        $this->app->useStoragePath($this->storage);
        Storage::fake('local');

        $this->shop = self::ensureTestApp();
        $this->shop->update(['name' => ['de' => 'Laden'], 'prefix' => 'rs_']);
        $this->hr = App::query()->create(['name' => ['de' => 'Personal'], 'prefix' => 'hr_', 'sort_order' => 2]);
        $this->staff = $this->service()->createTable(['app_id' => $this->hr->id, 'name' => 'hr_personen', 'label' => 'Personen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->service()->updateInterface($this->staff->refresh(), true, ['name']);
        $this->customers = $this->service()->createTable(['app_id' => $this->shop->id, 'name' => 'rs_kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'umsatz', 'label' => 'Umsatz', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'betreuer_id', 'label' => 'Betreuer', 'type' => 'relation', 'options' => ['table' => 'hr_personen', 'display_fields' => ['name']]],
        ]);
        $this->orders = $this->service()->createTable(['app_id' => $this->shop->id, 'name' => 'rs_auftraege', 'label' => 'Aufträge'], [
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'rs_kunden', 'display_field' => 'firma']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
            ['name' => 'doppelt', 'label' => 'Doppelt', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'menge * 2']],
        ]);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    /** Zeilen einer App-Tabelle mit dem Query Builder; auf MySQL/MariaDB liegt app_data in eigener Datenbank. */
    private function table(string $name): Builder
    {
        $namespace = app(DynamicDataNamespace::class);

        return $namespace->connection()->table($namespace->qualify($name));
    }

    private function backup(): string
    {
        return (string) app(AppBackups::class)->run($this->shop, AppBackupFormat::MANUAL, $this->admin)->result['backup'];
    }

    private function restore(string $file, bool $dryRun = false): WorkItem
    {
        return app(AppRestores::class)->run($this->shop, $file, $dryRun, user: $this->admin);
    }

    public function test_restore_reconciles_changes_returns_deleted_records_and_removes_new_ones(): void
    {
        $person = $this->writer()->create($this->staff->fresh(), ['name' => 'Berta']);
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha', 'umsatz' => '100.50', 'betreuer_id' => $person->getKey()]);
        $b = $this->writer()->create($this->customers->fresh(), ['firma' => 'Beta']);
        $c = $this->writer()->create($this->customers->fresh(), ['firma' => 'Gamma']);
        $order = $this->writer()->create($this->orders->fresh(), ['kunde_id' => $c->getKey(), 'menge' => 3]);
        $file = $this->backup();

        $this->writer()->update($a->fresh(), ['firma' => 'Alpha falsch', 'umsatz' => '1.00']);
        $this->writer()->delete($b->fresh());
        $this->table('rs_auftraege')->where('id', $order->getKey())->update(['kunde_id' => null]);
        $this->table('rs_kunden')->where('id', $c->getKey())->delete();
        $d = $this->writer()->create($this->customers->fresh(), ['firma' => 'Delta neu']);
        $this->writer()->create($this->staff->fresh(), ['name' => 'Andere App bleibt']);
        $logged = (int) Activity::query()->where('subject_type', DynamicRecord::MORPH_PREFIX.'rs_kunden')->max('id');

        $item = $this->restore($file);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['Alpha', '100.50', (int) $person->getKey()], [
            $this->table('rs_kunden')->where('id', $a->getKey())->value('firma'),
            (string) $this->table('rs_kunden')->where('id', $a->getKey())->value('umsatz'),
            (int) $this->table('rs_kunden')->where('id', $a->getKey())->value('betreuer_id'),
        ]);
        $this->assertNull($this->table('rs_kunden')->where('id', $b->getKey())->value('deleted_at'), 'weich gelöscht → zurück');
        $this->assertSame('Gamma', $this->table('rs_kunden')->where('id', $c->getKey())->value('firma'), 'endgültig gelöscht → mit gleicher id zurück');
        $this->assertFalse($this->table('rs_kunden')->where('id', $d->getKey())->exists(), 'seit der Sicherung neu → gelöscht');
        $this->assertSame((int) $c->getKey(), (int) $this->table('rs_auftraege')->where('id', $order->getKey())->value('kunde_id'), 'Verknüpfung im zweiten Durchgang gesetzt');
        $this->assertSame(6, (int) $this->table('rs_auftraege')->where('id', $order->getKey())->value('doppelt'), 'berechnete Felder neu berechnet');
        $this->assertSame(2, $this->table('hr_personen')->count(), 'andere App unberührt');

        $this->assertSame(['insert' => 1, 'update' => 2, 'delete' => 1], array_intersect_key($item->result['tables'][0], ['insert' => 0, 'update' => 0, 'delete' => 0]));
        $this->assertSame([AppBackupFormat::BEFORE_RESTORE, AppBackupFormat::MANUAL], array_column(app(AppBackups::class)->list($this->shop), 'kind'));
        $this->assertNull(app(AppLock::class)->state($this->shop->id));

        $entry = Activity::query()->where('subject_type', $this->customers->getMorphClass())->where('subject_id', $this->customers->id)->where('event', AppRestoreWork::LOG_EVENT)->firstOrFail();
        $this->assertSame([$file, 1, 2, 1], [$entry->properties['backup'], $entry->properties['insert'], $entry->properties['update'], $entry->properties['delete']]);
        $this->assertSame($logged, (int) Activity::query()->where('subject_type', DynamicRecord::MORPH_PREFIX.'rs_kunden')->max('id'), 'kein Protokoll je Datensatz');

        // Zähler der Schlüssel gehen nie zurück: die id des gelöschten neuen Datensatzes wird nicht wieder vergeben.
        $e = $this->writer()->create($this->customers->fresh(), ['firma' => 'Epsilon']);
        $this->assertGreaterThan((int) $d->getKey(), (int) $e->getKey());
    }

    public function test_preview_counts_without_writing_and_names_who_changed_what(): void
    {
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha']);
        $file = $this->backup();
        $this->writer()->update($a->fresh(), ['firma' => 'Alpha neu']);
        $this->writer()->create($this->customers->fresh(), ['firma' => 'Neu']);

        $item = $this->restore($file, dryRun: true);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $kunden = collect($item->result['tables'])->firstWhere('table', 'Kunden');
        $this->assertSame([2, 1, 1, 0, 1], [$kunden['today'], $kunden['backup'], $kunden['update'], $kunden['insert'], $kunden['delete']]);
        $this->assertSame([], $item->result['obstacles']);
        $this->assertSame($this->admin->name, $item->result['changes'][0]['who']);
        $this->assertSame('Alpha neu', $this->table('rs_kunden')->where('id', $a->getKey())->value('firma'));
        $this->assertNull(app(AppLock::class)->state($this->shop->id));
        $this->assertCount(1, app(AppBackups::class)->list($this->shop));
    }

    public function test_reference_from_outside_to_a_record_that_would_be_deleted_is_an_obstacle(): void
    {
        $file = $this->backup();
        $new = $this->writer()->create($this->customers->fresh(), ['firma' => 'Seit der Sicherung neu']);
        // Seither neue Tabelle der App gilt wie eine andere App als „von aussen“: sie wird nicht eingespielt.
        $visits = $this->service()->createTable(['app_id' => $this->shop->id, 'name' => 'rs_besuche', 'label' => 'Besuche'], [
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'rs_kunden', 'display_field' => 'firma']],
        ]);
        $this->writer()->create($visits->fresh(), ['kunde_id' => $new->getKey()]);

        $preview = $this->restore($file, dryRun: true);
        $this->assertCount(1, $preview->result['obstacles']);
        $this->assertStringContainsString('Besuche', $preview->result['obstacles'][0]);

        $item = $this->restore($file);

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('Besuche', (string) $item->message);
        $this->assertTrue($this->table('rs_kunden')->where('id', $new->getKey())->exists());
        $this->assertNull(app(AppLock::class)->state($this->shop->id));
    }

    public function test_reference_to_a_record_of_another_app_that_no_longer_exists_is_emptied(): void
    {
        $person = $this->writer()->create($this->staff->fresh(), ['name' => 'Gegangen']);
        $customer = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha', 'betreuer_id' => $person->getKey()]);
        $file = $this->backup();
        $this->table('hr_personen')->where('id', $person->getKey())->delete();

        $preview = $this->restore($file, dryRun: true);
        $this->assertSame(1, $preview->result['emptied'][0]['count'] ?? null, json_encode($preview->result));
        $item = $this->restore($file);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertNull($this->table('rs_kunden')->where('id', $customer->getKey())->value('betreuer_id'));
        $this->assertSame(1, $item->result['emptied'][0]['count']);
        $this->assertSame(0, $this->table('hr_personen')->count(), 'die andere App wird nicht angefasst');
    }

    public function test_fields_are_matched_by_uuid_and_new_required_fields_block_returning_records(): void
    {
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha']);
        $b = $this->writer()->create($this->customers->fresh(), ['firma' => 'Beta']);
        $file = $this->backup();
        $this->service()->updateField($this->customers->fields()->where('name', 'firma')->firstOrFail(), ['name' => 'name', 'label' => 'Name']);
        $this->writer()->update(DynamicRecord::forTable($this->customers->fresh())->newQuery()->findOrFail($a->getKey()), ['name' => 'Alpha falsch']);

        $item = $this->restore($file);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Alpha', $this->table('rs_kunden')->where('id', $a->getKey())->value('name'));

        $this->writer()->forceDelete(DynamicRecord::forTable($this->customers->fresh())->newQuery()->findOrFail($b->getKey()));
        $this->service()->addField($this->customers->fresh(), ['name' => 'land', 'label' => 'Land', 'type' => 'string', 'is_required' => true]);

        $preview = $this->restore($file, dryRun: true);
        $this->assertStringContainsString('Land', implode(' ', $preview->result['obstacles']));
    }

    public function test_a_failure_while_writing_puts_the_previous_state_back_and_unlocks(): void
    {
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha']);
        $file = $this->backup();
        $this->writer()->update($a->fresh(), ['firma' => 'Heute']);
        $new = $this->writer()->create($this->customers->fresh(), ['firma' => 'Neu']);

        $armed = true;
        app(DynamicDataNamespace::class)->connection()->listen(function (QueryExecuted $query) use (&$armed): void {
            if ($armed && str_starts_with(strtolower($query->sql), 'update') && str_contains($query->sql, 'rs_kunden')) {
                $armed = false;

                throw new RuntimeException('Simulierter Fehler beim Einspielen');
            }
        });

        $item = $this->restore($file);

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString(__('apps.restore.rolled_back', ['error' => '']), (string) $item->message);
        $this->assertSame('Heute', $this->table('rs_kunden')->where('id', $a->getKey())->value('firma'));
        $this->assertTrue($this->table('rs_kunden')->where('id', $new->getKey())->exists());
        $this->assertNull(app(AppLock::class)->state($this->shop->id));
        $this->assertTrue(Activity::query()->where('subject_type', $this->shop->getMorphClass())->where('subject_id', $this->shop->id)->where('event', AppRestoreWork::ROLLBACK_EVENT)->exists());
    }

    public function test_restoring_app_is_closed_for_reading_and_writing_even_for_the_super_admin(): void
    {
        $token = app(AppLock::class)->acquire($this->shop->fresh(), AppLock::RESTORE);

        $this->assertFalse(DataAccess::current($this->customers->fresh(), 'view'));
        $this->assertTrue(DataAccess::current($this->staff->fresh(), 'view'), 'andere Apps bleiben offen');
        $this->get(DynamicDataPage::urlFor('rs_kunden'))->assertStatus(423);

        // Auswertungen (auch als Kachel im Dashboard) nennen den Grund, nicht ein fehlendes Leserecht.
        $presented = app(ReportPresenter::class)->present(ReportDefinition::fromArray([
            'base' => $this->customers->id,
            'fields' => [['key' => 'f', 'path' => [], 'field' => $this->fieldId('rs_kunden', 'firma'), 'bucket' => null, 'label' => null]],
        ]), $this->admin);
        $this->assertSame([__('reports.errors.restoring', ['apps' => 'Laden'])], $presented['problems']);

        try {
            $this->writer()->create($this->customers->fresh(), ['firma' => 'Gesperrt']);
            $this->fail('Speichern während der Wiederherstellung');
        } catch (BusinessRuleException $e) {
            $this->assertSame(AppLock::ERROR_CODE, $e->errorCode);
        }

        app(AppLock::class)->release($this->shop->id, $token);
        $this->assertTrue(DataAccess::current($this->customers->fresh(), 'view'));
    }

    public function test_undo_is_no_longer_offered_for_entries_before_a_restore(): void
    {
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha']);
        $file = $this->backup();
        $this->writer()->update($a->fresh(), ['firma' => 'Alpha neu']);
        $record = DynamicRecord::forTable($this->customers->fresh())->newQuery()->findOrFail($a->getKey());
        $entry = RecordHistory::query($record)->where('event', 'updated')->firstOrFail();
        $this->assertTrue((new HistoryUndo($entry, $this->customers->fresh(), $record))->offered());

        $this->travel(1)->seconds();
        $this->restore($file);
        request()->attributes->remove('saft.restored.'.$this->customers->id);

        $record = DynamicRecord::forTable($this->customers->fresh())->newQuery()->findOrFail($a->getKey());
        $this->assertFalse((new HistoryUndo($entry, $this->customers->fresh(), $record))->offered());
    }

    public function test_only_the_super_admin_restores_and_an_app_held_after_a_failed_rollback_needs_recover(): void
    {
        $file = $this->backup();

        try {
            app(AppRestores::class)->start($this->shop, $file, $this->userWithPermissions(['apps.view', 'apps.backup']));
            $this->fail('Wiederherstellen ohne Super-Admin');
        } catch (BusinessRuleException $e) {
            $this->assertSame('apps.restore_forbidden', $e->errorCode);
        }

        $token = app(AppLock::class)->acquire($this->shop->fresh(), AppLock::RESTORE);
        app(AppLock::class)->hold($this->shop->id, $token);
        $this->travel(1)->days();
        $this->assertSame(AppLock::RESTORE_FAILED, app(AppLock::class)->state($this->shop->id)['kind'] ?? null, 'gehalten ohne Ablauf');

        $this->artisan('app:restore', ['app' => 'rs_', 'file' => $file])->assertFailed();
        $this->artisan('app:restore', ['app' => 'rs_', 'file' => $file, '--recover' => true])->assertSuccessful();
        $this->assertNull(app(AppLock::class)->state($this->shop->id));
    }

    public function test_backups_page_shows_the_preview_and_restores_after_typing_the_name(): void
    {
        $a = $this->writer()->create($this->customers->fresh(), ['firma' => 'Alpha']);
        $file = $this->backup();
        $this->writer()->update($a->fresh(), ['firma' => 'Alpha neu']);

        Livewire::test(AppBackupsPage::class, ['record' => $this->shop->getRouteKey()])
            ->callTableAction('restore', $file)
            ->assertActionMounted('confirmRestore')
            ->assertMountedActionModalSee('Kunden')
            ->fillForm(['understood' => true, 'confirmation' => 'Laden'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame('Alpha', $this->table('rs_kunden')->where('id', $a->getKey())->value('firma'));

        $this->actingAs($this->userWithPermissions(['apps.view', 'apps.backup']));
        Livewire::test(AppBackupsPage::class, ['record' => $this->shop->getRouteKey()])
            ->assertTableActionHidden('restore', $file);
    }
}
