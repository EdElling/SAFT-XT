<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\MyTasks\Pages\ListMyTasks;
use App\Filament\Resources\MyTasks\Pages\ViewMyTask;
use App\Filament\Widgets\MyTasksWidget;
use App\Livewire\ProcessInstanceMonitor;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessApproval;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * „Meine Aufgaben“ (B-142 P3.3): Liste, Seite einer Aufgabe mit Freigeben, Ablehnen und Ausfüllen, Widget auf dem
 * Dashboard, Hinweis auf der Instanzseite. Sicherheitsfälle: fremde Aufgaben und Aufgaben an unlesbaren Datensätzen.
 */
#[CoversReadSite('app/Filament/Support/ParamInputs.php')]
class MyTasksPageTest extends ProcessTestCase
{
    private Role $leaders;

    protected function setUp(): void
    {
        parent::setUp();
        $this->leaders = Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $this->leaders->givePermissionTo([...self::dataRights('view'), 'widgets.my_tasks']);
    }

    public function test_the_list_shows_the_own_tasks_and_approving_continues_the_instance(): void
    {
        $approver = $this->leader();
        $instance = $this->start($this->process($this->document()), ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();
        $stranger = $this->person(self::dataRights('view'), 'Sekretariat');

        $this->actingAs($approver);
        $this->get(MyTaskResource::getUrl('index'))->assertOk()->assertSee('Rechnung R-1 freigeben');
        Livewire::test(ListMyTasks::class)->assertCanSeeTableRecords([$task]);
        $this->get(MyTaskResource::getUrl('view', ['record' => $task]))->assertOk();

        Livewire::test(ViewMyTask::class, ['record' => $task?->uuid])
            ->assertActionVisible('approve')
            ->assertActionVisible('reject')
            ->assertActionHidden('input')
            ->callAction('approve', ['comment' => 'in Ordnung'])
            ->assertNotified(__('human_tasks.notifications.completed'));

        $this->assertSame([HumanTask::DONE, ProcessInstance::DONE], [$task?->refresh()->status, $instance->refresh()->status]);
        // Erledigte bleiben für die Person sichtbar, mit Filter „Erledigt“.
        Livewire::test(ListMyTasks::class)->filterTable('status', HumanTask::DONE)->assertCanSeeTableRecords([$task]);

        $this->actingAs($stranger);
        $this->get(MyTaskResource::getUrl('view', ['record' => $task]))->assertNotFound();
        Livewire::test(ListMyTasks::class)->filterTable('status', HumanTask::DONE)->assertCanNotSeeTableRecords([$task]);
    }

    public function test_a_task_of_a_process_without_record_links_the_record_named_in_the_block(): void
    {
        $approver = $this->leader();
        $document = $this->document();
        $document['steps'][0]['record'] = 'param(rechnung)';
        $task = $this->start($this->process($document), ['rechnung' => $this->invoices['R-1']])->waitingTask();
        $this->assertNotNull($task);

        $this->actingAs($approver);
        $url = MyTaskResource::recordUrl($task);
        $this->assertNotNull($url);
        $this->get(MyTaskResource::getUrl('index'))->assertOk()->assertSee('Rechnungen: R-1');
        $this->get(MyTaskResource::getUrl('view', ['record' => $task]))->assertOk()->assertSee(e($url), false);
    }

    public function test_an_input_task_offers_its_fields(): void
    {
        $leader = $this->leader();
        $instance = $this->start($this->process($this->document(['steps' => [
            ['id' => 'eingabe', 'block' => 'human', 'kind' => 'input', 'to' => ['role' => 'Leitung'], 'as' => 'e', 'title' => 'Stufe',
                'fields' => [['name' => 'stufe', 'type' => 'number', 'required' => true, 'label' => ['de' => 'Neue Stufe']]]],
            ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '@e.stufe']],
        ]])), ['rechnung' => $this->invoices['R-1']]);
        $this->actingAs($leader);

        Livewire::test(ViewMyTask::class, ['record' => $instance->waitingTask()?->uuid])
            ->assertActionHidden('approve')
            ->mountAction('input')
            ->setActionData(['stufe' => '2'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame([ProcessInstance::DONE, 2], [$instance->refresh()->status, $this->value('R-1', 'mahnstufe')]);
    }

    public function test_a_task_on_a_record_the_person_may_not_read_stays_hidden(): void
    {
        $approver = $this->leader();
        RowRestriction::query()->create(['role_id' => $this->leaders->id, 'custom_table_id' => $this->table()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe = 2', $this->table())]);
        $tasks = app(HumanTasks::class);
        $hidden = $tasks->open(['app_id' => $this->table()->app_id, 'kind' => HumanTask::TODO, 'title' => ['de' => 'R-1 anrufen'],
            'record_table_id' => $this->table()->id, 'record_key' => (string) $this->invoices['R-1']], $this->leaders->id, []);
        $visible = $tasks->open(['app_id' => $this->table()->app_id, 'kind' => HumanTask::TODO, 'title' => ['de' => 'R-2 anrufen'],
            'record_table_id' => $this->table()->id, 'record_key' => (string) $this->invoices['R-2']], $this->leaders->id, []);

        $this->actingAs($approver);
        $tasks->forget();
        Livewire::test(ListMyTasks::class)->assertCanSeeTableRecords([$visible])->assertCanNotSeeTableRecords([$hidden]);
        $this->get(MyTaskResource::getUrl('view', ['record' => $hidden]))->assertNotFound();
        Livewire::test(MyTasksWidget::class)
            ->assertSee(__('dashboard.my_tasks_count', ['count' => 1]))
            ->assertSee('R-2 anrufen')
            ->assertDontSee('R-1 anrufen');
    }

    public function test_the_instance_page_names_the_task_and_offers_no_wake(): void
    {
        $this->leader();
        $instance = $this->start($this->process($this->document()), ['rechnung' => $this->invoices['R-1']]);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-wait-task')
            ->assertSee('Rechnung R-1 freigeben')
            ->assertSeeHtml('data-process-task-link')
            ->assertDontSee(__('processes.flow.wake'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function document(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'freigabe',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'as' => 'ok',
                    'title' => 'Rechnung {{param(rechnung).nummer}} freigeben'],
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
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
            'name' => ['de' => 'Freigabe'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    private function leader(): User
    {
        return User::factory()->create()->assignRole($this->leaders);
    }
}
