<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\DataAssistant;
use App\Ai\Proposals\RunProposal;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\Livewire\AssistantChat;
use App\Models\App;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Livewire\Livewire;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Auswahlkarte mit Rückfluss (B-051 P6a.1b, ARCHITECTURE Nr. 53): `choose_record` zeigt der Person die Treffer und
 * beendet die Runde; die Wahl geht als Verweis „r1“ an das Modell, Tabelle und Schlüssel bleiben in SAFT. `draft_select`
 * setzt den Verweis als Parameter „Datensatz“, `propose_process` bindet ihn an den Schlüssel; die Definition enthält
 * keinen Schlüssel.
 */
class DataAssistantChoiceTest extends DynamicDataTestCase
{
    private FakeAgentClient $fake;

    private App $testApp;

    /** @var array<string, int> */
    private array $customers = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50, 'ai.agent.max_model_calls' => 12]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
        app()->setLocale('de');
        $this->testApp = self::ensureTestApp();

        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string'],
        ]);
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'lieferungen', 'label' => 'Lieferungen'], [
            ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'geprueft', 'label' => 'Geprüft', 'type' => 'integer'],
        ]);

        $this->actingAs($this->superAdmin());
        $writer = app(RecordWriter::class);

        foreach (['Müller AG' => 2, 'Muster GmbH' => 1, 'Weber AG' => 1] as $firma => $count) {
            $this->customers[$firma] = (int) $writer->create($this->table('kunden'), ['firma' => $firma])->getKey();

            for ($i = 0; $i < $count; $i++) {
                $writer->create($this->table('lieferungen'), ['kunde' => $this->customers[$firma], 'geprueft' => 0]);
            }
        }
    }

    public function test_the_person_chooses_on_the_card_and_the_run_binds_the_record_without_the_model_seeing_it(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('choose_record', ['table' => 'kunden', 'where' => "firma <> 'Weber AG'", 'question' => 'Welcher Kunde?'])
            ->tool('draft_select', ['name' => 'Lieferungen prüfen', 'table' => 'lieferungen', 'where' => 'kunde = param(kunde) and geprueft = 0',
                'params' => [['name' => 'kunde', 'label' => 'Kunde', 'ref' => 'r1']]])
            ->tool('draft_step', ['action' => 'add', 'id' => 'pruefen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['geprueft' => '1']]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text("Vorschlag:\n\n[[card:c2]]");

        $session = $this->ask($user, 'Prüfe die Lieferungen von Müller');

        // Die Runde endet mit der Karte; das Modell sieht nur die Anzahl.
        $this->assertCount(1, $this->fake->calls);
        $this->assertSame(AssistantMessage::QUESTION, $session->messages()->where('role', AgentMessage::ASSISTANT)->sole()->kind);
        $chat = Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-selection')
            ->assertSeeHtml('data-assistant-choice="'.$this->customers['Müller AG'].'"')
            ->assertSeeHtml('data-assistant-choice="'.$this->customers['Muster GmbH'].'"')
            ->assertDontSeeHtml('data-assistant-choice="'.$this->customers['Weber AG'].'"')
            ->assertSee('Müller AG');

        $chat->call('choose', 'c1', (string) $this->customers['Müller AG'])->assertSet('error', null);
        $session = $this->drive($session);

        // Das Modell bekommt nur den Verweis.
        $sent = $this->fake->calls[1]['messages'][array_key_last($this->fake->calls[1]['messages'])];
        $this->assertSame('I chose a record on card c1: reference r1 (table kunden).', $sent->text());
        $this->assertStringNotContainsString('Müller', (string) json_encode(array_map(static fn (AgentMessage $m): array => array_map(
            static fn ($b): string => $b instanceof TextBlock ? $b->text : (string) json_encode($b->toArray()),
            $m->blocks,
        ), $this->fake->calls[4]['messages'])));

        // Entwurf: Parameter ohne Schlüssel, Bindung an den Verweis; der Probelauf trifft die zwei Lieferungen.
        $draft = RunProposal::draft($session);
        $this->assertEquals([['name' => 'kunde', 'type' => 'record', 'table' => 'kunden', 'required' => true, 'label' => ['de' => 'Kunde']]], $draft['params'], 'Schlüssel in beliebiger Reihenfolge (JSON in MySQL).');
        $this->assertSame(['kunde' => 'r1'], RunProposal::bindings($session));
        $this->assertSame(2, json_decode($this->fake->results(4)[0]['content'], true)['hits']);

        $instance = ProcessInstance::query()->where('assistant_session_id', $session->id)->sole();
        $this->assertSame(['kunde' => $this->customers['Müller AG']], (array) $instance->params);
        $this->assertCount(2, $instance->hitVersions());
        $this->assertArrayNotHasKey('default', $instance->document()['params'][0], 'Die Definition enthält keinen Schlüssel.');

        $html = Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-selection-chosen')
            ->assertDontSeeHtml('data-assistant-choice=')
            ->html();
        $this->assertSame(1, substr_count($html, e(__('assistant_chat.choice.chosen', ['label' => 'Müller AG']))), 'Die Wahl steht nur an der Karte, nicht zusätzlich als Chatzeile (B-235).');
    }

    public function test_a_run_on_exactly_the_chosen_record_selects_it_by_id(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('choose_record', ['table' => 'kunden', 'where' => "firma <> 'Weber AG'", 'question' => 'Welchen Kunden?'])
            ->tool('draft_select', ['name' => 'Kunde sperren', 'table' => 'kunden', 'where' => 'id = param(kunde)',
                'params' => [['name' => 'kunde', 'label' => 'Kunde', 'ref' => 'r1']]])
            ->tool('draft_step', ['action' => 'add', 'id' => 'sperren', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['firma' => "'gesperrt'"]]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text("Vorschlag:\n\n[[card:c2]]");

        $session = $this->ask($user, 'Diesen Kunden sperren');
        Livewire::test(AssistantChat::class)->call('open', $session->id)->call('choose', 'c1', (string) $this->customers['Muster GmbH'])->assertSet('error', null);
        $session = $this->drive($session);

        $this->assertSame(1, json_decode($this->fake->results(4)[0]['content'], true)['hits'], 'Der Probelauf trifft genau den gewählten Kunden.');
        $instance = ProcessInstance::query()->where('assistant_session_id', $session->id)->sole();
        $this->assertSame([(string) $this->customers['Muster GmbH']], array_map('strval', array_keys($instance->hitVersions())));
        $this->assertSame('id = param(kunde)', $instance->document()['steps'][0]['where'], 'Die Definition enthält keinen Schlüssel.');
    }

    public function test_only_a_shown_record_of_the_open_card_can_be_chosen(): void
    {
        $user = $this->person();
        $this->fake->tool('choose_record', ['table' => 'kunden', 'where' => "firma <> 'Weber AG'", 'question' => 'Welcher Kunde?']);
        $session = $this->ask($user, 'Prüfe die Lieferungen von Müller');

        $chat = Livewire::test(AssistantChat::class)->call('open', $session->id);
        $chat->call('choose', 'c1', (string) $this->customers['Weber AG'])->assertSet('error', __('assistant_chat.errors.choice_invalid'));
        $chat->call('choose', 'c9', (string) $this->customers['Müller AG'])->assertSet('error', __('assistant_chat.errors.choice_closed'));
        $this->assertSame(0, $session->messages()->where('role', AgentMessage::USER)->get()->filter(static fn (AssistantMessage $m): bool => isset($m->blocks[0]['meta']['choice']))->count());

        // Nach einer neuen Frage ist die Karte zu.
        $this->fake->text('Gern.');
        $session = $this->ask($user, 'Doch nicht', $session);
        Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->call('choose', 'c1', (string) $this->customers['Müller AG'])->assertSet('error', __('assistant_chat.errors.choice_closed'));
    }

    public function test_an_unknown_reference_goes_back_to_the_model_as_a_code(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'X', 'table' => 'lieferungen', 'where' => 'kunde = param(kunde)', 'params' => [['name' => 'kunde', 'ref' => 'r7']]])
            ->text('Bitte wählen Sie zuerst.');

        $this->ask($user, 'Prüfe die Lieferungen von Müller');

        $result = $this->fake->results(1)[0];
        $this->assertTrue($result['error']);
        $this->assertSame('assistant.record_unknown', json_decode($result['content'], true)['error']);
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    private function person(): User
    {
        $role = Role::query()->create(['name' => 'sekretariat', 'guard_name' => 'web', 'app_id' => $this->testApp->id]);
        $role->givePermissionTo(['assistant.data', 'data.kunden.view', 'data.kunden.update', 'data.lieferungen.view', 'data.lieferungen.update']);
        $user = User::factory()->create(['current_app_id' => $this->testApp->id]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function ask(User $user, string $question, ?AssistantSession $session = null): AssistantSession
    {
        $this->actingAs($user);

        return $this->drive(app(DataAssistant::class)->ask($user, $session, $question));
    }

    private function drive(AssistantSession $session): AssistantSession
    {
        $item = WorkItem::query()->findOrFail($session->refresh()->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $session->refresh();
    }
}
