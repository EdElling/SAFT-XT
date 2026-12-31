<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessService;
use App\Processes\ProcessUndo;
use App\Tasks\TaskRunner;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/**
 * Persönliche Regeln und Läufe beim Löschen und Wiederherstellen eines Kontos (B-308, ARCHITECTURE Nr. 116): Im
 * Papierkorb ruhen sie, das endgültige Löschen entfernt sie, verwaiste aus früheren Fassungen räumt Migration 172 auf.
 */
final class PersonalAutomationsOfAccountTest extends ProcessTestCase
{
    private const string MIGRATION = 'migrations/0001_01_01_000172_remove_orphaned_personal_automations.php';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update', 'export')]);
        // Die Eigentümerin sieht nur Rechnungen ab Mahnstufe 2: R-2 (2) und R-5 (3), nicht R-1 (0).
        RowRestriction::query()->create(['role_id' => Role::query()->where('name', 'Buchhaltung')->sole()->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);
    }

    public function test_in_the_trash_the_schedule_rests_and_applies_again_after_restoring(): void
    {
        $definition = $this->personal();
        $task = $this->schedule($definition);

        $this->owner->delete();

        $run = app(TaskRunner::class)->run($task->refresh(), TaskRun::SCHEDULE);
        $this->assertSame([ScheduledTask::SKIPPED, __('tasks.results.process_owner_inactive', ['name' => 'Mahnen'])], [$run->status, $run->message]);
        $definition->refresh();
        $this->assertTrue($definition->isPersonal());
        $this->assertSame(__('activity.deleted_user', ['name' => $this->owner->name]), $definition->ownerName());
        $this->assertFalse($this->admin->can('start', $definition));

        $this->owner->restore();

        $this->assertSame(ScheduledTask::SUCCESS, app(TaskRunner::class)->run($task->refresh(), TaskRun::SCHEDULE)->status);
        $this->assertSame($this->owner->name, $definition->fresh()?->ownerName());
    }

    public function test_a_running_instance_stops_before_the_next_piece_when_the_account_is_gone_or_inactive(): void
    {
        foreach ([
            'owner_inactive' => [fn () => $this->owner->delete(), fn () => $this->owner->restore()],
            'owner_inactive ' => [fn () => $this->owner->update(['is_active' => false]), fn () => $this->owner->update(['is_active' => true])],
            'owner_right' => [fn () => $this->owner->roles()->sole()->revokePermissionTo(ProcessPermissions::OWN), fn () => $this->owner->roles()->sole()->givePermissionTo(ProcessPermissions::OWN)],
        ] as $message => [$lose, $regain]) {
            $definition = $this->personal(preview: false);
            $instance = $this->begin($definition);
            $lose();

            $instance = $this->drive($instance);

            $this->assertSame([ProcessInstance::PAUSED, __('processes.messages.'.trim($message))], [$instance->status, $instance->message]);
            $this->assertSame(0, ProcessStep::query()->where('process_instance_id', $instance->id)->count(), 'Kein Schritt lief ohne die Person.');
            $this->assertNotNull($instance->expires_at);

            $regain();
            $this->owner = User::query()->findOrFail($this->owner->id);
            $this->actingAs($this->owner);
            $instance = $this->drive(app(ProcessService::class)->resume($instance, $this->owner));

            $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
            $this->assertSame(0, $this->value('R-1', 'mahnstufe'), 'Für die Eigentümerin unsichtbar.');
            $this->set('R-2', 2);
        }
    }

    /** Nach dem Warten auf eine Arbeit weckt niemand Bestimmtes: Weiter läuft er trotzdem als seine Eigentümerin. */
    public function test_after_waiting_for_a_work_item_it_still_acts_as_its_owner(): void
    {
        $this->table()->update(['export_enabled' => true]);
        $document = $this->document(preview: false);
        array_unshift($document['steps'], ['id' => 'export', 'block' => 'command', 'command' => ProcessFormat::EXPORT_START, 'table' => 'rechnungen', 'wait' => true]);

        $instance = $this->drive($this->begin($this->personal($document)));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertSame(1, $instance->counter()['hits'] ?? null);
    }

