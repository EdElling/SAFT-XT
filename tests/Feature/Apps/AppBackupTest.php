<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Apps\Pages\AppBackupsPage;
use App\Filament\Resources\ScheduledTasks\Pages\CreateScheduledTask;
use App\Filament\Resources\ScheduledTasks\Pages\EditScheduledTask;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Tasks\TaskRunner;
use App\Tasks\Types\AppBackupTask;
use App\Work\Types\AppBackupWork;
use App\Work\Types\RecordImportWork;
use App\Work\WorkService;
use App\Work\WorkStep;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use ZipArchive;

/** App-Sicherung „saft-appdata/1“ und Sperre der App während der Sicherung (B-141, W1). */
class AppBackupTest extends DynamicDataTestCase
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
        $this->storage = sys_get_temp_dir().'/saft-app-backup-'.uniqid();
        $this->app->useStoragePath($this->storage);
        Storage::fake('local');

        $this->shop = self::ensureTestApp();
        $this->shop->update(['name' => ['de' => 'Laden'], 'prefix' => 'bk_']);
        $this->hr = App::query()->create(['name' => ['de' => 'Personal'], 'prefix' => 'hr_', 'sort_order' => 2]);
        $this->customers = $this->service()->createTable(['app_id' => $this->shop->id, 'name' => 'bk_kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'aktiv', 'label' => 'Aktiv', 'type' => 'boolean'],
            ['name' => 'seit', 'label' => 'Seit', 'type' => 'date'],
            ['name' => 'umsatz', 'label' => 'Umsatz', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'belege', 'label' => 'Belege', 'type' => 'file', 'options' => ['kinds' => ['images'], 'max_files' => 2]],
        ]);
        $this->orders = $this->service()->createTable(['app_id' => $this->shop->id, 'name' => 'bk_auftraege', 'label' => 'Aufträge'], [
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'bk_kunden', 'display_field' => 'firma']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
            ['name' => 'doppelt', 'label' => 'Doppelt', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'menge * 2']],
        ]);
        $this->staff = $this->service()->createTable(['app_id' => $this->hr->id, 'name' => 'hr_personen', 'label' => 'Personen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
    }

    /** Zeilen einer App-Tabelle; auf MySQL/MariaDB liegt app_data in eigener Datenbank, daher qualifiziert. */
    private function rows(string $table): int
    {
        $namespace = app(DynamicDataNamespace::class);

        return $namespace->connection()->table($namespace->qualify($table))->count();
    }

    private function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    private function png(): UploadedFile
    {
        $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return UploadedFile::fake()->createWithContent('scan.png', "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress("\x00\xff\x00\x00"))
            .$chunk('IEND', ''));
    }

    private function backup(App $app): WorkItem
    {
        return app(AppBackups::class)->run($app, AppBackupFormat::MANUAL, $this->admin);
    }

    /** @return array{0: ZipArchive, 1: array<string, mixed>} */
    private function open(App $app, string $file): array
    {
        $zip = new ZipArchive;
        $zip->open(app(AppBackups::class)->path($app, $file));

        return [$zip, json_decode((string) $zip->getFromName('manifest.json'), true)];
    }

    public function test_backup_contains_the_app_tables_with_portable_values_and_its_files(): void
    {
        $field = $this->customers->fields()->where('name', 'belege')->firstOrFail();
        $file = app(RecordFiles::class)->store($this->customers->fresh(), $field, $this->png());
        $customer = $this->writer()->create($this->customers->fresh(), ['firma' => 'Muster AG', 'aktiv' => true, 'seit' => '2026-01-31', 'umsatz' => '1234.50', 'belege' => [$file->toReference()]]);
        $this->writer()->create($this->orders->fresh(), ['kunde_id' => $customer->getKey(), 'menge' => 3]);
        $this->writer()->create($this->staff->fresh(), ['name' => 'Andere App']);

        $item = $this->backup($this->shop);

        [$zip, $manifest] = $this->open($this->shop, (string) $item->result['backup']);
        $this->assertSame(AppBackupFormat::FORMAT, $manifest['format']);
        $this->assertSame(AppBackupFormat::MANUAL, $manifest['kind']);
        $this->assertSame($this->shop->uuid, $manifest['app']['uuid']);
        $this->assertSame(2, $manifest['rows']);
        $this->assertSame([$this->customers->uuid, $this->orders->uuid], array_column($manifest['tables'], 'uuid'));
        $this->assertSame(['included' => true, 'count' => 1, 'missing' => 0], $manifest['files']);

        $row = json_decode(trim((string) $zip->getFromName(AppBackupFormat::tableEntry($this->customers->uuid))), true);
        $this->assertSame([(int) $customer->getKey(), 'Muster AG', true, '2026-01-31', '1234.50'], [$row['id'], $row['firma'], $row['aktiv'], $row['seit'], $row['umsatz']]);
        $this->assertSame($this->admin->id, $row['created_by']);
        $this->assertStringContainsString('T', (string) $row['created_at']);
        $this->assertSame($file->id, $row['belege'][0]['id']);

        $order = json_decode(trim((string) $zip->getFromName(AppBackupFormat::tableEntry($this->orders->uuid))), true);
        $this->assertSame((int) $customer->getKey(), $order['kunde_id']);
        $this->assertArrayNotHasKey('doppelt', $order);

        $recordFile = json_decode(trim((string) $zip->getFromName('record_files.jsonl')), true);
        $this->assertSame([$file->id, $this->customers->uuid, (string) $customer->getKey()], [$recordFile['id'], $recordFile['custom_table'], $recordFile['record_id']]);
        $this->assertSame(Storage::disk('local')->get($file->path), $zip->getFromName(AppBackupFormat::fileEntry($file->id)));
        $this->assertSame('saft-app/1', json_decode((string) $zip->getFromName('definition.json'), true)['format']);

        $this->assertNull(app(AppLock::class)->state($this->shop->id));
        $this->assertSame([(string) $item->result['backup']], array_column(app(AppBackups::class)->list($this->shop), 'file'));
        $this->assertSame('0600', substr(sprintf('%o', fileperms(app(AppBackups::class)->path($this->shop, (string) $item->result['backup']))), -4));
        $this->assertDatabaseHas('activity_log', ['log_name' => 'apps', 'event' => 'backed_up', 'subject_id' => $this->shop->id]);
    }

    public function test_a_locked_app_is_read_only_while_other_apps_keep_writing(): void
    {
        app(AppLock::class)->acquire($this->shop, AppLock::BACKUP);

        try {
            $this->writer()->create($this->customers->fresh(), ['firma' => 'Neu AG']);
            $this->fail('Schreiben in eine gesperrte App muss abgelehnt werden.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(AppLock::ERROR_CODE, $e->errorCode);
        }

        $this->writer()->create($this->staff->fresh(), ['name' => 'Weiter']);

        $this->assertSame(0, $this->rows('bk_kunden'));
        $this->assertSame(1, $this->rows('hr_personen'));
    }

    public function test_structure_and_new_writing_work_of_a_locked_app_are_refused(): void
    {
        app(AppLock::class)->acquire($this->shop, AppLock::BACKUP);

        $structure = fn () => $this->service()->addField($this->customers->fresh(), ['name' => 'ort', 'label' => 'Ort', 'type' => 'string']);
        $work = fn () => app(WorkService::class)->start(RecordImportWork::KEY, ['table_id' => $this->customers->id], $this->admin, $this->shop->id);

        foreach ([$structure, $work] as $action) {
            try {
                $action();
                $this->fail('In einer gesperrten App muss das abgelehnt werden.');
            } catch (BusinessRuleException $e) {
                $this->assertSame(AppLock::ERROR_CODE, $e->errorCode);
            }
        }

        $this->assertFalse($this->customers->fresh()->fields()->where('name', 'ort')->exists());
        $this->assertSame(0, WorkItem::query()->where('type', RecordImportWork::KEY)->count());
    }

    public function test_an_expired_lock_no_longer_applies(): void
    {
        app(AppLock::class)->acquire($this->shop, AppLock::BACKUP);
        $this->travel(AppLock::LEASE_MINUTES + 1)->minutes();

        $this->writer()->create($this->customers->fresh(), ['firma' => 'Später AG']);

        $this->assertNull(app(AppLock::class)->state($this->shop->id));
        $this->assertSame(1, $this->rows('bk_kunden'));
    }

    public function test_backup_does_not_start_while_a_writing_work_of_the_app_is_open(): void
    {
        WorkItem::query()->create(['type' => RecordImportWork::KEY, 'parameters' => [], 'user_id' => $this->admin->id, 'app_id' => $this->shop->id, 'status' => WorkItem::RUNNING]);

        $item = app(WorkService::class)->startAndDrive(AppBackupWork::KEY, ['app' => $this->shop->id, 'kind' => AppBackupFormat::MANUAL], $this->admin, $this->shop->id);

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertSame(__('apps.lock.work_running', ['work' => __('work.types.record_import')]), $item->message);
        $this->assertNull(app(AppLock::class)->state($this->shop->id));
        $this->assertSame([], app(AppBackups::class)->list($this->shop));
    }

    public function test_an_aborted_backup_releases_the_lock(): void
    {
        $type = app(AppBackupWork::class);
        $parameters = ['app' => $this->shop->id, 'kind' => AppBackupFormat::MANUAL];
        $plan = $type->prepare($parameters);
        $this->assertNotNull(app(AppLock::class)->state($this->shop->id));

        $type->abort(new WorkStep($parameters, $plan->state, microtime(true), 'work/test'), WorkItem::CANCELLED, '');

        $this->assertNull(app(AppLock::class)->state($this->shop->id));
    }

    public function test_a_stalled_backup_fails_instead_of_mixing_states(): void
    {
        $type = app(AppBackupWork::class);
        $parameters = ['app' => $this->shop->id, 'kind' => AppBackupFormat::MANUAL];
        $plan = $type->prepare($parameters);
        $this->travel(AppLock::LEASE_MINUTES + 1)->minutes();
        app(AppLock::class)->acquire($this->shop, AppLock::BACKUP);

        $this->expectExceptionMessage(__('apps.backups.lock_lost'));

        $type->step(new WorkStep($parameters, $plan->state, microtime(true) + 10, 'work/test'));
    }

    public function test_task_backs_up_each_active_app_and_keeps_the_newest_scheduled_backups(): void
    {
        $this->hr->update(['is_active' => false]);
        $task = ScheduledTask::query()->where('type', AppBackupTask::KEY)->firstOrFail();
        $task->update(['parameters' => ['app' => null, 'files' => true, 'keep' => 1, 'days' => 1]]);
        $this->assertTrue($task->is_active);

        app(TaskRunner::class)->run($task, 'manual');
        $this->travel(2)->days();
        $run = app(TaskRunner::class)->run($task->fresh(), 'manual');

        $this->assertSame(ScheduledTask::SUCCESS, $run->status);
        $backups = app(AppBackups::class)->list($this->shop);
        $this->assertCount(1, $backups);
        $this->assertSame(AppBackupFormat::SCHEDULED, $backups[0]['kind']);
        $this->assertSame([], app(AppBackups::class)->list($this->hr));
    }

    public function test_task_for_one_app_belongs_to_it_and_skips_while_it_is_locked(): void
    {
        $task = ScheduledTask::query()->create(['type' => AppBackupTask::KEY, 'parameters' => ['app' => $this->shop->id, 'keep' => 7, 'days' => 30], 'frequency' => 'daily']);
        app(AppLock::class)->acquire($this->shop, AppLock::BACKUP);

        $run = app(TaskRunner::class)->run($task, 'manual');

        $this->assertSame($this->shop->id, $task->app_id);
        $this->assertSame(ScheduledTask::SKIPPED, $run->status);
        $this->assertSame([], app(AppBackups::class)->list($this->shop));
    }

    public function test_task_form_takes_the_app_only_from_its_own_field(): void
    {
        Livewire::test(CreateScheduledTask::class)
            ->fillForm(['type' => AppBackupTask::KEY])
            ->assertFormFieldHidden('app_id')
            ->fillForm(['frequency' => 'daily', 'at_time' => '03:00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $task = ScheduledTask::query()->where('type', AppBackupTask::KEY)->latest('id')->firstOrFail();
        $this->assertNull($task->app_id);

        Livewire::test(EditScheduledTask::class, ['record' => $task->id])
            ->assertFormFieldHidden('app_id')
            ->fillForm(['parameters.app' => $this->shop->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($this->shop->id, $task->refresh()->app_id);
    }

    public function test_backups_page_creates_backups_with_the_permission_and_offers_download_only_to_super_admins(): void
    {
        $this->actingAs($this->userWithPermissions(['apps.view', 'apps.backup']));

        $page = Livewire::test(AppBackupsPage::class, ['record' => $this->shop->getRouteKey()])
            ->callAction('backupNow')
            ->assertHasNoActionErrors();

        $file = (string) app(AppBackups::class)->list($this->shop)[0]['file'];
        $page->assertSee($file)
            ->assertTableActionHidden('download', $file)
            ->assertTableActionHidden('delete', $file);

        $this->actingAs($this->admin);
        Livewire::test(AppBackupsPage::class, ['record' => $this->shop->getRouteKey()])
            ->assertTableActionVisible('download', $file)
            ->callTableAction('delete', $file);

        $this->assertSame([], app(AppBackups::class)->list($this->shop));
    }

    public function test_backups_page_needs_the_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['apps.view']));

        $this->get(route('filament.admin.resources.apps.backups', ['record' => $this->shop]))->assertForbidden();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }
}
