<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\DataAssistant;
use App\Commands\Card;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\Pages\ListProcessInstances;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Filament\Support\ValidityColumn;
use App\Models\Activity;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\OneOffDocument;
use App\Processes\OneOffPruner;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFiles;
use App\Processes\ProcessService;
use App\Processes\Validity;
use App\Tasks\Types\ProcessPruneTask;
use App\Work\Types\UndoWork;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use ReflectionMethod;

/** Geltung in den Listen und Aufbewahrung einmaliger Instanzen (B-275/E2). */
class OneOffRetentionTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
        Storage::fake('local');
    }

    public function test_lists_and_page_show_the_validity_independent_of_the_origin(): void
    {
        $everyone = $this->start($this->define($this->dunning()));
        $once = $this->oneOff();
        $personal = $this->makeInstance(['definition' => null, 'process_definition_id' => $this->personal()->id]);
        $gone = $this->start($this->define($this->dunning(['key' => 'alt'])));
        $gone->process_definition?->delete();
        $gone->refresh();

        $this->assertSame([Validity::Everyone, Validity::Once, Validity::Personal, null], array_map(Validity::ofInstance(...), [$everyone, $once, $personal, $gone]));
        $this->assertSame(__('processes.validity.deleted'), Validity::text($gone));
        $this->assertStringContainsString((string) $this->admin->name, Validity::text($personal));

        $list = Livewire::test(ListProcessInstances::class)->removeTableFilters()->assertTableColumnStateSet('validity', __('processes.validity.once'), $once);

        foreach ([[Validity::Once, $once], [Validity::Personal, $personal], [Validity::Everyone, $everyone]] as [$validity, $match]) {
            $list->filterTable('validity', $validity->value)->assertCanSeeTableRecords([$match])
                ->assertCanNotSeeTableRecords(array_filter([$everyone, $once, $personal, $gone], static fn (ProcessInstance $i): bool => ! $i->is($match)));
        }

        Livewire::test(ListProcessDefinitions::class)->filterTable('validity', Validity::Personal->value)
            ->assertCanSeeTableRecords([$personal->process_definition])->assertCanNotSeeTableRecords([$everyone->process_definition]);
        Livewire::test(ViewProcessInstance::class, ['record' => $everyone->uuid])->assertSee(__('processes.validity.everyone'))->assertSee(Str::ucfirst((string) __('processes.monitoring.origins.manual')));
        Livewire::test(ViewProcessInstance::class, ['record' => $gone->uuid])->assertSee(__('processes.validity.deleted'));
    }

    public function test_the_lists_find_instances_by_name_person_and_message(): void
    {
        $everyone = $this->start($this->define($this->dunning()));
        $once = $this->oneOff(['definition' => ['name' => ['de' => 'Prüfung Übertrag'], 'kind' => 'run']]);
        $other = User::factory()->create(['name' => 'Zora Beispiel']);
        $foreign = $this->oneOff(['user_id' => $other->id, 'message' => 'Kontingent erschöpft']);
        $gone = $this->start($this->define($this->dunning(['key' => 'alt'])));
        $gone->process_definition?->delete();
        $gone->refresh();
        $this->assertSame(__('processes.ui.deleted_run'), $gone->displayName());

        $all = [$everyone, $once, $foreign, $gone];
        $list = Livewire::test(ListProcessInstances::class)->removeTableFilters();

        foreach (['übertrag' => $once, 'zora' => $foreign, 'erschöpft' => $foreign, 'zora mahnen' => $foreign, 'gelöschter' => $gone, $everyone->displayName() => $everyone] as $search => $match) {
            $list->searchTable((string) $search)->assertCanSeeTableRecords([$match])
                ->assertCanNotSeeTableRecords(array_filter($all, static fn (ProcessInstance $i): bool => ! $i->is($match) && $i->displayName() !== $match->displayName()));
        }

        $list->searchTable('')->filterTable('validity', ValidityColumn::DELETED)->assertCanSeeTableRecords([$gone])->assertCanNotSeeTableRecords([$everyone, $once, $foreign]);
        Livewire::test(ListAssistantRuns::class)->searchTable('übertrag')->assertCanSeeTableRecords([$once])->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_each_kind_has_its_own_period_from_the_end_and_nothing_open_goes(): void
    {
        $rejected = $this->oneOff(['status' => ProcessInstance::REJECTED, 'finished_at' => now()->subDays(31)]);
        $recent = $this->oneOff(['status' => ProcessInstance::REJECTED, 'finished_at' => now()->subDays(29), 'started_at' => now()->subDays(60)]);
        $done = $this->executed(366);
        $doneRecent = $this->executed(364);
        $undone = $this->executed(400, ['status' => ProcessInstance::UNDONE, 'undone_at' => now()->subDays(10)]);
        $open = array_map(fn (string $status): ProcessInstance => $this->oneOff(['status' => $status, 'finished_at' => null, 'started_at' => now()->subYears(2)]),
            [...ProcessInstance::OPEN, ProcessInstance::PROPOSED]);
        $shared = $this->start($this->define($this->dunning()));
        $orphan = $this->start($this->define($this->dunning(['key' => 'alt'])));
        $orphan->process_definition?->delete();
        ProcessInstance::query()->whereKey([$shared->id, $orphan->id])->update(['status' => ProcessInstance::DONE, 'finished_at' => now()->subYears(3)]);

        $result = app(ProcessPruneTask::class)->run([]);

        $this->assertSame(['proposed' => 1, 'executed' => 1], $result->data);
        $this->assertEqualsCanonicalizing([$recent->id, $doneRecent->id, $undone->id, $shared->id, $orphan->id, ...array_column($open, 'id')], ProcessInstance::query()->pluck('id')->all());
        $this->assertModelMissing($rejected);
        $this->assertModelMissing($done);

        $this->assertSame(['proposed' => 1, 'executed' => 2], app(ProcessPruneTask::class)->run(['days' => 5, 'proposed_days' => 5])->data);
    }

    public function test_a_sequence_goes_only_as_a_whole(): void
    {
        $head = $this->executed(500);
        $follower = $this->executed(100, ['parent_id' => $head->id]);
        $never = $this->oneOff(['status' => ProcessInstance::REJECTED, 'finished_at' => now()->subDays(450), 'parent_id' => $head->id]);
        $pruner = app(OneOffPruner::class);

        $this->assertSame(['proposed' => 0, 'executed' => 0], $pruner->prune(30, 365), 'Das späteste Ende zählt.');

        $follower->update(['status' => ProcessInstance::PAUSED, 'finished_at' => null]);
        $this->assertSame(['proposed' => 0, 'executed' => 0], $pruner->prune(1, 1), 'Ein offenes Glied hält alle.');

        $follower->update(['status' => ProcessInstance::DONE, 'finished_at' => now()->subDays(366)]);
        $this->assertSame(['proposed' => 0, 'executed' => 0], $pruner->prune(30, 365, ProcessInstance::query()->whereKey($never->id)), 'Eingrenzung über den ersten Lauf.');
        $this->assertSame(['proposed' => 1, 'executed' => 2], $pruner->prune(30, 365));
        $this->assertSame(0, ProcessInstance::query()->count());
    }

    public function test_what_belongs_to_the_instance_goes_and_the_activity_log_stays(): void
    {
        $instance = app(ProcessService::class)->proposeOnce($this->admin, (int) $this->table()->app_id, OneOffDocument::from($this->dunning(), ['de' => 'Mahnen'])->document, ['stichtag' => '2026-12-06']);
        $instance = $this->drive(app(ProcessService::class)->approve($instance, $this->admin));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $instance->update(['finished_at' => now()->subDays(400)]);
        $callee = $this->makeInstance(['definition' => null, 'caller_id' => $instance->id]);
        $task = HumanTask::query()->create(['process_instance_id' => $instance->id, 'kind' => HumanTask::CONFIRM, 'title' => ['de' => 'A'], 'status' => HumanTask::DONE]);
        $todo = HumanTask::query()->create(['kind' => HumanTask::CONFIRM, 'title' => ['de' => 'B'], 'status' => HumanTask::OPEN]);
        ProcessFiles::disk()->put(ProcessFiles::directory($instance).'/a.pdf', 'x');
        $undo = WorkItem::query()->create(['app_id' => $instance->app_id, 'user_id' => $this->admin->id, 'type' => UndoWork::KEY, 'status' => WorkItem::RUNNING, 'parameters' => ['source' => UndoWork::PROCESS, 'id' => $instance->id]]);

        app(ProcessPruneTask::class)->run([]);
        $this->assertModelExists($instance);

        $undo->update(['status' => WorkItem::DONE]);
        app(ProcessPruneTask::class)->run([]);

        $this->assertModelMissing($instance);
        $this->assertModelMissing($task);
        $this->assertModelExists($todo);
        $this->assertNull($callee->refresh()->caller_id);
        $this->assertSame(0, ProcessStep::query()->where('process_instance_id', $instance->id)->count());
        $this->assertFalse(ProcessFiles::disk()->exists(ProcessFiles::directory($instance)));
        $this->assertTrue(Activity::query()->where('properties->run', 'process:'.$instance->uuid)->exists());
    }

    public function test_a_saved_run_and_the_chat_card_say_that_the_instance_is_gone(): void
    {
        $instance = $this->executed(400);
        $saved = app(PersonalProcesses::class)->fromInstance($instance, $this->admin, ['de' => 'Mein Mahnen'], null, 10, false);
        $this->assertSame($instance->id, $saved->source_instance_id);
        $card = fn (): string => (string) (new ReflectionMethod(DataAssistant::class, 'card'))->invoke(null, ['id' => 'k', ...Card::instance('Mahnen', $instance->uuid)->toArray()]);
        $this->assertStringNotContainsString(__('assistant_chat.cards.gone'), $card());

        app(ProcessPruneTask::class)->run([]);
        $saved = ProcessDefinition::query()->findOrFail($saved->id);

        $this->assertNull($saved->source_instance_id);
        $this->assertTrue($saved->isPersonal());
        $this->assertNotNull($saved->savedFromGoneInstanceAt());
        $this->assertStringContainsString(e(__('assistant_chat.cards.gone')), $card());
        Livewire::test(ViewProcessDefinition::class, ['record' => $saved->getRouteKey()])->assertSee(__('processes.ui.save.source'))->assertSee('inzwischen aufgeräumt');
    }

    private function personal(): ProcessDefinition
    {
        $document = $this->dunning(['limits' => ['max_records' => 100]]);
        unset($document['effect']);

        return app(PersonalProcesses::class)->create($this->admin, (int) $this->table()->app_id, ['de' => 'Mein Lauf'], null, $document);
    }

    /** @param  array<string, mixed>  $attributes */
    private function executed(int $days, array $attributes = []): ProcessInstance
    {
        return $this->oneOff(['status' => ProcessInstance::DONE, 'approved_at' => now()->subDays($days), 'finished_at' => now()->subDays($days), ...$attributes]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function oneOff(array $attributes = []): ProcessInstance
    {
        return $this->makeInstance(['definition' => OneOffDocument::from($this->dunning(), ['de' => 'Mahnen'])->document, ...$attributes]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function makeInstance(array $attributes): ProcessInstance
    {
        $this->actingAs($this->admin);

        return ProcessInstance::query()->create(['app_id' => $this->table()->app_id, 'user_id' => $this->admin->id, 'origin' => ProcessInstance::MANUAL,
            'status' => ProcessInstance::DONE, 'started_at' => now(), 'finished_at' => now(), ...$attributes])->refresh();
    }
}
