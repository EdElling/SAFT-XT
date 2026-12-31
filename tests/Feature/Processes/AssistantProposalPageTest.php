<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\ActivityChanges;
use App\Livewire\ProcessInstanceMonitor;
use App\Models\Activity;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessService;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * Oberfläche der Vorschläge des Assistenten (B-051 P6a.1a Teil 3, Nr. 65): Instanzseite mit Zusammenfassung, Probelauf,
 * Treffern mit Abwahl und Freigabe (Grenze, heikle Schritte), Verwerfen und Anhalten; Rücknahme nur am ersten Lauf einer
 * Folge; Liste „Läufe des Assistenten“ und Herkunft im Verlauf.
 */
#[CoversReadSite('app/Livewire/ProcessInstanceMonitor.php')]
class AssistantProposalPageTest extends ProcessTestCase
{
    public function test_the_page_shows_the_proposal_and_approval_runs_it_with_the_limit_and_the_deselection(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);
        $this->get(ProcessInstanceResource::getUrl('view', ['record' => $instance]))->assertOk();

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-proposal')
            ->assertSeeHtml('data-process-summary')
            ->assertSee(trans_choice('processes.ui.proposal.trial', 3, ['tried' => 3, 'ok' => 3, 'failed' => 0, 'records' => 3]))
            ->assertSeeHtml('data-preview-row="'.$this->invoices['R-2'].'"')
            ->assertDontSeeHtml('data-preview-confirm')
            ->assertSet('maxRecords', 3)
            ->call('toggle', (string) $this->invoices['R-2'])
            ->set('maxRecords', 5)
            ->call('approve')
            ->assertHasNoErrors()
            ->assertNotified(__('processes.ui.proposal.approved'));

        $instance = $this->drive($instance);
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(5, ((array) $instance->limits)['max_records']);
        $this->assertSame([1, 2, 1], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);

        // Im Verlauf steht die Herkunft.
        $activity = Activity::query()->where('properties->run', 'assistant:'.$instance->uuid)->firstOrFail();
        $this->assertSame(__('activity.events.updated').' ('.__('data.history.assistant').')', ActivityChanges::eventText($activity));
    }

    public function test_an_invalid_limit_is_shown_at_the_field(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->set('maxRecords', 0)
            ->call('approve')
            ->assertHasErrors('maxRecords');

        $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);
    }

    public function test_each_risky_step_needs_its_checkbox(): void
    {
        $deleting = $this->document();
        $deleting['steps'][1]['do'] = [['id' => 'loeschen', 'block' => 'command', 'command' => 'record.delete']];
        $instance = $this->propose($this->person([...self::dataRights('view', 'delete'), 'assistant.data'], 'Löschen'), $deleting);

        $monitor = Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-proposal-risky-step="loeschen"')
            ->call('approve')
            ->assertNotified(__('processes.errors.risky_unconfirmed'));
        $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);

        $monitor->set('confirmedRisky', ['loeschen'])->call('approve')->assertNotified(__('processes.ui.proposal.approved'));
        $this->assertSame(ProcessInstance::RUNNING, $instance->refresh()->status);
    }

    public function test_the_person_rejects_and_a_manager_sees_no_approval(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);

        $this->actingAs($this->person([self::manage(), 'assistant.data'], 'Verwaltung'));
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-proposal')
            ->assertDontSeeHtml('data-proposal-approve');

        $this->actingAs($user);
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertActionExists('reject', static fn (Action $action): bool => $action->isConfirmationRequired()
                && $action->getModalHeading() === 'Soll die Ausführung verworfen werden?')
            ->callAction('reject');

        $this->assertSame(ProcessInstance::REJECTED, $instance->refresh()->status);
    }

    public function test_a_running_instance_can_be_paused_and_resumed(): void
    {
        $user = $this->assistantUser();
        $instance = app(ProcessService::class)->approve($this->propose($user), $user);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-pause')
            ->call('pause')
            ->assertDontSeeHtml('data-process-pause')
            ->assertSeeHtml('data-process-resume');

        $this->assertSame(ProcessInstance::PAUSED, $instance->refresh()->status);
    }

    public function test_undo_is_offered_only_on_the_first_run_of_a_sequence(): void
    {
        $user = $this->assistantUser();
        $service = app(ProcessService::class);
        $first = $this->drive($service->approve($this->propose($user), $user));
        $fee = $this->document(where: "status = 'offen' and mahnstufe >= 1", values: ['gebuehr' => 'gebuehr + 5']);
        $second = $this->drive($service->approve($service->propose($user, (int) $this->table()->app_id, $fee, null, $first), $user));
        $this->assertSame([ProcessInstance::DONE, ProcessInstance::DONE], [$first->status, $second->status]);

        Livewire::test(ViewProcessInstance::class, ['record' => $first->uuid])
            ->assertActionVisible(TestAction::make('undo'))
            ->assertActionHidden(TestAction::make('head'));

        Livewire::test(ViewProcessInstance::class, ['record' => $second->uuid])
            ->assertActionHidden(TestAction::make('undo'))
            ->assertActionVisible(TestAction::make('head'));
    }

    public function test_the_list_shows_only_assistant_runs_the_person_may_see(): void
    {
        $user = $this->assistantUser();
        $own = $this->propose($user);
        $other = $this->propose($this->person([...self::dataRights('view', 'update'), 'assistant.data'], 'Andere'));
        $regular = $this->start($this->define($this->dunning()));

        $this->actingAs($user);
        Livewire::test(ListAssistantRuns::class)
            ->assertSeeHtml('data-run-tab="assistant"')
            ->assertSee(trans_choice('processes.ui.once_runs.proposed_badge', 1, ['count' => 1]))
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other, $regular]);
        Livewire::test(ViewProcessInstance::class, ['record' => $own->uuid])->assertActionVisible(TestAction::make('once_runs'));

        // Wer nur eigene Läufe des Assistenten hat, sieht „Läufe“ und dort den Knopf.
        $this->assertFalse($this->person([...self::dataRights('view')], 'Ohne')->can('viewAny', ProcessDefinition::class));
        $this->assertTrue($user->can('viewAny', ProcessDefinition::class));
        Livewire::test(ListProcessDefinitions::class)->assertSeeHtml('data-run-tab="assistant"');

        // Auf „Läufe“ erscheint der Knopf nur, wenn es Läufe des Assistenten zu sehen gibt.
        $this->actingAs($this->person([self::manage()], 'Verwaltung'));
        Livewire::test(ListAssistantRuns::class)->assertCanSeeTableRecords([$own, $other])->assertCanNotSeeTableRecords([$regular]);
        Livewire::test(ListProcessDefinitions::class)->assertSeeHtml('data-run-tab="assistant"');

        ProcessInstance::query()->whereKey([$own->id, $other->id])->delete();
        Livewire::test(ListProcessDefinitions::class)->assertDontSeeHtml('data-run-tab="assistant"');
    }

    private function assistantUser(): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data'], 'Sekretariat');
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    private function document(string $where = "status = 'offen' and mahnstufe < 3", array $values = ['mahnstufe' => 'mahnstufe + 1']): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen', 'en' => 'Dunning'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => $values],
                ]],
            ],
        ];
    }

    /** @param  array<string, mixed>|null  $document */
    private function propose(User $user, ?array $document = null): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document ?? $this->document());
    }
}