    public function test_permanent_deletion_removes_definitions_schedule_and_open_instances_but_keeps_the_log(): void
    {
        $definition = $this->personal();
        $task = $this->schedule($definition);
        $done = $this->confirm($this->drive($this->begin($definition)), [], $this->owner);
        $waiting = $this->drive($this->begin($definition));
        $this->assertSame([ProcessInstance::DONE, ProcessInstance::WAITING], [$done->status, $waiting->status]);
        $shared = $this->define($this->dunning());

        $this->owner->delete();
        $this->owner->forceDelete();

        $this->assertNull(ProcessDefinition::query()->find($definition->id));
        $this->assertNull(ScheduledTask::query()->find($task->id));
        $this->assertSame([ProcessInstance::CANCELLED, __('processes.messages.owner_deleted')], [$waiting->refresh()->status, $waiting->message]);
        $this->assertSame(ProcessInstance::DONE, $done->refresh()->status);
        $this->assertTrue(ProcessStep::query()->where('process_instance_id', $done->id)->exists());
        $this->assertNull((new ProcessUndo($done))->problem($this->admin), 'Zurücknehmen kann die Verwaltung.');
        $this->assertTrue($shared->refresh()->is_active);
    }

    public function test_an_open_request_stays_decidable_in_the_trash_and_the_copy_survives_permanent_deletion(): void
    {
        $definition = $this->personal();
        $this->actingAs($this->owner);
        app(ProcessRequests::class)->request($definition, $this->owner, null);
        $this->owner->delete();
        $this->actingAs($this->admin);

        $copy = app(ProcessRequests::class)->accept($definition->refresh(), $this->admin);
        $this->owner->forceDelete();

        $this->assertNull(ProcessDefinition::query()->find($definition->id));
        $this->assertNull($copy->refresh()->owner_id);
        $this->assertNotNull($copy->latestVersion());
    }

