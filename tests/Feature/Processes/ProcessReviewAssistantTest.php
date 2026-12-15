<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\AgentClient;
use App\Ai\FormAssistant\ProcessReviewAssistant;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Processes\ProcessService;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Fakes\FakeAgentClient;

/**
 * Antrag „für alle“ im Gespräch prüfen und Erklären bei Läufen (B-051 P6b.2b, ARCHITECTURE Nr. 101): Knopf nur für die
 * Verwaltung mit KI-Recht, das Modell sieht die beantragte Version und die Notiz, aber weder Antragstellerin noch
 * Zahlen, es hat kein Werkzeug zum Ändern oder Entscheiden; die Zeilen von SAFT sieht nur die Person, die vorgeschlagene
 * Begründung belegt den Dialog „Antrag ablehnen“ vor, nach der Entscheidung gehen keine Fragen mehr.
 */
class ProcessReviewAssistantTest extends ProcessTestCase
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

    public function test_only_who_decides_and_has_the_ai_right_gets_the_assistant_on_an_open_request(): void
    {
        [$owner, $definition] = $this->requested();

        $this->actingAs($this->person([self::manage(), 'processes.assistant'], 'Verwaltung'));
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionVisible('assistant')
            ->assertSeeHtml('data-assistant-dock="process_review"')
            ->assertSeeHtml('data-assistant-dock-starter');

        $this->actingAs($this->person([self::manage()], 'Ohne KI'));
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->assertActionHidden('assistant')->assertDontSeeHtml('data-assistant-dock=');

        // Die Eigentümerin entscheidet nicht über ihren Antrag: kein Prüf-Assistent, auch mit KI-Recht.
        $owner->roles->first()->givePermissionTo('processes.assistant');
        $this->actingAs($owner->refresh());
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->assertActionHidden('assistant');

        // Ohne offenen Antrag und ohne früheres Gespräch gibt es nichts zu prüfen.
        app(ProcessRequests::class)->withdraw($definition, $owner);
        $this->actingAs($this->person([self::manage(), 'processes.assistant'], 'Verwaltung 2'));
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->assertActionHidden('assistant');
    }

    public function test_the_model_sees_the_requested_version_and_the_note_but_no_person_and_cannot_change_or_decide(): void
    {
        [$owner, $definition] = $this->requested('Bitte für das ganze Sekretariat');
        $manager = $this->person([self::manage(), 'processes.assistant', ...self::dataRights('view')], 'Verwaltung');
        $this->actingAs($manager);
        $this->fake->text('Der Lauf erhöht die Mahnstufe offener Rechnungen.');

        $page = Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->call('explainRequest');
        $session = $this->finishTurn($page, $manager);

        $this->assertSame(['design', 'process_review', (string) $definition->id, '1'], [$session->mode, $session->context['assistant'], $session->context['subject'], $session->context['version']]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'request_reply', 'schema', 'validate'], $tools);

        $system = implode("\n", array_column($this->fake->calls[0]['system'], 'text'));
        $this->assertStringContainsString('"note_of_the_applicant":"Bitte für das ganze Sekretariat"', $system);
        $this->assertStringContainsString('"requested_version":1', $system);
        $this->assertStringContainsString("status = 'offen' and mahnstufe < 3", $system);
        $this->assertStringNotContainsString($owner->name, $system);
        $this->assertStringNotContainsString($owner->email, $system);

        // Unter der Antwort stehen die Zeilen von SAFT, mit den Rechten der prüfenden Person; „Übernehmen“ in einen
        // Editor gibt es nicht.
        $view = $page->instance()->assistantView();
        $this->assertNull($view['pending']);
        $this->assertNull($view['starter']);
        $lines = $view['entries'][array_key_last($view['entries'])]['meta']['lines'];
        $this->assertSame([
            'Prüfung als Lauf für alle: ohne Fehler',
            'Wirkung für alle: Datensätze lesen: Rechnungen (record.search); Datensätze ändern: Rechnungen (record.update)',
            'Trifft jetzt mit Ihren Rechten 3 Datensätze',
            'Grenze: höchstens 3 Datensätze je Start; sie bleibt in der Kopie, ist für alle aber nicht mehr Pflicht',
        ], array_slice($lines, 0, 4));
        $this->assertArrayNotHasKey('reply', $view);
        $this->assertSame(ProcessDefinition::REQUEST_OPEN, $definition->refresh()->request_status, 'Das Gespräch entscheidet nichts.');
    }

    public function test_a_suggested_reason_fills_the_decline_dialog_and_the_person_declines(): void
    {
        [, $definition] = $this->requested();
        $manager = $this->person([self::manage(), 'processes.assistant'], 'Verwaltung');
        $this->actingAs($manager);
        $this->fake
            ->tool('request_reply', ['text' => 'Bitte den Status als Parameter führen.'])
            ->text('Vorschlag: Bitte den Status als Parameter führen. Mit **Als Begründung verwenden** kommt er in den Dialog.');

        $page = Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->set('assistantPrompt', 'Formuliere eine Begründung für die Ablehnung')
            ->call('askAssistant');
        $session = $this->finishTurn($page, $manager);

        $this->assertSame('Bitte den Status als Parameter führen.', app(ProcessReviewAssistant::class)->reply($session));
        $this->assertSame(ProcessDefinition::REQUEST_OPEN, $definition->refresh()->request_status, 'Das Werkzeug lehnt nicht ab.');
        $page->assertSeeHtml('data-assistant-dock-reply');

        $page->call('useAssistantReply')
            ->assertActionMounted(TestAction::make('request_decline'))
            ->assertSchemaStateSet(['reply' => 'Bitte den Status als Parameter führen.'])
            ->fillForm(['reply' => 'Bitte den Status als Parameter führen. Danke!'])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        $this->assertSame([ProcessDefinition::REQUEST_DECLINED, 'Bitte den Status als Parameter führen. Danke!'], [$definition->refresh()->request_status, $definition->request_reply]);

        // Entschieden: Das Gespräch bleibt lesbar, neue Fragen gehen nicht mehr, die Begründung ist kein Knopf mehr.
        $page = Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionVisible('assistant')
            ->assertSee('Vorschlag: Bitte den Status als Parameter führen.')
            ->assertSeeHtml('data-assistant-dock-closed')
            ->assertDontSeeHtml('data-assistant-dock-reply')
            ->assertDontSeeHtml('data-assistant-dock-input')
            ->set('assistantPrompt', 'Noch etwas?')
            ->call('askAssistant')
            ->assertSet('assistantError', __('processes.ui.review_assistant.closed'));
        $this->assertSame(1, AssistantSession::query()->count());
    }

    public function test_the_session_is_bound_to_the_person_who_may_decide(): void
    {
        [$owner, $definition] = $this->requested();
        $manager = $this->person([self::manage(), 'processes.assistant'], 'Verwaltung');
        $assistant = app(ProcessReviewAssistant::class);

        $this->actingAs($manager);
        $this->fake->text('Erklärt.');
        $session = $this->finishTurn(Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->call('explainRequest'), $manager);

        // Verliert die Person das Recht zu verwalten, endet das Gespräch; das Modell bekäme den Lauf auch nicht mehr.
        $manager->roles->first()->revokePermissionTo(self::manage());
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $manager = $manager->refresh();
        $this->assertFalse($assistant->allowed($manager, $definition));
        $this->expectExceptionMessage(__('assistant.errors.not_available'));
        $assistant->review($manager, $session, $definition, 'Weiter');
    }

    public function test_the_assistant_of_runs_explains_on_request(): void
    {
        $definition = $this->define($this->dunning());
        $this->actingAs($this->admin);
        $this->fake->text('Der Lauf mahnt offene Rechnungen.');

        $page = Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertSee(__('processes.ui.form_assistant.intro_edit'))
            ->set('assistantPrompt', 'Erkläre mir den Lauf')
            ->call('askAssistant');
        $this->finishTurn($page, $this->admin);

        $system = (string) $this->fake->calls[0]['system'][0]['text'];
        $this->assertStringContainsString('you build, change or explain the run', $system);
        $this->assertStringContainsString('asks for an explanation', $system);
        $this->assertNull($page->instance()->assistantView()['pending'], 'Eine Erklärung ändert nichts: nichts wartet auf „Übernehmen“.');
    }

    /** Arbeit der letzten Runde bis zum Ende treiben (wie die Nachfrage des Fensters). */
    private function finishTurn(Testable $page, User $user): AssistantSession
    {
        $session = AssistantSession::query()->findOrFail($page->get('assistantSessionId'));
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $this->actingAs($user);
        $page->call('pollAssistant');

        return $session->refresh();
    }

    /** @return array{User, ProcessDefinition} Eigentümerin und ihr persönlicher Lauf mit offenem Antrag */
    private function requested(?string $note = null): array
    {
        $user = $this->person([...self::dataRights('view', 'update'), 'assistant.data', ProcessPermissions::OWN], 'Sekretariat');
        $definition = app(PersonalProcesses::class)->fromInstance($this->propose($user), $user, ['de' => 'Meine Mahnung'], null, 3, true);

        return [$user, app(ProcessRequests::class)->request($definition, $user, $note)];
    }

    private function propose(User $user): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "status = 'offen' and mahnstufe < 3"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
                ]],
            ],
        ]);
    }
}
