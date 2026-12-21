<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Work\WorkNotifier;
use App\Work\WorkService;

/**
 * Mitteilung zum Ende eines Stücks (B-270, Nachtrag zu ARCHITECTURE Nr. 86): Sie richtet sich nach dem Zustand der
 * Instanz, nicht nach dem der Arbeit – nichts an einem Wartepunkt eines Prozesses, „wartet auf die Bestätigung“ vor der
 * Vorschau eines Laufs, sonst fertig, fehlgeschlagen oder angehalten mit dem Namen. Die Arbeit wird wie von Queue oder
 * Scheduler getrieben (niemand sieht im Browser zu).
 */
class ProcessConclusionNoticeTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_a_piece_that_ends_at_a_wait_point_tells_nobody_and_the_finished_process_names_itself(): void
    {
        $definition = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'record' => 'param(rechnung)', 'table' => 'rechnungen', 'values' => ['mahnstufe' => '1']],
        ]);

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::WAITING_TIME, $instance->displayStatus());
        $this->assertSame([], $this->titles($this->admin));

        // Auch eine flüchtige Instanz (Assistent) meldet am Wartepunkt nichts.
        $instance->update(['origin' => ProcessInstance::ASSISTANT]);
        app(WorkNotifier::class)->concluded(WorkItem::query()->findOrFail($instance->work_item_id));
        $this->assertSame([], $this->titles($this->admin));
        $instance->update(['origin' => ProcessInstance::MANUAL]);

        // Von Hand fortgesetzt, der Scheduler führt das Stück zu Ende.
        $instance->update(['status' => ProcessInstance::RUNNING, 'wake_at' => null, 'position' => ['path' => [1]]]);
        $item = app(WorkService::class)->start('process', ['instance' => $instance->id], $this->admin, $instance->app_id);
        app(WorkService::class)->drive($item);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(['Prozess „Rechnung nachfassen“ ist fertig'], $this->titles($this->admin));
        $this->assertSame([parse_url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin'), PHP_URL_PATH)], $this->urls($this->admin));
    }

    public function test_a_piece_woken_after_a_wait_point_tells_the_starter_how_the_process_ended(): void
    {
        $done = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'record' => 'param(rechnung)', 'table' => 'rechnungen', 'values' => ['mahnstufe' => '1']],
        ]);
        $failed = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'abbruch', 'block' => 'fail', 'message' => 'Rechnung gesperrt'],
        ], 'sperren');
        $first = $this->start($done, ['rechnung' => $this->invoices['R-1']]);
        $second = $this->start($failed, ['rechnung' => $this->invoices['R-1']]);

        // Geweckt vom Scheduler, ohne Person und im selben Request zu Ende geführt.
        auth()->logout();
        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(ProcessInstance::DONE, $first->refresh()->status);
        $this->assertSame(ProcessInstance::FAILED, $second->refresh()->status);
        $this->assertNull(WorkItem::query()->findOrFail($first->work_item_id)->user_id);
        $this->assertEqualsCanonicalizing([
            'Prozess „Rechnung nachfassen“ ist fertig',
            'Prozess „Rechnung nachfassen“ ist fehlgeschlagen',
        ], $this->titles($this->admin));
    }

    public function test_a_task_is_announced_once_by_the_task_itself(): void
    {
        $definition = $this->process([
            ['id' => 'eingabe', 'block' => 'human', 'kind' => 'input', 'to' => ['starter' => true], 'as' => 'antrag', 'title' => 'Stufe',
                'fields' => [['name' => 'stufe', 'type' => 'number', 'required' => true]]],
        ]);

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::WAITING_TASK, $instance->displayStatus());
        $this->assertSame([__('human_tasks.notifications.new')], $this->titles($this->admin));
    }

    public function test_a_failed_and_a_paused_piece_say_so_instead_of_done(): void
    {
        $definition = $this->process([
            ['id' => 'abbruch', 'block' => 'fail', 'message' => 'Rechnung gesperrt'],
        ]);

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::FAILED, $instance->status);
        $this->assertSame(['Prozess „Rechnung nachfassen“ ist fehlgeschlagen'], $this->titles($this->admin));

        $this->admin->notifications()->delete();
        $instance->update(['status' => ProcessInstance::PAUSED, 'finished_at' => null]);
        app(WorkNotifier::class)->concluded(WorkItem::query()->findOrFail($instance->work_item_id));

        $this->assertSame(['Prozess „Rechnung nachfassen“ ist angehalten'], $this->titles($this->admin));

        // Abgebrochen: Das meldet, wer abbricht – nicht das Stück.
        $this->admin->notifications()->delete();
        $instance->update(['status' => ProcessInstance::CANCELLED]);
        app(WorkNotifier::class)->concluded(WorkItem::query()->findOrFail($instance->work_item_id));

        $this->assertSame([], $this->titles($this->admin));
    }

    public function test_the_preview_of_a_run_waits_for_confirmation_and_the_finished_run_names_itself(): void
    {
        $definition = $this->define($this->dunning());

        $instance = $this->start($definition);

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame(['Lauf „Mahnlauf“ wartet auf die Bestätigung der Vorschau'], $this->titles($this->admin));
        $this->assertStringContainsString('Vorschau bereit: 2 Treffer.', (string) $this->admin->notifications()->first()?->data['body']);

        $this->admin->notifications()->delete();
        $this->confirm($instance);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertContains('Lauf „Mahnlauf“ ist fertig', $this->titles($this->admin));
        $this->assertNotContains(__('work.notifications.done', ['work' => __('work.types.process')]), $this->titles($this->admin));
    }

    public function test_a_scheduled_personal_run_announces_its_preview_only_once(): void
    {
        $document = $this->dunning(['limits' => ['max_records' => 100]]);
        unset($document['effect']);
        $definition = app(PersonalProcesses::class)->create($this->admin, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $document);
        $definition->update(['is_active' => true]);

        $instance = $this->drive(app(ProcessService::class)->startScheduled($definition->refresh()));

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame(['Lauf „Mahnen“ wartet auf die Bestätigung der Vorschau'], $this->titles($this->admin));
    }

    /** @param  list<array<string, mixed>>  $steps */
    private function process(array $steps, string $key = 'nachfassen'): ProcessDefinition
    {
        $document = [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => $key,
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => $steps,
        ];
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => $key,
            'kind' => 'process',
            'name' => ['de' => 'Rechnung nachfassen', 'en' => 'Follow up invoice'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }

    /** @return list<string> */
    private function urls(User $user): array
    {
        return $user->notifications()->get()->flatMap(static fn ($notification): array => array_column((array) ($notification->data['actions'] ?? []), 'url'))->all();
    }
}
