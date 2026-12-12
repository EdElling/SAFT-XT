<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Apps\AppLock;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\App;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Processes\ApprovalHold;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFlow;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Tasks\Frequency;
use App\Tasks\TaskRunner;
use App\Tasks\TaskSchedule;
use App\Tasks\Types\ProcessResumeTask;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Art „process“ mit Wartepunkt auf Zeit (B-142 P3.1, ARCHITECTURE Nr. 86): Prüfer, ein Stück je Transaktion, Wecken
 * durch die Aufgabenart und von Hand, Akteur nach dem Wartepunkt, Freigabeprüfung, kein Verfall, mehrere Instanzen.
 */
class ProcessFlowTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_a_process_waits_until_the_date_and_the_task_continues_it_without_a_person(): void
    {
        $definition = $this->process($this->followUp());
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        // Fällig am 30.11.2026, nachfassen 10 Tage danach.
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00:00', (string) config('app.timezone')));

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']], $starter);

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame(ProcessInstance::WAITING_TIME, $instance->displayStatus());
        $this->assertSame('2026-12-10 00:00:00', $instance->wake_at?->setTimezone((string) config('app.timezone'))->format('Y-m-d H:i:s'));
        $this->assertNull($instance->expires_at);
        $this->assertSame(0, $this->value('R-4', 'mahnstufe'));

        // Vor der Weckzeit geschieht nichts.
        $this->travelTo(CarbonImmutable::parse('2026-12-09 23:00:00', (string) config('app.timezone')));
        $this->assertSame(0, $this->resumeTask()->result['woken'] ?? null);
        $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);

        $this->travelTo(CarbonImmutable::parse('2026-12-10 00:05:00', (string) config('app.timezone')));
        $run = $this->resumeTask();

        $this->assertSame([ScheduledTask::SUCCESS, 1, [$instance->uuid]], [$run->status, $run->result['woken'] ?? null, $run->result['instances'] ?? null]);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertNull($instance->wake_at);
        $this->assertSame(1, $this->value('R-4', 'mahnstufe'));
        // Nach dem Wartepunkt handelt die deklarierte Wirkung ohne Person: kein Auslöser im Änderungsprotokoll.
        $this->assertNull($this->lastActivity('R-4')?->causer_id);
        $this->assertSame(
            ['warten' => ProcessStep::DONE, 'offen' => ProcessStep::DONE, 'mahnen' => ProcessStep::DONE],
            ProcessStep::query()->where('process_instance_id', $instance->id)->orderBy('id')->pluck('status', 'block')->all(),
        );
        $this->assertSame('then', ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'offen')->sole()->output['branch'] ?? null);
    }

    public function test_a_wait_in_the_past_does_not_stop_and_the_else_branch_ends_the_process(): void
    {
        $definition = $this->process($this->followUp());
        // R-3 ist bezahlt und seit September fällig: kein Halt, Zweig „sonst“.
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-3']]);

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertSame(0, $this->value('R-3', 'mahnstufe'));
        $wait = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'warten')->sole();
        $this->assertSame([ProcessStep::SKIPPED, ProcessFlow::WAIT_ELAPSED], [$wait->status, $wait->error_code]);
        $this->assertSame(['warten', 'offen', 'ende'], ProcessStep::query()->where('process_instance_id', $instance->id)->orderBy('id')->pluck('block')->all());
    }

    public function test_a_definition_has_several_open_instances_and_a_waiting_one_never_expires(): void
    {
        $definition = $this->process($this->followUp(['steps' => [['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 40]], ['id' => 'ende', 'block' => 'end']]]));

        $first = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $second = $this->start($definition, ['rechnung' => $this->invoices['R-2']]);

        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::WAITING], [$first->status, $second->status]);
        $this->assertEqualsWithDelta(now()->addDays(40)->getTimestamp(), $first->wake_at?->getTimestamp(), 5);

        $this->travel(39)->days();
        $this->assertFalse($first->refresh()->expired());
        $this->assertSame(ProcessInstance::WAITING, $first->status);

        $this->travel(2)->days();
        $this->assertCount(2, app(ProcessService::class)->wakeDue());
        $this->assertSame([ProcessInstance::DONE, ProcessInstance::DONE], [$first->refresh()->status, $second->refresh()->status]);
    }

    public function test_a_failing_piece_is_rolled_back_as_a_whole_and_the_managers_are_told_when_nobody_watches(): void
    {
        $definition = $this->process($this->followUp(['steps' => [
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'record' => 'param(rechnung)', 'table' => 'rechnungen', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ['id' => 'stopp', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe >= 0', 'then' => [
                ['id' => 'abbruch', 'block' => 'command', 'command' => 'record.update', 'record' => "'0'", 'table' => 'rechnungen', 'values' => ['mahnstufe' => '9']],
            ]],
        ]]));
        $manager = $this->person([self::manage()], 'Verwaltung');
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->travel(2)->hours();
        auth()->logout();
        $this->assertCount(1, app(ProcessService::class)->wakeDue());

        $this->assertSame(ProcessInstance::FAILED, $instance->refresh()->status);
        // Auch der erste Befehl des Stücks ist nicht geschehen.
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
        $this->assertSame(['abbruch' => ProcessStep::FAILED], ProcessStep::query()->where('process_instance_id', $instance->id)->pluck('status', 'block')->all());
        $this->assertContains(__('processes.notifications.process_failed', ['name' => $definition->displayName()]), $this->titles($manager));
    }

    public function test_fail_ends_the_process_with_its_message_and_keeps_what_the_piece_did(): void
    {
        $definition = $this->process($this->followUp(['steps' => [
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'record' => 'param(rechnung)', 'table' => 'rechnungen', 'values' => ['mahnstufe' => '1']],
            ['id' => 'aus', 'block' => 'fail', 'message' => ['de' => 'Rechnung {{param(rechnung).nummer}} ist gesperrt']],
        ]]));

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame([ProcessInstance::FAILED, 'Rechnung R-1 ist gesperrt'], [$instance->status, $instance->message]);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
    }

    public function test_who_manages_skips_the_rest_of_the_wait_and_others_may_not(): void
    {
        $definition = $this->process($this->followUp());
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00:00', (string) config('app.timezone')));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']], $starter);

        try {
            app(ProcessService::class)->wake($instance, $starter);
            $this->fail('Ohne „verwalten“ lässt sich die Wartezeit nicht überspringen.');
        } catch (AuthorizationException) {
            $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);
        }

        $this->actingAs($this->admin);
        $this->assertTrue(app(ProcessService::class)->wake($instance, $this->admin));

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(1, $this->value('R-4', 'mahnstufe'));
        // Auch von Hand geweckt handelt das Stück ohne Person; die Person, die geweckt hat, bleibt angemeldet.
        $this->assertNull($this->lastActivity('R-4')?->causer_id);
        $this->assertTrue(auth()->user()?->is($this->admin));
        $this->assertSame('manual', ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'warten')->sole()->output['woken'] ?? null);
    }

    public function test_a_held_instance_is_not_woken_until_the_same_version_is_approved_again(): void
    {
        $definition = $this->process($this->followUp());
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00:00', (string) config('app.timezone')));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']]);
        app(ApprovalHold::class)->hold($instance, 'approver_inactive');

        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00:00', (string) config('app.timezone')));
        $this->assertSame([], app(ProcessService::class)->wakeDue());
        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::HELD_WAITING], [$instance->refresh()->status, $instance->displayStatus(true)]);
        $this->assertNull($instance->expires_at);

        app(ApprovalHold::class)->release($definition, $definition->currentVersion());

        // Kein Fortsetzen von Hand: Die Aufgabe weckt beim nächsten Durchgang.
        $this->assertCount(1, app(ProcessService::class)->wakeDue());
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
    }

    public function test_instances_of_a_locked_app_stay_asleep(): void
    {
        $definition = $this->process($this->followUp());
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00:00', (string) config('app.timezone')));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00:00', (string) config('app.timezone')));

        $lock = app(AppLock::class);
        $token = $lock->acquire(App::query()->findOrFail($definition->app_id), AppLock::BACKUP);

        try {
            $this->assertSame([], app(ProcessService::class)->wakeDue());
            $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);

            $this->expectException(BusinessRuleException::class);
            app(ProcessService::class)->wake($instance, $this->admin);
        } finally {
            $lock->release((int) $definition->app_id, $token);
        }
    }

    public function test_a_created_record_stays_a_variable_across_the_wait(): void
    {
        $definition = $this->process($this->followUp([
            'effect' => [['command' => 'record.create', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'params' => [],
            'steps' => [
                ['id' => 'neu', 'block' => 'command', 'command' => 'record.create', 'table' => 'rechnungen', 'as' => 'kopie', 'values' => ['nummer' => "'R-9'", 'mahnstufe' => '0', 'gebuehr' => '0']],
                ['id' => 'warten', 'block' => 'wait', 'for' => ['minutes' => 10]],
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => '@kopie', 'values' => ['mahnstufe' => '@kopie.mahnstufe + 2']],
            ],
        ]));

        $instance = $this->start($definition, []);
        $this->travel(11)->minutes();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(2, (int) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->where('nummer', 'R-9')->sole()->getAttribute('mahnstufe'));
    }

    /** @param  array<string, mixed>  $change */
    #[DataProvider('invalidProcesses')]
    public function test_the_validator_refuses(array $change, string $code, string $path): void
    {
        $errors = app(ProcessValidator::class)->validate($this->followUp($change), (int) $this->table()->app_id)->errors;

        $this->assertContains([$path, 'processes.'.$code], array_map(static fn (array $error): array => [$error['path'], $error['code']], $errors));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2: string}> */
    public static function invalidProcesses(): array
    {
        $steps = static fn (array $block): array => ['steps' => [$block]];

        return [
            'Warten ohne Angabe' => [$steps(['id' => 'w', 'block' => 'wait']), 'wait_one', 'steps[0]'],
            'Warten mit beiden Angaben' => [$steps(['id' => 'w', 'block' => 'wait', 'until' => 'today()', 'for' => ['days' => 1]]), 'wait_one', 'steps[0]'],
            'Dauer keine ganze Zahl' => [$steps(['id' => 'w', 'block' => 'wait', 'for' => ['days' => '3']]), 'wait_for', 'steps[0].for'],
            'Dauer mit zwei Einheiten' => [$steps(['id' => 'w', 'block' => 'wait', 'for' => ['days' => 1, 'hours' => 2]]), 'wait_for', 'steps[0].for'],
            'Zeitpunkt ist kein Datum' => [$steps(['id' => 'w', 'block' => 'wait', 'until' => 'param(rechnung).mahnstufe']), 'invalid_value', 'steps[0].until'],
            'Warten auf einen Datensatz kommt später' => [$steps(['id' => 'w', 'block' => 'wait', 'when' => 'mahnstufe > 1']), 'wait_later', 'steps[0].when'],
            'Auswahl im Prozess kommt später' => [$steps(['id' => 's', 'block' => 'select', 'table' => 'rechnungen', 'as' => 't']), 'block_later', 'steps[0].block'],
            'Schritt für Menschen kommt später' => [$steps(['id' => 'h', 'block' => 'human']), 'block_later', 'steps[0].block'],
            'Abbruch ohne Meldung' => [$steps(['id' => 'f', 'block' => 'fail']), 'text', 'steps[0].message'],
            'Zeitplan' => [['schedule' => ['preview' => 'skip']], 'process_schedule', 'schedule'],
            'Verfall' => [['limits' => ['expire_hours' => 5]], 'process_expire', 'limits.expire_hours'],
            'Wirkung fehlt' => [['effect' => []], 'effect_missing', 'effect'],
        ];
    }

    public function test_a_run_cannot_wait_and_a_personal_process_is_not_possible_yet(): void
    {
        $run = $this->dunning();
        $run['steps'][] = ['id' => 'w', 'block' => 'wait', 'for' => ['days' => 1]];

        $this->assertContains('processes.block_process_only', array_column(app(ProcessValidator::class)->validate($run, (int) $this->table()->app_id)->errors, 'code'));
        $this->assertContains('processes.kind_later', array_column(app(ProcessValidator::class)->validate($this->followUp(), (int) $this->table()->app_id, personal: true)->errors, 'code'));
        $this->assertSame([], app(ProcessValidator::class)->validate($this->followUp(), (int) $this->table()->app_id)->errors);
    }

    public function test_the_schedule_of_the_task_is_every_five_minutes_and_not_selectable(): void
    {
        $schedule = new TaskSchedule(Frequency::EveryMinutes, 0, 0);

        $this->assertSame('2026-12-10 08:05', $schedule->next(CarbonImmutable::parse('2026-12-10 08:02', (string) config('app.timezone')))->format('Y-m-d H:i'));
        $this->assertSame('2026-12-11 00:00', $schedule->next(CarbonImmutable::parse('2026-12-10 23:57', (string) config('app.timezone')))->format('Y-m-d H:i'));
        $this->assertArrayNotHasKey(Frequency::EveryMinutes->value, Frequency::options());
        $this->assertArrayHasKey(Frequency::EveryMinutes->value, Frequency::options(true));
    }

    /**
     * „Rechnung nachfassen“: bis 10 Tage nach Fälligkeit warten; ist sie dann noch offen, die Mahnstufe erhöhen.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function followUp(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'nachfassen',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'until' => 'add_days(param(rechnung).faellig_am, 10)'],
                ['id' => 'offen', 'block' => 'if', 'condition' => "param(rechnung).status = 'offen'",
                    'then' => [['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']]],
                    'else' => [['id' => 'ende', 'block' => 'end']]],
            ],
            ...$overrides,
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function process(array $document): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'process',
            'name' => ['de' => 'Rechnung nachfassen', 'en' => 'Follow up invoice'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    private function resumeTask(): TaskRun
    {
        $task = ScheduledTask::query()->firstOrCreate(['type' => ProcessResumeTask::KEY, 'is_system' => true], ['frequency' => 'every_minutes', 'at_time' => '00:00']);

        return app(TaskRunner::class)->run($task, TaskRun::MANUAL);
    }

    private function lastActivity(string $nummer): ?Activity
    {
        return Activity::query()->where('subject_id', $this->invoices[$nummer])->where('event', 'updated')->latest('id')->first();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }
}
