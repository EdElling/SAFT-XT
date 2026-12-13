<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFlow;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Tasks\TaskRunner;
use App\Tasks\Types\ProcessStartTask;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Kontrollfluss in Prozessen (B-142 P3.4a, ARCHITECTURE Nr. 89): `repeat` mit `until`, `max` und `on_max`, auch über
 * Wartepunkte; `call` mit und ohne Warten, Ergebnis als Variable, Fehler und Abbruch des Aufrufers; `select`/`foreach`
 * mit einer Transaktion je Treffer; Zeitplan für Prozesse.
 */
class ProcessRepeatCallTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_repeat_runs_until_the_condition_holds_and_counts_the_passes(): void
    {
        $definition = $this->process($this->manual('stufen', [
            ['id' => 'mahnen', 'block' => 'repeat', 'until' => 'param(rechnung).mahnstufe >= 3', 'steps' => [
                ['id' => 'erhoehen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ]],
        ]));

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(3, $this->value('R-1', 'mahnstufe'));
        $repeat = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'mahnen')->sole();
        $this->assertSame([ProcessStep::DONE, ['passes' => 3]], [$repeat->status, $repeat->output]);
        $this->assertSame(3, ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'erhoehen')->count());
    }

    public function test_repeat_without_on_max_fails_after_max_passes_and_with_on_max_goes_on(): void
    {
        $endless = ['id' => 'mahnen', 'block' => 'repeat', 'until' => '1 = 0', 'max' => 2, 'steps' => [
            ['id' => 'erhoehen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
        ]];
        $failing = $this->start($this->process($this->manual('ohne', [$endless])), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame([ProcessInstance::FAILED, __('processes.messages.repeat_max', ['max' => 2])], [$failing->status, $failing->message]);
        $this->assertSame(2, $this->value('R-1', 'mahnstufe'));
        $step = ProcessStep::query()->where('process_instance_id', $failing->id)->where('block', 'mahnen')->sole();
        $this->assertSame([ProcessStep::SKIPPED, ProcessFlow::REPEAT_MAX], [$step->status, $step->error_code]);

        $handled = $this->start($this->process($this->manual('mit', [[...$endless, 'on_max' => [
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
        ]]])), ['rechnung' => $this->invoices['R-4']]);

        $this->assertSame(ProcessInstance::DONE, $handled->status, (string) $handled->message);
        $this->assertSame([2, '7.00'], [$this->value('R-4', 'mahnstufe'), (string) $this->value('R-4', 'gebuehr')]);
    }

    public function test_a_wait_inside_repeat_keeps_the_pass_across_the_wait(): void
    {
        $definition = $this->process($this->manual('geduldig', [
            ['id' => 'mahnen', 'block' => 'repeat', 'until' => 'param(rechnung).mahnstufe >= 2', 'steps' => [
                ['id' => 'erhoehen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
                ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ]],
        ]));

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame([ProcessInstance::WAITING, 1, ['mahnen' => 1]], [$instance->status, $this->value('R-1', 'mahnstufe'), $instance->position['loops'] ?? null]);

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $instance->refresh();
        $this->assertSame([ProcessInstance::WAITING, 2, ['mahnen' => 2]], [$instance->status, $this->value('R-1', 'mahnstufe'), $instance->position['loops'] ?? null]);

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $instance->refresh();
        $this->assertSame([ProcessInstance::DONE, 2], [$instance->status, $this->value('R-1', 'mahnstufe')]);
        $this->assertSame(['passes' => 2], ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'mahnen')->sole()->output);
    }

    public function test_call_waits_for_the_called_process_and_sees_its_result(): void
    {
        $this->process($this->checker());
        $caller = $this->process($this->manual('aufrufer', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)'], 'as' => 'pruefung'],
            ['id' => 'fertig', 'block' => 'if', 'condition' => "@pruefung.done and @pruefung.status = 'done'", 'then' => [
                ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '5']],
            ]],
        ], ['pruefen']));

        $instance = $this->start($caller, ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::WAITING_CALL], [$instance->status, $instance->displayStatus()]);
        $callee = $instance->callees()->sole();
        $this->assertSame([ProcessInstance::CALL, $instance->id, 1, ProcessInstance::WAITING], [$callee->origin, $callee->caller_id, $callee->depth, $callee->status]);
        $this->assertTrue($instance->waitsForCall());
        $this->assertNull($instance->wake_at);

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(ProcessInstance::DONE, $callee->refresh()->status);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status, (string) $instance->message);
        $this->assertSame([1, '5.00'], [$this->value('R-1', 'mahnstufe'), (string) $this->value('R-1', 'gebuehr')]);
    }

    public function test_a_failing_called_process_fails_the_caller_unless_it_continues(): void
    {
        $this->process($this->checker([['id' => 'aus', 'block' => 'fail', 'message' => 'gesperrt']]));
        $failing = $this->start($this->process($this->manual('streng', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::FAILED, $failing->refresh()->status);
        $this->assertSame(__('processes.messages.call_failed', ['name' => 'pruefen', 'status' => __('processes.status.failed')]), $failing->message);

        $tolerant = $this->start($this->process($this->manual('nachsichtig', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)'], 'on_error' => 'continue', 'as' => 'p'],
            ['id' => 'notiz', 'block' => 'if', 'condition' => "@p.status = 'failed'", 'then' => [
                ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '1']],
            ]],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-2']]);

        $this->assertSame(ProcessInstance::DONE, $tolerant->refresh()->status, (string) $tolerant->message);
        $this->assertSame('1.00', (string) $this->value('R-2', 'gebuehr'));
    }

    public function test_cancelling_the_caller_cancels_the_called_process(): void
    {
        $this->process($this->checker());
        $instance = $this->start($this->process($this->manual('aufrufer', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);
        $callee = $instance->callees()->sole();

        app(ProcessService::class)->cancel($instance->refresh(), $this->admin);

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertSame([ProcessInstance::CANCELLED, __('processes.messages.caller_cancelled')], [$callee->refresh()->status, $callee->message]);
    }

    public function test_select_and_foreach_start_one_process_per_record_and_skip_open_ones(): void
    {
        $this->process($this->watcher());
        $definition = $this->process($this->manual('alle', [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'", 'order' => ['nummer']],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'ueberwachen', 'block' => 'call', 'process' => 'ueberwachen', 'wait' => false],
            ]],
        ], ['ueberwachen'], []));

        $first = $this->start($definition, []);

        $this->assertSame(ProcessInstance::DONE, $first->status, (string) $first->message);
        $this->assertSame(['processed' => 4], array_intersect_key((array) $first->counters, ['processed' => true, 'failed' => true]));
        $watcher = ProcessDefinition::query()->where('key', 'ueberwachen')->sole();
        $children = $watcher->instances()->orderBy('record_key')->get();
        $this->assertSame(['R-1', 'R-2', 'R-4', 'R-5'], $children->map(fn (ProcessInstance $child): string => array_search((int) $child->record_key, $this->invoices, true))->sort()->values()->all());
        $this->assertSame([ProcessInstance::WAITING], $children->pluck('status')->unique()->values()->all());
        $this->assertSame([$first->id], $children->pluck('caller_id')->unique()->values()->all());

        // Zweiter Lauf: alle laufen schon, keine zweite Instanz je Datensatz.
        $second = $this->start($definition, []);
        $this->assertSame(ProcessInstance::DONE, $second->status, (string) $second->message);
        $this->assertSame(4, $watcher->instances()->count());
        $this->assertSame(4, ProcessStep::query()->where('process_instance_id', $second->id)->where('block', 'ueberwachen')->where('error_code', 'processes.call_running')->count());
    }

    public function test_foreach_in_a_process_commits_each_hit_and_counts_failures(): void
    {
        $definition = $this->process($this->manual('einzeln', [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'erhoehen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
                ['id' => 'grenze', 'block' => 'if', 'condition' => 'mahnstufe >= 3', 'then' => [
                    ['id' => 'kaputt', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => "'0'", 'values' => ['mahnstufe' => '9']],
                ]],
            ]],
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
        ], [], []));

        $instance = $this->start($definition, []);

        // R-5 (Stufe 3) scheitert und wird zurückgerollt, die anderen bleiben erhöht; danach wartet der Prozess.
        $this->assertSame(ProcessInstance::WAITING, $instance->status, (string) $instance->message);
        $this->assertSame([1, 3, 1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe'), $this->value('R-5', 'mahnstufe')]);
        // MySQL ordnet die Schlüssel in JSON-Spalten um, darum Schlüssel für Schlüssel.
        $this->assertSame([3, 1], [$instance->counters['processed'] ?? null, $instance->counters['failed'] ?? null]);
    }

    public function test_the_schedule_starts_a_process_and_skips_only_while_its_own_instance_is_open(): void
    {
        $definition = $this->process($this->manual('taeglich', [['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]], [], []));
        $task = ScheduledTask::query()->create(['type' => ProcessStartTask::KEY, 'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid], 'frequency' => 'daily', 'at_time' => '06:00']);

        $this->assertSame(ScheduledTask::SUCCESS, $this->runTask($task)->status);
        $scheduled = $this->drive($definition->instances()->sole());
        $this->assertSame([ProcessInstance::SCHEDULE, ProcessInstance::WAITING], [$scheduled->origin, $scheduled->status]);

        $this->assertSame(ScheduledTask::SKIPPED, $this->runTask($task)->status);

        // Von Hand gestartete Instanzen zählen nicht.
        app(ProcessService::class)->cancel($scheduled, $this->admin);
        $this->start($definition, []);
        $this->assertSame(ScheduledTask::SUCCESS, $this->runTask($task)->status);
        $this->assertSame(3, $definition->instances()->count());
    }

    public function test_the_schedule_skips_a_process_for_a_record(): void
    {
        $definition = $this->process($this->watcher());
        $task = ScheduledTask::query()->create(['type' => ProcessStartTask::KEY, 'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid], 'frequency' => 'daily', 'at_time' => '06:00']);

        $run = $this->runTask($task);

        $this->assertSame([ScheduledTask::SKIPPED, __('tasks.results.process_record', ['name' => 'ueberwachen'])], [$run->status, $run->message]);
        $this->assertSame(0, $definition->instances()->count());
    }

    /** @param  array<string, mixed>  $block */
    #[DataProvider('invalidBlocks')]
    public function test_the_validator_refuses(array $block, string $code, string $path, bool $withWatcher): void
    {
        $this->process($withWatcher ? $this->watcher() : $this->checker());
        $document = $this->manual('pruefling', [$block], ['pruefen', 'ueberwachen']);

        $errors = app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors;

        $this->assertContains([$path, 'processes.'.$code], array_map(static fn (array $error): array => [$error['path'], $error['code']], $errors));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2: string, 3: bool}> */
    public static function invalidBlocks(): array
    {
        $call = ['id' => 'c', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']];

        return [
            'Wiederholung über 100' => [['id' => 'r', 'block' => 'repeat', 'until' => '1 = 1', 'max' => 101, 'steps' => [['id' => 'e', 'block' => 'end']]], 'repeat_max', 'steps[0].max', false],
            'Aufruf unbekannt' => [[...$call, 'process' => 'gibtsnicht'], 'call_process', 'steps[0].process', false],
            'Aufruf ruft sich selbst' => [[...$call, 'process' => 'pruefling'], 'call_process', 'steps[0].process', false],
            'Warten keine Wahrheit' => [[...$call, 'wait' => 'ja'], 'call_wait', 'steps[0].wait', false],
            'Unbekannter Parameter' => [[...$call, 'params' => ['rechnung' => 'param(rechnung)', 'x' => '1']], 'start_param_unknown', 'steps[0].params.x', false],
            'Pflichtparameter fehlt' => [[...$call, 'params' => []], 'start_param_required', 'steps[0].params', false],
            'Datensatz an Prozess von Hand' => [[...$call, 'record' => 'param(rechnung)'], 'call_record_manual', 'steps[0].record', false],
            'Datensatz fehlt' => [['id' => 'c', 'block' => 'call', 'process' => 'ueberwachen'], 'call_record_required', 'steps[0].record', true],
            'Auswahl in Wiederholung' => [['id' => 'r', 'block' => 'repeat', 'until' => '1 = 1', 'steps' => [['id' => 's', 'block' => 'select', 'table' => 'rechnungen', 'as' => 't']]], 'repeat_block', 'steps[0].steps[0].block', false],
            'Schleife ohne Auswahl' => [['id' => 'je', 'block' => 'foreach', 'in' => '@x', 'do' => [$call]], 'process_foreach_position', 'steps[0]', false],
        ];
    }

    public function test_the_validator_refuses_a_cycle_and_waiting_in_foreach(): void
    {
        // a ruft b, die neue Fassung von b riefe a.
        $this->process($this->manual('b', [['id' => 'e', 'block' => 'end']], [], []));
        $this->process($this->manual('a', [['id' => 'b', 'block' => 'call', 'process' => 'b']], ['b'], []));
        $cycle = app(ProcessValidator::class)->validate($this->manual('b', [['id' => 'a', 'block' => 'call', 'process' => 'a']], ['a'], []), (int) $this->table()->app_id)->errors;
        $this->assertContains(['steps[0].process', 'processes.call_cycle'], array_map(static fn (array $error): array => [$error['path'], $error['code']], $cycle));

        $this->process($this->watcher());
        $foreach = app(ProcessValidator::class)->validate($this->manual('alle', [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'ueberwachen', 'block' => 'call', 'process' => 'ueberwachen'],
                ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ]],
        ], ['ueberwachen'], []), (int) $this->table()->app_id)->errors;
        $codes = array_map(static fn (array $error): array => [$error['path'], $error['code']], $foreach);
        $this->assertContains(['steps[1].do[0].wait', 'processes.call_wait_foreach'], $codes);
        $this->assertContains(['steps[1].do[1].block', 'processes.foreach_block'], $codes);
    }

    /**
     * Prozess von Hand mit Parameter „rechnung“ (leer: ohne Parameter).
     *
     * @param  list<array<string, mixed>>  $steps
     * @param  list<string>  $calls  aufgerufene Prozesse
     * @param  list<array<string, mixed>>|null  $params
     * @return array<string, mixed>
     */
    private function manual(string $key, array $steps, array $calls = [], ?array $params = null): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => $key,
            'trigger' => ['on' => 'manual'],
            'params' => $params ?? [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
                ...array_map(static fn (string $process): array => ['command' => 'process.start', 'process' => $process], $calls),
            ],
            'steps' => $steps,
        ];
    }

    /**
     * Prüfen: wartet eine Stunde, setzt dann die Mahnstufe auf 1.
     *
     * @param  list<array<string, mixed>>|null  $steps
     * @return array<string, mixed>
     */
    private function checker(?array $steps = null): array
    {
        return $this->manual('pruefen', $steps ?? [
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
        ]);
    }

    /**
     * Überwachen: Prozess für eine Rechnung, wartet einen Tag und setzt die Gebühr.
     *
     * @return array<string, mixed>
     */
    private function watcher(): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'ueberwachen',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['mahnstufe'], 'when' => 'mahnstufe >= 9'],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 1]],
                ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => '5']],
            ],
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function process(array $document, bool $approve = true): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'process',
            'name' => ['de' => (string) $document['key']],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    private function runTask(ScheduledTask $task): TaskRun
    {
        return app(TaskRunner::class)->run($task->refresh(), TaskRun::SCHEDULE);
    }
}
