<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Processes\ProcessApproval;
use App\Processes\ProcessValidator;

/**
 * Gemeinsames der Regel-Tests (B-142 P2.1): Kurse mit Plätzen und belegten Plätzen (count der Anmeldungen), Anmeldungen
 * mit Kurs, Status, Person, Datum und Bemerkung; Regeln als freigegebene Definitionen der Art „rule“.
 */
abstract class RuleTestCase extends ProcessTestCase
{
    protected int $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'plaetze', 'label' => 'Plätze', 'type' => 'integer'],
        ]);
        $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'neu'], ['value' => 'bestaetigt']]]],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user'],
            ['name' => 'bestaetigt_am', 'label' => 'Bestätigt am', 'type' => 'date'],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->service()->addField($this->rulesTable('kurse'), ['name' => 'belegt', 'label' => 'Belegt', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'count(anmeldungen)']]);

        $this->course = (int) $this->writer()->create($this->rulesTable('kurse'), ['titel' => 'Gitarre', 'plaetze' => 2])->id;
    }

    protected function rulesTable(string $name = 'anmeldungen'): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name)->loadMissing('fields');
    }

    protected function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    /**
     * Regel auf den Anmeldungen.
     *
     * @param  array<string, mixed>  $trigger  ergänzt bzw. ersetzt den Auslöser
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array{command: string, table?: string}>|null  $effect  null: die abgeleitete
     * @return array<string, mixed>
     */
    protected function rule(string $key, array $trigger, array $steps, ?array $effect = null, string $phase = 'before'): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'rule',
            'key' => $key,
            'trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['created', 'updated'], ...$trigger],
            'phase' => $phase,
            'effect' => $effect ?? [],
            'steps' => $steps,
        ];
    }

    /**
     * Regel speichern und (mit der abgeleiteten Wirkung) freigeben.
     *
     * @param  array<string, mixed>  $document
     */
    protected function defineRule(array $document, int $order = 0, bool $approve = true, ?User $approver = null): ProcessDefinition
    {
        if ($document['effect'] === []) {
            $document['effect'] = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id)->derivedEffect()->toDocument();
        }

        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->rulesTable()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'rule',
            'sort_order' => $order,
            'name' => ['de' => 'Regel '.$document['key'], 'en' => 'Rule '.$document['key']],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $approver ?? $this->admin);
        }

        return $definition->refresh();
    }
}
