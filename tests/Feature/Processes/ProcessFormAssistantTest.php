<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\AgentClient;
use App\Ai\AiPurpose;
use App\Ai\FormAssistant\ProcessFormAssistant;
use App\Ai\Proposals\RunProposal;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Fakes\FakeAgentClient;

/**
 * Assistent auf den Seiten eines Laufs (B-233, ARCHITECTURE Nr. 69): Knopf nach Recht und KI, Sitzung im Modus Gestalten
 * mit den Werkzeugen des Entwurfs auf Stufe 0, volles Bearbeiten eines bestehenden Laufs über die Kennungen der Blöcke,
 * Zeilen von SAFT für die Person, „Übernehmen“ in den Editor (Wirkung abgeleitet bzw. persönlich ohne) und Rückgängig.
 */
class ProcessFormAssistantTest extends ProcessTestCase
{
    private FakeAgentClient $fake;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50, 'ai.agent.max_model_calls' => 12]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
    }

    public function test_the_button_needs_the_permission_and_the_ai(): void
    {
        $this->actingAs($this->assistantPerson(['processes.manage', 'processes.assistant']));
        Livewire::test(CreateProcessDefinition::class)->assertActionVisible('assistant')->assertSeeHtml('data-assistant-dock="processes"');

        $this->actingAs($this->assistantPerson(['processes.manage'], 'ohne_ki'));
        Livewire::test(CreateProcessDefinition::class)->assertActionHidden('assistant')->assertDontSeeHtml('data-assistant-dock=');

        config(['ai.provider' => null]);
        $this->actingAs($this->admin);
        Livewire::test(CreateProcessDefinition::class)->assertActionHidden('assistant');
    }

    public function test_a_new_run_is_built_at_level_zero_and_applied_with_its_derived_effect(): void
    {
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'coalesce(mahnstufe, 0) + 1']]])
            ->tool('draft_check')
            ->text('Der Lauf erhöht die Mahnstufe aller offenen Rechnungen. Mit **Übernehmen** kommt er in den Editor.');

        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'mahnen'])
            ->set('assistantPrompt', 'Mahne alle offenen Rechnungen')
            ->call('askAssistant')
            ->assertSet('assistantPrompt', '');
        $session = $this->finishTurn($page);

        // Modus Gestalten mit dem Kontext der Seite, Modell „Automatisierung“, Werkzeuge ohne Zahlen und ohne Vorschlag.
        $this->assertSame(['design', 'processes', false], [$session->mode, $session->context['assistant'], $session->context['personal']]);
        $this->assertSame(AiPurpose::Processes, $this->fake->purposes[0]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'draft_check', 'draft_params', 'draft_select', 'draft_step', 'schema', 'validate'], $tools);

        // Stufe 0: keine Anzahl der Treffer, beim Probelauf nur Codes; das leere Gerüst stand im Prompt.
        $selected = $this->toolResult(1);
        $this->assertArrayNotHasKey('count', $selected);
        $checked = $this->toolResult(3);
        $this->assertTrue($checked['valid']);
        $this->assertArrayNotHasKey('hits', $checked);
        $keys = array_keys($checked['trial']);
        sort($keys);
        $this->assertSame(['errors', 'files', 'stopped', 'waiting'], $keys);
        $this->assertStringContainsString('The run now (JSON)', (string) end($this->fake->calls[0]['system'])['text']);

        // Die Person sieht unter der Antwort die Zahlen von SAFT und „Übernehmen“.
        $view = $page->instance()->assistantView();
        $this->assertNotNull($view['pending']);
        $lines = $view['entries'][$view['pending']]['meta']['lines'];
        $this->assertSame(['Prüfung: ohne Fehler', 'Trifft jetzt 4 Datensätze', 'Probelauf mit den ersten 4 Treffern: 4 ohne Fehler, 0 mit Fehlern (nichts gespeichert)'], array_slice($lines, 0, 3));
        $this->assertStringContainsString('<strong>Übernehmen</strong>', $view['entries'][$view['pending']]['html']);

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame([['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']], $document['effect']);
        $this->assertArrayNotHasKey('name', $document);
        $this->assertSame('Mahnen', $page->get('data.name.de'), 'Beim Anlegen setzt der Assistent den leeren Namen.');
        $this->assertNull($page->instance()->assistantView()['pending'], 'Übernommen wartet nichts mehr.');

        $page->call('create')->assertHasNoFormErrors();
        $definition = ProcessDefinition::query()->where('key', 'mahnen')->sole();
        $this->assertSame('record.update', $definition->latestVersion()?->document()['steps'][1]['do'][0]['command']);
        $this->assertSame((string) $definition->id, $session->refresh()->context['subject'], 'Das Gespräch gehört nun zum Lauf.');
    }

    public function test_an_existing_run_is_changed_anywhere_by_block_id_and_keeps_everything_else(): void
    {
        $definition = $this->define($this->dunning());
        $this->fake
            ->tool('draft_step', ['action' => 'add', 'id' => 'erste', 'parent' => 'dritte', 'branch' => 'else', 'block' => ['block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Rechnung {{nummer}} gemahnt']]])
            ->tool('draft_step', ['action' => 'add', 'id' => 'falsch', 'parent' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'notify']])
            ->tool('draft_params', ['action' => 'set', 'name' => 'gebuehr', 'type' => 'number', 'default' => '10', 'label' => 'Gebühr'])
            ->tool('draft_check')
            ->text('Geändert: Sie bekommen jetzt bei jeder Mahnung eine Meldung.');

        $page = Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->set('assistantPrompt', 'Melde mir auch die ersten Mahnungen und nimm 10 Franken Gebühr')
            ->call('askAssistant');
        $session = $this->finishTurn($page);

        // Der Lauf aus dem Editor war der Entwurf, samt Vorschau und Parametern.
        $this->assertStringContainsString('"vorschau"', (string) end($this->fake->calls[0]['system'])['text']);
        $this->assertSame('dritte.else', collect($this->toolResult(1)['outline'])->firstWhere('id', 'erste')['in']);
        $this->assertSame('assistant.parent_invalid', json_decode($this->fake->results(2)[0]['content'], true)['error']);
        $this->assertTrue($this->toolResult(4)['valid']);
        $this->assertSame([], $this->toolResult(4)['trial']['errors'], 'Probelauf mit den Vorgaben der Parameter, ohne Fehler.');

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame(['auswahl', 'vorschau', 'je_rechnung'], array_column($document['steps'], 'id'));
        $condition = $document['steps'][2]['do'][1];
        $this->assertSame([['melden'], ['erste']], [array_column($condition['then'], 'id'), array_column($condition['else'], 'id')]);
        $this->assertSame(['stichtag', '10'], [$document['params'][0]['name'], $document['params'][1]['default']]);
        $this->assertSame(['de' => 'Gebühr'], $document['params'][1]['label']);
        $this->assertSame('Mahnlauf', $page->get('data.name.de'), 'Beim Bearbeiten bleibt der Name.');

        // Rückgängig stellt den Editor wieder her; ein von Hand geänderter Editor wird der nächste Entwurf.
        $page->call('undoAssistant');
        $this->assertEquals($this->dunning()['steps'], ProcessDefinitionForm::decode($page->get('data.document'))['document']['steps']);
        $changed = [...$this->dunning(), 'params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()']]];
        $this->fake->reset()->text('Gut.');
        $page->set('data.document', ProcessDefinitionForm::encode($changed))->set('assistantPrompt', 'Passt es so?')->call('askAssistant');
        $this->finishTurn($page);
        $this->assertEquals([['name' => 'stichtag', 'type' => 'date', 'default' => 'today()']], RunProposal::draft($session->refresh())['params']);
    }

    public function test_a_personal_run_keeps_its_limit_and_gets_no_effect(): void
    {
        $this->actingAs($user = $this->assistantPerson(['processes.own', 'processes.assistant', 'data.rechnungen.view', 'data.rechnungen.update']));
        $this->fake
            ->tool('draft_select', ['name' => 'Meine Mahnung', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_params', ['action' => 'set', 'name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'default' => 'x'])
            ->tool('draft_select', ['table' => 'rechnungen', 'where' => 'id = param(rechnung)'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']]])
            ->tool('draft_check')
            ->text('Fertig.');

        $page = Livewire::withQueryParams(['personal' => 1])->test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id])
            ->set('assistantPrompt', 'Mahne die Rechnung, die ich beim Start wähle')
            ->call('askAssistant');
        $session = $this->finishTurn($page, $user);
        $this->assertTrue($session->context['personal']);

        // Parameter „Datensatz“ ohne Vorgabe: kein Probelauf, die Person sieht keine Anzahl.
        $this->assertArrayHasKey('trial_skipped', $this->toolResult(5));
        $view = $page->instance()->assistantView();
        $this->assertSame(['Prüfung: ohne Fehler'], array_slice($view['entries'][$view['pending']]['meta']['lines'], 0, 1));
        $this->assertStringNotContainsString('Trifft jetzt', implode("\n", array_filter($view['entries'][$view['pending']]['meta']['lines'], 'is_string')));

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertArrayNotHasKey('effect', $document);
        $this->assertSame(['max_records' => 100], $document['limits']);
        $this->assertEquals([['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]], $document['params']);
    }

    public function test_answers_of_ask_user_are_buttons_in_the_dock_b252(): void
    {
        $this->fake
            ->tool('ask_user', ['question' => 'Welche Rechnungen?', 'options' => ['Alle offenen', 'Nur überfällige']])
            ->text('Gut, nur die überfälligen.');

        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'mahnen'])
            ->set('assistantPrompt', 'Mahne Rechnungen')
            ->call('askAssistant');
        $this->finishTurn($page);

        // Die Antworten stehen als Knöpfe unter der Rückfrage; „Ja, so machen“ gibt es nur ohne Auswahl.
        $page->assertSet('assistantAwaitsAnswer', true)
            ->assertSeeHtml('data-assistant-dock-answer')
            ->assertSee('Nur überfällige')
            ->assertDontSeeHtml('data-assistant-confirm')
            ->call('answerAssistant', 'Nur überfällige');
        $this->finishTurn($page);

        $this->assertStringContainsString('Nur überfällige', $this->fake->calls[1]['messages'][array_key_last($this->fake->calls[1]['messages'])]->text());
        $page->assertSet('assistantAwaitsAnswer', false)->assertDontSeeHtml('data-assistant-dock-answer');
    }

    public function test_the_session_belongs_to_its_app_and_person(): void
    {
        $this->fake->text('Hallo.');
        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id])
            ->set('assistantPrompt', 'Hallo')
            ->call('askAssistant');
        $session = $this->finishTurn($page);

        $other = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'and', 'sort_order' => 2]);
        $page->fillForm(['app_id' => $other->id])->set('assistantPrompt', 'Weiter')->call('askAssistant')
            ->assertSet('assistantError', __('processes.ui.form_assistant.app_changed'));

        // Andere Personen und der Chat Assistent · Daten sehen die Sitzung nicht.
        $this->assertNull(app(ProcessFormAssistant::class)->find($this->assistantPerson(['processes.manage', 'processes.assistant'], 'andere'), $session->id));
        $this->assertSame(0, AssistantSession::query()->where('mode', 'data')->count());
    }

    /** Arbeit der letzten Runde bis zum Ende treiben (wie die Nachfrage des Fensters). */
    private function finishTurn(Testable $page, ?User $user = null): AssistantSession
    {
        $session = AssistantSession::query()->findOrFail($page->get('assistantSessionId'));
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $this->actingAs($user ?? $this->admin);
        $page->call('pollAssistant');

        return $session->refresh();
    }

    /** @return array<string, mixed> Ergebnis des Werkzeugs, das die Anfrage $call beantwortet */
    private function toolResult(int $call): array
    {
        $result = $this->fake->results($call)[0];
        $this->assertFalse($result['error'], $result['content']);

        return (array) json_decode($result['content'], true);
    }

    /** @param  list<string>  $permissions */
    private function assistantPerson(array $permissions, string $role = 'buero'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->table()->app_id]);
        $user->assignRole($role);

        return $user;
    }
}
