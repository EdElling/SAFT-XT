<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Services\DynamicSchemaService;
use Facebook\WebDriver\WebDriverBy;
use Laravel\Dusk\Browser;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/** Rollen und Rechte (Bereich ROL). */
class RolesTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string USER = 'vertrieb@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin();
        $schema = app(DynamicSchemaService::class);

        foreach (['kunden' => 'Kunden', 'bestellungen' => 'Bestellungen', 'artikel' => 'Artikel'] as $name => $label) {
            $table = $schema->createTable(['name' => $name, 'label' => $label], [
                ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ]);
            DynamicRecord::forTable($table)->create(['titel' => $label.' Eins']);
            app(DataMenu::class)->ensure($table);
        }
    }

    /** @param  array<string, list<string>>  $rights Tabelle => Aktionen */
    private function role(string $name, array $rights): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);

        foreach ($rights as $table => $actions) {
            $role->givePermissionTo(array_map(static fn (string $action): string => DataPermissions::name($table, $action), $actions));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    private function userWith(Role ...$roles): User
    {
        return $this->activeUser(self::USER)->assignRole($roles);
    }

    private function dataRight(string $table, string $action): string
    {
        return "input[data-matrix-cell=\"{$table}.{$action}\"]";
    }

    /** @return list<string> */
    private function rights(Role $role, string $table): array
    {
        return $role->fresh()->permissions()->where('name', 'like', "data.{$table}.%")->orderBy('name')->pluck('name')->all();
    }

    /** ROL-01 */
    public function test_new_role_keeps_data_rights_from_the_matrix(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/roles/create')->waitFor('input[id="form.name"]', 15)
                ->type('input[id="form.name"]', 'vertrieb');
            $this->openTab($browser, 'Tabellenrechte')
                ->click($this->dataRight('kunden', 'view'))
                ->click($this->dataRight('kunden', 'create'));
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitUsing(15, 100, static fn (): bool => Role::query()->where('name', 'vertrieb')->exists())
                ->pause(600);

            $role = Role::query()->where('name', 'vertrieb')->firstOrFail();
            $this->assertSame(['data.kunden.create', 'data.kunden.view'], $this->rights($role, 'kunden'));

            $browser->visit("/admin/roles/{$role->id}/edit?tab=data-rights")->waitFor($this->dataRight('kunden', 'view'), 15);
            $this->assertTrue($browser->element($this->dataRight('kunden', 'view'))->isSelected());
            $this->assertTrue($browser->element($this->dataRight('kunden', 'create'))->isSelected());
            $this->assertFalse($browser->element($this->dataRight('kunden', 'delete'))->isSelected());
            $this->assertFalse($browser->element($this->dataRight('artikel', 'view'))->isSelected());
        });
    }

    /** ROL-02 */
    public function test_matrix_select_all_and_single_boxes_save_exactly_the_choice(): void
    {
        $role = $this->role('vertrieb', []);

        $this->browse(function (Browser $browser) use ($role): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$role->id}/edit?tab=data-rights")->waitFor($this->dataRight('kunden', 'view'), 15);

            // Matrix: „Alle“ in der Zeile der Tabelle, Spaltenköpfe mit den Rechten.
            $this->assertStringContainsString('Anzeigen', $browser->text('[data-permission-matrix] thead'));

            $browser->click('input[data-matrix-all="kunden"]')
                ->waitUsing(15, 100, fn (): bool => $browser->element($this->dataRight('kunden', 'delete'))->isSelected())
                ->click($this->dataRight('kunden', 'delete'))
                ->press('Speichern')
                ->waitForText('Gespeichert', 15);

            $this->assertSame(['data.kunden.create', 'data.kunden.export', 'data.kunden.import', 'data.kunden.update', 'data.kunden.view'], $this->rights($role, 'kunden'));
            $this->assertSame([], $this->rights($role, 'artikel'));
        });
    }

    /** ROL-03 */
    public function test_sales_role_sees_only_its_tables_and_actions(): void
    {
        $all = ['view', 'create', 'update', 'delete'];
        $this->userWith($this->role('vertrieb', ['kunden' => $all, 'bestellungen' => $all, 'artikel' => ['view']]));

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::USER)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Kunden')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Bestellungen')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Artikel')
                ->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Benutzer')
                ->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Table-Designer');

            $browser->visit('/admin/data/kunden')->waitForText('Kunden Eins', 15)->assertSee('Neuer Datensatz');
            $this->openDetails($browser, 'Kunden Eins')->assertSee('Bearbeiten')->assertSee('Löschen');

            $browser->visit('/admin/data/artikel')->waitForText('Artikel Eins', 15)->assertDontSee('Neuer Datensatz');
            $this->openDetails($browser, 'Artikel Eins')->assertDontSee('Bearbeiten')->assertDontSee('Löschen')->assertSee('Verlauf');

            $browser->visit('/admin/users')->waitForText('Keine Berechtigung', 15);
        });
    }

    /** ROL-04 */
    public function test_changed_rights_take_effect_without_new_login(): void
    {
        $role = $this->role('vertrieb', ['kunden' => ['view']]);
        $this->userWith($role);

        $this->browse(function (Browser $admin, Browser $user) use ($role): void {
            $this->login($user, self::USER)->visit('/admin/data/kunden')->waitForText('Kunden Eins', 15);

            $this->login($admin, self::ADMIN)->visit("/admin/roles/{$role->id}/edit?tab=data-rights")
                ->waitFor($this->dataRight('kunden', 'view'), 15)
                ->click($this->dataRight('kunden', 'view'))
                // Die Matrix meldet den Haken live (Reiter Zeilenrechte): kurz warten, bis die Seite neu gezeichnet ist.
                ->pause(700)
                ->press('Speichern')
                ->waitForText('Gespeichert', 15);

            $this->clickRow($user, 'Kunden Eins')->waitForText('Keine Berechtigung', 15);

            $user->visit('/admin/data/kunden')->waitForText('Keine Berechtigung', 15);
            $user->visit('/admin')->waitFor(self::SELECTOR_SIDEBAR, 15)->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Kunden');
        });
    }

    /** ROL-05 */
    public function test_two_roles_grant_the_sum_of_their_rights(): void
    {
        $this->userWith($this->role('lesen_kunden', ['kunden' => ['view']]), $this->role('anlegen_artikel', ['artikel' => ['view', 'create']]));

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::USER)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Kunden')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Artikel')
                ->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Bestellungen');

            $browser->visit('/admin/data/kunden')->waitForText('Kunden Eins', 15)->assertDontSee('Neuer Datensatz');
            $browser->visit('/admin/data/artikel')->waitForText('Artikel Eins', 15)->assertSee('Neuer Datensatz');
            $browser->visit('/admin/data/bestellungen')->waitForText('Keine Berechtigung', 15);
        });
    }

    /** ROL-06 */
    public function test_deleting_a_role_removes_exactly_its_rights_from_users(): void
    {
        $role = $this->role('vertrieb', ['kunden' => ['view']]);
        $user = $this->userWith($role, $this->role('bleibt', ['artikel' => ['view']]));

        $this->browse(function (Browser $admin, Browser $affected) use ($role): void {
            $this->login($affected, self::USER)->assertSeeIn(self::SELECTOR_SIDEBAR, 'Kunden');

            $this->login($admin, self::ADMIN)->visit('/admin/roles')->waitForText('vertrieb', 15);
            $this->rowAction($admin, 'vertrieb', 'Löschen')->waitForText('Abbrechen', 15)->pause(300);
            $this->clickVisibleButton($admin, 'Löschen')->waitUntilMissingText('vertrieb', 15);

            $this->assertNull(Role::query()->find($role->id));

            $affected->visit('/admin')->waitFor(self::SELECTOR_SIDEBAR, 15)
                ->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Kunden')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Artikel');
        });

        $this->assertNotNull(User::query()->find($user->id));
    }

    /** ROL-07 */
    public function test_super_admin_role_cannot_be_edited_or_deleted(): void
    {
        $role = Role::findByName(User::ROLE_SUPER_ADMIN, 'web');

        $this->browse(function (Browser $browser) use ($role): void {
            // Profile stehen seit B-220 in der eigenen Liste „Profile“.
            $this->login($browser, self::ADMIN)->visit('/admin/profiles')->waitForText('super-admin', 15);

            $actions = $browser->driver->findElements(WebDriverBy::xpath(
                "//tr[contains(@class, 'fi-ta-row')][contains(., 'super-admin')]//*[self::button or self::a][contains(., 'Bearbeiten') or contains(., 'Löschen') or @aria-label='Bearbeiten' or @aria-label='Löschen']",
            ));
            $this->assertSame([], $actions);

            $browser->visit("/admin/profiles/{$role->id}/edit")->waitForText('Keine Berechtigung', 15);
        });
    }

    /** ROL-08 */
    public function test_default_role_cannot_be_deleted(): void
    {
        $this->browse(function (Browser $browser): void {
            // Seit B-187 A2 bietet die Liste „Löschen“ für die Standardrolle gar nicht erst an.
            $this->login($browser, self::ADMIN)->visit('/admin/profiles')->waitForText(User::ROLE_DEFAULT, 15)->pause(300);
            $this->assertSame([], $browser->driver->findElements(WebDriverBy::xpath(
                "//tr[contains(@class, 'fi-ta-row')][contains(., '".User::ROLE_DEFAULT."')]//*[self::button or self::a][contains(., 'Löschen') or @aria-label='Löschen']",
            )));

            $this->assertNotNull(Role::query()->where('name', User::ROLE_DEFAULT)->first());
        });
    }

    /** ROL-09 */
    public function test_permissions_have_readable_german_names(): void
    {
        $this->browse(function (Browser $browser): void {
            // Kurz warten: Livewire rendert die Liste nach, sonst werden Elemente beim Lesen ersetzt.
            // Im Profil (eigene Seite seit B-220): Systemrechte stehen nur dort zur Wahl (B-187 A2).
            $this->login($browser, self::ADMIN)->visit('/admin/profiles/create')->waitFor('input[id="form.name"]', 15)
                ->waitForText('Benutzer: anzeigen', 15)->pause(500);

            $labels = array_map(
                static fn ($label): string => trim($label->getText()),
                $browser->elements('.fi-fo-checkbox-list-option-label'),
            );

            $this->assertGreaterThan(20, count($labels));

            foreach ($labels as $label) {
                $this->assertDoesNotMatchRegularExpression('/[._]|\b(view|create|update|delete)\b/', $label);
            }

            $browser->assertSee('Benutzer: anzeigen')->assertSee('Dashboard-Widget: Benutzerübersicht');
        });

        $this->assertSame(3, CustomTable::query()->count());
    }

    /** Reiter der Seite „Rolle bearbeiten“ öffnen (B-175). */
    private function openTab(Browser $browser, string $label): Browser
    {
        $browser->driver->findElement(WebDriverBy::xpath("//*[@role='tab'][normalize-space(.)='{$label}']"))->click();

        return $browser->pause(300);
    }

    /** ROL-16 */
    public function test_role_tabs_keep_the_active_tab_and_show_errors_above(): void
    {
        $role = $this->role('vertrieb', []);

        $this->browse(function (Browser $browser) use ($role): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$role->id}/edit")->waitForText('Menüs: anzeigen', 15)
                ->assertMissing($this->dataRight('kunden', 'view'));

            // Reiter wechseln: Inhalt sichtbar, Reiter in der Adresse.
            $this->openTab($browser, 'Tabellenrechte')->waitFor($this->dataRight('kunden', 'view'), 15)
                ->assertDontSee('Menüs: anzeigen')
                ->assertQueryStringHas('tab', 'data-rights');

            // Speichern lässt den Reiter stehen.
            $browser->click($this->dataRight('kunden', 'view'))
                ->press('Speichern')
                ->waitForText('Gespeichert', 15)
                ->assertVisible($this->dataRight('kunden', 'view'));
            $this->assertSame(['data.kunden.view'], $this->rights($role, 'kunden'));

            // Neu laden: derselbe Reiter.
            $browser->refresh()->waitFor($this->dataRight('kunden', 'view'), 15)->assertDontSee('Menüs: anzeigen');

            // Prüffehler beim Namen (nur Buchstaben, Ziffern, - und _) steht über den Reitern und ist sichtbar.
            $browser->type('input[id="form.name"]', 'mit leerzeichen')
                ->press('Speichern')
                ->waitFor('[data-validation-error]', 15)
                ->assertVisible('[data-validation-error]');
            $this->assertSame('vertrieb', $role->fresh()->name);
        });
    }

    /** ROL-46: Funktionsrechte in zwei Gruppen, allgemeine und die der App, je mit eigenem Suchfeld (P4.1). */
    public function test_permissions_are_split_into_general_and_app_rights(): void
    {
        $appId = (int) CustomTable::query()->where('name', 'kunden')->value('app_id');
        $definition = ProcessDefinition::query()->create(['app_id' => $appId, 'key' => 'mahnlauf', 'kind' => 'run', 'name' => ['de' => 'Mahnlauf']]);
        Permission::findOrCreate($definition->runPermission(), 'web');
        $role = Role::create(['name' => 'buchhaltung', 'guard_name' => 'web', 'app_id' => $appId]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->browse(function (Browser $browser) use ($role): void {
            $general = '[data-role-permissions="general"]';
            $app = '[data-role-permissions="app"]';
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$role->id}/edit")
                ->waitFor($app, 15)
                ->assertSeeIn($general, 'Allgemeine Rechte')
                ->assertSeeIn($general, 'E-Mails: versenden')
                ->assertDontSeeIn($general, 'Lauf starten: Mahnlauf')
                ->assertSeeIn($app, 'Rechte dieser App')
                ->assertSeeIn($app, 'Lauf starten: Mahnlauf')
                ->assertDontSeeIn($app, 'E-Mails: versenden');

            // Das Suchfeld einer Gruppe filtert nur diese Gruppe.
            $browser->type($general.' .fi-fo-checkbox-list-search-input-wrp input', 'E-Mails')->pause(800)
                ->assertSeeIn($general, 'E-Mails: versenden')
                ->assertDontSeeIn($general, 'Menüs: anzeigen')
                ->assertSeeIn($app, 'Lauf starten: Mahnlauf');

            $browser->script("[...document.querySelectorAll('{$app} label')].find(l => l.textContent.includes('Lauf starten: Mahnlauf'))?.querySelector('input')?.click()");
            $browser->script("[...document.querySelectorAll('{$general} label')].find(l => l.textContent.includes('E-Mails: versenden'))?.querySelector('input')?.click()");
            $browser->pause(400)->press('Speichern')->waitForText('Gespeichert', 15);
        });

        $this->assertSame(['mail.send', 'processes.run.mahnlauf'], $role->fresh()->permissions()->orderBy('name')->pluck('name')->all());
    }

    private function menuEntry(string $table): string
    {
        $id = (int) Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', $table)->value('id');

        return "input[wire\\:model=\"data.visible_menus\"][value=\"{$id}\"]";
    }

    /** ROL-10 */
    public function test_menu_entry_can_be_hidden_for_a_role_without_removing_access(): void
    {
        $role = $this->role('vertrieb', ['kunden' => ['view'], 'artikel' => ['view']]);
        $this->userWith($role);

        $this->browse(function (Browser $admin, Browser $user) use ($role): void {
            $this->login($admin, self::ADMIN)->visit("/admin/roles/{$role->id}/edit")->waitForText('Menüeinträge', 15);
            $this->openTab($admin, 'Menüeinträge')->waitFor($this->menuEntry('artikel'), 15);
            // Vorgabe: alle Einträge sichtbar.
            $this->assertTrue($admin->element($this->menuEntry('artikel'))->isSelected());
            $this->assertTrue($admin->element($this->menuEntry('kunden'))->isSelected());

            $admin->click($this->menuEntry('artikel'))->press('Speichern')->waitForText('Gespeichert', 15);

            $this->login($user, self::USER)->assertSeeIn(self::SELECTOR_SIDEBAR, 'Kunden')->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Artikel');
            // Nur ausgeblendet: Die Tabelle bleibt erreichbar.
            $user->visit('/admin/data/artikel')->waitForText('Artikel Eins', 15)->assertDontSee('Keine Berechtigung');

            // Der Reiter steht in der Adresse und bleibt nach dem Neuladen.
            $admin->refresh()->waitFor($this->menuEntry('artikel'), 15);
            $this->assertFalse($admin->element($this->menuEntry('artikel'))->isSelected());
        });
    }

    /** ROL-11 */
    public function test_one_role_showing_the_menu_entry_is_enough(): void
    {
        $hiding = $this->role('vertrieb', ['artikel' => ['view']]);
        $hiding->hiddenMenus()->sync([(int) Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'artikel')->value('id')]);
        $this->userWith($hiding, $this->role('lager', ['artikel' => ['view']]));

        $this->browse(function (Browser $user): void {
            $this->login($user, self::USER)->assertSeeIn(self::SELECTOR_SIDEBAR, 'Artikel');
        });
    }

    /** ROL-13 */
    public function test_matrix_search_and_whole_column(): void
    {
        $role = $this->role('vertrieb', []);

        $this->browse(function (Browser $browser) use ($role): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$role->id}/edit?tab=data-rights")->waitFor($this->dataRight('kunden', 'view'), 15);

            // Suche blendet Zeilen aus; „ganze Spalte“ wirkt nur auf die sichtbaren.
            $browser->type('[data-permission-matrix] input[type="search"]', 'kund')->pause(300)
                ->assertVisible('tr[data-matrix-row="kunden"]')
                ->assertMissing('tr[data-matrix-row="artikel"]')
                ->click('input[data-matrix-column="view"]')
                ->waitUsing(15, 100, fn (): bool => $browser->element($this->dataRight('kunden', 'view'))->isSelected())
                ->press('Speichern')
                ->waitForText('Gespeichert', 15);

            $this->assertSame(['data.kunden.view'], $this->rights($role, 'kunden'));
            $this->assertSame([], $this->rights($role, 'artikel'));
        });
    }

    /** ROL-14 */
    public function test_super_admin_views_saft_as_a_role(): void
    {
        $this->role('vertrieb', ['kunden' => ['view']]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin')->waitFor('.fi-user-menu-trigger', 15)
                ->click('.fi-user-menu-trigger')->waitForText('Ansicht als Rolle …', 15)
                ->clickLink('Ansicht als Rolle …')
                ->waitForText('Rollen', 15)
                // Zwei Blöcke (B-220): „Profile“ und „Rollen“, diese mit der App in Klammern.
                ->assertSee('Profile')
                ->assertSee('vertrieb ('.Role::findByName('vertrieb')->app?->displayName().')')
                ->check('input[type="checkbox"][value="'.Role::findByName('vertrieb')->id.'"]')
                ->press('Ansicht starten')
                ->waitFor('[data-role-simulation-banner]', 15)
                // „benutzer“ ist vorausgewählt (wie bei fast jeder Person), dazu „vertrieb“.
                ->assertSeeIn('[data-role-simulation-banner]', 'Ansicht als Rollen „benutzer“, „vertrieb“.')
                ->assertSeeIn('.fi-sidebar', 'Kunden')
                ->assertDontSeeIn('.fi-sidebar', 'Benutzer');

            // Erst klicken, wenn die Seite ruhig ist; gezielt den Button im Hinweisband.
            $browser->pause(500)
                ->click('[data-role-simulation-banner] button[type="submit"]')
                ->waitUntilMissing('[data-role-simulation-banner]', 15)
                ->waitForText('Benutzer', 15)
                ->assertSeeIn('.fi-sidebar', 'Benutzer');
        });
    }

    /** ROL-35 */
    public function test_profiles_have_their_own_page_and_copy_as_profile_drops_app_rights(): void
    {
        $role = $this->role('vertrieb', ['kunden' => ['view']]);
        $role->givePermissionTo('widgets.my_changes');

        $this->browse(function (Browser $browser) use ($role): void {
            // Neues Profil (B-220): eigene Seite ohne App-Auswahl, Erklärtext statt Tabellenrechten.
            $this->login($browser, self::ADMIN)->visit('/admin/profiles/create')->waitFor('input[id="form.name"]', 15)
                ->type('input[id="form.name"]', 'leitung')
                ->waitForText('Ein Profil gilt in allen Apps', 15)
                ->assertMissing('select[id="form.app_id"]')
                ->pause(300);
            $this->assertSame([], $browser->driver->findElements(WebDriverBy::xpath("//*[@role='tab'][normalize-space(.)='Tabellenrechte']")));
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitUsing(15, 100, static fn (): bool => Role::query()->where('name', 'leitung')->exists());
            $this->assertNull(Role::findByName('leitung', 'web')->app_id);

            // Rolle als Profil kopieren: Datenrechte bleiben weg, allgemeine Rechte kommen mit, die Rolle bleibt.
            $browser->visit("/admin/roles/{$role->id}/edit")->waitFor('select[id="form.app_id"]', 15)
                ->assertSelectMissingOption('select[id="form.app_id"]', '');
            $this->clickVisibleButton($browser, 'Als Profil kopieren')->waitFor('input[id="mountedActionSchema0.name"]', 15)
                ->waitForText('Tabellenrechte, Zeilenrechte und ausgeblendete Menüeinträge werden nicht übernommen', 15)
                ->clear('input[id="mountedActionSchema0.name"]')
                ->type('input[id="mountedActionSchema0.name"]', 'vertrieb-profil');
            $this->clickVisibleButton($browser, 'Absenden')
                ->waitUsing(15, 100, static fn (): bool => Role::query()->where('name', 'vertrieb-profil')->exists())
                ->waitForLocation('/admin/profiles/'.Role::findByName('vertrieb-profil', 'web')->id.'/edit', 15);

            $copy = Role::findByName('vertrieb-profil', 'web');
            $this->assertNull($copy->app_id);
            $this->assertSame([], $this->rights($copy, 'kunden'));
            $this->assertTrue($copy->hasPermissionTo('widgets.my_changes'));
            $this->assertSame(['data.kunden.view'], $this->rights($role, 'kunden'));
        });
    }

    /** ROL-43 */
    public function test_roles_and_profiles_are_separate_lists_and_profiles_only_central(): void
    {
        $this->role('vertrieb', ['kunden' => ['view']]);
        $this->warehouseAssigner();

        $this->browse(function (Browser $admin, Browser $assigner): void {
            // Zentral: „Profile“ im Menü nach „Rollen“; Rollenliste ohne „System“ und ohne Profile.
            $this->login($admin, self::ADMIN)->visit('/admin/roles?tab=all')->waitForText('vertrieb', 15)
                ->assertSeeIn('.fi-sidebar', 'Profile')
                ->assertSourceMissing('value="system"')
                ->assertDontSeeIn('.fi-ta-table', User::ROLE_DEFAULT);
            $admin->visit('/admin/profiles')->waitForText(User::ROLE_DEFAULT, 15)
                ->assertDontSeeIn('.fi-ta-table', 'vertrieb');
            // Alter Link auf den Reiter „System“ führt zu den Profilen.
            $admin->visit('/admin/roles?tab=system')->waitForLocation('/admin/profiles', 15);

            // App-Administrator: kein Eintrag „Profile“, die Seite ist gesperrt.
            $this->login($assigner, self::USER)->visit('/admin/roles')->waitForText('lag-personal', 15)
                ->assertDontSeeIn('.fi-sidebar', 'Profile');
            $assigner->visit('/admin/profiles')->waitForText('Keine Berechtigung', 15);
        });
    }

    /** ROL-44 */
    public function test_profile_converts_into_a_role_of_an_app_without_system_rights(): void
    {
        $profile = Role::create(['name' => 'leitung', 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo(['users.view', 'widgets.my_changes']);
        $person = $this->userWith($profile);
        $app = App::query()->firstOrFail();

        $this->browse(function (Browser $browser) use ($profile, $app): void {
            $this->login($browser, self::ADMIN)->visit("/admin/profiles/{$profile->id}/edit")->waitFor('input[id="form.name"]', 15);
            $this->clickVisibleButton($browser, 'In Rolle einer App umwandeln')->waitFor('select[id="mountedActionSchema0.app_id"]', 15)
                ->waitForText('Benutzer: anzeigen', 15)
                ->assertSee('nur noch in dieser App')
                ->select('select[id="mountedActionSchema0.app_id"]', (string) $app->id);
            $this->clickVisibleButton($browser, 'Umwandeln')
                ->waitUsing(15, 100, static fn (): bool => $profile->fresh()->app_id === $app->id)
                ->waitForLocation("/admin/roles/{$profile->id}/edit", 15);
        });

        $this->assertFalse($profile->fresh()->hasPermissionTo('users.view'));
        $this->assertTrue($profile->fresh()->hasPermissionTo('widgets.my_changes'));
        $this->assertTrue($person->fresh()->hasRole('leitung'));
    }

    /** Person mit einer Rolle der App „Lager“, die nur Rollen anzeigen und zuweisen darf (B-187 A3). */
    private function warehouseAssigner(): array
    {
        $app = App::query()->create(['name' => ['de' => 'Lager'], 'prefix' => 'lag', 'sort_order' => 50, 'is_active' => true]);
        $assigner = Role::create(['name' => 'lag-zuweisen', 'guard_name' => 'web', 'app_id' => $app->id]);
        $assigner->givePermissionTo(['roles.view', 'roles.assign']);
        $staff = Role::create(['name' => 'lag-personal', 'guard_name' => 'web', 'app_id' => $app->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->activeUser(self::USER)->assignRole($assigner);

        return [$app, $staff];
    }

    /** ROL-40 */
    public function test_app_admin_adds_and_removes_members_of_a_role_of_the_app(): void
    {
        [, $staff] = $this->warehouseAssigner();
        $berta = User::factory()->create(['name' => 'Berta Lager', 'email' => 'berta@example.com']);
        $select = '.fi-select-input:has([id="mountedActionSchema0.user_id"])';

        $this->browse(function (Browser $browser) use ($staff, $berta, $select): void {
            // Ohne „Rollen: bearbeiten“ öffnet die Rolle zum Ansehen, mit dem Reiter „Mitglieder“.
            $this->login($browser, self::USER)->visit("/admin/roles/{$staff->id}")->waitForText('Mitglieder', 15)
                ->assertPathIs("/admin/roles/{$staff->id}");
            $this->clickVisibleButton($browser, 'Person hinzufügen')->waitFor($select, 15)
                ->click($select.' button')->waitFor($select.' .fi-select-input-search-ctn input', 15)
                ->append($select.' .fi-select-input-search-ctn input', 'berta@')
                ->waitForTextIn($select.' ul[role="listbox"]', 'Berta Lager (berta@example.com)', 15)
                ->clickAtXPath("//button[@id='mountedActionSchema0.user_id']/ancestor::*[contains(@class, 'fi-select-input-ctn')][1]//*[contains(@class, 'fi-select-input-option')][contains(., 'Berta Lager')]")
                ->pause(300);
            $this->clickVisibleButton($browser, 'Absenden')
                ->waitUsing(15, 100, static fn (): bool => $berta->fresh()->hasRole($staff))
                ->waitForText('berta@example.com', 15);

            $this->rowAction($browser, 'Berta Lager', 'Entfernen')->waitForText('verliert die Rolle', 15);
            $browser->clickAtXPath("//*[contains(@class, 'fi-modal-window')]//button[normalize-space(.)='Entfernen']")
                ->waitUsing(15, 100, static fn (): bool => ! $berta->fresh()->hasRole($staff));
        });
    }

    /** ROL-41 */
    public function test_people_of_the_app_show_who_has_which_role(): void
    {
        [, $staff] = $this->warehouseAssigner();
        User::factory()->create(['name' => 'Berta Lager', 'email' => 'berta@example.com'])->assignRole($staff);
        User::factory()->create(['name' => 'Fritz Fremd', 'email' => 'fritz@example.com']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::USER)->visit('/admin/roles')->waitForText('Personen der App', 15);
            $browser->clickAtXPath("//a[contains(., 'Personen der App')]")->waitForText('Berta Lager', 15)
                ->assertSee('lag-personal')
                ->assertDontSee('Fritz Fremd');
        });
    }
}
