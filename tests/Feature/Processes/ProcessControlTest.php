<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessInstances\Pages\ListProcessInstances;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\CustomField;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFlow;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessUndo;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/**
 * Kontrolle nach PROCESSES.md §7.7 (B-142 P3.4b, ARCHITECTURE Nr. 90): Recht *Prozesse: überwachen*, Schritt
 * wiederholen, Rücknahme eines Prozesses samt Unterprozessen, Schutz der Versionen offener Instanzen beim Löschen von
 * Feldern und Tabellen (§7.5), Mitteilung an die Überwachung (Frage 44), Liste „Überwachung“.
 */
class ProcessControlTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
        // Eindeutige Kennung: Ein zweiter Datensatz mit derselben lässt einen Schritt scheitern, bis die Ursache behoben ist.
        $this->service()->addField($this->table(), ['name' => 'kennung', 'label' => 'Kennung', 'type' => 'string', 'is_unique' => true]);
        app(RecordWriter::class)->update($this->record('R-2'), ['kennung' => 'K-1']);
    }

    public function test_retry_runs_the_failed_piece_again_and_keeps_the_failed_line(): void
    {
        $instance = $this->start($this->process($this->marking()), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame(ProcessInstance::FAILED, $instance->status);
        // Das Stück ist als Ganzes zurückgerollt.
        $this->assertSame('0.00', (string) $this->value('R-1', 'gebuehr'));
        $this->assertNull($instance->retryProblem());

        app(RecordWriter::class)->update($this->record('R-2'), ['kennung' => 'K-2']);
        $instance = app(ProcessService::class)->retry($instance, $this->admin);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertNull($instance->finished_at === null ? 'offen' : null);
        $this->assertSame(['7.00', 'K-1'], [(string) $this->value('R-1', 'gebuehr'), $this->value('R-1', 'kennung')]);
        $this->assertSame(1, $instance->attempt());
        $this->assertSame(
            [['kennzeichnen', 0, ProcessStep::FAILED], ['gebuehr', 1, ProcessStep::DONE], ['kennzeichnen', 1, ProcessStep::DONE]],
            ProcessStep::query()->where('process_instance_id', $instance->id)->orderBy('id')->get()
                ->map(static fn (ProcessStep $step): array => [$step->block, $step->attempt, $step->status])->all(),
        );
        // Erledigt: kein weiteres Wiederholen.
        $this->assertSame('not_failed', $instance->retryProblem());
    }

    public function test_retry_after_a_wait_point_does_not_wait_again(): void
    {
        $instance = $this->start($this->process($this->marking([['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]])), ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $this->assertSame(ProcessInstance::FAILED, $instance->refresh()->status);

        app(RecordWriter::class)->update($this->record('R-2'), ['kennung' => 'K-2']);
        $instance = app(ProcessService::class)->retry($instance, $this->admin);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(1, ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'warten')->count());
    }

    public function test_a_process_ended_by_its_definition_cannot_be_retried(): void
    {
        $failed = $this->start($this->process($this->manual('gesperrt', [['id' => 'aus', 'block' => 'fail', 'message' => 'gesperrt']])), ['rechnung' => $this->invoices['R-1']]);
        $endless = $this->start($this->process($this->manual('endlos', [['id' => 'runde', 'block' => 'repeat', 'until' => '1 = 0', 'max' => 1, 'steps' => [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
        ]]])), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame([ProcessInstance::FAILED, 'final'], [$failed->status, $failed->retryProblem()]);
        $this->assertSame([ProcessInstance::FAILED, 'final'], [$endless->status, $endless->retryProblem()]);

        try {
            app(ProcessService::class)->retry($failed, $this->admin);
            $this->fail('Wiederholen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.retry_final', $e->errorCode);
        }
    }

    public function test_a_failed_subprocess_is_retried_at_the_caller_which_starts_a_new_one(): void
    {
        $this->process($this->marking(key: 'pruefen'));
        $caller = $this->start($this->process($this->manual('aufrufer', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);

        $callee = $caller->callees()->sole();
        $this->assertSame([ProcessInstance::FAILED, ProcessInstance::FAILED], [$caller->refresh()->status, $callee->status]);
        $this->assertSame(ProcessFlow::CALL_FAILED, ProcessStep::query()->where('process_instance_id', $caller->id)->where('status', ProcessStep::FAILED)->sole()->error_code);
        $this->assertSame(['at_caller', null], [$callee->retryProblem(), $caller->retryProblem()]);

        app(RecordWriter::class)->update($this->record('R-2'), ['kennung' => 'K-2']);
        $caller = app(ProcessService::class)->retry($caller, $this->admin);

        $this->assertSame(ProcessInstance::DONE, $caller->status, (string) $caller->message);
        $this->assertSame([ProcessInstance::FAILED, ProcessInstance::DONE], $caller->callees()->orderBy('id')->pluck('status')->all());
        $this->assertSame('K-1', $this->value('R-1', 'kennung'));
    }

    public function test_monitoring_sees_and_controls_instances_for_all_but_changes_no_definition(): void
    {
        $definition = $this->process($this->marking([['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]]));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $monitor = $this->person([ProcessPermissions::MONITOR], 'Überwachung');
        $other = $this->person(self::dataRights('view'), 'Lesen');

        $this->assertSame([true, true, true, true, true], [
            $monitor->can('view', $instance), $monitor->can('update', $instance), $monitor->can('cancel', $instance),
            $monitor->can('retry', $instance), $monitor->can('undo', $instance),
        ]);
        $this->assertSame([true, false, false, false], [
            $monitor->can('view', $definition), $monitor->can('update', $definition), $monitor->can('start', $definition), $monitor->can('approve', $definition),
        ]);
        $this->assertSame([false, false], [$monitor->can('download', $instance), $other->can('view', $instance)]);

        // „Jetzt fortsetzen“ überspringt, was die Definition verlangt: nur mit *verwalten*.
        try {
            app(ProcessService::class)->wake($instance, $monitor);
            $this->fail('Jetzt fortsetzen hätte abgelehnt werden müssen.');
        } catch (AuthorizationException) {
            $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);
        }

        $this->assertSame(ProcessInstance::CANCELLED, app(ProcessService::class)->cancel($instance, $monitor)->status);
    }

    public function test_monitoring_does_not_reach_personal_runs_and_who_only_saved_does_not_control(): void
    {
        $monitor = $this->person([ProcessPermissions::MONITOR], 'Überwachung');
        $owner = $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')], 'Eigene');
        $personal = $this->define($this->dunning(['key' => 'mein_lauf', 'effect' => [], 'limits' => ['max_records' => 10]]), false);
        $personal->update(['owner_id' => $owner->id, 'is_active' => true, 'current_version' => 1]);
        $run = ProcessInstance::query()->create([
            'process_definition_id' => $personal->id, 'process_version_id' => $personal->versions()->sole()->id, 'app_id' => $personal->app_id,
            'user_id' => $owner->id, 'status' => ProcessInstance::PAUSED, 'origin' => ProcessInstance::MANUAL,
        ]);

        $this->assertSame([false, false, false], [$monitor->can('view', $run), $monitor->can('cancel', $run), $monitor->can('view', $personal)]);

        // Beim Speichern gestartet: Die Person, die gespeichert hat, sieht die Instanz, steuert sie aber nicht.
        $saver = $this->person(self::dataRights('view', 'update'), 'Sachbearbeitung');
        $triggered = ProcessInstance::query()->create([
            'process_definition_id' => $this->process($this->marking())->id, 'app_id' => $personal->app_id,
            'user_id' => $saver->id, 'status' => ProcessInstance::WAITING, 'origin' => ProcessInstance::RECORD,
        ]);

        $this->assertSame([true, false, false, true], [$saver->can('view', $triggered), $saver->can('update', $triggered), $saver->can('cancel', $triggered), $monitor->can('cancel', $triggered)]);
    }

    public function test_undo_takes_back_the_process_and_its_subprocesses_in_one_go(): void
    {
        $this->process($this->manual('pruefen', [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '4']],
        ]));
        $caller = $this->start($this->process($this->manual('aufrufer', [
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);
        $callee = $caller->callees()->sole();

        $this->assertSame([ProcessInstance::DONE, ProcessInstance::DONE], [$caller->refresh()->status, $callee->status]);
        $this->assertSame(['7.00', 4], [(string) $this->value('R-1', 'gebuehr'), $this->value('R-1', 'mahnstufe')]);

        // Nur an der obersten Instanz.
        $this->assertSame(['not_allowed', null], [(new ProcessUndo($callee))->problem($this->admin), (new ProcessUndo($caller))->problem($this->admin)]);
        $preview = (new ProcessUndo($caller))->preview();
        $this->assertSame([1, 1], [$preview['subprocesses'], $preview['counts']['revert']]);

        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $caller->id], $this->admin, $caller->app_id);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['0.00', 0], [(string) $this->value('R-1', 'gebuehr'), $this->value('R-1', 'mahnstufe')]);
        $this->assertSame([ProcessInstance::UNDONE, ProcessInstance::UNDONE], [$caller->refresh()->status, $callee->refresh()->status]);
        $this->assertSame(1, $caller->undo_result['subprocesses'] ?? null);
    }

    public function test_undo_of_a_tree_follows_a_field_renamed_since(): void
    {
        $this->process($this->manual('pruefen', [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '4']],
        ]));
        $caller = $this->start($this->process($this->manual('aufrufer', [
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(4, $this->value('R-1', 'mahnstufe'));

        // Das Feld, das der Unterprozess unter seiner eigenen Kennung schrieb, heisst inzwischen anders (B-284).
        $this->service()->updateField($this->field('mahnstufe'), ['name' => 'stufe']);

        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $caller->id], $this->admin, $caller->app_id);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['0.00', 0], [(string) $this->value('R-1', 'gebuehr'), $this->value('R-1', 'stufe')]);
        $this->assertArrayNotHasKey('lost_fields', (array) $item->result);
    }

    public function test_a_process_with_an_open_subprocess_cannot_be_undone(): void
    {
        $this->process($this->manual('pruefen', [['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]]));
        $caller = $this->start($this->process($this->manual('aufrufer', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)'], 'wait' => false],
        ], ['pruefen'])), ['rechnung' => $this->invoices['R-1']]);

        $this->assertSame([ProcessInstance::DONE, ProcessInstance::WAITING], [$caller->refresh()->status, $caller->callees()->sole()->status]);
        $this->assertSame('open', (new ProcessUndo($caller))->problem($this->admin));
    }

    public function test_a_field_used_by_a_version_with_open_instances_cannot_be_dropped(): void
    {
        $definition = $this->process($this->manual('nachfassen', [
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
        ]));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        // Ein Feld, das die Version nicht nennt, lässt sich löschen.
        $this->dropField('gemahnt_am');
        $this->assertNull($this->field('gemahnt_am'));

        try {
            $this->dropField('gebuehr');
            $this->fail('Das Löschen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(trans_choice('tables.errors.used_by_open_instances', 1, ['name' => 'gebuehr', 'process' => 'nachfassen', 'version' => 1, 'count' => 1]), $e->getMessage());
        }

        $this->assertNotNull($this->field('gebuehr'));

        // Ist die Instanz zu Ende, hält die aktuelle Version das Feld weiter (B-142 P5.2), bis die Definition bewusst
        // deaktiviert ist.
        app(ProcessService::class)->cancel($instance->refresh(), $this->admin);

        try {
            $this->service()->dropField($this->field('gebuehr'), 'gebuehr');
            $this->fail('Das Löschen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(__('tables.errors.used_by_definition', ['name' => 'gebuehr', 'process' => 'nachfassen', 'version' => 1]), $e->getMessage());
        }

        $definition->refresh()->forceFill(['is_active' => false, 'approval_problem' => null])->save();
        $this->service()->dropField($this->field('gebuehr'), 'gebuehr');
        $this->assertNull($this->field('gebuehr'));
    }

    public function test_a_stopped_piece_nobody_watches_is_reported_to_monitoring_too(): void
    {
        $definition = $this->process($this->marking([['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]]));
        $monitor = $this->person([ProcessPermissions::MONITOR], 'Überwachung');
        $other = $this->person(self::dataRights('view'), 'Lesen');
        $starter = $this->person([$definition->runPermission()], 'Starten');
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']], $starter);
        $starter->update(['is_active' => false]);

        $this->travel(2)->hours();
        auth()->logout();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(ProcessInstance::FAILED, $instance->refresh()->status);
        $title = __('processes.notifications.process_failed', ['name' => $definition->displayName()]);
        $this->assertContains($title, $this->titles($monitor));
        $this->assertContains($title, $this->titles($this->admin));
        $this->assertSame([], $this->titles($other));
        // Die startende Person ist nicht mehr aktiv: Sie erfährt es nicht.
        $this->assertNotContains($title, $this->titles($starter));
    }

    public function test_the_monitoring_list_shows_the_instances_of_the_apps_the_person_oversees(): void
    {
        $definition = $this->process($this->marking([['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]]]));
        $waiting = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $done = $this->start($this->process($this->manual('kurz', [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
        ])), ['rechnung' => $this->invoices['R-4']]);
        $this->assertSame(ProcessInstance::DONE, $done->status);

        $this->actingAs($this->person([ProcessPermissions::MONITOR], 'Überwachung'));

        // Vorgabe: was Aufmerksamkeit braucht; ohne Filter auch das Beendete.
        Livewire::test(ListProcessInstances::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$waiting])
            ->assertCanNotSeeTableRecords([$done])
            ->removeTableFilter('status')
            ->assertCanSeeTableRecords([$waiting, $done]);

        $this->actingAs($this->person(self::dataRights('view'), 'Lesen'));
        $this->get(ProcessInstanceResource::getUrl('index'))->assertForbidden();
    }

    /**
     * Prozess „kennzeichnen“: setzt die Gebühr und danach die Kennung K-1 – die scheitert, solange ein anderer
     * Datensatz sie trägt.
     *
     * @param  list<array<string, mixed>>  $before  Blöcke davor
     * @return array<string, mixed>
     */
    private function marking(array $before = [], string $key = 'kennzeichnen'): array
    {
        return $this->manual($key, [
            ...$before,
            ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['gebuehr' => '7']],
            ['id' => 'kennzeichnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['kennung' => "'K-1'"]],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  list<string>  $calls  Schlüssel aufgerufener Prozesse
     * @return array<string, mixed>
     */
    private function manual(string $key, array $steps, array $calls = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => $key,
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
                ...array_map(static fn (string $process): array => ['command' => 'process.start', 'process' => $process], $calls),
            ],
            'steps' => $steps,
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function process(array $document): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'process',
            'name' => ['de' => (string) $document['key']],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    private function record(string $nummer): DynamicRecord
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
    }

    private function field(string $name): ?CustomField
    {
        return $this->table()->fields->firstWhere('name', $name);
    }

    /** Feld deaktivieren und löschen (gelöscht wird nur Deaktiviertes). */
    private function dropField(string $name): void
    {
        $field = $this->field($name);
        $this->assertNotNull($field);
        $this->actingAs($this->admin);
        $this->service()->updateField($field, ['is_active' => false]);
        $this->service()->dropField($field->refresh(), $name);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }
}
