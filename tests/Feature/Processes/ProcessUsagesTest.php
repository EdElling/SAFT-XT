<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Usages\TableUsage;
use App\DynamicData\Usages\TableUsages;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\CustomTables\RelationManagers\UsagesRelationManager;
use App\Models\CustomField;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Processes\ApprovalWatch;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Processes\ProcessUsages;
use Livewire\Livewire;

/**
 * Nutzungen von Feldern und Tabellen durch Regeln, Läufe und Prozesse (B-142 P5.2, ARCHITECTURE Nr. 98): Reiter
 * „Verwendet in“, Umbenennen führt die Dokumente in place nach, Löschen sperrt die aktuelle Version.
 */
class ProcessUsagesTest extends RuleTestCase
{
    public function test_the_tab_lists_the_run_with_version_draft_and_the_fields_it_uses(): void
    {
        $run = $this->define($this->dunning());
        $run->revise($this->dunning(['description' => 'neu']), $this->admin->id);

        $usage = collect(app(TableUsages::class)->of($this->table()))->firstWhere('area', TableUsage::AUTOMATION);

        $this->assertNotNull($usage);
        $this->assertSame('Mahnlauf', $usage->name);
        $this->assertStringContainsString('Lauf · Version 1 · Entwurf Version 2', $usage->detail);

        foreach (['Status', 'Mahnstufe', 'Fällig am', 'Nummer', 'Gebühr', 'Gemahnt am'] as $label) {
            $this->assertStringContainsString($label, $usage->detail);
        }

        $this->assertNotNull($usage->url);

        // Die Anmeldungen nennt der Lauf nicht; die Regel dort schon (auch über die Verknüpfung auf die Kurse).
        $this->defineRule($this->rule('voll', ['events' => ['created'], 'when' => 'kurs.belegt >= kurs.plaetze'], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Der Kurs {{kurs.titel}} ist voll.'],
        ]));
        $courses = collect(app(TableUsages::class)->of($this->rulesTable('kurse')))->where('area', TableUsage::AUTOMATION)->values();

        $this->assertSame(['Regel voll'], $courses->pluck('name')->all());
        $this->assertStringContainsString('Felder: Titel, Plätze, Belegt', $courses[0]->detail);

