<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\ProcessInstances\Actions\SaveForMeAction;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Livewire\ProcessInstanceMonitor;
use App\Models\Activity;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Processes\AdHocActor;
use App\Processes\HumanTasks;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Prozesse als Vorschlag des Assistenten (B-051 P6a.2a, PROCESSES.md §6.5, §11, Fragen 31 und 34): Warten und Schritte
 * für Menschen in einer flüchtigen Instanz, Haltepunkt Pflicht nach einem Wartepunkt, Pflichtgrenze „Laufzeit bis“, die
 * Person handelt nach jedem Wartepunkt weiter und wird festgehalten, wenn ihr Konto oder Recht fehlt oder die Laufzeit um
 * ist.
 */
class AssistantProcessProposalTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_the_validator_takes_processes_with_waits_and_tasks_for_the_person_only(): void
    {
        $this->assertSame([], $this->codes($this->reminder()));

        $this->assertContains('processes.proposal_trigger', $this->codes([...$this->reminder(), 'trigger' => ['on' => 'record', 'table' => 'rechnungen']]));
        $this->assertContains('processes.proposal_key', $this->codes([...$this->reminder(), 'effect' => []]));
        $this->assertContains('processes.proposal_key', $this->codes([...$this->reminder(), 'schedule' => ['every' => 'day']]));
        $this->assertContains('processes.proposal_param', $this->codes([...$this->reminder(), 'params' => [['name' => 'stichtag', 'type' => 'date']]]));

        $toRole = $this->reminder([
            ['id' => 'frage', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Buchhaltung'], 'title' => 'Mahnen?', 'as' => 'ok'],
        ]);
        $this->assertSame(['processes.proposal_to'], $this->codes($toRole));

        // Persönliche Prozesse gibt es noch nicht (später); für alle bleibt die Prüfung wie bisher.
        $this->assertContains('processes.kind_later', array_column(app(ProcessValidator::class)->validate($this->reminder(), $this->appId(), personal: true)->errors, 'code'));
    }

    public function test_a_sensitive_step_after_a_wait_needs_an_approval_by_the_person_before_it(): void
    {
        $delete = ['id' => 'loeschen', 'block' => 'command', 'command' => 'record.delete', 'table' => 'rechnungen', 'record' => 'param(rechnung)'];

        // Vor dem ersten Wartepunkt deckt das Häkchen der Freigabe den Schritt.
        $this->assertSame([], $this->codes($this->reminder([$delete, ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]]])));

        $after = $this->reminder([['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]], $delete]);
        $errors = app(ProcessValidator::class)->validate($after, $this->appId(), proposal: true)->errors;
        $this->assertSame([['steps[1]', 'processes.proposal_hold_point']], array_map(static fn (array $e): array => [$e['path'], $e['code']], $errors));

        $approved = $this->reminder([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'frage', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Löschen?', 'as' => 'ok'],
            ['id' => 'pruefen', 'block' => 'if', 'condition' => '@ok.approved', 'then' => [$delete]],
        ]);
        $this->assertSame([], $this->codes($approved));
    }

    public function test_a_process_proposal_tries_its_first_piece_and_keeps_nothing(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->reminder([
            ['id' => 'jetzt', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'spaeter', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '5']],
        ]));

        $this->assertSame([ProcessInstance::PROPOSED, []], [$instance->status, $instance->hitVersions()]);
        $this->assertEquals(['path' => [0]], (array) $instance->position);
        $trial = (array) ((array) $instance->proposal)['trial'];
        $this->assertSame([true, true, 1], [$trial['waiting'], $trial['stopped'], $trial['records']]);
        // Vorgabe: je schreibendem Befehl einer, mindestens was der Probelauf schrieb.
        $this->assertSame(['max_records' => 2], (array) $instance->limits);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
    }

    public function test_after_a_wait_the_process_acts_as_the_person_who_approved_whoever_wakes_it(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder()), $user);

        $this->assertSame(ProcessInstance::WAITING, $instance->status, (string) $instance->message);
        $this->assertTrue($instance->run_until?->between(now()->addDays(29), now()->addDays(31)));

        auth()->logout();
        $this->travel(3)->days();
        $this->assertCount(1, app(ProcessService::class)->wakeDue());
        $instance->refresh();

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        $activity = Activity::query()->where('subject_id', $this->invoices['R-1'])->where('event', 'updated')->latest('id')->firstOrFail();
        $this->assertSame([$user->id, 'assistant:'.$instance->uuid], [$activity->causer_id, $activity->properties['run'] ?? null]);
    }

    public function test_run_until_is_mandatory_at_most_thirty_days(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->reminder());

        try {
            app(ProcessService::class)->approve($instance, $user, runUntil: CarbonImmutable::now()->addDays(40));
            $this->fail('Mehr als 30 Tage sind nicht erlaubt.');
        } catch (FieldRuleException $e) {
            $this->assertSame(['processes.run_until_invalid', 'run_until'], [$e->errorCode, $e->field]);
        }

        $instance = $this->approve($instance->refresh(), $user, runUntil: CarbonImmutable::now()->addDays(5));
        $this->assertTrue($instance->run_until?->isSameDay(now()->addDays(5)));
    }

    public function test_a_person_without_the_right_is_held_and_continues_after_regaining_it(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder()), $user);
        $role = $user->roles()->firstOrFail();
        $role->revokePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh() ?? $user;
        auth()->logout();

        $this->travel(3)->days();
        app(ProcessService::class)->wakeDue();
        $instance->refresh();

        $this->assertSame([ProcessInstance::WAITING, AdHocActor::RIGHTS], [$instance->status, $instance->approval_hold]);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
        $this->assertContains(__('processes.notifications.adhoc_held', ['name' => 'Erinnern']), $this->titles($user));
        // Festgehalten wird nicht mehr geweckt.
        $this->assertSame([], app(ProcessService::class)->wakeDue());

        try {
            app(ProcessService::class)->extend($instance, $user, CarbonImmutable::now()->addDays(3));
            $this->fail('Ohne Recht lässt sich nicht weiterführen.');
        } catch (AuthorizationException) {
            $this->assertSame(AdHocActor::RIGHTS, $instance->refresh()->approval_hold);
        }

        $role->givePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh() ?? $user;
        $this->actingAs($user);
        app(ProcessService::class)->extend($instance, $user, CarbonImmutable::now()->addDays(3));
        $instance = $this->drive($instance->refresh());

        $this->assertSame([ProcessInstance::DONE, null], [$instance->status, $instance->approval_hold], (string) $instance->message);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
    }

    public function test_a_deactivated_person_holds_the_instance_and_management_hears_of_it(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder()), $user);
        $user->update(['is_active' => false]);
        auth()->logout();

        $this->travel(3)->days();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(AdHocActor::INACTIVE, $instance->refresh()->approval_hold);
        $this->assertContains(__('processes.notifications.adhoc_held', ['name' => 'Erinnern']), $this->titles($manager));
        $this->assertNotContains(__('processes.notifications.adhoc_held', ['name' => 'Erinnern']), $this->titles($user->refresh()));
    }

    public function test_at_run_until_the_instance_is_held_and_the_person_extends_it(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 20]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
        ])), $user, runUntil: CarbonImmutable::now()->addDays(10));
        auth()->logout();

        $this->travel(11)->days();
        $this->assertSame(1, AdHocActor::holdExpired());
        $instance->refresh();
        $this->assertSame([ProcessInstance::WAITING, AdHocActor::RUN_UNTIL], [$instance->status, $instance->approval_hold]);

        try {
            app(ProcessService::class)->extend($instance, $user, CarbonImmutable::now()->addDays(31));
            $this->fail('Höchstens 30 Tage ab heute.');
        } catch (FieldRuleException) {
            $this->assertSame(AdHocActor::RUN_UNTIL, $instance->refresh()->approval_hold);
        }

        $this->actingAs($user);
        app(ProcessService::class)->extend($instance, $user, CarbonImmutable::now()->addDays(20));
        $this->assertSame([ProcessInstance::WAITING, null], [$instance->refresh()->status, $instance->approval_hold]);

        auth()->logout();
        $this->travel(10)->days();
        app(ProcessService::class)->wakeDue();
        $this->assertSame([ProcessInstance::DONE, 1], [$instance->refresh()->status, $this->value('R-1', 'mahnstufe')]);
    }

    /** Live-Probe P6a.2a, Beispiel 5: Ein To-do bleibt in SAFT wie eine Mitteilung, kein Haltepunkt und kein Häkchen. */
    public function test_a_task_after_a_wait_needs_no_hold_point_and_no_checkbox(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->reminder([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 7]],
            ['id' => 'aufgabe', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Instrument prüfen'],
        ]));

        $this->assertSame([[], []], [((array) $instance->proposal)['risky'], ((array) $instance->proposal)['validation']['errors']]);
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])->assertDontSeeHtml('data-proposal-risky');
    }

    public function test_a_task_for_the_person_waits_and_the_process_continues_as_her(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder([
            ['id' => 'frage', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Rechnung {{param(rechnung).nummer}} mahnen?', 'as' => 'ok', 'record' => 'param(rechnung)'],
            ['id' => 'pruefen', 'block' => 'if', 'condition' => '@ok.approved', 'then' => [
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ]],
        ])), $user);

        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame([HumanTask::APPROVE, 'Rechnung R-1 mahnen?'], [$task->kind, $task->displayTitle()]);
        // Der einmalige Prozess nennt den Datensatz der Aufgabe (B-298/E1): „Meine Aufgaben“ verlinkt ihn.
        $this->assertSame([$this->table()->id, (string) $this->invoices['R-1']], [$task->record_table_id, $task->record_key]);

        app(HumanTasks::class)->complete($task, $user, ['approved' => true]);

        $this->assertSame([ProcessInstance::DONE, 1], [$instance->refresh()->status, $this->value('R-1', 'mahnstufe')], (string) $instance->message);
    }

    public function test_a_proposal_calls_only_processes_the_person_may_start(): void
    {
        $callee = $this->processForAll();
        $calling = $this->reminder([['id' => 'aufrufen', 'block' => 'call', 'process' => 'nachfassen', 'wait' => false]]);
        $user = $this->assistantUser();

        try {
            $this->propose($user, $calling);
            $this->fail('Ohne Startrecht kein Aufruf.');
        } catch (AuthorizationException $e) {
            $this->assertSame(__('processes.errors.call_start', ['name' => 'Nachfassen']), $e->getMessage());
        }

        $user->roles()->firstOrFail()->givePermissionTo($callee->runPermission());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh() ?? $user;
        $instance = $this->approve($this->propose($user, $calling), $user);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(1, ProcessInstance::query()->where('caller_id', $instance->id)->where('process_definition_id', $callee->id)->count());
    }

    public function test_an_open_process_of_the_assistant_keeps_the_fields_it_uses(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
        ])), $user);
        $this->actingAs($this->admin);
        $field = $this->table()->fields->firstWhere('name', 'gebuehr');
        $this->service()->updateField($field, ['is_active' => false]);

        try {
            $this->service()->dropField($field->refresh(), 'gebuehr');
            $this->fail('Das Löschen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(__('tables.errors.used_by_adhoc_instance', ['name' => 'gebuehr', 'process' => 'Erinnern']), $e->getMessage());
        }

        app(ProcessService::class)->cancel($instance->refresh(), $user);
        $this->actingAs($this->admin);
        $this->service()->dropField($field->refresh(), 'gebuehr');
        $this->assertNull($this->table()->fields->firstWhere('name', 'gebuehr'));
    }

    public function test_renaming_a_field_rewrites_the_definition_of_an_open_process_of_the_assistant(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
        ])), $user);
        $this->actingAs($this->admin);

        // B-142 P5.2 (Nr. 98): Die eingefrorene Definition der Instanz führt SAFT nach, wie die Versionen.
        $this->service()->updateField($this->table()->fields->firstWhere('name', 'mahnstufe'), ['name' => 'stufe']);

        $this->assertSame(['stufe' => 'param(rechnung).stufe + 1'], $instance->refresh()->document()['steps'][1]['values']);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);
    }

    /**
     * Prozess „Erinnern“: wartet zwei Tage und erhöht dann die Mahnstufe der gewählten Rechnung.
     *
     * @param  list<array<string, mixed>>|null  $steps
     * @return array<string, mixed>
     */
    public function test_the_page_shows_a_process_proposal_and_approves_it_with_run_until(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->reminder());
        $default = AdHocActor::defaultRunUntil()->toDateString();

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSee(__('processes.ui.proposal.description_process'))
            ->assertSee(trans_choice('processes.ui.proposal.trial_process', 0, ['count' => 0]))
            ->assertSee(__('processes.ui.proposal.trial_waiting'))
            ->assertDontSeeHtml('data-proposal-trial-stopped')
            ->assertSee(__('processes.ui.proposal.approval_description_process'))
            ->assertSet('runUntil', $default)
            ->set('runUntil', CarbonImmutable::now()->addDays(40)->toDateString())
            ->call('approve')
            ->assertHasErrors('runUntil')
            ->set('runUntil', CarbonImmutable::now()->addDays(10)->toDateString())
            ->call('approve')
            ->assertHasNoErrors()
            ->assertNotified(__('processes.ui.proposal.approved_process'));

        $instance = $this->drive($instance->refresh());
        $this->assertSame([ProcessInstance::WAITING, CarbonImmutable::now()->addDays(10)->endOfDay()->toDateTimeString()], [$instance->status, $instance->run_until?->toDateTimeString()]);
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])->assertSeeHtml('data-process-run-until')->assertSeeHtml('data-process-extend');

        // Kein „Für mich speichern“ für Prozesse (Entscheid F5); die Liste nennt die Art.
        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])->assertActionHidden(TestAction::make(SaveForMeAction::NAME));
        Livewire::test(ListAssistantRuns::class)->assertCanSeeTableRecords([$instance])
            ->assertTableColumnStateSet('kind', __('processes.monitoring.kinds.process'), $instance);
    }

    public function test_the_processes_list_leads_to_the_proposals_filtered_by_kind(): void
    {
        $user = $this->assistantUser();
        $process = $this->propose($user, $this->reminder());
        $run = app(ProcessService::class)->propose($user, $this->appId(), [
            'format' => 'saft-process/1', 'kind' => 'run', 'name' => ['de' => 'Mahnen'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']]]],
            ],
        ]);
        $this->actingAs($this->admin);

        Livewire::test(ListProcesses::class)
            ->assertSeeHtml('data-run-tab="processes"')
            ->assertSeeHtml('from=processes')
            ->assertSee(trans_choice('processes.ui.assistant_runs.proposed_badge', 1, ['count' => 1]));

        Livewire::withQueryParams(['from' => 'processes'])->test(ListAssistantRuns::class)
            ->assertSeeHtml('data-run-tab="processes"')
            ->assertCanSeeTableRecords([$process])
            ->assertCanNotSeeTableRecords([$run]);
        Livewire::withQueryParams(['from' => 'runs'])->test(ListAssistantRuns::class)
            ->assertSeeHtml('data-run-tab="runs"')
            ->assertCanSeeTableRecords([$run])
            ->assertCanNotSeeTableRecords([$process]);
        Livewire::test(ListAssistantRuns::class)->removeTableFilter('kind')->assertCanSeeTableRecords([$run, $process]);
    }

    public function test_the_page_holds_an_instance_without_rights_and_the_person_continues_it(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user, $this->reminder()), $user);
        $role = $user->roles()->firstOrFail();
        $role->revokePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user->fresh());

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-held-adhoc')
            ->assertSee(__('processes.status.held_adhoc'))
            ->assertSee(__('processes.approval.actor_rights'));
        $this->assertSame(AdHocActor::RIGHTS, $instance->refresh()->approval_hold);

        $role->givePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user->fresh());

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->callAction(TestAction::make('extend'), ['until' => CarbonImmutable::now()->addDays(5)->toDateString()])
            ->assertNotified(__('processes.ui.extend.done_held'))
            ->assertDontSeeHtml('data-process-held-adhoc');
        $this->assertSame([ProcessInstance::WAITING, null], [$instance->refresh()->status, $instance->approval_hold]);
    }

    private function reminder(?array $steps = null): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'name' => ['de' => 'Erinnern', 'en' => 'Remind'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => $steps ?? [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ],
        ];
    }

    /** @return list<string> */
    private function codes(array $document): array
    {
        return array_column(app(ProcessValidator::class)->validate($document, $this->appId(), proposal: true)->errors, 'code');
    }

    private function appId(): int
    {
        return (int) $this->table()->app_id;
    }

    private function assistantUser(): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data'], 'Sekretariat');
    }

    private function propose(User $user, array $document): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, $this->appId(), $document, null, null, ['rechnung' => $this->invoices['R-1']]);
    }

    private function approve(ProcessInstance $instance, User $user, ?CarbonImmutable $runUntil = null): ProcessInstance
    {
        $this->actingAs($user);

        return $this->drive(app(ProcessService::class)->approve($instance, $user, runUntil: $runUntil));
    }

    /** Prozess „Nachfassen“ für alle, von Hand, ohne Parameter: eine Mitteilung an die startende Person. */
    private function processForAll(): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->appId(), 'key' => 'nachfassen', 'kind' => 'process', 'name' => ['de' => 'Nachfassen']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'nachfassen', 'trigger' => ['on' => 'manual'],
            'effect' => [['command' => 'notify']],
            'steps' => [['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Nachfassen']],
        ]]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }
}
