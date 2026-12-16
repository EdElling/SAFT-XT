<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\AgentClient;
use App\Ai\AiPurpose;
use App\Ai\FormAssistant\RuleFormAssistant;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Filament\Resources\Rules\Pages\EditRule;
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
 * Assistent auf den Seiten einer Regel (B-258, ARCHITECTURE Nr. 81): Knopf nach Recht und KI, Sitzung im Modus Gestalten
 * mit `rule_trigger`, `rule_step` und `rule_check` auf Stufe 0, Ändern über die Kennung der Blöcke, Zeilen von SAFT für
 * die Person, „Übernehmen“ ins JSON mit abgeleiteter Wirkung, das Formular „Wenn … dann“ folgt, und Rückgängig.
 */
class RuleFormAssistantTest extends RuleTestCase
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

    public function test_a_personal_notification_has_no_assistant(): void
    {
        // B-142 P2.4: kein Fenster und keine Runde, auch mit dem Recht und einer offenen Sitzung von früher.
        $this->actingAs($this->assistantPerson(['processes.manage', 'processes.own', 'processes.assistant']));
        Livewire::withQueryParams(['personal' => 1])->test(CreateRule::class)
            ->assertDontSeeHtml('data-assistant-dock=')
            ->set('assistantPrompt', 'Mich benachrichtigen, wenn der Status wechselt')
            ->call('askAssistant')
            ->assertForbidden();
        $this->assertSame([], $this->fake->calls);
    }

    public function test_the_button_needs_the_permission_and_the_ai_and_json_and_form_are_collapsed(): void
    {
        $this->actingAs($this->assistantPerson(['processes.manage', 'processes.assistant']));
        Livewire::test(CreateRule::class)->assertActionVisible('assistant')->assertSeeHtml('data-assistant-dock="rules"');

        $this->actingAs($this->assistantPerson(['processes.manage'], 'ohne_ki'));
        Livewire::test(CreateRule::class)->assertActionHidden('assistant')->assertDontSeeHtml('data-assistant-dock=');

        config(['ai.provider' => null]);
        $this->actingAs($this->admin);
        Livewire::test(CreateRule::class)->assertActionHidden('assistant');
        $page = Livewire::test(CreateRule::class);
        $this->assertTrue($this->sectionCollapsed($page, 'data-rule-json-section'), 'Das JSON ist auch beim Anlegen eingeklappt.');
        $this->assertTrue($this->sectionCollapsed($page, 'data-rule-form-section'), 'Das Formular „Wenn … dann“ ebenso.');
    }

    public function test_a_new_rule_is_built_at_level_zero_and_applied_into_json_and_form(): void
    {
        $this->fake
            ->tool('rule_trigger', ['name' => 'Kurs voll', 'table' => 'anmeldungen', 'events' => ['created'], 'when' => 'kurs.belegt >= kurs.plaetze', 'phase' => 'before'])
            ->tool('rule_step', ['action' => 'add', 'id' => 'voll', 'block' => ['block' => 'reject', 'message' => ['de' => 'Der Kurs ist voll.']]])
            ->tool('rule_check')
            ->text('Die Regel lehnt eine Anmeldung ab, wenn der Kurs voll ist. Mit **Übernehmen** kommt sie ins Formular.');

        $page = Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id])
            ->set('assistantPrompt', 'Keine Anmeldung, wenn der Kurs voll ist')
            ->call('askAssistant')
            ->assertSet('assistantPrompt', '');
        $session = $this->finishTurn($page);

        // Modus Gestalten mit dem Kontext der Seite, Modell „Automatisierung“, nur die Werkzeuge der Regel auf Stufe 0.
        $this->assertSame(['design', 'rules'], [$session->mode, $session->context['assistant']]);
        $this->assertSame(AiPurpose::Processes, $this->fake->purposes[0]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'rule_check', 'rule_step', 'rule_trigger', 'schema', 'validate'], $tools);
        $this->assertStringContainsString('The rule now, including your changes', (string) end($this->fake->calls[0]['system'])['text']);
        // Rollen der App als Namen und der Verweis auf „Persönliche Regel …“: sonst rät das Modell (B-142 P2.4).
        $system = implode("\n", array_column($this->fake->calls[0]['system'], 'text'));
        $this->assertStringContainsString('Roles of the app (names for notify and has_role):', $system);
        $this->assertStringContainsString('"Persönliche Regel …"', $system);
        $checked = $this->toolResult(3);
        $this->assertTrue($checked['valid'], json_encode($checked['errors']));
        $this->assertSame([['id' => 'voll', 'block' => 'reject']], $checked['outline']);

        // Die Person sieht unter der Antwort die Prüfung und die Zusammenfassung von SAFT.
        $view = $page->instance()->assistantView();
        $this->assertNotNull($view['pending']);
        $this->assertSame('Prüfung: ohne Fehler', $view['entries'][$view['pending']]['meta']['lines'][0]);
        $this->assertGreaterThan(1, count($view['entries'][$view['pending']]['meta']['lines']));

        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertArrayNotHasKey('name', $document);
        $this->assertSame([['command' => 'record.search', 'table' => 'kurse']], $document['effect']);
        $this->assertSame(['anmeldungen', ['created'], false], [$page->get('data.rule.table'), $page->get('data.rule.events'), $page->get('data.rule_locked')]);
        $this->assertSame(['Kurs voll', 'kurs_voll'], [$page->get('data.name.de'), $page->get('data.key')], 'Beim Anlegen setzt der Assistent Name und Schlüssel.');
        $this->assertNull($page->instance()->assistantView()['pending'], 'Übernommen wartet nichts mehr.');

        $page->call('create')->assertHasNoFormErrors();
        $definition = ProcessDefinition::query()->where('key', 'kurs_voll')->sole();
        $this->assertSame('reject', $definition->latestVersion()?->document()['steps'][0]['block']);
        $this->assertFalse($definition->is_active, 'Die KI gibt nie frei.');
        $this->assertSame((string) $definition->id, $session->refresh()->context['subject'], 'Das Gespräch gehört nun zur Regel.');
    }

    public function test_an_existing_rule_is_changed_by_block_id_and_undo_restores_json_and_form(): void
    {
        $rule = $this->defineRule($this->rule('bestaetigen', ['events' => ['updated'], 'fields' => ['status']], [
            ['id' => 'datum', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()']],
        ]));
        $this->fake
            ->tool('rule_step', ['action' => 'add', 'id' => 'notiz', 'before' => 'datum', 'block' => ['block' => 'set', 'values' => ['gibtsnicht' => "'x'"]]])
            ->tool('rule_step', ['action' => 'replace', 'id' => 'notiz', 'block' => ['block' => 'set', 'values' => ['bemerkung' => "'bestätigt'"]]])
            ->tool('rule_step', ['action' => 'add', 'id' => 'datum', 'block' => ['block' => 'reject', 'message' => 'x']])
            ->text('Geändert: Die Regel setzt jetzt auch eine Bemerkung.');

        $page = Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->set('assistantPrompt', 'Setze auch die Bemerkung auf bestätigt')
            ->call('askAssistant');
        $this->finishTurn($page);

        // Der Stand aus dem Editor war der Entwurf; ein Fehler kommt mit Pfad und Code zurück, nie mit Werten.
        $this->assertStringContainsString('"datum"', (string) end($this->fake->calls[0]['system'])['text']);
        $first = $this->toolResult(1);
        $this->assertFalse($first['valid']);
        $this->assertSame('steps[0].values.gibtsnicht', $first['errors'][0]['path']);
        $this->assertTrue($this->toolResult(2)['valid']);
        $this->assertSame('assistant.step_exists', json_decode($this->fake->results(3)[0]['content'], true)['error']);

        $before = $page->get('data.document');
        $page->call('applyAssistant');
        $document = ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame(['notiz', 'datum'], array_column($document['steps'], 'id'));
        $this->assertSame(['status'], $document['trigger']['fields']);
        $this->assertSame(['notiz', 'datum'], array_column(array_values((array) $page->get('data.rule.steps')), 'id'), 'Das Formular „Wenn … dann“ folgt dem JSON.');
        $this->assertSame('Regel bestaetigen', $page->get('data.name.de'), 'Beim Bearbeiten bleibt der Name.');

        $page->call('undoAssistant');
        $this->assertSame($before, $page->get('data.document'));
        $this->assertCount(1, (array) $page->get('data.rule.steps'));
    }

    public function test_a_phase_change_drops_blocks_of_the_other_phase_and_an_explanation_changes_nothing(): void
    {
        $rule = $this->defineRule($this->rule('bestaetigen', [], [['id' => 'datum', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()']]]));
        $this->fake->text('Die Regel setzt beim Speichern das Datum der Bestätigung.');

        $page = Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->set('assistantPrompt', 'Erkläre mir die Regel')
            ->call('askAssistant');
        $session = $this->finishTurn($page);
        $this->assertNull($page->instance()->assistantView()['pending'], 'Eine Erklärung ändert nichts.');

        $this->fake->reset()
            ->tool('rule_trigger', ['table' => 'anmeldungen', 'phase' => 'after'])
            ->text('Umgestellt auf nachher.');
        $page->set('assistantPrompt', 'Stelle auf nachher um')->call('askAssistant');
        $this->finishTurn($page);
        $this->assertSame(['datum'], $this->toolResult(1)['removed']);
        $this->assertSame([], $session->refresh()->draft['definition']['steps']);
        $this->assertNotNull($page->instance()->assistantView()['pending']);

        $this->assertNull(app(RuleFormAssistant::class)->find($this->assistantPerson(['processes.manage', 'processes.assistant'], 'andere'), $session->id), 'Andere Personen sehen die Sitzung nicht.');
    }

    public function test_the_assistant_keeps_or_drops_chosen_people_but_never_adds_one(): void
    {
        // B-262: Personen wählt nur die Person im Formular; das Modell sieht IDs ohne Namen.
        $anna = User::factory()->create(['name' => 'Anna Muster']);
        $ben = User::factory()->create(['name' => 'Ben Beispiel']);
        $rule = $this->defineRule($this->rule('melden', ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['users' => [$anna->id]], 'title' => ['de' => 'Neu']],
        ], phase: 'after'), approve: false);
        $this->fake
            ->tool('rule_step', ['action' => 'replace', 'id' => 'info', 'block' => ['block' => 'command', 'command' => 'notify', 'to' => ['users' => [$anna->id, $ben->id]], 'title' => ['de' => 'Neu']]])
            ->tool('rule_step', ['action' => 'replace', 'id' => 'info', 'block' => ['block' => 'command', 'command' => 'notify', 'to' => ['users' => [$anna->id]], 'title' => ['de' => 'Neue Anmeldung']]])
            ->text('Titel geändert.');

        $page = Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->set('assistantPrompt', 'Schicke es auch an Ben und ändere den Titel')
            ->call('askAssistant');
        $session = $this->finishTurn($page);

        $this->assertStringNotContainsString('Anna Muster', json_encode($this->fake->calls[0]) ?: '');
        $this->assertSame('processes.users_assistant', json_decode($this->fake->results(1)[0]['content'], true)['error']);
        $this->assertTrue($this->toolResult(2)['valid']);
        $this->assertSame(['users' => [$anna->id]], $session->draft['definition']['steps'][0]['to']);
    }

    /** Abschnitt mit dem Attribut $marker eingeklappt gerendert? */
    private function sectionCollapsed(Testable $page, string $marker): bool
    {
        // Filament legt die Attribute auf die Hülle; der Zustand steht im <section> gleich darin.
        return preg_match('/'.$marker.'[^>]*>\s*<section\b[^>]*isCollapsed:\s*true/s', $page->html()) === 1;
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
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->rulesTable()->app_id]);
        $user->assignRole($role);

        return $user;
    }
}
