<?php

declare(strict_types=1);

namespace Tests\Feature\Plugins;

use App\Filament\Pages\PluginsPage;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Resources\ScheduledTasks\Pages\CreateScheduledTask;
use App\Models\Menu;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Navigation\MenuNavigationBuilder;
use App\Plugins\MenuSuggestion;
use App\Plugins\PluginCleanup;
use App\Plugins\PluginMenus;
use App\Plugins\PluginPermissions;
use App\Plugins\PluginRegistry;
use App\Plugins\SaftPlugin;
use App\Tasks\TaskRegistry;
use App\Tasks\Types\TaskRunsPruneTask;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Livewire\Livewire;
use Saft\LagerUmbuchung\LagerUmbuchungPlugin;
use Saft\LagerUmbuchung\Pages\Umbuchung;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Plugin-Rahmen: Anmeldung, Rechte, Menüvorschläge, Kompatibilität, Seite „Plugins“, Aufräumen. */
class PluginFrameworkTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string PERMISSION = 'lager-umbuchung.execute';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
    }

    private function plugin(): SaftPlugin
    {
        return app(PluginRegistry::class)->get(LagerUmbuchungPlugin::ID);
    }

    public function test_installed_plugin_is_registered_in_the_panel(): void
    {
        $this->assertTrue(app(PluginRegistry::class)->has('lager-umbuchung'));
        $this->assertArrayHasKey('lager-umbuchung', Filament::getPanel('admin')->getPlugins());
        $this->assertTrue(Route::has(Umbuchung::ROUTE), 'Seiten unter src/Pages werden gefunden.');

        $plugin = $this->plugin();
        $this->assertSame('saft/lager-umbuchung', $plugin->packageName());
        $this->assertSame('1.5.0', $plugin->version());
        $this->assertSame('^1.7', $plugin->requiresApi());
        $this->assertSame([self::PERMISSION], $plugin->permissionNames());
    }

    public function test_compatibility_follows_the_plugin_api_not_the_saft_version(): void
    {
        $this->assertTrue($this->plugin()->isCompatible());

        // Das Plugin gibt nur die API an (extra.saft.api): neue SAFT-Versionen ändern nichts.
        config(['saft.version' => '3.0.0']);
        $this->assertTrue($this->plugin()->isCompatible());

        config(['saft.api_versions' => ['2.0']]);
        $this->assertFalse($this->plugin()->isCompatible());
    }

    public function test_plugin_ids_are_checked(): void
    {
        $registry = new PluginRegistry;

        try {
            $registry->add(self::fake('Lager_Umbuchung'));
            $this->fail('Ungültige id angenommen.');
        } catch (InvalidArgumentException) {
        }

        $registry->add(self::fake('demo'));
        $this->expectException(InvalidArgumentException::class);
        $registry->add(new class extends SaftPlugin
        {
            public function id(): string
            {
                return 'demo';
            }

            public function label(): string
            {
                return 'Doppelt';
            }
        });
    }

    /** @param  list<class-string>  $taskTypes */
    private static function fake(string $id, array $permissions = [], array $taskTypes = []): SaftPlugin
    {
        return new class($id, $permissions, $taskTypes) extends SaftPlugin
        {
            /**
             * @param  array<string, string>  $rights
             * @param  list<class-string>  $tasks
             */
            public function __construct(private readonly string $key, private readonly array $rights, private readonly array $tasks) {}

            public function id(): string
            {
                return $this->key;
            }

            public function label(): string
            {
                return 'Test-Plugin';
            }

            public function permissions(): array
            {
                return $this->rights;
            }

            public function taskTypes(): array
            {
                return $this->tasks;
            }
        };
    }

    public function test_permissions_are_created_after_migrate_and_labelled(): void
    {
        $this->assertTrue(Permission::query()->where('name', self::PERMISSION)->exists(), 'Nach „migrate“ angelegt.');

        Permission::query()->where('name', self::PERMISSION)->delete();
        $this->assertSame([self::PERMISSION], app(PluginPermissions::class)->sync());
        $this->assertSame([], app(PluginPermissions::class)->sync(), 'Zweiter Lauf ändert nichts.');

        app()->setLocale('de');
        $this->assertSame('Lager-Umbuchung: Umbuchungen ausführen', RoleForm::label(self::PERMISSION));
        $this->assertSame('Plugins: verwalten', RoleForm::label('plugins.manage'));
        app()->setLocale('fr');
        $this->assertSame('Transfert de stock: Effectuer des transferts', RoleForm::label(self::PERMISSION));
    }

    public function test_task_types_of_plugins_are_offered(): void
    {
        app(PluginRegistry::class)->add(self::fake('aufgaben', taskTypes: [TaskRunsPruneTask::class]));
        $this->app->forgetScopedInstances();

        $this->assertArrayHasKey('task_runs_prune', app(TaskRegistry::class)->all());
    }

    public function test_task_type_of_a_plugin_is_created_with_its_parameter_defaults(): void
    {
        $this->actingAs($this->userWithPermissions(['tasks.view', 'tasks.create']));

        // Die Wahl der Art belegt die Parameter mit ihren Vorgaben (im Browser gingen Werte sonst verloren).
        Livewire::test(CreateScheduledTask::class)
            ->fillForm(['type' => 'lager_tafel_inventory_reminder'])
            ->assertFormSet(['parameters.days' => 90])
            ->fillForm(['parameters.days' => '30', 'frequency' => 'daily', 'at_time' => '06:00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['days' => 30], array_map('intval', ScheduledTask::query()->where('type', 'lager_tafel_inventory_reminder')->sole()->parameterValues()));
    }

    public function test_menu_suggestions_are_adopted_once(): void
    {
        $menus = app(PluginMenus::class);
        $this->assertCount(1, $menus->missing($this->plugin()));

        $this->assertSame(1, $menus->adopt($this->plugin()));
        $this->assertSame(0, $menus->adopt($this->plugin()), 'Idempotent.');

        $entry = Menu::query()->where('route', Umbuchung::ROUTE)->sole();
        $this->assertSame(self::PERMISSION, $entry->permission_name);
        $this->assertSame('Lager führen', $entry->parent?->getTranslation('label', 'de'), 'Untermenü neu angelegt (API 1.7).');
        $this->assertSame('Lager (Demo)', $entry->parent?->parent?->getTranslation('label', 'de'), 'Gruppe neu angelegt.');
        $this->assertNull($entry->parent?->route);
        $this->assertSame('Transfert', $entry->getTranslation('label', 'fr'));
    }

    public function test_menu_suggestion_finds_its_group_by_any_matching_language(): void
    {
        // Gruppe nur auf Englisch benannt (E2: Übereinstimmung in irgendeiner Sprache statt label->de).
        $group = Menu::create(['label' => ['en' => 'Warehouse (demo)'], 'sort_order' => 500, 'is_active' => true]);

        app(PluginMenus::class)->adopt($this->plugin());

        $entry = Menu::query()->where('route', Umbuchung::ROUTE)->sole();
        $this->assertSame($group->id, $entry->parent?->parent_id, 'Vorhandene Gruppe wiederverwendet.');
        $this->assertSame(1, Menu::query()->whereNull('parent_id')->whereNull('route')->whereNull('url')->where('app_id', $group->app_id)->count());
    }

    public function test_menu_suggestion_finds_a_system_group_by_its_key(): void
    {
        // API 1.14: Die Gruppe „Betrieb“ der Administration über ihre Kennung, unabhängig von Sprache und Umbenennung.
        $operations = Menu::query()->where('system_key', 'admin.operations')->sole();
        $operations->update(['label' => ['de' => 'Umbenannt']]);
        $plugin = new class extends SaftPlugin
        {
            public function id(): string
            {
                return 'kennung-test';
            }

            public function label(): string
            {
                return 'Kennung-Test';
            }

            public function menuSuggestions(): array
            {
                return [
                    new MenuSuggestion('test.mit-kennung', ['de' => 'Mit Kennung'], groupKey: 'admin', subgroupKey: 'admin.operations'),
                    new MenuSuggestion('test.unbekannt', ['de' => 'Unbekannte Kennung'], group: ['de' => 'Ersatzgruppe'], groupKey: 'gibt.es.nicht'),
                    new MenuSuggestion('test.ohne-gruppe', ['de' => 'Ohne Gruppe'], groupKey: 'gibt.es.nicht'),
                ];
            }
        };

        $this->assertSame(3, app(PluginMenus::class)->adopt($plugin));

        $this->assertSame($operations->id, Menu::query()->where('route', 'test.mit-kennung')->sole()->parent_id);
        $this->assertSame('Ersatzgruppe', Menu::query()->where('route', 'test.unbekannt')->sole()->parent?->getTranslation('label', 'de'), 'Ohne Treffer gilt $group.');
        $this->assertNull(Menu::query()->where('route', 'test.ohne-gruppe')->sole()->parent_id, 'Ohne $group auf der obersten Ebene.');
    }

    public function test_plugins_page_needs_view_and_adopting_needs_manage(): void
    {
        $this->actingAs($this->userWithPermissions([]));
        $this->get(PluginsPage::getUrl())->assertForbidden();

        $this->actingAs($this->userWithPermissions(['plugins.view']));
        Livewire::test(PluginsPage::class)
            ->assertSee('Lager-Umbuchung')
            ->assertSee('0 von 1 übernommen')
            ->assertTableActionHidden('adoptMenus', 'lager-umbuchung');

        $this->actingAs($this->userWithPermissions(['plugins.view', 'plugins.manage']));
        Livewire::test(PluginsPage::class)
            ->callTableAction('adoptMenus', 'lager-umbuchung')
            ->assertNotified();
        $this->assertTrue(Menu::query()->where('route', Umbuchung::ROUTE)->exists());
    }

    public function test_plugin_page_needs_the_plugin_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['plugins.view']));
        $this->get(Umbuchung::getUrl())->assertForbidden();

        $this->actingAs($this->userWithPermissions([self::PERMISSION]));
        $this->get(Umbuchung::getUrl())->assertOk();
    }

    public function test_leftovers_of_removed_plugins_are_found_and_removed_on_request(): void
    {
        $cleanup = app(PluginCleanup::class);
        $this->assertSame([], $cleanup->orphanedMenus(), 'SAFT selbst hinterlässt nichts.');
        $this->assertSame([], $cleanup->orphanedPermissions());

        $group = Menu::create(['label' => ['de' => 'Altes Plugin'], 'sort_order' => 500, 'is_active' => true]);
        $entry = Menu::create(['label' => ['de' => 'Weg'], 'parent_id' => $group->id, 'route' => 'filament.admin.pages.weg', 'sort_order' => 1, 'is_active' => true]);
        $permission = Permission::findOrCreate('altes-plugin.execute', 'web');
        Permission::findOrCreate('data.kunden.view', 'web');

        $this->assertSame([$entry->id], array_keys($cleanup->orphanedMenus()));
        $this->assertSame([$permission->id => 'altes-plugin.execute'], $cleanup->orphanedPermissions());
        $this->assertSame([], $cleanup->rolesOfOrphanedPermissions());
        Role::findOrCreate('lager', 'web')->givePermissionTo($permission);
        Role::findOrCreate('einkauf', 'web')->givePermissionTo($permission);
        $this->assertSame([$permission->id => ['einkauf', 'lager']], $cleanup->rolesOfOrphanedPermissions(), 'Sichtbar, welche Rollen das Recht verlieren.');
        $this->assertSame([$permission->id => 'In Rollen: einkauf, lager – wird es gelöscht, verlieren sie es'], PluginsPage::permissionRoles());

        $this->actingAs($this->userWithPermissions(['plugins.view']));
        Livewire::test(PluginsPage::class)->assertSee('Überbleibsel entfernter Plugins')->assertActionHidden('cleanup');

        $this->actingAs($this->userWithPermissions(['plugins.view', 'plugins.manage']));
        Livewire::test(PluginsPage::class)
            ->mountAction('cleanup')
            ->assertActionDataSet(['menus' => [$entry->id], 'permissions' => []])
            ->callMountedAction()
            ->assertNotified();

        $this->assertNull(Menu::query()->find($entry->id));
        $this->assertNull(Menu::query()->find($group->id), 'Leere Gruppe ebenfalls entfernt.');
        $this->assertTrue(Permission::query()->whereKey($permission->id)->exists(), 'Rechte nur, wenn ausgewählt.');

        $this->assertSame(['menus' => 0, 'permissions' => 1], $cleanup->remove([], [$permission->id]));
        $this->assertFalse(Permission::query()->whereKey($permission->id)->exists());
        $this->assertSame(['menus' => 0, 'permissions' => 0], $cleanup->remove([], [(int) Permission::findByName('users.view', 'web')->id]), 'Nur Verwaistes.');
    }

    public function test_hidden_menu_entry_is_logged_once_a_day(): void
    {
        Cache::flush();
        Menu::create(['label' => ['de' => 'Weg'], 'route' => 'filament.admin.pages.weg', 'sort_order' => 1, 'is_active' => true]);
        $user = User::query()->find($this->superAdmin()->id);

        Log::spy();
        app(MenuNavigationBuilder::class)->build(new NavigationBuilder, $user);
        app(MenuNavigationBuilder::class)->build(new NavigationBuilder, $user);

        Log::shouldHaveReceived('warning')->with('Menü-Eintrag verweist auf unbekannte Route und wird ausgeblendet.', \Mockery::any())->once();
    }

    public function test_console_lists_plugins(): void
    {
        $this->artisan('saft:plugins')
            ->expectsOutputToContain('lager-umbuchung')
            ->assertSuccessful();
    }
}
