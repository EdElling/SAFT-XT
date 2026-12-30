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
use App\Ai\Proposals\RuleDraft;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\Design\AutomationTakeTool;
use App\Ai\Tools\ToolRegistry;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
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
 * Tabelle inaktiv und ohne Freigabe, Gruppen anlegen und ändern, vorhandene Läufe und Prozesse nur in ihrer Gruppe;
 * Regeln, Läufe und Prozesse aus Worten im offenen Stück mit den Entwurfswerkzeugen, Startrechte je Rolle (P6b.3b, #306).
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
        $this->assertSame(['ask_user', 'automation_open', 'automation_remove', 'automation_take', 'design_check', 'group_remove', 'group_set', 'pattern_remove', 'pattern_set', 'propose_design'], $tools);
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

    public function test_a_rule_and_a_process_from_words_are_built_piece_by_piece_and_created_inactive(): void
    {
        config(['ai.agent.max_model_calls' => 20]);
        $designer = $this->designer();

        $this->fake
            ->tool('group_set', ['name' => 'Freigaben'])
            ->tool('automation_open', ['kind' => ProcessFormat::RULE])
            ->tool('rule_trigger', ['name' => 'Neuer Antrag', 'description' => 'Meldet der Leitung jeden neuen Antrag.', 'table' => 'antraege', 'events' => ['created'], 'phase' => 'after'])
            ->tool('rule_step', ['action' => 'add', 'id' => 'melden', 'block' => ['block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Leitung'], 'title' => ['de' => 'Neuer Antrag {{nummer}}']]])
            ->tool('automation_take')
            ->tool('automation_open', ['kind' => ProcessFormat::PROCESS])
            ->tool('draft_trigger', ['name' => 'Antrag prüfen', 'description' => 'Die Leitung prüft einen Antrag.', 'on' => 'record', 'table' => 'antraege', 'manual' => true])
            ->tool('draft_step', ['action' => 'add', 'id' => 'pruefen', 'block' => ['block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'title' => 'Antrag {{nummer}} prüfen', 'as' => 'ok']])
            ->tool('automation_take', ['group' => 'Freigaben'])
            ->tool('propose_design')
            ->text('Mit **Automatisierung anlegen** entstehen Regel und Prozess.');

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, AutomationStep::KEY, 'Neue Anträge melden und von der Leitung prüfen lassen'), $designer);

        // Die Werkzeuge folgen der Art des offenen Stücks; Formate aller drei Arten stehen in der Anweisung.
        $this->assertNotContains('rule_trigger', $this->fake->toolNames(1));
        $this->assertContains('rule_trigger', $this->fake->toolNames(2));
        $this->assertNotContains('draft_trigger', $this->fake->toolNames(2));
        $this->assertContains('draft_trigger', $this->fake->toolNames(6));
        $this->assertContains('validate', $this->fake->toolNames(6));
        $this->assertNotContains('validate', $this->fake->toolNames(5), 'Ohne offenes Stück keine Formelprüfung.');
        $system = collect($this->fake->calls[3]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('A RULE (kind rule)', $system);
        $this->assertStringContainsString('A PROCESS (kind process)', $system);
        $this->assertStringContainsString('Open piece: a rule (new)', $system);
        $this->assertTrue($this->toolResult(4)['taken'], json_encode($this->toolResult(4)));
        $this->assertSame('neuer_antrag', $this->toolResult(4)['key']);
        $this->assertTrue($this->toolResult(9)['proposed'] ?? false, json_encode($this->toolResult(9)));

        $items = AppPartProposal::items($session);
        $this->assertSame([AutomationStep::GROUP, ProcessFormat::RULE, ProcessFormat::PROCESS], array_column($items, 'type'));
        $this->assertNull(AutomationStep::piece($session), 'Übernommen schliesst das Stück.');
        $row = app(AutomationStep::class)->itemRow($items[2], $this->target);
        $this->assertSame(['Prozess „Antrag prüfen“', 'Die Leitung prüft einen Antrag.', 'Gruppe „Freigaben“ · inaktiv, ohne Freigabe', 'Was der Prozess tut'], [$row['title'], $row['description'], $row['summary'], $row['steps_label']]);
        $this->assertNotSame([], $row['steps']);
        $this->assertSame('1 Gruppe, 1 Regel, 1 Prozess', app(AutomationStep::class)->summary($items));

        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);

        $rule = ProcessDefinition::query()->where('key', 'neuer_antrag')->sole();
        $process = ProcessDefinition::query()->where('key', 'antrag_pruefen')->sole();
        $this->assertSame([ProcessFormat::RULE, false, null, null], [$rule->kind, $rule->is_active, $rule->current_version, $rule->pattern]);
        $this->assertSame([ProcessFormat::PROCESS, false, null], [$process->kind, $process->is_active, $process->current_version]);
        $this->assertSame(ProcessGroup::query()->where('app_id', $this->target->id)->value('id'), $process->process_group_id);
        $this->assertSame('Antrag prüfen', $process->getTranslation('name', 'de'));
        $this->assertNotSame('', (string) $process->getTranslation('name', 'fr'), 'Der Name steht in allen Sprachen.');
        $this->assertSame(['Leitung'], ProcessFormat::taskRoles($process->latestVersion()->document()['steps']));
        $this->assertTrue($process->latestVersion()->document()['trigger']['manual'] ?? false);
    }

    public function test_pieces_from_words_are_checked_like_on_their_page(): void
    {
        $rule = ['name' => ['de' => 'Melden'], 'kind' => ProcessFormat::RULE, 'format' => ProcessFormat::FORMAT, 'trigger' => ['on' => 'record', 'table' => 'antraege', 'events' => ['created']], 'phase' => 'after',
            'steps' => [['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Leitung'], 'title' => ['de' => 'x']]]];
        $this->assertSame([], $this->compile([['type' => ProcessFormat::RULE, 'name' => 'melden', 'definition' => $rule]])['problems']);

        $problems = fn (array $item): string => implode(' ', $this->compile([['type' => ProcessFormat::RULE, 'name' => 'melden', 'definition' => $rule, ...$item]])['problems']);
        $this->assertStringContainsString('Regeln haben keine Gruppe', $problems(['group' => 'G']));
        $this->assertStringContainsString('ungültig', $problems(['name' => 'Mit Leerzeichen']));
        $this->assertStringContainsString('ohne Namen', $problems(['definition' => [...$rule, 'name' => []]]));
        $this->assertStringContainsString('Fest gewählte Personen', $problems(['definition' => [...$rule, 'steps' => [['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['users' => [$this->admin->id]], 'title' => ['de' => 'x']]]]]));
        $this->assertStringContainsString('„Melden“:', $problems(['definition' => [...$rule, 'trigger' => ['on' => 'record', 'table' => 'gibtsnicht', 'events' => ['created']]]]));

        ProcessDefinition::query()->create(['app_id' => $this->target->id, 'key' => 'melden', 'kind' => ProcessFormat::RULE, 'name' => ['de' => 'Alt'], 'is_active' => false]);
        $this->assertStringContainsString('gibt es schon', $problems([]), 'Vorhandenes ändert der Schritt nicht.');

        $words = array_map(static fn (int $n): array => ['type' => ProcessFormat::RULE, 'name' => 'melden_'.$n, 'definition' => $rule], range(1, AutomationStep::MAX_WORDS + 1));
        $this->assertStringContainsString('Höchstens '.AutomationStep::MAX_WORDS.' Regeln', implode(' ', $this->compile($words)['problems']));
    }

    /** B-304 (#308): ein genannter Schlüssel gilt, wenn er wie von Hand gültig und frei ist, sonst der aus dem Namen. */
    public function test_a_named_key_is_taken_when_valid_and_free(): void
    {
        ProcessDefinition::query()->create(['app_id' => $this->target->id, 'key' => 'vergeben', 'kind' => ProcessFormat::RULE, 'name' => ['de' => 'Alt'], 'is_active' => false]);
        $session = $this->designSession();
        AppPartProposal::store($session, []);

        $this->assertSame(['abn_austritt', null], $this->take($session, 'Austritt', 'abn_austritt'));

        [$key, $problem] = $this->take($session, 'Eintritt', 'Mit Leerzeichen');
        $this->assertSame('eintritt', $key);
        $this->assertStringContainsString('not valid', (string) $problem);

        [$key, $problem] = $this->take($session, 'Wechsel', 'vergeben');
        $this->assertSame('wechsel', $key, 'In der Installation vergeben.');
        $this->assertStringContainsString('already taken', (string) $problem);
    }

    public function test_a_draft_entry_gets_a_named_key_later_and_its_references_follow(): void
    {
        $session = $this->designSession();
        AppPartProposal::store($session, []);
        $this->take($session, 'Austritt');
        $this->take($session, 'Eintritt');
        AppPartProposal::store($session->refresh(), [
            ...AppPartProposal::items($session),
            ['type' => AutomationStep::GROUP, 'name' => 'G', 'automations' => ['austritt', 'eintritt']],
            ['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'austritt'],
        ]);

        [$key, $problem] = $this->take($session, 'Austritt', 'eintritt', 'austritt');
        $this->assertSame('austritt', $key, 'Im Entwurf vergeben: der Schlüssel bleibt.');
        $this->assertStringContainsString('already taken', (string) $problem);

        $this->assertSame(['abn_austritt', null], $this->take($session, 'Austritt', 'abn_austritt', 'austritt'));
        $items = AppPartProposal::items($session->refresh());
        $this->assertSame(['abn_austritt', 'eintritt', 'G'], array_column($items, 'name'));
        $this->assertSame(['abn_austritt', 'eintritt'], $items[2]['automations']);
        $this->assertSame('abn_austritt', $items[3]['automation']);
    }

    /**
     * Übernimmt eine gültige Regel über das Werkzeug.
     *
     * @return array{0: string, 1: ?string} Schlüssel und Grund, warum der genannte nicht gilt
     */
    private function take(AssistantSession $session, string $name, ?string $key = null, ?string $entry = null): array
    {
        AutomationStep::openPiece($session->refresh(), ['kind' => ProcessFormat::RULE, 'entry' => $entry, 'definition' => [
            'name' => ['de' => $name], 'kind' => ProcessFormat::RULE, 'format' => ProcessFormat::FORMAT, 'trigger' => ['on' => 'record', 'table' => 'antraege', 'events' => ['created']], 'phase' => 'after',
            'steps' => [['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Leitung'], 'title' => ['de' => 'x']]],
        ]]);
        $result = app(AutomationTakeTool::class)->run(array_filter(['key' => $key]), AgentContext::of($session->refresh(), $this->admin))->content;
        $this->assertIsArray($result);
        $this->assertTrue($result['taken'], json_encode($result) ?: '');

        return [$result['key'], $result['key_problem'] ?? null];
    }

    public function test_the_open_piece_keeps_the_draft_and_the_draft_tools_of_its_kind(): void
    {
        $session = $this->designSession();
        AppPartProposal::store($session, [['type' => AutomationStep::GROUP, 'name' => 'G']]);
        $context = fn (): AgentContext => AgentContext::of($session->refresh(), $this->admin);
        $this->assertNull($context()->draftKind());

        AutomationStep::openPiece($session, ['kind' => ProcessFormat::RUN, 'entry' => null]);
        $this->assertSame(ProcessFormat::RUN, $context()->draftKind());
        RunProposal::store($session->refresh(), ['name' => ['de' => 'Lauf'], 'steps' => []]);
        $this->assertSame(['name' => ['de' => 'Lauf'], 'steps' => []], RunProposal::draft($session->refresh()));
        $this->assertSame([], RuleDraft::draft($session), 'Der Lauf ist keine Regel.');
        // assertEquals: MySQL ordnet die Schlüssel einer JSON-Spalte neu.
        $this->assertEquals([['type' => AutomationStep::GROUP, 'name' => 'G']], AppPartProposal::items($session), 'Die Einträge bleiben.');
        $this->assertSame(ProcessFormat::RUN, AutomationStep::piece($session)['kind'], 'Die Art bleibt beim Speichern.');

        $names = array_keys(app(ToolRegistry::class)->for($context(), $context()->maxLevel));
        $this->assertContains('draft_select', $names);
        $this->assertNotContains('draft_trigger', $names);
        $this->assertNotContains('rule_step', $names);

        AutomationStep::openPiece($session->refresh(), null);
        $this->assertNull($context()->draftKind());
        $this->assertSame([], RunProposal::draft($session->refresh()));
    }

    public function test_start_rights_are_added_to_roles_for_new_and_existing_targets(): void
    {
        $patterns = app(ProcessPatterns::class);
        $patterns->enable($this->admin, $patterns->get('follow_up'), new PatternSettings($this->requests), 'follow_up_antraege', ['de' => 'Wiedervorlage'], null, [], false);
        $process = ['name' => ['de' => 'Antrag prüfen'], 'kind' => ProcessFormat::PROCESS, 'format' => ProcessFormat::FORMAT, 'trigger' => ['on' => 'record', 'table' => 'antraege', 'manual' => true],
            'steps' => [['id' => 'ok', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'title' => 'Prüfen', 'as' => 'ok']]];
        $items = [
            ['type' => AutomationStep::GROUP, 'name' => 'Anträge', 'automations' => ['follow_up_antraege']],
            ['type' => ProcessFormat::PROCESS, 'name' => 'antrag_pruefen', 'definition' => $process],
            ['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'antrag_pruefen'],
            ['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'group' => 'Anträge'],
            ['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'follow_up_antraege'],
        ];

        $compiled = $this->compile($items);
        $this->assertSame([], $compiled['problems']);
        $role = collect($compiled['plan']->steps)->firstWhere('kind', 'role');
        $this->assertSame([['permissions']], [array_column($role->changes, 'attr')]);
        $added = array_values(array_diff((array) $role->changes[0]['to'], (array) $role->changes[0]['from']));
        $group = collect($compiled['definition']['automation_groups'])->first();
        $this->assertEqualsCanonicalizing(['processes.run.antrag_pruefen', 'processes.run.follow_up_antraege', 'processes.group.'.$group['key']], $added);
        $permissions = collect($compiled['definition']['roles'])->firstWhere('name', 'Leitung')['permissions'];
        $sorted = $permissions;
        sort($sorted);
        $this->assertSame($sorted, $permissions, 'Sortiert, wie das Paket (B-294).');

        // Zeile: Ziel in Worten, Rolle ohne Mitglieder als Hinweis.
        $row = app(AutomationStep::class)->itemRow($items[3], $this->target);
        $this->assertSame(['Startrecht für Rolle „Leitung“', 'darf alle Läufe und Prozesse der Gruppe „Anträge“ starten', 'Hinweis: Die Rolle hat noch keine Mitglieder'], [$row['title'], $row['description'], $row['summary']]);
        $this->assertSame('1 Gruppe, 1 Prozess, 3 Startrechte', app(AutomationStep::class)->summary($items));

        $session = $this->designSession();
        AppPartProposal::store($session, $items);
        app(AppPartProposal::class)->propose(['items' => $items], AgentContext::of($session, $this->admin));
        $item = $this->drive(app(AppPartAssistant::class)->apply($this->admin, $session->refresh()));
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);

        $leitung = Role::query()->where('name', 'Leitung')->sole();
        $groupUuid = ProcessGroup::query()->where('app_id', $this->target->id)->sole()->uuid;
        foreach (['processes.run.antrag_pruefen', 'processes.run.follow_up_antraege', 'processes.group.'.$groupUuid] as $permission) {
            $this->assertTrue($leitung->refresh()->hasPermissionTo($permission), $permission);
        }
        $this->assertSame([false, null], [ProcessDefinition::query()->where('key', 'antrag_pruefen')->value('is_active'), ProcessDefinition::query()->where('key', 'antrag_pruefen')->value('current_version')], 'Ein Startrecht gibt nichts frei.');

        // Schon vorhanden: kein Planschritt, nur der Hinweis.
        $again = $this->compile([['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'follow_up_antraege']]);
        $this->assertSame([[], []], [$again['problems'], $again['plan']->steps]);
        $this->assertStringContainsString('hat dieses Recht schon', app(AutomationStep::class)->itemRow(['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'follow_up_antraege'], $this->target)['summary']);
    }

    public function test_start_rights_need_roles_edit_and_stay_narrow(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Shop'], 'prefix' => 'shop', 'sort_order' => 5]);
        ProcessDefinition::query()->create(['app_id' => $other->id, 'key' => 'fremd', 'kind' => ProcessFormat::RUN, 'name' => ['de' => 'Fremd'], 'is_active' => false]);
        $rule = ProcessDefinition::query()->create(['app_id' => $this->target->id, 'key' => 'regel_antraege', 'kind' => ProcessFormat::RULE, 'name' => ['de' => 'Regel'], 'is_active' => false]);
        $rule->revise(['format' => ProcessFormat::FORMAT, 'kind' => ProcessFormat::RULE, 'trigger' => ['on' => 'record', 'table' => 'antraege', 'events' => ['created']], 'effect' => [], 'steps' => [['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'x']]]], $this->admin->id);
        $problems = fn (array $item): string => implode(' ', $this->compile([['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', ...$item]])['problems']);

        $this->assertStringContainsString('„fremd“ gibt es in der App nicht', $problems(['automation' => 'fremd']));
        $this->assertStringContainsString('Regel ohne Knopf', $problems(['automation' => 'regel_antraege']));
        $this->assertStringContainsString('genau einen', $problems([]));

        // Ohne Rollen: bearbeiten: kein Werkzeug, Problem im Entwurf, Abbruch beim Anwenden.
        $designer = $this->designer();
        $this->assertTrue(app(AppPartAssistant::class)->availableFor($designer, $this->target->id, AutomationStep::KEY));
        $session = AssistantSession::query()->create([
            'user_id' => $designer->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => 'x', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => AutomationStep::KEY, 'subject' => (string) $this->target->id],
        ]);
        $context = AgentContext::of($session, $designer);
        $this->assertNotContains('start_right_set', array_keys(app(ToolRegistry::class)->for($context, $context->maxLevel)));
        $patterns = app(ProcessPatterns::class);
        $patterns->enable($this->admin, $patterns->get('follow_up'), new PatternSettings($this->requests), 'follow_up_antraege', ['de' => 'Wiedervorlage'], null, [], false);
        $this->assertStringContainsString('Rolle „Chef“ gibt es', $problems(['role' => 'Chef', 'automation' => 'follow_up_antraege']));
        $this->assertStringContainsString('Rollen: bearbeiten', implode(' ', app(AppPartProposal::class)->compile([['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'follow_up_antraege']], $context)['problems']));

        $plan = $this->compile([['type' => AutomationStep::START_RIGHT, 'role' => 'Leitung', 'automation' => 'follow_up_antraege']])['plan'];
        try {
            app(AutomationStep::class)->authorize($plan, $this->target, $designer);
            $this->fail('Ohne Rollen: bearbeiten kein Startrecht.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Rollen: bearbeiten', $e->getMessage());
        }

        // Ein manipulierter Plan mit dem Recht einer fremden Definition scheitert beim Anwenden.
        $role = collect($plan->steps)->firstWhere('kind', 'role');
        $forged = new ChangeStep($role->id, 'role', ChangeStep::UPDATE, $role->key, $role->label, [['attr' => 'permissions', 'from' => $role->changes[0]['from'], 'to' => [...(array) $role->changes[0]['to'], 'processes.run.fremd']]]);
        $this->assertTrue(app(AutomationStep::class)->allows($forged));
        $this->expectException(BusinessRuleException::class);
        app(AutomationStep::class)->authorize(new ChangePlan([$forged], [], [], []), $this->target, $this->admin);
    }

    public function test_allows_only_added_start_rights_on_roles(): void
    {
        $step = app(AutomationStep::class);
        $role = static fn (string $action, array $changes): ChangeStep => new ChangeStep('role:x', 'role', $action, 'x', 'x', $changes);
        $perm = static fn (array $from, array $to): array => [['attr' => 'permissions', 'from' => $from, 'to' => $to]];

        $this->assertTrue($step->allows($role(ChangeStep::UPDATE, $perm(['reports.view'], ['processes.group.g', 'processes.run.a', 'reports.view']))));
        $this->assertFalse($step->allows($role(ChangeStep::UPDATE, $perm(['processes.run.a'], []))), 'Nichts entfernen.');
        $this->assertFalse($step->allows($role(ChangeStep::UPDATE, $perm([], ['reports.view']))), 'Kein anderes Recht.');
        $this->assertFalse($step->allows($role(ChangeStep::UPDATE, [...$perm([], ['processes.run.a']), ['attr' => 'name', 'from' => 'a', 'to' => 'b']])));
        $this->assertFalse($step->allows($role(ChangeStep::CREATE, [])), 'Rollen legt der Schritt „Rollen“ an.');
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
        $this->assertFalse($step->allows($update('role', 'permissions')), 'Rechte nehmen oder andere geben: nein.');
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
