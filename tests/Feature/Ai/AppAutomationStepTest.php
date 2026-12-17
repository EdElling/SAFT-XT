<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\Design\AutomationStep;
use App\Ai\Design\DesignSteps;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Update\ChangeStep;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessFormat;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Database\Seeders\MusikschuleDemoSeeder;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Automatisierung (B-051 P6b.3a, EdElling/SAFT-XT-planung#305): Kopien der Muster je
 * Tabelle inaktiv und ohne Freigabe, Gruppen anlegen und ändern, vorhandene Läufe und Prozesse nur in ihrer Gruppe.
 */
class AppAutomationStepTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    private User $admin;

    private App $target;

    private CustomTable $requests;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDatabaseBackup();
        app()->setLocale('de');
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50, 'ai.agent.max_model_calls' => 12]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
        $this->app->instance(AssistantClient::class, new FakeAssistantClient);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->target = App::query()->findOrFail($this->projects()->app_id);
        $this->requests = $this->service()->createTable(['app_id' => $this->target->id, 'name' => 'antraege', 'label' => 'Anträge'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
        ]);
        Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->target->id]);
    }

    public function test_a_pattern_copy_and_a_new_group_are_created_inactive_without_approval(): void
    {
        $designer = $this->designer();

        $this->fake
            ->tool('group_set', ['name' => 'Freigaben', 'description' => 'Alles, was jemand freigibt'])
            ->tool('pattern_set', ['pattern' => 'approval', 'table' => 'antraege', 'assignee' => PatternSettings::ROLE, 'role' => 'Leitung', 'days' => 3, 'group' => 'Freigaben', 'description' => 'Die Leitung gibt neue Anträge frei.'])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Mit **Automatisierung anlegen** entsteht der Prozess.');

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, AutomationStep::KEY, 'Die Leitung soll Anträge freigeben'), $designer);

        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'group_remove', 'group_set', 'pattern_remove', 'pattern_set', 'propose_design'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('"key":"approval"', $system);
        $this->assertStringContainsString('the button "Automatisierung anlegen"', $system);
        $this->assertStringContainsString('the right "Prozesse: verwalten"', $system, 'Recht in der Sprache der Person.');
        $this->assertStringContainsString('use only the word of SAFT: "freigeben (Freigabe)"', $system);
        $this->assertTrue($this->toolResult(2)['valid'], implode(' ', $this->toolResult(2)['problems']));
        $this->assertTrue($this->toolResult(3)['proposed']);

        $plan = app(AppPartProposal::class)->compile(AppPartProposal::items($session->refresh()), AgentContext::of($session, $designer))['plan'];
        $this->assertEqualsCanonicalizing(['automation_group:create', 'automation:create'], array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->action, $plan->steps));

        // Zeile der Seite: Beschreibung des Assistenten, Eckdaten mit Art, Schritte in Sätzen.
        $row = app(AutomationStep::class)->itemRow(AppPartProposal::items($session)[1], $this->target);
        $this->assertSame(['Freigabe einholen für Anträge', 'Die Leitung gibt neue Anträge frei.'], [$row['title'], $row['description']]);
        $this->assertSame('Prozess · Start von Hand an einem Datensatz von „Anträge“ · Zuständig: Rolle „Leitung“ · Frist 3 Tage · Gruppe „Freigaben“ · inaktiv, ohne Freigabe', $row['summary']);
        $this->assertNotSame([], $row['steps']);

        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 1 Muster, 1 Gruppe.', $item->message);

        $group = ProcessGroup::query()->where('app_id', $this->target->id)->sole();
        $this->assertSame(['Freigaben', 'Alles, was jemand freigibt'], [$group->getTranslation('name', 'de'), $group->getTranslation('description', 'de')]);
        $this->assertNotSame('', $group->getTranslation('name', 'fr'), 'Alle Sprachen haben einen Namen.');

        $copy = ProcessDefinition::query()->where('key', 'approval_antraege')->sole();
        $this->assertSame('Die Leitung gibt neue Anträge frei.', $copy->getTranslation('description', 'de'));
        $this->assertNotSame('', (string) $copy->getTranslation('description', 'it'), 'Die Beschreibung steht in allen Sprachen.');
        $this->assertSame([false, null, 'approval', 1, $group->id], [$copy->is_active, $copy->current_version, $copy->pattern, $copy->pattern_version, $copy->process_group_id]);
        $document = $copy->latestVersion()->document();
        $this->assertSame(['Leitung'], ProcessFormat::taskRoles($document['steps']));
        $this->assertSame('add_days(today(), 3)', collect($document['params'])->firstWhere('type', 'date')['default'] ?? null);
    }

    public function test_existing_runs_and_processes_only_change_their_group(): void
    {
        $patterns = app(ProcessPatterns::class);
        $approved = $patterns->enable($this->admin, $patterns->get('follow_up'), new PatternSettings($this->requests), 'follow_up_antraege', ['de' => 'Wiedervorlage'], null, [], true)->definition;
        $draft = $patterns->enable($this->admin, $patterns->get('input'), new PatternSettings($this->requests), 'input_antraege', ['de' => 'Angabe'], null, [], false)->definition;
        $this->assertSame([1, null], [$approved->current_version, $draft->current_version]);

        // Stand mit der neuesten Version: der Entwurf erscheint nicht als Abweichung.
        $compiled = $this->compile([['type' => AutomationStep::GROUP, 'name' => 'Nachfassen', 'automations' => ['follow_up_antraege', 'input_antraege']]]);
        $this->assertSame([], $compiled['problems']);
        $this->assertEqualsCanonicalizing(['automation_group:create', 'automation:update', 'automation:update'], array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->action, $compiled['plan']->steps));

        $session = $this->designSession();
        AppPartProposal::store($session, [['type' => AutomationStep::GROUP, 'name' => 'Nachfassen', 'automations' => ['follow_up_antraege', 'input_antraege']]]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session)], AgentContext::of($session, $this->admin));
        $item = $this->drive(app(AppPartAssistant::class)->apply($this->admin, $session->refresh()));
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);

        $group = ProcessGroup::query()->where('app_id', $this->target->id)->sole();
        $this->assertSame([$group->id, 1, 1], [$approved->refresh()->process_group_id, $approved->current_version, $approved->versions()->count()], 'Die Freigabe bleibt, keine neue Version.');
        $this->assertSame([$group->id, null, 1], [$draft->refresh()->process_group_id, $draft->current_version, $draft->versions()->count()]);

        // Eine vorhandene Gruppe umbenennen: nur Name, kein neuer Schlüssel.
        $renamed = $this->compile([['type' => AutomationStep::GROUP, 'name' => 'nachfassen', 'new_name' => 'Wiedervorlagen']]);
        $this->assertSame([], $renamed['problems']);
        $this->assertSame(['automation_group:update'], array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->action, $renamed['plan']->steps));
    }

    public function test_problems_and_allowed_plan_steps(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Shop'], 'prefix' => 'shop', 'sort_order' => 5]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'kassen', 'label' => 'Kassen'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $rule = ProcessDefinition::query()->create(['app_id' => $this->target->id, 'key' => 'regel_antraege', 'kind' => ProcessFormat::RULE, 'name' => ['de' => 'Regel'], 'is_active' => false]);
        $rule->revise(['format' => ProcessFormat::FORMAT, 'kind' => ProcessFormat::RULE, 'trigger' => ['on' => 'record', 'table' => 'antraege', 'events' => ['created']], 'effect' => [], 'steps' => [['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'x']]]], $this->admin->id);
        $problems = fn (array $item): string => implode(' ', $this->compile([['type' => AutomationStep::PATTERN, 'pattern' => 'approval', 'table' => 'antraege', ...$item]])['problems']);

        $this->assertStringContainsString('Unbekanntes Muster', $problems(['pattern' => 'gibtsnicht']));
        $this->assertStringContainsString('keine aktive Tabelle der App', $problems(['table' => 'kassen']));
        $this->assertStringContainsString('Rolle „Chef“ gibt es in der App nicht', $problems(['assignee' => PatternSettings::ROLE, 'role' => 'Chef']));
        $this->assertStringContainsString('Gruppe „Fehlt“', $problems(['group' => 'Fehlt']));
        $this->assertStringContainsString('erlaubt das Muster nicht', implode(' ', $this->compile([['type' => AutomationStep::PATTERN, 'pattern' => 'acknowledge', 'table' => 'antraege', 'assignee' => PatternSettings::PERSON]])['problems']));
        $this->assertStringContainsString('steht schon im Entwurf', implode(' ', $this->compile([
            ['type' => AutomationStep::PATTERN, 'pattern' => 'approval', 'table' => 'antraege'],
            ['type' => AutomationStep::PATTERN, 'pattern' => 'approval', 'table' => 'antraege'],
        ])['problems']));
        $this->assertStringContainsString('Regeln haben keine Gruppe', implode(' ', $this->compile([['type' => AutomationStep::GROUP, 'name' => 'G', 'automations' => ['regel_antraege']]])['problems']));
        $this->assertStringContainsString('„gibtsnicht“ gibt es in der App nicht', implode(' ', $this->compile([['type' => AutomationStep::GROUP, 'name' => 'G', 'automations' => ['gibtsnicht']]])['problems']));

        $step = app(AutomationStep::class);
        $update = static fn (string $kind, string $attr): ChangeStep => new ChangeStep($kind.':x', $kind, ChangeStep::UPDATE, 'x', 'x', [['attr' => $attr, 'from' => 'a', 'to' => 'b']]);
        $this->assertTrue($step->allows(new ChangeStep('automation:x', 'automation', ChangeStep::CREATE, 'x', 'x')));
        $this->assertTrue($step->allows($update('automation', 'group')));
        $this->assertFalse($step->allows($update('automation', 'document')), 'Den Inhalt vorhandener Definitionen ändert der Schritt nicht.');
        $this->assertTrue($step->allows($update('automation_group', 'name')));
        $this->assertFalse($step->allows(new ChangeStep('automation:x:deactivate', 'automation', ChangeStep::DEACTIVATE, 'x', 'x')));
        $this->assertFalse($step->allows(new ChangeStep('automation_group:x:delete', 'automation_group', ChangeStep::DELETE, 'x', 'x')));
        $this->assertFalse($step->allows($update('role', 'permissions')), 'Startrechte folgen mit P6b.3b.');
    }

    /** Eine installierte App mit Automatisierungen, Gruppen und Rollen im Paket: Der Stand erscheint ohne Abweichung. */
    public function test_an_installed_app_with_automations_plans_only_the_new_entries(): void
    {
        $this->seed(MusikschuleDemoSeeder::class);
        $this->target = MusikschuleDemoSeeder::installedApp();

        $compiled = $this->compile([
            ['type' => AutomationStep::GROUP, 'name' => 'Unterricht'],
            ['type' => AutomationStep::PATTERN, 'pattern' => 'approval', 'table' => 'musikschule_kurse', 'assignee' => PatternSettings::ROLE, 'role' => MusikschuleDemoSeeder::MANAGEMENT_ROLE, 'group' => 'Unterricht'],
        ]);

        $this->assertSame([], $compiled['problems']);
        $this->assertEqualsCanonicalizing(['automation_group:create', 'automation:create'], array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->action, $compiled['plan']->steps));

        // Lokal aus der Gruppe genommen, auf Wunsch zurück in die Gruppe des Pakets: Der Stand von heute ist der
        // Ausgangsstand, nicht das Paket (sonst fiele die Änderung als „lokale Anpassung bewahren“ weg).
        ProcessDefinition::query()->where('app_id', $this->target->id)->where('key', 'zahlung_ueberwachen')->update(['process_group_id' => null]);
        $back = $this->compile([['type' => AutomationStep::GROUP, 'name' => 'Zahlungen', 'automations' => ['zahlung_ueberwachen']]]);
        $this->assertSame([], $back['problems']);
        $this->assertSame([['automation:update', ['group']]], array_map(static fn (ChangeStep $s): array => [$s->kind.':'.$s->action, array_column($s->changes, 'attr')], $back['plan']->steps));
    }

    /** Jeder Schritt hat seine Texte auf der Seite in allen vier Sprachen (Lücke aus der GUI-Abnahme: pending_automation). */
    public function test_every_step_has_its_page_texts_in_all_languages(): void
    {
        foreach (array_keys(DesignSteps::STEPS) as $step) {
            foreach (['de', 'en', 'fr', 'it'] as $locale) {
                foreach (['steps.'.$step, 'assistant.intro_'.$step, 'assistant.placeholder_'.$step, 'assistant.working_'.$step, 'apply.'.$step, 'apply.'.$step.'_help', 'preview.empty_'.$step, 'preview.pending_'.$step] as $key) {
                    $this->assertTrue(trans()->hasForLocale('app_design.'.$key, $locale), "app_design.{$key} ({$locale})");
                }
            }
        }
    }

    public function test_who_may_use_the_step(): void
    {
        $assistant = app(AppPartAssistant::class);

        $this->assertTrue($assistant->availableFor($this->designer(), $this->target->id, AutomationStep::KEY));
        $this->assertFalse($assistant->availableFor($this->designer(['assistant.design', 'processes.assistant'], 'ohne_verwalten'), $this->target->id, AutomationStep::KEY), 'Braucht Prozesse: verwalten.');
        $this->assertFalse($assistant->availableFor($this->designer(['processes.manage'], 'ohne_gestalten'), $this->target->id, AutomationStep::KEY));
    }

    private function designSession(): AssistantSession
    {
        return AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => 'Automatisierung', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => AutomationStep::KEY, 'subject' => (string) $this->target->id],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{definition: array<string, mixed>|null, problems: list<string>, plan: mixed}
     */
    private function compile(array $items): array
    {
        return app(AppPartProposal::class)->compile($items, AgentContext::of($this->designSession(), $this->admin));
    }

    private function turn(AssistantSession $session, ?User $user = null): AssistantSession
    {
        $this->drive(WorkItem::query()->findOrFail($session->work_item_id), $user);

        return $session->refresh();
    }

    private function drive(WorkItem $item, ?User $user = null): WorkItem
    {
        $this->actingAs($user ?? $this->admin);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $item;
    }

    /** @return array<string, mixed> Ergebnis des Werkzeugs, das die Anfrage $call beantwortet */
    private function toolResult(int $call): array
    {
        $result = $this->fake->results($call + 1)[0];
        $this->assertFalse($result['error'], $result['content']);

        return (array) json_decode($result['content'], true);
    }

    /** @param  list<string>  $permissions */
    private function designer(array $permissions = ['assistant.design', 'processes.manage'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
