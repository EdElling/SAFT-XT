<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Pages\CreateProcess;
use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Livewire\ProcessInstanceMonitor;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Processes\ProcessApproval;
use App\Processes\ProcessSummary;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/**
 * Oberfläche „Prozesse“ (B-142 P3.1): eigene Liste neben den Läufen, Anlegen und Ändern als JSON mit Versionen,
 * Freigeben, Starten ohne Sperre, Instanzseite mit Weckzeit und „Jetzt fortsetzen“.
 */
class ProcessResourceTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_creating_a_process_stores_kind_version_one_and_the_start_permission(): void
    {
        Livewire::test(CreateProcess::class)
            ->assertFormSet(static fn (array $state): bool => str_contains((string) $state['document'], '"kind": "process"'))
            ->fillForm([
                'app_id' => $this->table()->app_id,
                'key' => 'nachfassen',
                'name' => ['de' => 'Rechnung nachfassen'],
                'document' => ProcessDefinitionForm::encode($this->followUp(['key' => 'anders'])),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'nachfassen')->sole();
        $this->assertSame(['process', false, null], [$definition->kind, $definition->is_active, $definition->current_version]);
        $this->assertSame('nachfassen', $definition->latestVersion()?->document()['key']);
        $this->assertTrue(Permission::query()->where('name', 'processes.run.nachfassen')->exists());
        $this->assertContains('Prozess starten: Rechnung nachfassen', RoleForm::permissionOptions((int) $definition->app_id));
    }

    public function test_a_changed_json_becomes_a_new_version_and_is_approved_from_the_page(): void
    {
        $definition = $this->process($this->followUp());

        Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->fillForm(['document' => ProcessDefinitionForm::encode($this->followUp(['steps' => [['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]]], 'effect' => []]))])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([2, 1], [$definition->versions()->count(), $definition->refresh()->current_version]);

        Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->mountAction('approve')
            ->assertMountedActionModalSee(__('processes.flow.approve_description'))
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(2, $definition->refresh()->current_version);
    }

    public function test_processes_and_runs_have_separate_lists(): void
    {
        $process = $this->process($this->followUp());
        $run = $this->define($this->dunning());

        Livewire::test(ListProcesses::class)->assertCanSeeTableRecords([$process])->assertCanNotSeeTableRecords([$run]);
        Livewire::test(ListProcessDefinitions::class)->assertCanSeeTableRecords([$run])->assertCanNotSeeTableRecords([$process]);
    }

    public function test_a_person_who_may_only_start_sees_active_processes_and_cannot_edit(): void
    {
        $process = $this->process($this->followUp());
        $draft = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'entwurf', 'kind' => 'process', 'name' => ['de' => 'Entwurf']]);
        $this->actingAs($this->person([$process->runPermission(), $draft->runPermission()]));

        Livewire::test(ListProcesses::class)->assertCanSeeTableRecords([$process])->assertCanNotSeeTableRecords([$draft]);
        $this->get(ProcessResource::getUrl('view', ['record' => $process]))->assertOk();
        $this->get(ProcessResource::getUrl('edit', ['record' => $process]))->assertForbidden();
        $this->get(ProcessResource::getUrl('create'))->assertForbidden();

        $this->actingAs($this->person(self::dataRights('view'), 'Ohne'));
        $this->get(ProcessResource::getUrl('index'))->assertForbidden();
    }

    public function test_the_start_dialog_is_never_locked_and_opens_a_waiting_instance(): void
    {
        $this->travelTo('2026-12-05 09:00:00');
        $definition = $this->process($this->followUp());
        $first = $this->start($definition, ['rechnung' => $this->invoices['R-4']]);
        $this->assertSame(ProcessInstance::WAITING, $first->status);
        $this->assertFalse(StartProcessAction::make()->record($definition)->isDisabled(), 'Ein Prozess läuft mehrmals gleichzeitig.');

        $page = Livewire::test(ListProcesses::class)
            ->mountAction(TestAction::make('start')->table($definition))
            ->assertMountedActionModalSee(__('processes.flow.start_what'))
            ->assertMountedActionModalSee('Wartet bis add_days(param(rechnung).faellig_am, 10).')
            ->setActionData(['rechnung' => $this->invoices['R-1']])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $second = ProcessInstance::query()->latest('id')->first();
        $page->assertRedirect(ProcessInstanceResource::getUrl('view', ['record' => $second]));
        $this->assertSame(2, ProcessInstance::query()->where('process_definition_id', $definition->id)->count());
    }

    public function test_the_instance_page_shows_the_wake_time_and_only_managers_continue_now(): void
    {
        $this->travelTo('2026-12-05 09:00:00');
        $definition = $this->process($this->followUp());
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']], $starter);

        $this->get(ProcessInstanceResource::getUrl('view', ['record' => $instance]))
            ->assertOk()
            ->assertSee(__('processes.flow.instance_title', ['name' => 'Rechnung nachfassen']))
            ->assertSee(__('processes.flow.open_definition'));

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSee(__('processes.status.waiting_time'))
            ->assertSee(__('processes.flow.waiting_until', ['date' => '10.12.2026 00:00']))
            ->assertSeeHtml('data-process-wake-at')
            ->assertDontSeeHtml('data-process-counters')
            ->assertDontSeeHtml('data-process-wake=')
            ->assertSeeHtml('data-process-cancel');

        $this->actingAs($this->admin);
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-wake=')
            ->callAction('wake');

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(1, $this->value('R-4', 'mahnstufe'));
    }

    public function test_opening_the_instance_page_continues_a_due_wait_point_without_cron(): void
    {
        $this->travelTo('2026-12-05 09:00:00');
        $definition = $this->process($this->followUp());
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-4']]);

        $this->travelTo('2026-12-10 00:01:00');
        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])->assertSee(__('processes.status.done'));

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
    }

    public function test_the_summary_describes_wait_fail_and_end(): void
    {
        $texts = array_column(app(ProcessSummary::class)->lines($this->followUp(['steps' => [
            ['id' => 'a', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'b', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'c', 'block' => 'wait', 'until' => 'param(rechnung).faellig_am'],
            ['id' => 'd', 'block' => 'fail', 'message' => 'Nicht bezahlt'],
            ['id' => 'e', 'block' => 'end'],
        ]])), 'text');

        foreach (['Wartet 3 Tage.', 'Wartet 1 Stunde.', 'Wartet bis param(rechnung).faellig_am.', 'Bricht mit der Meldung „Nicht bezahlt“ ab.', 'Beendet den Prozess.'] as $text) {
            $this->assertContains($text, $texts);
        }
    }

    /** @return array<string, mixed> */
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
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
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
}
