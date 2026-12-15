<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\AgentClient;
use App\Ai\AiPurpose;
use App\Ai\Proposals\RunProposal;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Pages\CreateProcess;
use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\Rules\Pages\ListRules;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessFormat;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Fakes\FakeAgentClient;

/**
 * Assistent auf den Seiten eines Prozesses (B-051 P6b.2a, ARCHITECTURE Nr. 100): Knopf nach Recht und KI, Einstieg aus
 * den Listen, Sitzung im Modus Gestalten auf Stufe 0 mit dem Auslöser als eigenem Werkzeug, die Vorlage als leerer
 * Prozess, Zeilen von SAFT, „Übernehmen“ ins JSON mit abgeleiteter Wirkung samt Blockeditor, Rückgängig.
 */
class FlowFormAssistantTest extends ProcessTestCase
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
        Role::query()->create(['name' => 'Einkauf', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
    }

    public function test_the_button_and_the_entry_in_the_lists_need_the_permission_and_the_ai(): void
    {
        $this->actingAs($this->assistantPerson(['processes.manage', 'processes.assistant']));
        Livewire::test(CreateProcess::class)->assertActionVisible('assistant')->assertSeeHtml('data-assistant-dock="flows"')->assertSet('assistantForced', false);
        Livewire::withQueryParams(['assistant' => 1])->test(CreateProcess::class)->assertSet('assistantForced', true);

        foreach ([ListProcesses::class, ListProcessDefinitions::class, ListRules::class] as $list) {
            Livewire::test($list)->assertActionVisible('createWithAssistant');
        }

        $this->actingAs($this->assistantPerson(['processes.manage'], 'ohne_ki'));
        Livewire::test(CreateProcess::class)->assertActionHidden('assistant')->assertDontSeeHtml('data-assistant-dock=');
        Livewire::test(ListProcesses::class)->assertActionVisible('create')->assertActionHidden('createWithAssistant');

        config(['ai.provider' => null]);
        $this->actingAs($this->admin);
        Livewire::test(CreateProcess::class)->assertActionHidden('assistant');
        Livewire::test(ListRules::class)->assertActionHidden('createWithAssistant');
    }

    public function test_a_new_process_for_a_record_is_built_at_level_zero_and_applied_with_its_derived_effect(): void
    {
        $this->fake
            ->tool('draft_trigger', ['name' => 'Mahnung freigeben', 'description' => 'Der Einkauf gibt die Mahnung frei.', 'on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['status'], 'when' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'freigabe', 'block' => ['block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Einkauf'], 'title' => 'Mahnung für {{nummer}} freigeben', 'as' => 'ok']])
            ->tool('draft_step', ['action' => 'add', 'id' => 'entscheid', 'block' => ['block' => 'if', 'condition' => '@ok.approved', 'then' => []]])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'parent' => 'entscheid', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'coalesce(mahnstufe, 0) + 1']]])
            ->tool('draft_check')
            ->text('Der Prozess lässt den Einkauf freigeben und erhöht dann die Mahnstufe. Mit **Übernehmen** kommt er ins Formular.');

        $page = Livewire::test(CreateProcess::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'mahnung_freigeben'])
            ->set('assistantPrompt', 'Wenn eine Rechnung offen wird, soll der Einkauf die Mahnung freigeben')
            ->call('askAssistant')
            ->assertSet('assistantPrompt', '');
        $session = $this->finishTurn($page);

        // Modus Gestalten, Modell „Automatisierung“; der Auslöser ist ein eigenes Werkzeug, eine Auswahl gibt es nicht.
        $this->assertSame(['design', 'flows'], [$session->mode, $session->context['assistant']]);
        $this->assertSame(AiPurpose::Processes, $this->fake->purposes[0]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['app_objects', 'ask_user', 'draft_check', 'draft_params', 'draft_step', 'draft_trigger', 'schema', 'validate'], $tools);

        // Die Vorlage der Seite ist für das Modell ein leerer Prozess; Rollen der App stehen im Prompt.
        $system = implode("\n", array_column($this->fake->calls[0]['system'], 'text'));
        $this->assertStringContainsString('The process is empty.', $system);
        $this->assertStringNotContainsString('"warten"', $system);
        $this->assertStringContainsString('Einkauf', $system);

        // Der Auslöser ist noch ohne Schritte gültig; für einen Datensatz gibt es keinen Probelauf.
        $trigger = $this->toolResult(1);
        $this->assertTrue($trigger['valid']);
        $this->assertSame(['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['status'], 'when' => "status = 'offen'"], $trigger['trigger']);
        $this->assertSame('entscheid', collect($this->toolResult(4)['outline'])->firstWhere('id', 'mahnen')['in']);
        $checked = $this->toolResult(5);
        $this->assertTrue($checked['valid']);
        $this->assertArrayHasKey('trial_skipped', $checked);
        $this->assertArrayNotHasKey('hits', $checked);

        // Unter der Antwort: Prüfung, die Warnung (der Prozess ändert seine eigene Tabelle) und die Sätze, ohne Probelauf.
        $view = $page->instance()->assistantView();
        $this->assertNotNull($view['pending']);
        $lines = $view['entries'][$view['pending']]['meta']['lines'];
        $this->assertSame('Prüfung: ohne Fehler', $lines[0]);
        $this->assertSame('1 Warnung', $lines[1]);
        $this->assertIsArray($lines[2]);
        $this->assertStringNotContainsString('Probelauf', json_encode($lines, JSON_UNESCAPED_UNICODE));

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame('record', $document['trigger']['on']);
        $this->assertSame(['freigabe', 'entscheid'], array_column($document['steps'], 'id'));
        $this->assertContains(['command' => 'record.update', 'table' => 'rechnungen'], $document['effect']);
        $this->assertArrayNotHasKey('name', $document);
        $this->assertSame('Mahnung freigeben', $page->get('data.name.de'), 'Beim Anlegen setzt der Assistent den leeren Namen.');
        // Der Blockeditor folgt dem JSON.
        $this->assertFalse((bool) $page->get('data.flow_locked'));
        $this->assertSame('record', $page->get('data.flow.trigger.on'));
        $this->assertNull($page->instance()->assistantView()['pending'], 'Übernommen wartet nichts mehr.');

        $page->call('create')->assertHasNoFormErrors();
        $definition = ProcessDefinition::query()->where('key', 'mahnung_freigeben')->sole();
        $this->assertSame(ProcessFormat::PROCESS, $definition->kind);
        $this->assertFalse((bool) $definition->is_active, 'Der Assistent gibt nichts frei.');
        $this->assertSame((string) $definition->id, $session->refresh()->context['subject'], 'Das Gespräch gehört nun zum Prozess.');
    }

    public function test_an_existing_process_is_changed_by_block_id_tried_up_to_its_wait_and_undone(): void
    {
        $definition = $this->flow();
        $this->fake
            ->tool('draft_params', ['action' => 'set', 'name' => 'tage', 'type' => 'number', 'default' => '14', 'label' => 'Tage'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'melden', 'before' => 'warten', 'block' => ['block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Einkauf'], 'title' => 'Wiedervorlage beginnt']])
            ->tool('draft_step', ['action' => 'add', 'id' => 'falsch', 'parent' => 'melden', 'block' => ['block' => 'end']])
            ->tool('draft_trigger', ['on' => 'manual'])
            ->tool('draft_check')
            ->text('Geändert: Der Einkauf erfährt den Beginn.');

        $page = Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->assertActionVisible('assistant')
            ->set('assistantPrompt', 'Melde dem Einkauf den Beginn')
            ->call('askAssistant');
        $session = $this->finishTurn($page);

        // Der Prozess aus dem Editor war der Entwurf; ein Block ohne Zweige nimmt keine Schritte auf.
        $this->assertStringContainsString('"warten"', (string) end($this->fake->calls[0]['system'])['text']);
        $this->assertSame('assistant.parent_invalid', json_decode($this->fake->results(3)[0]['content'], true)['error']);
        $checked = $this->toolResult(5);
        $this->assertTrue($checked['valid']);
        $this->assertTrue($checked['trial']['waiting'], 'Der Probelauf geht bis zum ersten Wartepunkt.');
        $this->assertSame([], $checked['trial']['errors']);

        $view = $page->instance()->assistantView();
        $lines = $view['entries'][$view['pending']]['meta']['lines'];
        $this->assertSame(['Prüfung: ohne Fehler', 'Probelauf bis zum ersten Wartepunkt: ohne Fehler (nichts gespeichert, niemand benachrichtigt)'], array_slice($lines, 0, 2));

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame(['melden', 'warten', 'ende'], array_column($document['steps'], 'id'));
        $this->assertSame('tage', $document['params'][0]['name']);
        $this->assertSame('Wiedervorlage', $page->get('data.name.de'), 'Beim Bearbeiten bleibt der Name.');

        // Rückgängig stellt JSON und Blockeditor wieder her; ein von Hand geänderter Editor wird der nächste Entwurf.
        $page->call('undoAssistant');
        $this->assertSame(['warten', 'ende'], array_column(ProcessDefinitionForm::decode($page->get('data.document'))['document']['steps'], 'id'));
        $this->fake->reset()->text('Gut.');
        $changed = [...$definition->latestVersion()->document(), 'steps' => [['id' => 'ende', 'block' => 'end']]];
        $page->set('data.document', ProcessDefinitionForm::encode($changed))->set('assistantPrompt', 'Passt es so?')->call('askAssistant');
        $this->finishTurn($page);
        $this->assertSame(['ende'], array_column(RunProposal::draft($session->refresh())['steps'], 'id'));
    }

    private function flow(): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => 'wiedervorlage',
            'kind' => ProcessFormat::PROCESS,
            'name' => ['de' => 'Wiedervorlage'],
            'is_active' => false,
        ]);
        $definition->revise([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'trigger' => ['on' => 'manual'],
            'effect' => [],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 14]],
                ['id' => 'ende', 'block' => 'end'],
            ],
        ], (int) $this->admin->id);

        return $definition;
    }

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