        Livewire::test(UsagesRelationManager::class, ['ownerRecord' => $this->table(), 'pageClass' => EditCustomTable::class])
            ->assertSee('Mahnlauf')
            ->filterTable('area', TableUsage::AUTOMATION)
            ->assertSee('Entwurf Version 2');
    }

    public function test_renaming_a_field_rewrites_the_run_in_place_and_keeps_its_approval(): void
    {
        $run = $this->define($this->dunning());

        $this->service()->updateField($this->field('rechnungen', 'mahnstufe'), ['name' => 'stufe']);
        $this->service()->updateField($this->field('rechnungen', 'gebuehr'), ['name' => 'betrag']);
        app(ApprovalWatch::class)->flush();

        $run->refresh();
        $document = $run->currentVersion()->document();
        $steps = $document['steps'];

        $this->assertSame(1, $run->versions()->count());
        $this->assertTrue($run->is_active);
        $this->assertTrue($run->currentVersion()->isApproved());
        $this->assertSame("status = 'offen' and stufe < 3 and faellig_am < add_days(param(stichtag), -30)", $steps[0]['where']);
        // Der Parameter „gebuehr“ heisst weiter so; nur das Feld ist umbenannt.
        $this->assertEquals(['stufe' => 'stufe + 1', 'gemahnt_am' => 'param(stichtag)', 'betrag' => 'betrag + param(gebuehr)'], $steps[2]['do'][0]['values']);
        $this->assertSame('stufe >= 2', $steps[2]['do'][1]['condition']);

        $instance = $this->confirm($this->start($run));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([3, '5.00'], [$this->value('R-2', 'stufe'), (string) $this->value('R-2', 'betrag')]);
    }

    public function test_renaming_rewrites_the_rule_and_leaves_a_same_named_field_of_another_table(): void
    {
        $run = $this->define($this->dunning());
        $rule = $this->defineRule($this->rule('bestaetigen', ['events' => ['updated'], 'fields' => ['status'], 'when' => "changed(status) and old(status) = 'neu' and status = 'bestaetigt'"], [
            ['id' => 'datum', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()', 'bemerkung' => 'name']],
        ]));
        $after = $this->defineRule($this->rule('melden', ['events' => ['updated']], [
            ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['user' => 'verantwortlich'], 'title' => ['de' => 'Bestätigt: {{name}} ({{status}})', 'en' => 'Confirmed: {{name}}']],
        ], phase: 'after'), 1);

        $this->service()->updateField($this->field('anmeldungen', 'status'), ['name' => 'zustand']);
        $this->service()->updateField($this->field('anmeldungen', 'name'), ['name' => 'person']);
        $this->service()->updateField($this->field('anmeldungen', 'verantwortlich'), ['name' => 'zustaendig']);
        app(ApprovalWatch::class)->flush();

        $document = $rule->refresh()->currentVersion()->document();

        $this->assertSame(['zustand'], $document['trigger']['fields']);
        $this->assertSame("changed(zustand) and old(zustand) = 'neu' and zustand = 'bestaetigt'", $document['trigger']['when']);
        $this->assertSame('person', $document['steps'][0]['values']['bemerkung']);
        $this->assertTrue($rule->is_active);

        $notify = $after->refresh()->currentVersion()->document()['steps'][0];
        $this->assertSame(['user' => 'zustaendig'], $notify['to']);
        $this->assertSame(['de' => 'Bestätigt: {{person}} ({{zustand}})', 'en' => 'Confirmed: {{person}}'], $notify['title']);
        $this->assertTrue($after->is_active);

        // Der Lauf nennt das Feld „status“ der Rechnungen: unverändert.
        $this->assertStringStartsWith("status = 'offen'", $run->refresh()->currentVersion()->document()['steps'][0]['where']);
    }

    public function test_renaming_reaches_a_draft_and_the_version_of_a_waiting_instance(): void
    {
        $process = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
        ]);
        $instance = $this->start($process, ['rechnung' => $this->invoices['R-1']]);
        $draft = $process->revise([...$process->currentVersion()->document(), 'description' => 'Entwurf', 'steps' => [
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
        ]], $this->admin->id);

        $this->service()->updateField($this->field('rechnungen', 'mahnstufe'), ['name' => 'stufe']);

        $this->assertSame(['stufe' => 'param(rechnung).stufe + 1'], $process->refresh()->currentVersion()->document()['steps'][1]['values']);
        $this->assertSame(['stufe' => '1'], $draft->refresh()->document()['steps'][0]['values']);

        $this->travel(2)->hours();
        app(ProcessService::class)->wakeDue();
        $this->drive($instance);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status, (string) $instance->message);
        $this->assertSame(1, $this->value('R-1', 'stufe'));
    }

    public function test_dropping_is_blocked_by_the_current_version_and_only_warned_for_a_draft(): void
    {
        $run = $this->define($this->dunning());
        $this->service()->updateField($this->field('rechnungen', 'gemahnt_am'), ['is_active' => false]);
        app(ApprovalWatch::class)->flush();

        // Das Deaktivieren macht die Freigabe ungültig (Nr. 83); die Version nutzt das Feld weiter.
        $this->assertTrue($run->refresh()->approvalInvalid());
        $this->assertDropFails('gemahnt_am', __('tables.errors.used_by_definition', ['name' => 'gemahnt_am', 'process' => 'Mahnlauf', 'version' => 1]));

        // Bewusst deaktiviert und nur noch im Entwurf: Warnung im Dialog, Löschen geht.
        $run->revise($this->dunning(['description' => 'Entwurf']), $this->admin->id);
        $run->forceFill(['is_active' => false, 'approval_problem' => null])->save();
        $field = $this->field('rechnungen', 'gemahnt_am');

        $this->assertSame(['Mahnlauf'], app(ProcessUsages::class)->warningsForField($field));
        $this->service()->dropField($field, 'gemahnt_am');
        $this->assertNull($this->table()->fields->firstWhere('name', 'gemahnt_am'));
    }

    public function test_a_table_used_by_an_active_rule_cannot_be_dropped(): void
    {
        $dates = $this->service()->createTable(['name' => 'termine', 'label' => 'Termine'], [['name' => 'datum', 'label' => 'Datum', 'type' => 'date']]);
        $notes = $this->service()->createTable(['name' => 'notizen', 'label' => 'Notizen'], [['name' => 'text', 'label' => 'Text', 'type' => 'string']]);
        $this->defineRule([...$this->rule('kein_datum', ['table' => 'termine', 'events' => ['created']], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Datum fehlt'],
        ]), 'trigger' => ['on' => 'record', 'table' => 'termine', 'events' => ['created'], 'when' => 'isblank(datum)']]);

        // Eine Tabelle ohne Nutzung lässt sich löschen; die Termine nennt die Regel.
        $this->service()->updateTable($notes, ['is_active' => false]);
        $this->service()->dropTable($notes->refresh(), 'notizen');
        $this->service()->updateTable($dates, ['is_active' => false]);

        try {
            $this->service()->dropTable($dates->refresh(), 'termine');
            $this->fail('Das Löschen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(__('tables.errors.table_used_by_definition', ['name' => 'termine', 'process' => 'Regel kein_datum', 'version' => 1]), $e->getMessage());
        }
    }

    private function field(string $table, string $name): CustomField
    {
        return $this->rulesTable($table)->fields->firstWhere('name', $name);
    }

    private function assertDropFails(string $name, string $message): void
    {
        try {
            $this->service()->dropField($this->field('rechnungen', $name), $name);
            $this->fail('Das Löschen hätte abgelehnt werden müssen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * Prozess für eine Rechnung, von Hand gestartet, freigegeben.
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function process(array $steps): ProcessDefinition
    {
        $document = [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'nachfassen',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => $steps,
        ];
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'nachfassen', 'kind' => 'process', 'name' => ['de' => 'Nachfassen']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }
}
