<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Models\Activity;
use App\Models\CustomField;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\WorkItem;
use App\Processes\ProcessUndo;
use App\Services\DynamicSchemaService;
use App\Work\Types\UndoWork;
use App\Work\WorkService;

/**
 * Rücknahme, nachdem sich die Struktur der Tabelle geändert hat (B-284): Das Änderungsprotokoll nennt Felder beim Namen,
 * den sie beim Schreiben hatten.
 */
class UndoAfterSchemaChangeTest extends ProcessTestCase
{
    public function test_a_renamed_field_is_taken_back_under_its_new_name(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));
        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        $this->schema()->updateField($this->field('mahnstufe'), ['name' => 'stufe']);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('0.00', (string) $this->value('R-1', 'gebuehr'));
        $this->assertSame([0, 2], [$this->value('R-1', 'stufe'), $this->value('R-2', 'stufe')]);
    }

    public function test_renamed_twice_and_a_new_field_with_the_old_name_stays_untouched(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));

        $this->schema()->updateField($this->field('mahnstufe'), ['name' => 'stufe']);
        $this->schema()->updateField($this->field('stufe'), ['name' => 'mahnung']);
        $this->schema()->addField($this->table(), ['name' => 'mahnstufe', 'label' => 'Neu', 'type' => 'integer']);
        // Im neuen Feld steht, was der Lauf ins alte schrieb: Über den Namen zugeordnet, ginge der alte Wert hierher.
        app(RecordWriter::class)->update($this->record('R-1'), ['mahnstufe' => 1]);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnung'), $this->value('R-2', 'mahnung')]);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        $this->assertSame([2, 0], [(int) $item->result['reverted'], (int) $item->result['skipped']]);
        $this->assertArrayNotHasKey('lost_fields', (array) $item->result);
    }

    public function test_a_deleted_field_is_named_in_the_preview_and_the_result_and_the_rest_goes_back(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->drop('gemahnt_am');

        $note = __('work.bulk.undo.lost.gone', ['fields' => 'rechnungen.gemahnt_am']);
        $preview = (new ProcessUndo($instance))->preview();
        $this->assertSame([[$note], 2], [$preview['lost'], $preview['counts']['revert']]);
        $html = view('filament.processes.undo-confirm', ['preview' => $preview, 'scan' => ProcessUndo::SCAN, 'again' => false])->render();
        $this->assertStringContainsString('data-process-undo-lost', $html);
        $this->assertStringContainsString(e($note), $html);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertStringContainsString($note, (string) $item->message);
        $this->assertSame(['rechnungen.gemahnt_am' => 'gone'], $instance->refresh()->undo_result['lost_fields'] ?? null);
        $this->assertSame(2, $instance->undo_result['reverted'] ?? null);
    }

    public function test_a_field_deleted_and_created_again_under_the_same_name_is_not_written(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->drop('mahnstufe');
        $this->schema()->addField($this->table(), ['name' => 'mahnstufe', 'label' => 'Neu', 'type' => 'integer']);
        app(RecordWriter::class)->update($this->record('R-1'), ['mahnstufe' => 1]);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        $this->assertSame('0.00', (string) $this->value('R-1', 'gebuehr'));
        $this->assertSame(['rechnungen.mahnstufe' => 'gone'], $item->result['lost_fields'] ?? null);
    }

    public function test_without_the_log_of_the_fields_a_younger_field_is_never_the_one_meant(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $mark = (int) Activity::query()->max('id');
        $this->release($definition);
        $this->travel(5)->seconds();
        $this->drop('mahnstufe');
        $this->schema()->addField($this->table(), ['name' => 'mahnstufe', 'label' => 'Neu', 'type' => 'integer']);
        app(RecordWriter::class)->update($this->record('R-1'), ['mahnstufe' => 1]);
        // Gesetzter Zustand: Das Protokoll der Felder fehlt (ausgeschaltet oder gekürzt).
        Activity::query()->where('id', '>', $mark)->where('subject_type', (new CustomField)->getMorphClass())->delete();

        $item = $this->undo($instance);

        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        $this->assertSame(['rechnungen.mahnstufe' => 'gone'], $item->result['lost_fields'] ?? null);
    }

    public function test_an_inactive_field_is_named_as_inactive(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->schema()->updateField($this->field('gemahnt_am'), ['name' => 'mahndatum']);
        $this->schema()->updateField($this->field('mahndatum'), ['is_active' => false]);

        $item = $this->undo($instance);

        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertStringContainsString(__('work.bulk.undo.lost.inactive', ['fields' => 'rechnungen.mahndatum']), (string) $item->message);
    }

    public function test_a_record_changed_only_in_a_lost_field_counts_as_not_logged_and_names_the_field(): void
    {
        $document = $this->dunning();
        $document['steps'][2]['do'][0]['values'] = ['gemahnt_am' => 'param(stichtag)'];
        $definition = $this->define($document);
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->drop('gemahnt_am');

        $item = $this->undo($instance);

        $this->assertSame([0, 2], [(int) $item->result['reverted'], (int) $item->result['not_logged']]);
        $this->assertStringContainsString(__('work.bulk.undo.lost.gone', ['fields' => 'rechnungen.gemahnt_am']), (string) $item->message);
        // Unvollständig: Die Rücknahme bleibt angeboten wie bei jedem übersprungenen Datensatz.
        $this->assertNull((new ProcessUndo($instance->refresh()))->problem($this->admin));
    }

    public function test_a_changed_field_type_takes_the_value_back_when_it_still_fits(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->schema()->updateField($this->field('mahnstufe'), ['type' => 'string']);
        $this->assertSame('1', (string) $this->value('R-1', 'mahnstufe'));

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['0', '2'], [(string) $this->value('R-1', 'mahnstufe'), (string) $this->value('R-2', 'mahnstufe')]);
        $this->assertArrayNotHasKey('lost_fields', (array) $item->result);
    }

    public function test_records_of_a_deleted_table_count_as_gone_instead_of_failing(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $this->release($definition);
        $this->schema()->updateTable($this->table(), ['is_active' => false]);
        $this->schema()->dropTable($this->table(), 'rechnungen');

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [(int) $item->result['reverted'], (int) $item->result['gone']]);
        $this->assertStringContainsString(trans_choice('work.bulk.undo.gone', 2, ['count' => 2]), (string) $item->message);
    }

    /** Bewusst deaktiviert: Die Definition sperrt das Löschen ihrer Felder dann nicht mehr (Nr. 98). */
    private function release(ProcessDefinition $definition): void
    {
        $definition->forceFill(['is_active' => false, 'approval_problem' => null])->save();
    }

    private function drop(string $name): void
    {
        $this->schema()->updateField($this->field($name), ['is_active' => false]);
        $this->schema()->dropField($this->field($name), $name);
    }

    private function schema(): DynamicSchemaService
    {
        return app(DynamicSchemaService::class);
    }

    private function record(string $nummer): DynamicRecord
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
    }

    private function field(string $name): CustomField
    {
        return $this->table()->fields()->where('name', $name)->sole();
    }

    private function undo(ProcessInstance $instance): WorkItem
    {
        $this->actingAs($this->admin);

        return app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);
    }
}
