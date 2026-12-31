<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\Processes\Pages\CreateProcess;
use App\Filament\Resources\ProcessInstances\Actions\SaveForMeAction;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\Pages\ListProcessInstances;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Livewire\ProcessInstanceMonitor;
use App\Models\Activity;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\AdHocActor;
use App\Processes\OneOffDocument;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * „Einmal ausführen“ aus dem Editor ohne KI (B-275/E1, ARCHITECTURE Nr. 117): Geltung und Herkunft getrennt, Recht
 * *Eigene Automatisierungen*, Kennung `process:<uuid>`, Prüfung und Freigabe wie bei einem Vorschlag des Assistenten.
 */
class OneOffRunTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_the_editor_document_loses_only_what_a_definition_needs(): void
    {
        $once = OneOffDocument::from($this->dunning(['schedule' => ['every' => 'day'], 'limits' => ['max_records' => 5]]), ['de' => 'Mahnen']);

        $this->assertSame([OneOffDocument::SCHEDULE, OneOffDocument::LIMITS, OneOffDocument::PREVIEW], $once->dropped);
        $this->assertSame([], array_intersect(['schedule', 'limits', 'effect'], array_keys($once->document)));
        $this->assertSame(['auswahl', 'je_rechnung'], array_column($once->document['steps'], 'id'));
        $this->assertSame(['de' => 'Mahnen'], $once->document['name']);
        $this->assertSame([], app(ProcessValidator::class)->validate($once->document, $this->appId(), proposal: true, once: true)->errors);

        // Die Wirkung allein ist keine Nachricht wert; leere Angaben der Vorlage auch nicht.
        $this->assertSame([], OneOffDocument::from(['effect' => [], 'limits' => [], 'steps' => []])->dropped);
    }

    public function test_only_own_automations_allow_it_neither_managing_nor_the_assistant(): void
    {
        foreach ([[self::manage()], ['assistant.data']] as $i => $rights) {
            $user = $this->person([...$rights, ...self::dataRights('view', 'update')], 'Rolle '.$i);
            $this->actingAs($user);

            try {
                app(ProcessService::class)->proposeOnce($user, $this->appId(), $this->document());
                $this->fail('Ohne Eigene Automatisierungen darf niemand einmal ausführen.');
            } catch (AuthorizationException $e) {
                $this->assertSame(__('processes.errors.run_once'), $e->getMessage());
            }
        }

        $this->assertSame(0, ProcessInstance::query()->count());
    }

    public function test_it_tries_waits_for_approval_and_writes_as_the_person_under_the_process_run(): void
    {
        $user = $this->user();
        $instance = $this->runOnce($user, params: ['stichtag' => '2026-12-06', 'gebuehr' => '7']);

        $this->assertSame([ProcessInstance::PROPOSED, ProcessInstance::MANUAL], [$instance->status, $instance->origin]);
        $this->assertSame([true, false], [$instance->isAdHoc(), $instance->fromAssistant()]);
        $this->assertSame(0, (int) $this->value('R-1', 'mahnstufe'));
        $this->assertSame(['2026-12-06', '7'], [$instance->params['stichtag'], $instance->params['gebuehr']]);

        $instance = $this->approve($instance, $user);
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([1, 7.0], [$this->value('R-1', 'mahnstufe'), (float) $this->value('R-1', 'gebuehr')]);

        $activity = Activity::query()->where('subject_id', $this->invoices['R-1'])->where('event', 'updated')->where('subject_type', 'dynamic:rechnungen')->latest('id')->firstOrFail();
        $this->assertSame([$user->id, 'process', 'process:'.$instance->uuid], [$activity->causer_id, $activity->properties['via'] ?? null, $activity->properties['run'] ?? null]);
    }

    /** Lauf und Rücknahme bleiben bei den Zeilenrechten der Person. */
    public function test_run_and_undo_keep_the_row_access_of_the_person(): void
    {
        $user = $this->user();
        $this->restrict('mahnstufe >= 2');
        $instance = $this->approve($this->runOnce($user), $user);
        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        $item = $this->undo($instance, $user);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([ProcessInstance::UNDONE, 2], [$instance->refresh()->status, $this->value('R-2', 'mahnstufe')]);
    }

    public function test_limits_of_a_proposal_apply_with_clear_messages(): void
    {
        $document = $this->document();
        $document['steps'][1]['do'][] = ['id' => 'brief', 'block' => 'command', 'command' => 'mail', 'to' => ['users' => [$this->admin->id]], 'subject' => 'Mahnung', 'text' => 'Text'];
        $document['steps'][1]['do'][] = ['id' => 'rolle', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Buchhaltung'], 'title' => 'Mahnung'];
        $codes = array_column(app(ProcessValidator::class)->validate($document, $this->appId(), proposal: true, once: true)->errors, 'code');

        $this->assertContains('processes.proposal_mail_users', $codes);
        $this->assertContains('processes.proposal_to', $codes);
        $this->assertNotContains('processes.proposal_param', $codes);

        // Der Assistent bleibt bei Parametern „Datensatz“ (Nr. 53).
        $this->assertContains('processes.proposal_param', array_column(app(ProcessValidator::class)->validate($this->document(), $this->appId(), proposal: true)->errors, 'code'));

        $user = $this->user();
        $this->actingAs($user);
        $this->expectException(BusinessRuleException::class);
        app(ProcessService::class)->proposeOnce($user, $this->appId(), $document);
    }

    public function test_losing_the_right_blocks_the_approval_and_holds_a_waiting_process(): void
    {
        $user = $this->user();
        $proposed = $this->runOnce($user);
        $waiting = $this->approve($this->runOnce($user, $this->waiting()), $user);
        $this->assertSame(ProcessInstance::WAITING, $waiting->status, (string) $waiting->message);

        $role = $user->roles()->firstOrFail();
        $role->revokePermissionTo(ProcessPermissions::OWN);
        $role->givePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::query()->findOrFail($user->id);
        $this->actingAs($user);

        try {
            app(ProcessService::class)->approve($proposed, $user);
            $this->fail('Ohne das Recht keine Freigabe.');
        } catch (AuthorizationException $e) {
            $this->assertSame(__('processes.errors.run_once'), $e->getMessage());
        }

        $this->travel(3)->days();
        app(ProcessService::class)->wakeDue();
        $waiting->refresh();
        $this->assertSame([ProcessInstance::WAITING, AdHocActor::OWN_RIGHTS], [$waiting->status, $waiting->approval_hold]);
        $this->assertStringContainsString('Eigene Automatisierungen', (string) $waiting->message);
        $this->assertSame(0, (int) $this->value('R-1', 'mahnstufe'));
    }

    public function test_a_one_time_run_can_be_saved_for_me_with_its_parameters(): void
    {
        $user = $this->user();
        $instance = $this->runOnce($user);
        $this->assertTrue(SaveForMeAction::allowed($instance, $user));

        $definition = app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'Meine Mahnungen'], null, 20, true);
        $this->assertSame([$user->id, $instance->id, 1], [$definition->owner_id, $definition->source_instance_id, $definition->current_version]);
        $this->assertSame(['stichtag', 'gebuehr'], array_column($definition->currentVersion()->document()['params'], 'name'));
    }

    public function test_the_editor_runs_its_unsaved_state_and_saves_nothing(): void
    {
        $user = $this->user();
        $definition = app(PersonalProcesses::class)->create($user, $this->appId(), ['de' => 'Mahnen'], null, $this->personalDocument());
        $changed = $this->personalDocument();
        $changed['steps'][2]['do'][0]['values'] = ['mahnstufe' => '9'];
        $this->actingAs($user);

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->getRouteKey()])
            ->assertActionVisible('run_once')
            ->set('data.document', (string) json_encode($changed))
            ->mountAction('run_once')
            ->assertMountedActionModalSee(__('processes.ui.once.drop_preview'))
            ->setActionData(['stichtag' => '2026-12-06', 'gebuehr' => '1'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified(__('processes.ui.once.ready', ['name' => 'Mahnen']))
            ->assertNoRedirect();

        $instance = ProcessInstance::query()->sole();
        $this->assertSame([ProcessInstance::PROPOSED, null], [$instance->status, $instance->process_definition_id]);
        $this->assertSame('9', $instance->document()['steps'][1]['do'][0]['values']['mahnstufe']);
        $this->assertSame([1, 1], [ProcessDefinition::query()->count(), $definition->refresh()->versions()->count()]);
    }

    public function test_the_dialog_names_what_prevents_it(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        Livewire::withQueryParams(['personal' => 1])->test(CreateProcessDefinition::class)
            ->set('data.app_id', $this->appId())
            ->mountAction('run_once')
            ->assertMountedActionModalSee(__('processes.ui.once.problems'))
            ->callMountedAction();

        $this->assertSame(0, ProcessInstance::query()->count());

        // Prozess-Editor: Verwalten öffnet ihn, der Knopf braucht zusätzlich Eigene Automatisierungen.
        $manager = $this->person([self::manage(), ...self::dataRights('view', 'update')], 'Leitung');
        $this->actingAs($manager);
        Livewire::test(CreateProcess::class)->set('data.app_id', $this->appId())->assertActionHidden('run_once');
        $manager->roles()->firstOrFail()->givePermissionTo(ProcessPermissions::OWN);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs(User::query()->findOrFail($manager->id));
        Livewire::test(CreateProcess::class)->set('data.app_id', $this->appId())->assertActionVisible('run_once');
    }

    /** Der Grund steht unter der betroffenen Zeile der Zusammenfassung, ohne Pfad und ohne JSON. */
    public function test_the_dialog_marks_the_step_that_prevents_it(): void
    {
        $user = $this->person([self::manage(), ProcessPermissions::OWN, ...self::dataRights('view', 'update')], 'Leitung');
        $this->actingAs($user);
        $document = $this->waiting();
        $document['steps'][1] = ['id' => 'offen', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe > 0', 'then' => [
            ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Leitung'], 'title' => 'Noch offen'],
        ]];

        Livewire::test(CreateProcess::class)
            ->set('data.app_id', $this->appId())
            ->set('data.document', (string) json_encode($document))
            ->mountAction('run_once')
            ->assertMountedActionModalSeeHtml('data-summary-problem')
            ->assertMountedActionModalSee([
                __('processes.summary.if_detail'),
                'Leitung',
                __('processes.ui.once.not_once', ['reason' => __('processes.ui.once.reasons.proposal_to', ['starter' => __('processes.ui.run_form.to_starter')])]),
            ])
            ->assertMountedActionModalDontSee(['steps[1]', '"starter"'])
            ->assertMountedActionModalDontSeeHtml('data-run-once-problems');
    }

    public function test_lists_and_page_separate_scope_and_origin(): void
    {
        $own = $this->runOnce($this->admin);
        $assistant = app(ProcessService::class)->propose($this->admin, $this->appId(), [...$this->document(), 'params' => [], 'steps' => $this->plainSteps()]);
        $process = $this->runOnce($this->admin, $this->waiting());
        $saved = $this->start($this->define($this->dunning()));
        $deleted = $this->start($this->define($this->dunning(['key' => 'alt'])));
        $deleted->process_definition?->delete();
        $deleted->refresh();

        Livewire::test(ListAssistantRuns::class)
            ->assertCanSeeTableRecords([$own, $assistant, $process])
            ->assertCanNotSeeTableRecords([$saved, $deleted])
            ->filterTable('origin', ProcessInstance::MANUAL)
            ->assertCanSeeTableRecords([$own, $process])
            ->assertCanNotSeeTableRecords([$assistant]);

        Livewire::test(ListProcessInstances::class)
            ->removeTableFilters()
            ->filterTable('kind', 'run')
            ->assertCanSeeTableRecords([$own, $assistant, $saved])
            ->assertCanNotSeeTableRecords([$process, $deleted]);
        $this->assertNull(ListProcessInstances::kindOf($deleted));

        Livewire::test(ViewProcessInstance::class, ['record' => $own->uuid])->assertActionVisible('once_runs')->assertSee(__('processes.ui.origin_once'));
        Livewire::test(ViewProcessInstance::class, ['record' => $deleted->uuid])->assertActionHidden('once_runs');
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $own->id])->assertSee(__('processes.ui.proposal.title_once'))->assertDontSee(__('processes.ui.proposal.title'));
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $assistant->id])->assertSee(__('processes.ui.proposal.title'));
    }

    private function appId(): int
    {
        return (int) $this->table()->app_id;
    }

    private function user(): User
    {
        return $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')]);
    }

    private function restrict(string $filter): void
    {
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($filter, $this->table())]);
    }

    /** @return array<string, mixed> Mahnlauf, wie ihn der Editor einmal ausführt: mit Parametern, ohne Vorschau und Wirkung */
    private function document(): array
    {
        return OneOffDocument::from($this->dunning(), ['de' => 'Mahnen'])->document;
    }

    /** @return array<string, mixed> */
    private function personalDocument(): array
    {
        $document = $this->dunning(['limits' => ['max_records' => 100]]);
        unset($document['effect']);

        return $document;
    }

    /** @return list<array<string, mixed>> */
    private function plainSteps(): array
    {
        return [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "status = 'offen' and mahnstufe < 3"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']]]],
        ];
    }

    /** @return array<string, mixed> Prozess mit Wartepunkt */
    private function waiting(): array
    {
        return [
            'format' => 'saft-process/1', 'kind' => 'process', 'name' => ['de' => 'Erinnern'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ],
        ];
    }

    /** @param  array<string, mixed>  $params */
    private function runOnce(User $user, ?array $document = null, array $params = ['stichtag' => '2026-12-06']): ProcessInstance
    {
        $this->actingAs($user);
        $document ??= $this->document();

        return app(ProcessService::class)->proposeOnce($user, $this->appId(), $document, $document['kind'] === 'process' ? ['rechnung' => $this->invoices['R-1']] : $params);
    }

    private function approve(ProcessInstance $instance, User $user): ProcessInstance
    {
        $this->actingAs($user);

        return $this->drive(app(ProcessService::class)->approve($instance, $user));
    }

    private function undo(ProcessInstance $instance, User $user): WorkItem
    {
        $this->actingAs($user);

        return app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $user, $instance->app_id);
    }
}
