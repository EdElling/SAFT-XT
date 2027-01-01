<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Livewire\ProcessFlowDiagram;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Processes\Diagram\FlowDiagram;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use Livewire\Livewire;

/** Ablaufbild (B-287, ARCHITECTURE Nr. 120): Blockbaum mit den Sätzen der Zusammenfassung, Stand je Schritt einer Instanz. */
class FlowDiagramTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_the_diagram_says_what_the_summary_says(): void
    {
        foreach (['de', 'en', 'fr', 'it'] as $locale) {
            app()->setLocale($locale);
            $document = $this->everyBlock();
            $diagram = app(FlowDiagram::class)->forDocument($document);
            $texts = [$diagram['trigger']['text']];
            $collect = static function (array $nodes) use (&$collect, &$texts): void {
                foreach ($nodes as $node) {
                    $texts[] = $node['text'];

                    foreach ($node['branches'] as $branch) {
                        $texts = [...$texts, ...($branch['label'] === null ? [] : [$branch['label']])];
                        $collect($branch['nodes']);
                    }
                }
            };
            $collect($diagram['nodes']);

            $lines = array_column(app(ProcessSummary::class)->lines($document), 'text');
            unset($lines[1]); // die Parameter stehen nur in der Zusammenfassung
            $this->assertSame(array_values($lines), $texts, $locale);
            $this->assertGreaterThan(15, count($texts));
        }
    }

    public function test_branches_loops_and_unreadable_drafts(): void
    {
        $nodes = app(FlowDiagram::class)->forDocument($this->everyBlock())['nodes'];
        $byId = array_column($nodes, null, 'id');

        $this->assertSame(['then', 'else'], array_column($byId['pruefen']['branches'], 'key'));
        $this->assertSame([__('processes.diagram.yes'), __('processes.diagram.no')], array_column($byId['pruefen']['branches'], 'title'));
        $this->assertSame(['steps', 'on_max'], array_column($byId['mahnen']['branches'], 'key'));
        $this->assertTrue($byId['mahnen']['loop']);
        $this->assertNull($byId['mahnen']['progress']);

        foreach ([[], ['steps' => 'kaputt'], ['steps' => [null, 'x', ['block' => 'unbekannt'], ['block' => 'if', 'then' => 'x']], 'params' => ['x'], 'trigger' => 'x']] as $draft) {
            $html = view('filament.processes.diagram', ['diagram' => app(FlowDiagram::class)->forDocument($draft)])->render();
            $this->assertStringContainsString('data-flow-diagram', $html);
        }
    }

    public function test_a_run_waits_at_the_preview_and_then_counts_its_hits(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $this->assertSame(['auswahl' => 'done', 'vorschau' => 'current', 'je_rechnung' => 'open', 'mahnen' => 'open', 'dritte' => null, 'melden' => 'open'], $this->states($instance));
        $this->assertSame(['2 Treffer'], $this->notes($instance, 'auswahl'));

        $instance = $this->confirm($instance);
        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertSame(['auswahl' => 'done', 'vorschau' => 'done', 'je_rechnung' => 'done', 'mahnen' => 'done', 'dritte' => null, 'melden' => 'done'], $this->states($instance));
        $this->assertSame(['2 erledigt'], $this->notes($instance, 'mahnen'));
        $this->assertSame(['1 erledigt'], $this->notes($instance, 'melden'));
        $this->assertSame('done', app(FlowDiagram::class)->forInstance($instance)['end']);
    }

    public function test_deselected_hits_and_a_cancelled_run(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $instance = $this->confirm($instance, [$this->invoices['R-1']]);
        $this->assertSame(['1 erledigt', '1 abgewählt'], $this->notes($instance, 'je_rechnung'));

        $other = $this->start($this->define($this->dunning(['key' => 'anderer'])));
        app(ProcessService::class)->cancel($other, $this->admin);
        $this->assertSame(['stopped', 'not_run', 'not_run'], [$this->states($other)['vorschau'], $this->states($other)['je_rechnung'], $this->states($other)['mahnen']]);
    }

    public function test_a_failed_hit_marks_the_loop(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->findOrFail($this->invoices['R-1']), ['gebuehr' => '1']);
        $instance = $this->confirm($instance);

        $this->assertSame('failed', $this->states($instance)['je_rechnung']);
        $this->assertSame(['1 erledigt', '1 mit Fehler'], $this->notes($instance, 'je_rechnung'));
    }

    public function test_the_branch_not_taken_was_not_run(): void
    {
        $instance = $this->start($this->process([
            ['id' => 'pruefen', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe >= 2',
                'then' => [$this->fee('hoch', '9')], 'else' => [$this->fee('tief', '1')]],
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            $this->fee('danach', '2'),
        ]), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(['pruefen' => 'done', 'hoch' => 'not_run', 'tief' => 'done', 'warten' => 'current', 'danach' => 'open'], $this->states($instance));
    }

    public function test_a_repeat_shows_its_last_pass(): void
    {
        $instance = $this->start($this->process([
            ['id' => 'mahnen', 'block' => 'repeat', 'until' => 'param(rechnung).mahnstufe >= 2', 'steps' => [
                ['id' => 'erhoehen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
                ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
                $this->fee('gebuehr', '3'),
            ]],
        ]), ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(['mahnen' => 'inside', 'erhoehen' => 'done', 'warten' => 'current', 'gebuehr' => 'open'], $this->states($instance));

        // Zweiter Durchgang: Die Gebühr des ersten zählt nicht mehr.
        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $instance->refresh();
        $this->assertSame(['mahnen' => 'inside', 'erhoehen' => 'done', 'warten' => 'current', 'gebuehr' => 'open'], $this->states($instance));
        $this->assertSame(['Durchgang 2'], $this->notes($instance, 'mahnen'));

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $this->assertSame(['mahnen' => 'done', 'erhoehen' => 'done', 'warten' => 'done', 'gebuehr' => 'done'], $this->states($instance->refresh()));
        $this->assertSame(['Durchgang 2'], $this->notes($instance, 'mahnen'));
    }

    public function test_a_repeat_that_reaches_its_maximum_failed(): void
    {
        $repeat = ['id' => 'mahnen', 'block' => 'repeat', 'until' => '1 = 0', 'max' => 2, 'steps' => [$this->fee('gebuehr', '3')]];
        $failed = $this->start($this->process([$repeat], 'ohne'), ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(ProcessInstance::FAILED, $failed->status);
        $this->assertSame(['mahnen' => 'failed', 'gebuehr' => 'done'], $this->states($failed));

        $handled = $this->start($this->process([[...$repeat, 'on_max' => [$this->fee('ersatz', '4')]], $this->fee('danach', '5')], 'mit'), ['rechnung' => $this->invoices['R-4']]);
        $this->assertSame(ProcessInstance::DONE, $handled->status);
        $this->assertSame(['done', 'done'], [$this->states($handled)['ersatz'], $this->states($handled)['danach']]);
    }

    public function test_the_failed_step_is_named_and_a_retry_clears_it(): void
    {
        $instance = $this->start($this->process([
            $this->fee('vorher', '1'),
            ['id' => 'pruefen', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe = 0', 'then' => [
                ['id' => 'aus', 'block' => 'fail', 'message' => 'gesperrt'],
            ]],
            $this->fee('danach', '2'),
        ]), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::FAILED, $instance->status);
        $states = $this->states($instance);
        $this->assertSame(['failed', 'not_run'], [$states['aus'], $states['danach']]);
        $this->assertSame(1, count(array_keys($states, 'failed', true)));
    }

    public function test_the_page_part_needs_the_right_to_see_the_instance(): void
    {
        $instance = $this->start($this->define($this->dunning()));

        Livewire::test(ProcessFlowDiagram::class, ['instanceId' => $instance->id])
            ->assertOk()
            ->assertSeeHtml('data-flow-step="vorschau"')
            ->assertSeeHtml('aria-current="step"')
            ->assertSee(__('processes.status.waiting'));

        $this->actingAs(User::factory()->create());
        Livewire::test(ProcessFlowDiagram::class, ['instanceId' => $instance->id])->assertForbidden();
    }

    /** @return array<string, string|null> Zustand je Schritt */
    private function states(ProcessInstance $instance): array
    {
        return array_map(static fn (?array $progress): ?string => $progress['state'] ?? null, $this->progress($instance));
    }

    /** @return list<string> */
    private function notes(ProcessInstance $instance, string $id): array
    {
        return $this->progress($instance)[$id]['notes'] ?? [];
    }

    /** @return array<string, array{state: string, notes: list<string>}|null> */
    private function progress(ProcessInstance $instance): array
    {
        $found = [];
        $walk = static function (array $nodes) use (&$walk, &$found): void {
            foreach ($nodes as $node) {
                $found[$node['id']] = $node['progress'];
                array_walk($node['branches'], static fn (array $branch) => $walk($branch['nodes']));
            }
        };
        $walk(app(FlowDiagram::class)->forInstance($instance->refresh())['nodes']);

        return $found;
    }

    /** @return array<string, mixed> */
    private function fee(string $id, string $value): array
    {
        return ['id' => $id, 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => $value]];
    }

    /** @param  list<array<string, mixed>>  $steps */
    private function process(array $steps, string $key = 'ablauf'): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => $key, 'kind' => 'process', 'name' => ['de' => $key]]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $this->document($steps, $key)]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @return array<string, mixed>
     */
    private function document(array $steps, string $key): array
    {
        return [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => $key, 'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => $steps,
        ];
    }

    /**
     * Ein Dokument mit allen Blockarten (nur zum Lesen, nicht freigegeben).
     *
     * @return array<string, mixed>
     */
    private function everyBlock(): array
    {
        return $this->document([
            ...$this->dunning()['steps'],
            ['id' => 'pruefen', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe >= 2', 'then' => [$this->fee('hoch', '9')], 'else' => [$this->fee('tief', '1')]],
            ['id' => 'mahnen2', 'block' => 'repeat', 'until' => '1 = 0', 'max' => 2, 'steps' => [$this->fee('innen', '3')]],
            ['id' => 'mahnen', 'block' => 'repeat', 'until' => '1 = 0', 'max' => 2, 'steps' => [$this->fee('innen2', '3')], 'on_max' => [['id' => 'ende', 'block' => 'end']]],
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'bezahlt', 'block' => 'wait', 'record' => 'param(rechnung)', 'when' => "status = 'bezahlt'", 'timeout' => ['days' => 3], 'on_timeout' => [$this->fee('spaet', '2')]],
            ['id' => 'aufgabe', 'block' => 'human', 'title' => 'Prüfen', 'to' => ['starter' => true], 'timeout' => ['days' => 2]],
            ['id' => 'aufruf', 'block' => 'call', 'process' => 'pruefen'],
            ['id' => 'aus', 'block' => 'fail', 'message' => 'gesperrt'],
        ], 'alles');
    }
}
