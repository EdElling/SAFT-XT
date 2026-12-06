<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Models\Activity;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessUndo;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Livewire\Livewire;

/**
 * Rücknahme eines Laufs über den Kopf je Kennung (B-142 P1b.1, ARCHITECTURE Nr. 50, PROCESSES.md §7.6): alte Werte aus
 * dem Änderungsprotokoll, angelegte Datensätze in den Papierkorb, seither geänderte bleiben, Mitteilungen bleiben; wer
 * zurücknehmen darf und wann nicht.
 */
class ProcessUndoTest extends ProcessTestCase
{
    public function test_undo_brings_the_old_values_back_and_marks_the_instance(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));
        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertNull($this->value('R-1', 'gemahnt_am'));
        $this->assertSame('0.00', (string) $this->value('R-1', 'gebuehr'));

        $instance->refresh();
        $this->assertSame(ProcessInstance::UNDONE, $instance->status);
        $this->assertSame($this->admin->id, $instance->undone_by);
        $result = array_intersect_key((array) $instance->undo_result, array_flip(['reverted', 'skipped', 'notifications']));
        ksort($result);
        $this->assertSame(['notifications' => 1, 'reverted' => 2, 'skipped' => 0], $result);
        $this->assertStringContainsString(trans_choice('processes.undo.notifications_remain', 1, ['count' => 1]), (string) $item->message);

        // Eigene Kennung der Rücknahme im Protokoll, Herkunft „process“.
        $logged = Activity::query()->where('subject_id', $this->invoices['R-1'])->where('event', 'updated')->latest('id')->first();
        $this->assertSame(['process', 'undo:'.$instance->uuid], [$logged?->properties['via'] ?? null, $logged?->properties['run'] ?? null]);

        // Vollständig zurückgenommen: kein zweites Mal.
        $this->assertSame('undone', (new ProcessUndo($instance))->problem($this->admin));
    }

    public function test_a_record_changed_since_stays_and_the_rest_is_undone(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));
        app(RecordWriter::class)->update($this->record('R-1'), ['mahnstufe' => 5]);

        $item = $this->undo($instance);

        $this->assertSame([5, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertSame([1, 1], [(int) $item->result['changed'], (int) $item->result['reverted']]);
        // Teilweise zurückgenommen: ein zweiter Versuch bleibt möglich.
        $this->assertNull((new ProcessUndo($instance->refresh()))->problem($this->admin));
    }

    public function test_created_records_go_to_the_recycle_bin(): void
    {
        $document = $this->dunning([
            'key' => 'kopien',
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.create', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'kopie', 'block' => 'command', 'command' => 'record.create', 'table' => 'rechnungen', 'values' => ['nummer' => "'R-1-K'", 'status' => "'offen'"]],
                ]],
            ],
        ]);
        $instance = $this->start($this->define($document));
        $copy = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->where('nummer', 'R-1-K')->sole();

        $this->undo($instance);

        $this->assertTrue(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->withTrashed()->findOrFail($copy->getKey())->trashed());
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
    }

    public function test_the_starter_undoes_with_the_declared_effect_others_may_not(): void
    {
        $definition = $this->define($this->dunning());
        // Startrecht und Lesen, aber kein Ändern: die Rücknahme handelt wie der Lauf (Entscheid 1 zu P1b.1).
        $starter = $this->person([$definition->runPermission(), ...self::dataRights('view')]);
        $instance = $this->confirm($this->start($definition, ['stichtag' => '2026-12-06'], $starter), [], $starter);
        $other = User::factory()->create();

        $this->assertSame('not_allowed', (new ProcessUndo($instance))->problem($other));

        $item = $this->undo($instance, $starter);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_an_open_run_and_a_run_without_change_log_cannot_be_undone(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame('open', (new ProcessUndo($instance))->problem($this->admin));

        $instance = $this->confirm($instance);
        config(['activitylog.enabled' => false]);
        $this->assertSame('no_log', (new ProcessUndo($instance))->problem($this->admin));

        $item = $this->undo($instance);
        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
    }

    public function test_the_instance_page_shows_the_preview_and_undoes(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));

        $preview = (new ProcessUndo($instance))->preview();
        $this->assertSame([2, 1, 2], [$preview['counts']['revert'], $preview['notifications'], $preview['tables']['rechnungen']['count']]);
        $html = view('filament.processes.undo-confirm', ['preview' => $preview, 'scan' => ProcessUndo::SCAN, 'again' => false])->render();
        $this->assertStringContainsString('data-process-undo-table="rechnungen"', $html);
        $this->assertStringContainsString(trans_choice('processes.undo.notifications_remain', 1, ['count' => 1]), $html);

        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])
            ->assertActionVisible('undo')
            ->callAction('undo');

        $this->assertSame(ProcessInstance::UNDONE, $instance->refresh()->status);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));

        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])->assertActionHidden('undo');
    }

    private function undo(ProcessInstance $instance, ?User $user = null): WorkItem
    {
        $user ??= $this->admin;
        $this->actingAs($user);

        return app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $user, $instance->app_id);
    }

    private function record(string $nummer): DynamicRecord
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
    }
}
