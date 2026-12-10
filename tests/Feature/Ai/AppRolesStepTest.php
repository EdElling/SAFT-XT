<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\Design\RolesStep;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\DynamicData\DataMenu;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Rollen (B-051 P6b.1b, APPS.md §7.1.3, Nr. 71): nur neue Rollen, ohne Mitglieder, mit
 * Rechten je Tabelle, Fachrechten aus der Positivliste, ausgeblendeten Menüs und Zeilenrechten; vergebbar nach Nr. 60.
 */
class AppRolesStepTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    private User $admin;

    private App $target;

    private CustomTable $tasks;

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
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->target = App::query()->findOrFail($this->projects()->app_id);
        $this->tasks = $this->service()->createTable(['app_id' => $this->target->id, 'name' => 'aufgaben', 'label' => 'Aufgaben'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user'],
        ]);

        Menu::query()->where('app_id', $this->target->id)->delete();
        $root = Menu::query()->create(['app_id' => $this->target->id, 'is_active' => true, 'label' => ['de' => 'Projektarbeit'], 'sort_order' => 10]);
        Menu::query()->create(['app_id' => $this->target->id, 'is_active' => true, 'label' => ['de' => 'Projekte'], 'parent_id' => $root->id, 'sort_order' => 10, 'route' => DataMenu::ROUTE, 'route_parameters' => ['table' => 'projekte'], 'permission_name' => 'data.projekte.view']);
        Menu::query()->create(['app_id' => $this->target->id, 'is_active' => true, 'label' => ['de' => 'Aufgaben'], 'parent_id' => $root->id, 'sort_order' => 20, 'route' => DataMenu::ROUTE, 'route_parameters' => ['table' => 'aufgaben'], 'permission_name' => 'data.aufgaben.view']);
    }

    public function test_a_new_role_with_rights_hidden_menu_and_row_access_is_created_without_members(): void
    {
        $existing = Role::query()->create(['name' => 'Projektleitung', 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $existing->givePermissionTo('data.projekte.view');
        $baselines = AppBaseline::query()->where('app_id', $this->target->id)->count();
        $designer = $this->designer();

        $this->fake
            ->tool('role_set', [
                'name' => 'Mitarbeitende',
                'tables' => ['projekte' => ['view'], 'aufgaben' => ['view', 'update']],
                'permissions' => ['reports.view'],
                'hidden_menus' => ['Projektarbeit › Projekte'],
                'row_access' => [['table' => 'aufgaben', 'view' => 'verantwortlich = user()', 'change' => 'verantwortlich = user()']],
            ])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Mit **Rollen anlegen** entsteht die Rolle.');

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'roles', 'Eine Rolle für Mitarbeitende, nur eigene Aufgaben'), $designer);

        // Eigene Werkzeugliste; vorhandene Rollen, Fachrechte, Menüs und Knopf im Auftrag.
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'propose_design', 'role_remove', 'role_set'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('"name":"Projektleitung","members":0', $system);
        $this->assertStringContainsString('"reports.view":', $system);
        $this->assertStringNotContainsString('"roles.create":', $system);
        $this->assertStringContainsString('"Projektarbeit › Aufgaben"', $system);
        $this->assertStringContainsString('the button "Rollen anlegen"', $system);
        $this->assertTrue($this->toolResult(1)['valid'], implode(' ', $this->toolResult(1)['problems']));
        $this->assertTrue($this->toolResult(2)['proposed']);

        // Plan: genau eine neue Rolle, keine Änderung an der vorhandenen.
        $plan = app(AppPartProposal::class)->compile(AppPartProposal::items($session->refresh()), AgentContext::of($session, $designer))['plan'];
        $this->assertSame([['role', ChangeStep::CREATE, 'Mitarbeitende']], array_map(static fn (ChangeStep $s): array => [$s->kind, $s->action, $s->label], $plan->steps));

        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 1 Rolle.', $item->message);

        $role = Role::query()->where('name', 'Mitarbeitende')->sole();
        $this->assertSame($this->target->id, $role->app_id);
        $this->assertEqualsCanonicalizing(['data.projekte.view', 'data.aufgaben.view', 'data.aufgaben.update', 'reports.view'], $role->permissions()->pluck('name')->all());
        $this->assertSame(['Projekte'], $role->hiddenMenus()->get()->map(static fn (Menu $m): string => (string) $m->getTranslation('label', 'de'))->all());
        $this->assertSame(0, $role->users()->count(), 'Nie Mitglieder.');
        $restriction = RowRestriction::query()->where('role_id', $role->id)->sole();
        $this->assertSame($this->tasks->id, $restriction->custom_table_id);
        $this->assertIsArray($restriction->view_filter);
        $this->assertIsArray($restriction->change_filter);
        $this->assertSame(['data.projekte.view'], $existing->permissions()->pluck('name')->all());
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $this->target->id)->count(), 'Lokale Anpassung.');
        $this->assertFalse(AppPartProposal::pending($session->refresh()));
        $this->assertSame(['Mitarbeitende'], array_column(app(AppPartAssistant::class)->lastApplied($designer, $this->target->id, 'roles')['items'] ?? [], 'name'), 'Bleibt zur Ansicht.');
    }

    public function test_only_new_roles_with_business_rights_pass(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Shop'], 'prefix' => 'shop', 'sort_order' => 5]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'artikel', 'label' => 'Artikel'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']])->forceFill(['is_shared' => true])->save();
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'kassen', 'label' => 'Kassen'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        Role::query()->create(['name' => 'Leser', 'guard_name' => 'web']);
        $problems = fn (array $item): string => implode(' ', $this->compile([['name' => 'Neu', 'tables' => ['projekte' => ['view']], ...$item]])['problems']);

        $this->assertStringContainsString('gibt es schon', implode(' ', $this->compile([['name' => 'leser', 'tables' => ['projekte' => ['view']]]])['problems']), 'Name in der ganzen Installation, ohne Gross/klein.');
        $this->assertStringContainsString('vergibt dieser Schritt nicht', $problems(['permissions' => ['roles.create']]));
        $this->assertStringContainsString('vergibt dieser Schritt nicht', $problems(['permissions' => ['users.view']]));
        $this->assertStringContainsString('nur Anzeigen', $problems(['tables' => ['artikel' => ['update']]]));
        $this->assertStringContainsString('gibt es in der App nicht', $problems(['tables' => ['kassen' => ['view']]]));
        $this->assertStringContainsString('kein Eintrag der App', $problems(['hidden_menus' => ['Projektarbeit']]));
        $this->assertStringContainsString('braucht das Recht Anlegen', $problems(['tables' => ['aufgaben' => ['view']], 'row_access' => [['table' => 'aufgaben', 'change' => 'verantwortlich = user()']]]));
        $this->assertStringContainsString('Zeilenrecht auf „aufgaben“', $problems(['tables' => ['aufgaben' => ['view']], 'row_access' => [['table' => 'aufgaben', 'view' => 'gibtsnicht = 1']]]));
        $this->assertStringContainsString('auf der die Rolle ein Recht hat', $problems(['row_access' => [['table' => 'aufgaben', 'view' => 'verantwortlich = user()']]]));
        $this->assertStringContainsString('kein Recht', implode(' ', $this->compile([['name' => 'Leer']])['problems']));

        // Freigegebene Tabelle einer anderen App: Anzeigen geht.
        $this->assertSame([], $this->compile([['name' => 'Neu', 'tables' => ['artikel' => ['view']], 'permissions' => ['help.assistant']]])['problems']);

        // Was der Schritt im Plan nie zulässt: Rollen ändern oder löschen, andere Objekte.
        $step = app(RolesStep::class);
        $this->assertTrue($step->allows(new ChangeStep('role:x', 'role', ChangeStep::CREATE, 'x', 'x')));
        $this->assertFalse($step->allows(new ChangeStep('role:x', 'role', ChangeStep::UPDATE, 'x', 'x', [['attr' => 'permissions', 'from' => [], 'to' => ['users.view']]])));
        $this->assertFalse($step->allows(new ChangeStep('role:x:delete', 'role', ChangeStep::DELETE, 'x', 'x')));
        $this->assertFalse($step->allows(new ChangeStep('menu:x', 'menu', ChangeStep::CREATE, 'x', 'x')));
    }

    public function test_who_may_use_the_step_and_what_is_checked_again_on_apply(): void
    {
        $assistant = app(AppPartAssistant::class);
        $this->assertTrue($assistant->availableFor($this->designer(), $this->target->id, 'roles'));
        $this->assertFalse($assistant->availableFor($this->designer(['assistant.design', 'roles.view', 'roles.update'], 'ohne_anlegen'), $this->target->id, 'roles'), 'Braucht das Recht wie von Hand.');
        $this->assertFalse($assistant->availableFor($this->designer(['roles.view', 'roles.create'], 'ohne_gestalten'), $this->target->id, 'roles'));

        // Beim Anwenden: ein nicht vergebbares Recht (Systemrecht) in einer neuen Rolle hält auf (Nr. 60).
        $plan = new ChangePlan([new ChangeStep('role:x', 'role', ChangeStep::CREATE, 'x', 'Hintertür', target: ['name' => 'Hintertür', 'permissions' => ['users.update']])], [], [], []);
        $this->expectException(BusinessRuleException::class);
        app(RolesStep::class)->authorize($plan, $this->target, $this->designer(role: 'gestalten2'));
    }

    public function test_a_proposal_whose_name_was_taken_meanwhile_is_not_applied(): void
    {
        $session = $this->designSession($this->admin);
        AppPartProposal::store($session, [['name' => 'Mitarbeitende', 'tables' => ['projekte' => ['view']]]]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));
        Role::query()->create(['name' => 'Mitarbeitende', 'guard_name' => 'web']);

        $item = $this->drive(app(AppPartAssistant::class)->apply($this->admin, $session->refresh()));

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('gibt es schon', (string) $item->message);
        $this->assertSame(1, Role::query()->where('name', 'Mitarbeitende')->count());
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{definition: array<string, mixed>|null, problems: list<string>}
     */
    private function compile(array $items): array
    {
        return app(AppPartProposal::class)->compile($items, AgentContext::of($this->designSession($this->admin), $this->admin));
    }

    private function designSession(User $user): AssistantSession
    {
        return AssistantSession::query()->create([
            'user_id' => $user->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => 'Rollen', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'roles', 'subject' => (string) $this->target->id],
        ]);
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
    private function designer(array $permissions = ['assistant.design', 'roles.view', 'roles.create'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
