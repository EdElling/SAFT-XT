<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\Design\MenusStep;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Update\ChangeStep;
use App\DynamicData\DataMenu;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AssistantSession;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Navigation\SystemMenus;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Menüs (B-051 P6b.1b, APPS.md §7.1.3, Nr. 71): neue Gruppen, verschieben (heikel und
 * ausgeführt), umsortieren, umbenennen (übersetzt), Symbol; ausgeblendete Menüs der Rollen bleiben; nichts sonst.
 */
class AppMenusStepTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    /** Antworten der Übersetzung. */
    private FakeAssistantClient $translator;

    private User $admin;

    private App $target;

    /** @var array<string, Menu> */
    private array $menus = [];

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
        $this->translator = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->translator);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->target = App::query()->findOrFail($this->projects()->app_id);

        // Projektarbeit › Projekte (Daten), › Verwaltung › Archiv (Link), › Auswertungen (System)
        Menu::query()->where('app_id', $this->target->id)->delete();
        $menu = fn (string $name, array $data): Menu => $this->menus[$name] = Menu::query()->create(['app_id' => $this->target->id, 'is_active' => true, ...$data]);
        $root = $menu('root', ['label' => ['de' => 'Projektarbeit', 'en' => 'Project work'], 'sort_order' => 10]);
        $menu('projekte', ['label' => ['de' => 'Projekte', 'en' => 'Projects'], 'parent_id' => $root->id, 'sort_order' => 10, 'route' => DataMenu::ROUTE, 'route_parameters' => ['table' => 'projekte'], 'permission_name' => 'data.projekte.view']);
        $admin = $menu('verwaltung', ['label' => ['de' => 'Verwaltung', 'en' => 'Administration'], 'parent_id' => $root->id, 'sort_order' => 20, 'icon' => 'heroicon-o-folder']);
        $menu('archiv', ['label' => ['de' => 'Archiv', 'en' => 'Archive'], 'parent_id' => $admin->id, 'sort_order' => 10, 'url' => 'https://example.org/archiv']);
        $menu('auswertungen', ['system_key' => SystemMenus::REPORTS, 'label' => [], 'parent_id' => $root->id, 'sort_order' => 30]);
    }

    public function test_menus_are_grouped_moved_and_renamed_and_roles_hide_the_same_entries(): void
    {
        $role = Role::query()->create(['name' => 'leser', 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->hiddenMenus()->attach([$this->menus['archiv']->id, $this->menus['verwaltung']->id]);
        $baselines = AppBaseline::query()->where('app_id', $this->target->id)->count();
        $designer = $this->designer();

        $this->fake
            ->tool('menu_set', ['label' => 'Stammdaten', 'parent' => 'Projektarbeit', 'position' => 1])
            ->tool('menu_set', ['entry' => 'Projektarbeit › Projekte', 'parent' => 'Stammdaten'])
            ->tool('menu_set', ['entry' => 'Projektarbeit › Verwaltung', 'label' => 'Administration', 'icon' => 'cog-6-tooth'])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Mit **Menüs anwenden** wird es umgesetzt.');

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'menus', 'Projekte unter Stammdaten, Verwaltung umbenennen'), $designer);

        // Eigene Werkzeugliste; Menübaum und Knopf im Auftrag.
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'menu_remove', 'menu_set', 'propose_design'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('"path":"Projektarbeit › Verwaltung › Archiv"', $system);
        $this->assertStringContainsString('"kind":"system"', $system);
        $this->assertStringContainsString('the button "Menüs anwenden"', $system);
        $this->assertTrue($this->toolResult(3)['valid'], implode(' ', $this->toolResult(3)['problems']));
        $this->assertTrue($this->toolResult(4)['proposed']);

        // Plan: neue Gruppe, Verschieben heikel, kein Schritt an der Rolle.
        $plan = app(AppPartProposal::class)->compile(AppPartProposal::items($session->refresh()), AgentContext::of($session, $designer))['plan'];
        $steps = collect($plan->steps);
        $this->assertSame([], $steps->where('kind', '!=', 'menu')->pluck('label')->all(), 'Keine Rolle, nichts ausser Menüs.');
        $moved = $steps->first(fn (ChangeStep $s): bool => $s->key === $this->menus['projekte']->uuid);
        $this->assertSame([ChangeStep::RISKY, 'Projektarbeit › Stammdaten › Projekte'], [$moved->level, $moved->label]);
        $this->assertContains($moved->id, array_map(static fn (ChangeStep $s): string => $s->id, $plan->selectable()));

        $this->translator->push(fn (array $messages): array => $this->translated($messages));
        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 3 Menüänderungen.', $item->message);

        $group = Menu::query()->where('app_id', $this->target->id)->where('label->de', 'Stammdaten')->sole();
        $this->assertSame([$this->menus['root']->id, 'EN Stammdaten'], [$group->parent_id, $group->getTranslation('label', 'en')]);
        $this->assertLessThan(10, $group->sort_order, 'An erster Stelle.');
        $projects = $this->menus['projekte']->refresh();
        $this->assertSame([$group->id, DataMenu::ROUTE, 'data.projekte.view'], [$projects->parent_id, $projects->route, $projects->permission_name]);
        $admin = $this->menus['verwaltung']->refresh();
        $this->assertSame(['Administration', 'EN Administration', 'heroicon-o-cog-6-tooth'], [$admin->getTranslation('label', 'de'), $admin->getTranslation('label', 'en'), $admin->icon]);
        $this->assertEqualsCanonicalizing([$this->menus['archiv']->id, $this->menus['verwaltung']->id], $role->hiddenMenus()->pluck('menus.id')->map(static fn (mixed $id): int => (int) $id)->all());
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $this->target->id)->count(), 'Lokale Anpassung.');
        $this->assertFalse(AppPartProposal::pending($session->refresh()));
    }

    public function test_only_allowed_menu_changes_pass(): void
    {
        $problems = fn (array $items): string => implode(' ', $this->compile($items)['problems']);

        $this->assertStringContainsString('Systemmenü', $problems([['entry' => 'Projektarbeit › Auswertungen', 'label' => 'Berichte']]));
        $this->assertStringContainsString('gibt es in der App nicht', $problems([['entry' => 'Andere App › Kunden', 'label' => 'X']]));
        $this->assertStringContainsString('weder ein Eintrag', $problems([['entry' => 'Projektarbeit › Projekte', 'parent' => 'Irgendwo']]));
        $this->assertStringContainsString('oberste Menü', $problems([['entry' => 'Projektarbeit', 'parent' => 'Projektarbeit › Verwaltung']]));
        $this->assertStringContainsString('eigenen Untereintrag', $problems([['entry' => 'Projektarbeit › Verwaltung', 'parent' => 'Projektarbeit › Verwaltung › Archiv']]));
        $this->assertStringContainsString('höchstens 3 Ebenen', $problems([['entry' => 'Projektarbeit › Verwaltung', 'parent' => 'Projektarbeit › Projekte']]));
        $this->assertStringContainsString('bleibt leer', $problems([['label' => 'Leer', 'parent' => 'Projektarbeit']]));
        $this->assertStringContainsString('schon „Projekte“', $problems([['entry' => 'Projektarbeit › Verwaltung', 'label' => 'Projekte']]));
        $this->assertStringContainsString('unbekanntes Symbol', $problems([['entry' => 'Projektarbeit › Verwaltung', 'icon' => 'gibtsnicht']]));

        // Systemmenü verschieben und umsortieren geht; ohne Lücke werden die Geschwister neu nummeriert.
        $this->menus['verwaltung']->update(['sort_order' => 11]);
        $compiled = $this->compile([['entry' => 'Projektarbeit › Auswertungen', 'position' => 2]]);
        $this->assertSame([], $compiled['problems']);
        $sorts = collect($compiled['definition']['menus'])->where('parent', 'Projektarbeit')->pluck('sort_order', 'path')->all();
        $this->assertEquals(['Projektarbeit › Projekte' => 10, 'Projektarbeit › Auswertungen' => 20, 'Projektarbeit › Verwaltung' => 30], $sorts);
        $moved = $this->compile([['entry' => 'Projektarbeit › Auswertungen', 'parent' => 'Projektarbeit › Verwaltung', 'position' => 1]]);
        $this->assertSame([], $moved['problems']);
        $reports = collect($moved['definition']['menus'])->firstWhere('system_key', SystemMenus::REPORTS);
        $this->assertSame(['Projektarbeit › Verwaltung › Auswertungen', 'Projektarbeit › Verwaltung', 0], [$reports['path'], $reports['parent'], $reports['sort_order']]);

        // Was der Schritt im Plan nie zulässt: Ziel, Recht, deaktivieren, löschen, andere Objekte.
        $step = new MenusStep;
        $update = static fn (string $attr): ChangeStep => new ChangeStep('menu:x', 'menu', ChangeStep::UPDATE, 'x', 'x', [['attr' => $attr, 'from' => 1, 'to' => 2]]);
        $this->assertTrue($step->allows($update('parent')));
        $this->assertFalse($step->allows($update('target')));
        $this->assertFalse($step->allows($update('permission_name')));
        $this->assertFalse($step->allows($update('is_active')));
        $this->assertFalse($step->allows(new ChangeStep('menu:x:delete', 'menu', ChangeStep::DELETE, 'x', 'x')));
        $this->assertFalse($step->allows(new ChangeStep('menu:x', 'menu', ChangeStep::CREATE, 'x', 'x', target: ['target' => ['type' => 'data', 'table' => 'projekte']])));
        $this->assertFalse($step->allows(new ChangeStep('role:x', 'role', ChangeStep::UPDATE, 'x', 'x', [['attr' => 'hidden_menus', 'from' => [], 'to' => []]])));
    }

    public function test_who_may_use_the_step_and_create_groups(): void
    {
        $assistant = app(AppPartAssistant::class);

        $this->assertTrue($assistant->availableFor($this->designer(), $this->target->id, 'menus'));
        $this->assertFalse($assistant->availableFor($this->designer(['assistant.design', 'menus.view'], 'nur_sehen'), $this->target->id, 'menus'), 'Braucht das Recht wie von Hand.');
        $this->assertFalse($assistant->availableFor($this->designer(['menus.view', 'menus.update'], 'ohne_gestalten'), $this->target->id, 'menus'));

        $editor = $this->designer(['assistant.design', 'menus.view', 'menus.update'], 'ohne_anlegen');
        $session = $this->designSession($editor);
        $problems = app(AppPartProposal::class)->compile([['label' => 'Stammdaten', 'parent' => 'Projektarbeit'], ['entry' => 'Projektarbeit › Projekte', 'parent' => 'Stammdaten']], AgentContext::of($session, $editor))['problems'];
        $this->assertContains('Neue Gruppe „Stammdaten“: Dafür fehlt das Recht, Menüeinträge anzulegen.', $problems);
    }

    public function test_a_proposal_that_no_longer_fits_is_not_applied(): void
    {
        $session = $this->designSession($this->admin);
        AppPartProposal::store($session, [['entry' => 'Projektarbeit › Verwaltung', 'label' => 'Administration']]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));
        $this->menus['verwaltung']->update(['label' => ['de' => 'Büro']]);

        $item = $this->drive(app(AppPartAssistant::class)->apply($this->admin, $session->refresh()));

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('Projektarbeit › Verwaltung', (string) $item->message);
        $this->assertSame('Büro', $this->menus['verwaltung']->refresh()->getTranslation('label', 'de'));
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
            'user_id' => $user->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => 'Menüs', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'menus', 'subject' => (string) $this->target->id],
        ]);
    }

    /**
     * Übersetzung durch die Attrappe: „EN …“, „FR …“, „IT …“.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    private function translated(array $messages): array
    {
        $content = (string) end($messages)['content'];
        $texts = json_decode(substr($content, strpos($content, 'Texts: ') + 7), true);

        return ['translations' => array_map(static fn (string $id, array $entry): array => ['id' => $id, 'de' => $entry['text'], 'en' => 'EN '.$entry['text'], 'fr' => 'FR '.$entry['text'], 'it' => 'IT '.$entry['text']], array_keys($texts), $texts)];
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
    private function designer(array $permissions = ['assistant.design', 'menus.view', 'menus.create', 'menus.update'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
