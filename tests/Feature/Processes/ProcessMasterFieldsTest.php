<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Processes\ProcessValidator;

/**
 * Felder des Haupt-Datensatzes in Läufen (B-142 P2.2, Rest von PROCESSES.md Frage 28, Nr. 79): in einem Lauf für alle
 * mit der deklarierten Wirkung, als Lesen abgeleitet; in persönlichen Läufen weiter abgelehnt.
 */
final class ProcessMasterFieldsTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'gebuehr', 'label' => 'Gebühr', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->service()->addField($this->table(), ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']]);
        $customer = $this->writer()->create('kunden', ['name' => 'Muster AG', 'gebuehr' => '7.5']);
        $this->writer()->update($this->record('R-1'), ['kunde' => $customer->id]);
    }

    private function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    private function record(string $nummer): DynamicRecord
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
    }

    /** @return array<string, mixed> */
    private function document(): array
    {
        return $this->dunning([
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.search', 'table' => 'kunden'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => 'gebuehr + kunde.gebuehr']],
                    ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Gebühr für {{kunde.name}}'],
                ]],
            ],
        ]);
    }

    public function test_a_run_for_everyone_reads_master_fields_and_derives_reading_their_table(): void
    {
        $result = app(ProcessValidator::class)->validate($this->document(), (int) $this->table()->app_id);

        $this->assertSame([], $result->errors);
        $this->assertContains(['command' => 'record.search', 'table' => 'kunden'], $result->derivedEffect()->toArray());

        $instance = $this->start($this->define($this->document()));

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertEquals(7.5, (float) $this->value('R-1', 'gebuehr'));
        $this->assertContains('Gebühr für Muster AG', $this->admin->notifications()->get()->map(static fn ($n): string => (string) $n->data['title'])->all());
    }

    public function test_a_personal_run_still_rejects_master_fields(): void
    {
        $result = app(ProcessValidator::class)->validate($this->document(), (int) $this->table()->app_id, personal: true);

        $messages = implode("\n", array_column($result->errors, 'message'));

        $this->assertStringContainsString('„kunde.gebuehr“) gibt es nur in Läufen für alle', $messages);
    }
}