    public function test_the_dialogs_name_only_the_number(): void
    {
        $definition = $this->personal();
        $this->drive($this->begin($definition));
        app(ProcessRequests::class)->request($definition, $this->owner, null);
        $this->actingAs($this->admin);
        $list = trans_choice('users.personal.runs', 1, ['count' => 1]);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$this->owner->id])
            ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertMountedActionModalSee(__('users.personal.trashing', ['list' => $list]))
            ->assertMountedActionModalDontSee('Mahnen');

        Livewire::test(EditUser::class, ['record' => $this->owner->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(__('users.personal.trashing', ['list' => $list]))
            ->callMountedAction();
        $this->assertSoftDeleted($this->owner);

        $trashed = Livewire::test(EditUser::class, ['record' => $this->owner->getRouteKey()]);
        $trashed->mountAction(RestoreAction::class)
            ->assertMountedActionModalSee(__('users.personal.restoring', ['list' => $list]))
            ->unmountAction();
        $trashed->mountAction(ForceDeleteAction::class)
            ->assertMountedActionModalSee([__('users.personal.erasing', ['list' => $list]), '1 offene Instanz wird abgebrochen.', '1 offener Antrag'])
            ->callMountedAction();
        $this->assertNull(ProcessDefinition::query()->find($definition->id));

        Livewire::test(EditUser::class, ['record' => User::factory()->create()->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalDontSee(__('users.personal.heading'));
    }

    public function test_an_orphaned_run_never_starts(): void
    {
        $definition = $this->orphan();
        $this->assertFalse($definition->isPersonal());

        try {
            app(ProcessService::class)->start($definition, [], $this->admin);
            $this->fail('Ein verwaister Lauf darf nicht starten.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString(__('processes.approval.not_approved'), $e->getMessage());
        }

        $definition->update(['is_active' => true]);
        $run = app(TaskRunner::class)->run($this->schedule($definition), TaskRun::SCHEDULE);

        $this->assertSame(ScheduledTask::FAILED, $run->status);
        $this->assertSame(0, $definition->instances()->count());
    }

    public function test_the_migration_removes_orphans_and_touches_nothing_else(): void
    {
        $approved = $this->define($this->dunning(['key' => 'fuer_alle']));
        $draft = $this->define($this->dunning(['key' => 'entwurf']), approve: false);
        // Die freigebende Person gibt es nicht mehr: bleibt ein Lauf für alle.
        $approved->currentVersion()?->update(['approved_by' => null]);
        $personal = $this->personal();
        $orphan = $this->orphan();
        $task = $this->schedule($orphan);
        $instance = ProcessInstance::query()->create(['process_definition_id' => $orphan->id, 'process_version_id' => $orphan->currentVersion()?->id, 'app_id' => $orphan->app_id,
            'origin' => ProcessInstance::MANUAL, 'status' => ProcessInstance::WAITING, 'position' => ['index' => 1, 'hit' => 0], 'params' => [], 'limits' => [], 'counters' => []]);
        // Speichern eines verwaisten Laufs legte ihm ein Recht an, wie einem Lauf für alle.
        ProcessPermissions::sync($orphan);
        $adopted = $this->orphan();
        ProcessVersion::query()->create(['process_definition_id' => $adopted->id, 'version' => 2, 'definition' => $this->document(), 'created_by' => $this->admin->id]);

        (require database_path(self::MIGRATION))->up();

        $this->assertNull(ProcessDefinition::query()->find($orphan->id));
        $this->assertNull(ScheduledTask::query()->find($task->id));
        $this->assertFalse(Permission::query()->where('name', $orphan->runPermission())->exists());
        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $adopted->refresh();
        $this->assertSame([false, null, 2], [$adopted->is_active, $adopted->current_version, $adopted->versions()->count()]);

        foreach ([$approved, $draft, $personal] as $kept) {
            $now = $kept->fresh();
            $this->assertSame([$kept->is_active, $kept->current_version, $kept->owner_id], [$now?->is_active, $now?->current_version, $now?->owner_id]);
        }
    }

    /** @return array<string, mixed> */
    private function document(bool $preview = true): array
    {
        $document = $this->dunning(['limits' => ['max_records' => 100]]);
        unset($document['effect']);

        if (! $preview) {
            array_splice($document['steps'], 1, 1);
        }

        return $document;
    }

    /** @param  array<string, mixed>|null  $document */
    private function personal(?array $document = null, bool $preview = true): ProcessDefinition
    {
        $definition = app(PersonalProcesses::class)->create($this->owner, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $document ?? $this->document($preview));
        $this->assertSame(1, $definition->current_version);
        $definition->update(['is_active' => true]);

        return $definition->refresh();
    }

    /** Lauf, wie ihn das endgültige Löschen bis v0.19 zurückliess. */
    private function orphan(): ProcessDefinition
    {
        $definition = $this->personal();
        DB::table('process_definitions')->where('id', $definition->id)->update(['owner_id' => null]);
        DB::table('process_versions')->where('process_definition_id', $definition->id)->update(['created_by' => null]);

        return $definition->refresh();
    }

    private function schedule(ProcessDefinition $definition): ScheduledTask
    {
        ScheduledTask::query()->create(['type' => 'process_start', 'parameters' => ['definition' => $definition->uuid], 'frequency' => 'daily', 'at_time' => '06:00']);

        return app(ProcessSchedule::class)->tasksOf($definition)->sole();
    }

    /** Starten, ohne die Arbeit zu treiben. */
    private function begin(ProcessDefinition $definition): ProcessInstance
    {
        $this->actingAs($this->owner);
        $instance = app(ProcessService::class)->start($definition, ['stichtag' => '2026-12-06'], $this->owner);
        auth()->forgetGuards();

        return $instance;
    }

    private function set(string $nummer, int $stufe): void
    {
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
        $this->actingAs($this->admin);
        app(RecordWriter::class)->update($record, ['mahnstufe' => $stufe]);
    }
}
