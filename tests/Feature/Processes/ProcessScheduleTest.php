<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Tasks\TaskRunner;
use App\Tasks\Types\ProcessStartTask;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * Zeitplan (B-142 P1b.1, PROCESSES.md §8.5): Aufgabenart „Prozess starten“ für Läufe für alle (ohne Person, deklarierte
 * Wirkung) und persönliche Läufe (als Eigentümerin, mit ihren Zeilenrechten), Überspringen mit Begründung,
 * `schedule.preview` wait/skip, Web-Cron, Zeitplan an der Definition, Ruhen beim Abschalten, Löschen mit dem Lauf.
 */
class ProcessScheduleTest extends ProcessTestCase
{
    private const string TOKEN = 'process-schedule-web-cron-token-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        // Stichtag (Vorgabe today()) 06.12.2026: R-1 und R-2 sind fällig, R-5 hat schon Stufe 3, R-4 ist nicht überfällig.
        $this->travelTo(now()->setTimezone((string) config('app.timezone'))->setDate(2026, 12, 6)->setTime(5, 0));
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_a_run_for_everyone_starts_without_a_person_with_the_declared_effect_and_the_defaults(): void
    {
        $definition = $this->define($this->dunning(['schedule' => ['preview' => 'skip']]));

        $run = $this->runTask($this->scheduleFor($definition));

        $this->assertSame(ScheduledTask::SUCCESS, $run->status, (string) $run->message);
        $instance = $this->drive($this->instanceOf($definition));
        $this->assertSame([ProcessInstance::SCHEDULE, null, ['gebuehr' => '5', 'stichtag' => '2026-12-06']], [$instance->origin, $instance->user_id, $this->sorted((array) $instance->params)]);
        $this->assertNull(WorkItem::query()->findOrFail($instance->work_item_id)->user_id);
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([1, 3, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-5', 'mahnstufe')]);
        $this->assertSame($instance->uuid, $run->result['instance'] ?? null);
        // Die Vorschau entfällt und steht im Protokoll.
        $step = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'vorschau')->sole();
        $this->assertSame([ProcessStep::SKIPPED, 'processes.preview_scheduled'], [$step->status, $step->error_code]);
    }

    #[CoversReadSite('app/Processes/ProcessRunner.php')]
    public function test_a_personal_run_starts_as_its_owner_with_her_row_access(): void
    {
        $owner = $this->owner();
        // Die Eigentümerin sieht nur Rechnungen ab Mahnstufe 2: R-2 (2) und R-5 (3), nicht R-1 (0).
        RowRestriction::query()->create(['role_id' => Role::query()->where('name', 'Buchhaltung')->sole()->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);
        $definition = $this->personal($owner, ['schedule' => ['preview' => 'skip']]);

        $run = $this->runTask($this->scheduleFor($definition));

        $this->assertSame(ScheduledTask::SUCCESS, $run->status, (string) $run->message);
        $instance = $this->drive($this->instanceOf($definition));
        $this->assertSame([ProcessInstance::SCHEDULE, $owner->id], [$instance->origin, $instance->user_id]);
        $this->assertSame($owner->id, WorkItem::query()->findOrFail($instance->work_item_id)->user_id);
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_the_task_skips_with_a_reason(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $task = $this->scheduleFor($definition);
        $skipped = function (string $message) use ($task, $definition): void {
            $count = $definition->instances()->count();
            $run = $this->runTask($task);
            $this->assertSame([ScheduledTask::SKIPPED, $message], [$run->status, $run->message]);
            $this->assertSame($count, $definition->instances()->count());
        };
        $name = ['name' => $definition->displayName()];

        $definition->update(['is_active' => false]);
        $skipped(__('tasks.results.process_inactive', $name));
        $definition->update(['is_active' => true]);

        $owner->update(['is_active' => false]);
        $skipped(__('tasks.results.process_owner_inactive', $name));
        $owner->update(['is_active' => true]);

        $owner->roles()->sole()->revokePermissionTo(ProcessPermissions::OWN);
        $skipped(__('tasks.results.process_owner_right', [...$name, 'user' => $owner->name]));
        $owner->roles()->sole()->givePermissionTo(ProcessPermissions::OWN);

        // Ohne schedule.preview wartet die Instanz; der nächste Termin findet sie offen.
        $this->assertSame(ScheduledTask::SUCCESS, $this->runTask($task)->status);
        $open = $this->drive($this->instanceOf($definition));
        $this->assertSame(ProcessInstance::WAITING, $open->status);
        $skipped(__('tasks.results.process_open', [...$name, 'open' => $open->startedBy()]));
    }

    public function test_with_wait_the_instance_waits_and_the_administration_or_the_owner_is_told(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        $other = $this->person(self::dataRights('view'), 'Lesen');
        $definition = $this->define($this->dunning(['schedule' => ['preview' => 'wait']]));

        $this->runTask($this->scheduleFor($definition));
        $instance = $this->drive($this->instanceOf($definition));

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $title = __('processes.notifications.scheduled_waiting', ['name' => $definition->displayName()]);
        $this->assertContains($title, $this->titles($manager));
        $this->assertContains($title, $this->titles($this->admin));
        $this->assertNotContains($title, $this->titles($other));

        $this->assertSame(ProcessInstance::DONE, $this->confirm($instance, [], $manager)->status);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));

        // Persönlicher Lauf: nur die Eigentümerin, nicht die Verwaltung.
        $owner = $this->owner();
        $personal = $this->personal($owner);
        $this->runTask($this->scheduleFor($personal));
        $this->assertSame(ProcessInstance::WAITING, $this->drive($this->instanceOf($personal))->status);
        $title = __('processes.notifications.scheduled_waiting', ['name' => $personal->displayName()]);
        $this->assertContains($title, $this->titles($owner));
        $this->assertNotContains($title, $this->titles($manager));
    }

    public function test_the_validator_knows_only_preview_wait_or_skip(): void
    {
        $validator = app(ProcessValidator::class);
        $appId = (int) $this->table()->app_id;
        $paths = static fn (array $document): array => array_column(array_filter($validator->validate($document, $appId)->errors, static fn (array $error): bool => $error['code'] === 'processes.schedule'), 'path');

        $this->assertSame([], $paths($this->dunning(['schedule' => ['preview' => 'skip']])));
        $this->assertSame([], $paths($this->dunning(['schedule' => ['preview' => 'wait']])));
        $this->assertSame(['schedule.preview'], $paths($this->dunning(['schedule' => ['preview' => 'later']])));
        $this->assertSame(['schedule.at'], $paths($this->dunning(['schedule' => ['at' => '06:00']])));
        $this->assertSame(['schedule'], $paths($this->dunning(['schedule' => 'skip'])));
    }

    public function test_the_web_cron_starts_and_drives_a_due_run(): void
    {
        config(['tasks.web_cron.token' => self::TOKEN]);
        $definition = $this->define($this->dunning(['schedule' => ['preview' => 'skip']]));
        $task = $this->scheduleFor($definition);
        $task->forceFill(['next_run_at' => now()->subMinute()])->saveQuietly();
        auth()->guard()->forgetUser();

        $this->get('/web-cron?token='.self::TOKEN)->assertOk()->assertJson(['tasks' => 1, 'failed' => 0]);
        $this->assertSame(ProcessInstance::RUNNING, $this->instanceOf($definition)->status);

        // Eine neue Arbeit übernimmt der Web-Cron erst nach work.takeover_seconds (eine offene Seite könnte sie treiben):
        // der nächste Aufruf treibt den Lauf zu Ende.
        $this->travel(1)->minutes();
        $this->get('/web-cron?token='.self::TOKEN)->assertOk()->assertJson(['tasks' => 0, 'failed' => 0, 'work' => 1]);

        $this->assertSame(ProcessInstance::DONE, $this->instanceOf($definition)->status);
        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_the_owner_sets_the_schedule_on_the_run_without_task_rights(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $this->assertFalse($owner->can('create', ScheduledTask::class));
        $this->actingAs($owner);

        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionVisible('schedule')
            ->callAction('schedule', data: ['frequency' => 'weekly', 'at_time' => '07:30', 'weekday' => 1, 'is_active' => true])
            ->assertHasNoActionErrors();

        $task = app(ProcessSchedule::class)->personalTask($definition);
        $this->assertNotNull($task);
        $this->assertSame([ProcessStartTask::KEY, $owner->id, $definition->app_id, 'weekly', '07:30', 1, true], [$task->type, $task->created_by, $task->app_id, $task->frequency, $task->at_time, $task->weekday, $task->is_active]);
        $this->assertSame('2026-12-07 07:30', $task->next_run_at?->setTimezone((string) config('app.timezone'))->format('Y-m-d H:i'));

        // Ändern legt keine zweite Aufgabe an.
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->callAction('schedule', data: ['frequency' => 'daily', 'at_time' => '06:00', 'is_active' => true]);
        $this->assertSame(['daily', null], [$task->refresh()->frequency, $task->weekday]);
        $this->assertCount(1, app(ProcessSchedule::class)->tasksOf($definition));

        // Wer die Läufe der App verwaltet, sieht den Zeitplan, setzt ihn aber nicht.
        $this->actingAs($this->admin);
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionHidden('schedule')
            ->assertSee(__('processes.ui.schedule.line', ['schedule' => $task->schedule()->describe(), 'next' => '06.12.2026 06:00']));

        // Abschalten lässt den Zeitplan ruhen, Löschen des Laufs löscht ihn.
        app(ProcessService::class)->deactivate($definition, $this->admin);
        $this->assertFalse($task->refresh()->is_active);
        $definition->delete();
        $this->assertFalse(ScheduledTask::query()->whereKey($task->id)->exists());
    }

    public function test_the_task_for_everyone_belongs_to_the_app_of_the_run(): void
    {
        $definition = $this->define($this->dunning());
        $task = $this->scheduleFor($definition);

        $this->assertSame([$definition->app_id, 'Mahnlauf'], [$task->app_id, $task->description()]);
        $this->assertSame([$task->id], app(ProcessSchedule::class)->tasksOf($definition)->pluck('id')->all());
    }

    private function scheduleFor(ProcessDefinition $definition): ScheduledTask
    {
        return ScheduledTask::query()->create([
            'type' => ProcessStartTask::KEY,
            'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid],
            'frequency' => 'daily',
            'at_time' => '06:00',
        ]);
    }

    private function runTask(ScheduledTask $task): TaskRun
    {
        return app(TaskRunner::class)->run($task->refresh(), TaskRun::SCHEDULE);
    }

    private function instanceOf(ProcessDefinition $definition): ProcessInstance
    {
        return $definition->instances()->latest('id')->firstOrFail();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sorted(array $values): array
    {
        ksort($values);

        return $values;
    }

    private function owner(): User
    {
        return $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function personal(User $owner, array $overrides = []): ProcessDefinition
    {
        $document = $this->dunning(['limits' => ['max_records' => 100], ...$overrides]);
        unset($document['effect']);
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $document);
        $definition->update(['is_active' => true]);

        return $definition->refresh();
    }
}
