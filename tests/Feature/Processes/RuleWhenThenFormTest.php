<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Models\ProcessDefinition;
use App\Processes\Forms\RawPart;
use App\Processes\Rules\RuleDocumentForm;
use Livewire\Livewire;

/**
 * Formular „Wenn … und … dann“ (B-142 P2.3, Nr. 80): Formular und JSON im Gleichschritt, die Wirkung trägt das Formular
 * selbst ein, gespeichert wird nur das JSON; was das Formular nicht darstellen kann, sperrt es.
 */
final class RuleWhenThenFormTest extends RuleTestCase
{
    /** @return array<string, mixed> */
    private function jsonDocument(mixed $livewire): array
    {
        return (array) ProcessDefinitionForm::decode($livewire->get('data.document'))['document'];
    }

    /** @return array<string, mixed> */
    private function firstStep(mixed $livewire): array
    {
        return array_values((array) $livewire->get('data.rule.steps'))[0];
    }

    public function test_the_form_writes_the_json_with_the_derived_effect_and_saves_only_the_json(): void
    {
        $page = Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id, 'key' => 'bestaetigen', 'name' => ['de' => 'Bestätigen']])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.events', ['updated'])
            ->set('data.rule.fields', ['status'])
            ->set('data.rule.when', "changed(status) and status = 'bestaetigt'")
            ->set('data.rule.steps', ['s' => ['type' => 'set', 'id' => '', 'values' => ['v' => ['field' => 'bestaetigt_am', 'formula' => 'today()']]]]);

        // set() auf einen Repeater löst dessen Hook nicht aus; eine Formel danach schon.
        $page->set('data.rule.steps.s.values.v.formula', 'today()');

        $document = $this->jsonDocument($page);
        $this->assertSame(['on' => 'record', 'table' => 'anmeldungen', 'events' => ['updated'], 'fields' => ['status'], 'when' => "changed(status) and status = 'bestaetigt'"], $document['trigger']);
        $this->assertSame([['id' => 'set', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()']]], $document['steps']);
        $this->assertSame([['command' => 'record.update', 'table' => 'anmeldungen']], $document['effect'], 'Wirkung vom Prüfer abgeleitet.');

        $page->call('create')->assertHasNoFormErrors();

        $rule = ProcessDefinition::query()->where('key', 'bestaetigen')->sole();
        $this->assertSame($document['steps'], $rule->latestVersion()->document()['steps']);
    }

    public function test_the_json_fills_the_form_and_a_foreign_document_locks_it(): void
    {
        $rule = $this->defineRule($this->rule('voll', ['events' => ['created']], [
            ['id' => 'nein', 'block' => 'reject', 'message' => ['de' => 'Voll']],
        ]));

        $page = Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->assertSet('data.rule.table', 'anmeldungen')
            ->assertSet('data.rule_locked', false);
        $this->assertSame('Voll', $this->firstStep($page)['message']['de']);

        $document = $this->jsonDocument($page);
        $document['steps'][0]['message'] = ['de' => 'Ganz voll'];
        $page->set('data.document', ProcessDefinitionForm::encode($document));
        $this->assertSame('Ganz voll', $this->firstStep($page)['message']['de']);

        // Was ein Schritt nicht zeigen kann, sperrt nur ihn (P5.3a): er bleibt im Wortlaut, der Rest bleibt Formular.
        $document['steps'][0]['extra'] = true;
        $page->set('data.document', ProcessDefinitionForm::encode($document))
            ->assertSet('data.rule_locked', false)
            ->assertSee(__('rules.ui.form.raw_locked'));
        $this->assertSame(RawPart::TYPE, $this->firstStep($page)['type']);

        $page->set('data.rule.when', 'name = 1');
        $this->assertTrue($this->jsonDocument($page)['steps'][0]['extra']);
        $this->assertSame('name = 1', $this->jsonDocument($page)['trigger']['when']);

        // Ein Dokument, das keine Regel ist, sperrt weiterhin das ganze Formular.
        $document['trigger'] = ['on' => 'manual'];
        $page->set('data.document', ProcessDefinitionForm::encode($document))
            ->assertSet('data.rule_locked', true)
            ->assertSee(__('rules.ui.form.locked'));
    }

    public function test_a_mail_after_saving_survives_the_way_to_the_form_and_back(): void
    {
        $document = $this->rule('mailen', ['events' => ['created']], [
            ['id' => 'mail', 'block' => 'command', 'command' => 'mail', 'to' => ['user' => 'verantwortlich', 'address' => 'kurse@example.ch'],
                'subject' => ['de' => 'Neue Anmeldung {{name}}'], 'text' => ['de' => 'Kurs {{kurs.titel}}']],
        ], [['command' => 'mail', 'table' => null]], 'after');
        $state = RuleDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame([RuleDocumentForm::MAIL], array_column($state['steps'], 'type'));
        $this->assertEquals($document, RuleDocumentForm::document($state, $document));
    }

    public function test_template_field_switches_to_value_sets_condition_events_and_fields(): void
    {
        Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.events', ['created'])
            ->callFormComponentAction('rule.when', 'switches_to', ['field' => 'status', 'value' => 'bestaetigt'])
            ->assertSet('data.rule.when', "changed(status) and status = 'bestaetigt'")
            ->assertSet('data.rule.events', ['created', 'updated'])
            ->assertSet('data.rule.fields', ['status']);
    }

    public function test_template_for_a_yes_no_field_takes_the_chosen_value(): void
    {
        $this->service()->addField($this->rulesTable(), ['name' => 'bezahlt', 'label' => 'Bezahlt', 'type' => 'boolean']);

        Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id])
            ->set('data.rule.table', 'anmeldungen')
            ->callFormComponentAction('rule.when', 'switches_to', ['field' => 'bezahlt', 'value' => 1])
            ->assertSet('data.rule.when', 'changed(bezahlt) and bezahlt = 1');
    }

    public function test_changing_the_timing_asks_first_when_there_are_actions(): void
    {
        $page = Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.phase', 'after')
            ->assertActionNotMounted('changeRulePhase')
            ->assertSet('data.rule.phase', 'after');

        $page->set('data.rule.steps', ['s' => ['type' => 'notify', 'starter' => true]])
            ->set('data.rule.phase', 'before')
            ->assertActionMounted('changeRulePhase')
            ->assertSet('data.rule.phase', 'after');

        $page->callMountedAction()
            ->assertSet('data.rule.phase', 'before')
            ->assertSet('data.rule.steps', []);
        $this->assertSame('before', $this->jsonDocument($page)['phase']);
    }
}
