<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\DataAssistant;
use App\Ai\AiConfig;
use App\Ai\AiPurpose;
use App\Ai\AiUsage;
use App\Ai\PersonMenu;
use App\Ai\Tools\AskUserTool;
use App\Ai\Tools\ChooseRecordTool;
use App\Ai\Tools\ToolRegistry;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\Dashboard;
use App\Livewire\AssistantChat;
use App\Models\App;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** „Assistent · Daten“ A1a (B-051): Verfügbarkeit je App, Werkzeugschleife, Werkzeuge, Grenzen, Links, Oberfläche. */
class DataAssistantTest extends DynamicDataTestCase
{
    private FakeAgentClient $fake;

    private App $testApp;

    private CustomTable $bookings;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
        app()->setLocale('de');

        $this->testApp = self::ensureTestApp();
        $this->bookings = $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'buchungen', 'label' => 'Buchungen'], [
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'string', 'options' => ['length' => 50], 'description' => 'Nummer des Belegs'],
        ]);
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'gehaelter', 'label' => 'Gehälter'], [
            ['name' => 'lohn', 'label' => 'Lohn', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
        ]);
    }

    /** @param  list<string>  $permissions  Rechte einer Rolle der Test-App */
    private function person(array $permissions = ['assistant.data', 'data.buchungen.view']): User
    {
        $role = Role::query()->create(['name' => 'rolle-'.uniqid(), 'guard_name' => 'web', 'app_id' => $this->testApp->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->testApp->id]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function assistant(): DataAssistant
    {
        return app(DataAssistant::class);
    }

    /** Frage stellen und die Runde als Arbeit bis zum Ende treiben. */
    private function ask(User $user, string $question, ?AssistantSession $session = null): AssistantSession
    {
        $session = $this->assistant()->ask($user, $session, $question);
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $session->refresh();
    }

    private function last(AssistantSession $session): AssistantMessage
    {
        return $session->messages()->get()->last();
    }

    /** Abnahme v0.16.0, Befund B7: Jeder Schritt über der Antwort hat eine Beschriftung in allen Sprachen, nie den Werkzeugnamen. */
    public function test_every_tool_shown_as_a_step_has_a_label_in_every_language(): void
    {
        foreach (ToolRegistry::TOOLS as $class) {
            $name = app($class)->name();

            if (in_array($name, [AskUserTool::NAME, ChooseRecordTool::NAME], true)) {
                continue;
            }

            foreach (['de', 'en', 'fr', 'it'] as $locale) {
                $this->assertTrue(Lang::has('assistant_chat.tools.'.$name, $locale, false), $locale.': '.$name);
            }
        }
    }

    /** Eigener Knopf in der Kopfzeile neben „?“ (P6a.2a, Nachtrag zu Nr. 53). */
    public function test_the_header_has_its_own_button_for_the_data_assistant(): void
    {
        $this->actingAs($this->person());
        $this->get(Dashboard::getUrl())->assertOk()->assertSee('data-assistant-button', false)->assertSee('saft-data-assistant', false);

        $this->actingAs($this->person(['data.buchungen.view']));
        $this->get(Dashboard::getUrl())->assertOk()->assertDontSee('data-assistant-button', false);
    }

    public function test_available_with_the_permission_of_a_role_of_the_current_app(): void
    {
        $this->assertTrue($this->assistant()->availableFor($this->person()));
        $this->assertFalse($this->assistant()->availableFor($this->person(['data.buchungen.view'])), 'Ohne Recht.');
        $this->assertFalse($this->assistant()->availableFor(null));

        // Recht nur in einer Rolle einer anderen App: nicht in der aktuellen App (Nr. 60).
        $other = App::query()->create(['name' => ['de' => 'Andere'], 'sort_order' => 9]);
        $role = Role::query()->create(['name' => 'fremd', 'guard_name' => 'web', 'app_id' => $other->id]);
        $role->givePermissionTo('assistant.data');
        $foreign = User::factory()->create(['current_app_id' => $this->testApp->id]);
        $foreign->assignRole($role);
        $foreign->assignRole(Role::query()->create(['name' => 'lesen', 'guard_name' => 'web', 'app_id' => $this->testApp->id])->givePermissionTo('data.buchungen.view'));
        $this->assertFalse($this->assistant()->availableFor($foreign));

        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = false;
        $settings->save();
        $this->assertFalse(app(DataAssistant::class)->availableFor($this->person()), 'Hauptschalter aus.');

        $settings->ai_assistant_enabled = true;
        $settings->save();
        config(['ai.provider' => 'none']);
        $this->assertFalse(app(DataAssistant::class)->availableFor($this->person()), 'Keine KI eingerichtet.');
    }

    public function test_a_turn_reads_the_schema_with_the_rights_of_the_person_and_answers(): void
    {
        $user = $this->person();
        $this->fake->tool('schema')->text('Filtern Sie mit isblank(beleg).');

        $session = $this->ask($user, 'Welche Buchungen haben keinen Beleg?');

        $this->assertSame(['schema', 'pages', 'validate', 'record_count', 'record_statistics', 'choose_record', 'app_objects', 'draft_select', 'draft_process', 'draft_step', 'draft_check', 'propose_process', 'process_status', 'process_pause', 'ask_user'], $this->fake->toolNames());
        $this->assertTrue($this->fake->calls[0]['system'][0]['cache'] ?? false, 'Anweisungen werden zwischengespeichert.');
        // Abnahme v0.16.0, Befund B11: Das Modell weiss, dass ein Lauf zurückgenommen werden kann, auch das Löschen.
        $this->assertStringContainsString('Never call deleting irreversible.', implode("\n", array_column($this->fake->calls[0]['system'], 'text')));
        $schema = $this->fake->results(1)[0];
        $this->assertFalse($schema['error']);
        $this->assertStringContainsString('buchungen', $schema['content']);
        $this->assertStringContainsString('Nummer des Belegs', $schema['content'], 'Feldbeschreibung (V15).');
        $this->assertStringNotContainsString('gehaelter', $schema['content'], 'Tabelle ohne Leserecht fehlt (Nr. 56).');

        $answer = $this->last($session);
        $this->assertSame([AgentMessage::ASSISTANT, AssistantMessage::ANSWER], [$answer->role, $answer->kind]);
        $this->assertSame(1, Activity::query()->where('event', AiUsage::EVENT)->where('log_name', 'assistant')->count());
        $this->assertSame(2 * 1200 + 2 * 0, $session->tokens_in, 'Verbrauch aus beiden Anfragen.');
    }

    public function test_schema_finds_tables_by_label_and_lists_the_tables_when_nothing_matches(): void
    {
        $user = $this->person();
        $this->fake->tool('schema', ['tables' => ['BUCHUNGEN']])->tool('schema', ['tables' => ['Zahlungen']])->text('Ok.');

        $this->ask($user, 'Welche Felder?');

        $this->assertStringContainsString('`buchungen`', $this->fake->results(1)[0]['content'], 'Bezeichnung ohne Gross-/Kleinschreibung.');
        $this->assertStringContainsString('buchungen: Buchungen', $this->fake->results(2)[0]['content'], 'Keine Sackgasse: Liste der Tabellen.');
        $this->assertStringNotContainsString('gehaelter', $this->fake->results(2)[0]['content']);
    }

    public function test_invalid_input_and_unknown_tools_go_back_to_the_model_as_errors(): void
    {
        $user = $this->person();
        $this->fake->tool('validate', ['kind' => 'selection'])->tool('delete_everything')->text('Fertig.');

        $this->ask($user, 'Prüfe etwas');

        $this->assertTrue($this->fake->results(1)[0]['error']);
        $this->assertStringContainsString('invalid_input', $this->fake->results(1)[0]['content']);
        $this->assertStringContainsString('unknown_tool', $this->fake->results(2)[0]['content']);
    }

    public function test_validate_checks_conditions_and_formulas_as_the_person(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('validate', ['kind' => 'selection', 'table' => 'buchungen', 'text' => 'isblank(beleg) and betrag > 100'])
            ->tool('validate', ['kind' => 'selection', 'table' => 'buchungen', 'text' => 'gibtsnicht > 1'])
            ->tool('validate', ['kind' => 'formula', 'table' => 'buchungen', 'text' => 'betrag * 2'])
            ->tool('validate', ['kind' => 'selection', 'table' => 'gehaelter', 'text' => 'lohn > 1'])
            ->text('Ok.');

        $this->ask($user, 'Prüfe');

        $this->assertSame(['valid' => true, 'class' => 'translatable', 'notes' => []], json_decode($this->fake->results(1)[0]['content'], true));
        $this->assertFalse(json_decode($this->fake->results(2)[0]['content'], true)['valid']);
        $this->assertSame(['valid' => true, 'type' => 'number'], json_decode($this->fake->results(3)[0]['content'], true));
        $this->assertTrue($this->fake->results(4)[0]['error'], 'Tabelle ohne Leserecht: wie unbekannt.');
    }

    public function test_a_question_ends_the_turn_and_the_answer_follows_its_result(): void
    {
        $user = $this->person();
        $this->fake->tool('ask_user', ['question' => 'Welche Tabelle?', 'options' => ['Buchungen', 'Gehälter']], 'q1')->text('Gut.');

        $session = $this->ask($user, 'Zeig mir etwas');
        $this->assertSame(AssistantMessage::QUESTION, $session->messages()->where('role', AgentMessage::ASSISTANT)->get()->last()->kind);
        $this->assertCount(1, $this->fake->calls, 'Nach der Rückfrage keine weitere Anfrage.');

        $this->ask($user, 'Buchungen', $session);
        $messages = $this->fake->calls[1]['messages'];
        $this->assertSame('q1', $messages[2]->toolResults()[0]->toolUseId, 'Ergebnis der Rückfrage vor der Antwort der Person.');
        $this->assertSame('Buchungen', $messages[3]->text());
    }

    public function test_a_turn_stops_at_the_limit_and_errors_are_not_sent_again(): void
    {
        config(['ai.agent.max_model_calls' => 2]);
        $user = $this->person();
        $this->fake->tool('pages')->tool('pages');

        $session = $this->ask($user, 'Endlos');

        $this->assertStringContainsString('last step', implode("\n", array_column($this->fake->calls[1]['system'], 'text')));
        // Im letzten Schritt muss das Modell antworten (tool_choice none), vorher darf es Werkzeuge rufen.
        $this->assertSame([false, true], [$this->fake->calls[0]['answer'], $this->fake->calls[1]['answer']]);
        $this->assertSame(AssistantMessage::ERROR, $this->last($session)->kind);
        $this->assertSame(__('assistant_chat.errors.limit'), $this->last($session)->toAgentMessage()->text());

        $this->fake->fail()->text('Wieder da.');
        $this->ask($user, 'Nochmals', $session);
        $this->assertSame(AssistantMessage::ERROR, $this->last($session->refresh())->kind, 'Netzwerkfehler als Meldung.');
        $this->ask($user, 'Und jetzt?', $session);
        foreach ($this->fake->calls[3]['messages'] as $message) {
            $this->assertNotContains(__('assistant.errors.failed'), [$message->text()], 'Meldungen von SAFT gehen nicht ans Modell.');
        }
        $this->assertSame(AssistantMessage::ANSWER, $this->last($session->refresh())->kind);
    }

    public function test_a_session_stops_at_its_token_budget_and_every_tool_call_is_logged(): void
    {
        $settings = app(AppSettings::class);
        $settings->ai_session_token_budget = 2000;
        $settings->save();
        $user = $this->person();
        $this->fake->tool('record_count', ['table' => 'buchungen', 'where' => ''])->text('Keine.');

        $session = $this->ask($user, 'Wie viele Buchungen?');

        // Protokoll (V11): Aufruf mit Eingabe, Ergebnis mit Dauer und Karte, Runde mit Anzahl Werkzeugaufrufen.
        $result = $session->messages()->where('role', AgentMessage::USER)->get()->last()->blocks[0];
        $this->assertIsInt($result['meta']['ms']);
        $card = array_intersect_key($result['meta']['card'], ['id' => 1, 'number' => 1, 'exact' => 1]);
        ksort($card);
        $this->assertSame(['exact' => true, 'id' => 'c1', 'number' => 0], $card, 'JSON-Spalte: Schlüsselreihenfolge je Datenbank verschieden.');
        $this->assertSame(1, Activity::query()->where('event', AiUsage::EVENT)->latest('id')->firstOrFail()->attribute_changes['attributes']['werkzeuge']);

        // Zwei Anfragen à 1200 + 150 Tokens: Budget überschritten, eine weitere Frage geht nicht mehr.
        $this->assertGreaterThanOrEqual(2000, $session->tokens_in + $session->tokens_out);
        $this->expectExceptionMessage(__('assistant_chat.errors.budget'));
        $this->assistant()->ask($user, $session, 'Und jetzt?');
    }

    public function test_each_assistant_can_use_its_own_model(): void
    {
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_model = 'allgemein';
        $settings->ai_models = ['data' => 'schlank-daten'];
        $settings->save();
        $config = app(AiConfig::class);

        $this->assertSame('schlank-daten', $config->model(AiPurpose::Data));
        $this->assertSame('allgemein', $config->model(AiPurpose::Help), 'ohne Eintrag das allgemeine Modell');
        $this->assertSame('allgemein', $config->model());

        $this->ask($this->person(), 'Hallo');
        $this->assertSame([AiPurpose::Data], array_values(array_unique($this->fake->purposes, SORT_REGULAR)), 'Die Runde fragt das Modell des Modus Daten.');
    }

    public function test_links_point_to_pages_of_the_menu_and_unknown_keys_become_text(): void
    {
        $user = $this->person();
        $path = array_key_first(app(PersonMenu::class)->entries($user));
        $html = $this->assistant()->html($user, '1. Öffnen Sie [die Seite](page:'.PersonMenu::key($path).'). 2. [Erfunden](page:zzzzzzzz) und [aussen](https://example.com).');

        $this->assertStringContainsString('<a href="'.e($path).'" data-assistant-page>die Seite</a>', $html);
        $this->assertStringNotContainsString('zzzzzzzz', $html);
        $this->assertStringNotContainsString('example.com', $html);
    }

    public function test_sessions_belong_to_the_person_and_their_app(): void
    {
        $user = $this->person();
        $session = $this->ask($user, 'Hallo');
        $other = $this->person();

        $this->expectException(BusinessRuleException::class);
        $this->assistant()->ask($other, $session, 'Fremde Sitzung');
    }

    /** Abnahme v0.16.0, Befund B8: Der Assistent fragt in der App seiner Seite, nicht in einer inzwischen gewählten. */
    public function test_chat_stays_in_the_app_of_its_page_and_asks_to_reload_after_a_switch_elsewhere(): void
    {
        $user = $this->person();
        $other = App::query()->create(['name' => ['de' => 'Andere'], 'sort_order' => 99, 'is_active' => true]);
        $role = Role::query()->create(['name' => 'andere-'.uniqid(), 'guard_name' => 'web', 'app_id' => $other->id]);
        $role->givePermissionTo('assistant.data');
        $user->assignRole($role);

        $chat = Livewire::test(AssistantChat::class)->assertSet('appId', $this->testApp->id);

        // In einem anderen Fenster in die andere App gewechselt.
        $user->update(['current_app_id' => $other->id]);

        $chat->set('question', 'Wie viele Buchungen?')->call('ask')
            ->assertSet('error', __('assistant_chat.errors.app_changed', ['page' => $this->testApp->displayName(), 'current' => 'Andere']))
            ->assertSet('question', 'Wie viele Buchungen?');
        $this->assertSame(0, AssistantSession::query()->ownedBy($user)->count(), 'Keine Frage in der fremden App.');

        // Zustand einer Seite von vor dem Update (ohne App): Hinweis ohne Namen.
        $stale = new AssistantChat;
        $this->assertSame(__('assistant_chat.errors.app_changed_unknown'), (fn (): ?string => $this->appChanged())->call($stale));

        // Neu geladen: Die Seite gehört zur gewählten App.
        Livewire::test(AssistantChat::class)->assertSet('appId', $other->id);
    }

    /** Abnahme v0.16.0, Befund B10: Eine abgelehnte Rückfrage (Antwort zu lang) erscheint nicht neben der neu gestellten. */
    public function test_a_rejected_question_is_not_shown_next_to_the_one_asked_again(): void
    {
        $user = $this->person();
        $this->fake->tool('ask_user', ['question' => 'Wie soll ich vorgehen?', 'options' => ['Nichts', str_repeat('Zu lang ', 15)]])
            ->tool('ask_user', ['question' => 'Wie soll ich vorgehen?', 'options' => ['Nichts', 'Alles']]);

        $session = $this->ask($user, 'Lösche die stornierten.');
        $html = Livewire::test(AssistantChat::class)->call('open', $session->id)->html();

        $this->assertSame(1, substr_count($html, 'Wie soll ich vorgehen?'));
        $this->assertStringContainsString('Alles', $html);
        $this->assertStringNotContainsString('Zu lang', $html);
    }

    public function test_chat_asks_drives_the_turn_and_offers_the_options_of_a_question(): void
    {
        $user = $this->person();
        $this->fake->tool('ask_user', ['question' => 'Welche Tabelle?', 'options' => ['Buchungen']]);

        $chat = Livewire::test(AssistantChat::class)
            ->assertSee(__('assistant_chat.intro'))
            ->set('question', 'Zeig mir etwas')
            ->call('ask')
            ->assertSeeHtml('data-assistant-working');

        $session = AssistantSession::query()->ownedBy($user)->sole();
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $chat->call('poll')->assertSee('Welche Tabelle?')->assertSeeHtml('data-assistant-option');

        // Gleiche Schritte einer Antwort zusammengefasst.
        $this->fake->tool('pages')->tool('pages')->text('Gut.');
        $this->ask($user, 'Und das Menü?', $session);
        $chat->call('poll')->assertSee(__('assistant_chat.tools.pages').' (2×)');

        $this->fake->text('Gut.');
        $chat->call('answer', 'Buchungen');
        $item = WorkItem::query()->findOrFail($session->refresh()->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $this->assertSame('Buchungen', $session->messages()->where('role', AgentMessage::USER)->get()->last()->toAgentMessage()->text());

        // Fremde Sitzungen lassen sich weder öffnen noch löschen.
        $this->actingAs($this->person());
        Livewire::test(AssistantChat::class)->call('open', $session->id)->assertSet('sessionId', null)
            ->callAction(TestAction::make('deleteConversation')->arguments(['id' => $session->id]));
        $this->assertModelExists($session);

        // Eigene: Nachfrage im Dialog von SAFT (B-230), erst die Bestätigung löscht.
        $this->actingAs($user);
        $own = Livewire::test(AssistantChat::class)
            ->assertActionExists(TestAction::make('deleteConversation')->arguments(['id' => $session->id]),
                static fn (Action $action): bool => $action->isConfirmationRequired() && $action->getModalHeading() === 'Soll die Unterhaltung gelöscht werden?')
            ->mountAction(TestAction::make('deleteConversation')->arguments(['id' => $session->id]));
        $this->assertModelExists($session);
        $own->callMountedAction();
        $this->assertModelMissing($session);
    }

    /** B-211: „Antworten“ bei offener Rückfrage; ohne vorgegebene Antworten stimmen Knopf und leeres Feld zu. */
    public function test_a_question_without_options_is_confirmed_with_the_button_or_an_empty_field(): void
    {
        $user = $this->person();
        $drive = function (AssistantSession $session): void {
            $item = WorkItem::query()->findOrFail($session->refresh()->work_item_id);

            while ($item->isOpen()) {
                $item = app(WorkRunner::class)->advance($item, 60);
            }
        };

        $this->fake->tool('ask_user', ['question' => 'Alle Buchungen zählen?']);
        $chat = Livewire::test(AssistantChat::class)->set('question', 'Wie viele?')->call('ask');
        $session = AssistantSession::query()->ownedBy($user)->sole();
        $drive($session);
        $chat->call('poll')
            ->assertSee(__('assistant.chat.placeholder_answer'))
            ->assertSeeHtml('data-assistant-confirm')
            ->assertDontSeeHtml('data-assistant-option');

        $this->fake->text('Gut.');
        $chat->set('question', '')->call('ask')->assertSet('error', null);
        $drive($session);
        $this->assertSame(__('assistant.chat.confirm_text'), $session->messages()->where('role', AgentMessage::USER)->get()->last()->toAgentMessage()->text());
        $chat->call('poll')->assertDontSeeHtml('data-assistant-confirm')->assertSee(__('assistant_chat.send'));

        // Mit vorgegebenen Antworten ist ein leeres Feld mehrdeutig: keine Zustimmung, und „Ja, so machen“ fehlt.
        $this->fake->tool('ask_user', ['question' => 'Welche Tabelle?', 'options' => ['Buchungen', 'Gehälter']]);
        $chat->set('question', 'Und dann?')->call('ask');
        $drive($session);
        $chat->call('poll')->assertDontSeeHtml('data-assistant-confirm')->assertSee(__('assistant.chat.answer'));
        $count = $session->messages()->count();
        $chat->set('question', '')->call('ask')
            ->assertSet('error', __('assistant.errors.prompt_empty'))
            ->call('confirm');
        $this->assertSame($count, $session->messages()->count());
    }

    public function test_chat_without_permission_shows_a_note(): void
    {
        $this->person(['data.buchungen.view']);

        Livewire::test(AssistantChat::class)->assertSeeHtml('data-assistant-unavailable');
    }
}
