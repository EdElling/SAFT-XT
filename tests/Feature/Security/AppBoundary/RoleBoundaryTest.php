<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Apps\GrantablePermissions;
use App\DynamicData\DataPermissions;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use App\Settings\AuthSettings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Rollen enden an ihrer App; Profile (Rollen ohne App) nur über ein Profil (B-187 A2, APP_ADMIN.md §6). Dazu die Fälle
 * der Rechteausweitung: Wer Rollen der App verwaltet, gibt sich und anderen keine Systemrechte, keine Rechte fremder
 * Apps, legt kein Profil an und kopiert nicht über die App hinaus.
 */
class RoleBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'roles';
    }

    protected function makeRecord(?App $app): Model
    {
        return Role::query()->create(['name' => 'rolle-'.uniqid(), 'guard_name' => 'web', 'app_id' => $app?->id]);
    }

    protected function listQuery(): Builder
    {
        return RoleResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return RoleResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return RoleResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'neue-rolle'])
            ->set('data.app_id', $app?->id)
            ->call('create'));
    }

    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $record->getKey()])
            ->set('data.app_id', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return Role::query()->where('name', 'neue-rolle')->where('app_id', $app?->id)->count();
    }

    /** Die eigene Rolle der Person (Rolle der App „Eigene“ mit allen Rollen-Rechten). */
    private function ownRole(User $admin): Role
    {
        return $admin->roles()->where('app_id', $this->own->id)->sole();
    }

    private function permissionId(string $name): string
    {
        return (string) Permission::findOrCreate($name, 'web')->id;
    }

    public function test_cannot_give_the_own_role_system_rights(): void
    {
        $admin = $this->appAdmin();
        $role = $this->ownRole($admin);
        $this->actingAs($admin);

        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data.permissions', [...$role->permissions->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all(), $this->permissionId('users.update')])
            ->call('save'));

        $this->assertFalse($role->fresh()?->hasPermissionTo('users.update'));
        $this->assertFalse($admin->fresh()?->can('users.update'));
    }

    public function test_system_rights_are_not_offered_but_app_and_personal_rights_are(): void
    {
        $this->actingAs($this->appAdmin());

        $names = Permission::query()->whereKey(array_keys(RoleForm::permissionOptions($this->own->id)))->pluck('name')->all();

        $this->assertContains('menus.update', $names);
        $this->assertContains('widgets.my_logins', $names);
        $this->assertNotContains('users.update', $names);
        $this->assertNotContains('settings.app.update', $names);
    }

    public function test_data_rights_only_on_tables_of_the_app_and_view_on_shared_tables(): void
    {
        $this->service()->createTable(['app_id' => $this->foreign->id, 'name' => 'fre_geheim', 'label' => 'Geheim'], [['name' => 'x', 'type' => 'string']]);
        $this->service()->createTable(['app_id' => $this->foreign->id, 'name' => 'fre_offen', 'label' => 'Offen'], [['name' => 'x', 'type' => 'string']]);
        CustomTable::query()->where('name', 'fre_offen')->update(['is_shared' => true]);
        $this->service()->createTable(['app_id' => $this->own->id, 'name' => 'eig_kunden', 'label' => 'Kunden'], [['name' => 'x', 'type' => 'string']]);
        $admin = $this->appAdmin();
        $role = $this->ownRole($admin);
        $this->actingAs($admin);

        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data.data_permissions.fre_geheim', ['view', 'update'])
            ->set('data.data_permissions.eig_kunden', ['view'])
            ->set('data.shared_permissions.fre_offen', ['view'])
            ->call('save'));
        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data.shared_permissions.fre_offen', ['view', 'update'])
            ->call('save'));

        $names = $role->fresh()?->permissions->pluck('name')->all() ?? [];
        $this->assertContains(DataPermissions::name('eig_kunden', 'view'), $names);
        $this->assertContains(DataPermissions::name('fre_offen', 'view'), $names);
        $this->assertNotContains(DataPermissions::name('fre_offen', 'update'), $names, 'Freigegebene Tabelle: nur Anzeigen');
        $this->assertNotContains(DataPermissions::name('fre_geheim', 'view'), $names, 'Nicht freigegebene Tabelle einer fremden App');
    }

    public function test_rights_of_a_plugin_of_another_app_cannot_be_given(): void
    {
        // Das Plugin „lager-tafel“ gehört zur App seiner Tabellen (PluginApps), hier zur fremden App.
        foreach (['lager_artikel', 'lager_orte', 'lager_bestaende'] as $table) {
            $this->service()->createTable(['app_id' => $this->foreign->id, 'name' => $table, 'label' => $table], [['name' => 'x', 'type' => 'string']]);
        }
        $admin = $this->appAdmin();
        $role = $this->ownRole($admin);
        $this->actingAs($admin);

        $this->assertNotContains('lager-tafel.view', Permission::query()->whereKey(array_keys(RoleForm::permissionOptions($this->own->id)))->pluck('name')->all());
        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data.permissions', [...$role->permissions->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all(), $this->permissionId('lager-tafel.view')])
            ->call('save'));

        $this->assertFalse($role->fresh()?->hasPermissionTo('lager-tafel.view'));

        // Zweite Linie auf dem Server (falls das Formular den Wert durchliesse): neu hinzugefügte Rechte prüfen.
        $this->assertTrue($this->refused(fn () => GrantablePermissions::authorize($admin, $this->own->id, ['lager-tafel.view'], [], 'update')));
        $this->assertTrue($this->refused(fn () => GrantablePermissions::authorize($admin, $this->own->id, ['users.update'], [], 'update')));
        $this->assertFalse($this->refused(fn () => GrantablePermissions::authorize($admin, $this->own->id, ['menus.update', 'widgets.my_logins', 'users.update'], ['users.update'], 'update')), 'Vorhandenes bleibt, App- und persönliche Rechte erlaubt');
        $this->assertTrue(GrantablePermissions::isCentral($this->centralAdmin(), 'update'));
        $this->assertSame(['lager-tafel.view'], GrantablePermissions::filter(['lager-tafel.view'], $this->foreign->id, false), 'In der App des Plugins erlaubt');
    }

    private function refused(\Closure $call): bool
    {
        try {
            $call();

            return false;
        } catch (HttpExceptionInterface $e) {
            return $e->getStatusCode() === 403;
        }
    }

    public function test_cannot_turn_the_own_role_into_a_profile(): void
    {
        $admin = $this->appAdmin();
        $role = $this->ownRole($admin);
        $this->actingAs($admin);

        $this->tryThroughUi(fn () => Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data.app_id', null)
            ->call('save'));

        $this->assertSame($this->own->id, $role->fresh()?->app_id);
    }

    public function test_copy_only_within_permitted_apps(): void
    {
        $source = $this->makeRecord($this->own);
        $source->givePermissionTo('menus.view');
        $this->actingAs($this->appAdmin());

        foreach ([$this->foreign->id, null] as $target) {
            $this->tryThroughUi(fn () => Livewire::test(ListRoles::class)
                ->callAction(TestAction::make('copyRole')->table($source), ['name' => 'kopie', 'app_id' => $target]));
            $this->assertFalse(Role::query()->where('name', 'kopie')->exists(), 'Kopie in fremde App bzw. als Profil');
        }

        Livewire::test(ListRoles::class)
            ->callAction(TestAction::make('copyRole')->table($source), ['name' => 'kopie', 'app_id' => $this->own->id])
            ->assertHasNoFormErrors();
        $this->assertSame([$this->own->id, ['menus.view']], [Role::findByName('kopie')->app_id, Role::findByName('kopie')->permissions->pluck('name')->all()]);
    }

    public function test_copy_into_an_app_drops_system_rights(): void
    {
        $profile = $this->makeRecord(null);
        $profile->givePermissionTo(['menus.view', 'users.view']);

        $copy = $profile->copyAs('kopie', $this->own->id);

        $this->assertSame(['menus.view'], $copy->permissions->pluck('name')->all());
    }

    public function test_default_role_and_super_admin_stay_protected(): void
    {
        $default = $this->makeRecord($this->own);
        $settings = app(AuthSettings::class);
        $settings->default_role = $default->name;
        $settings->save();
        $admin = $this->appAdmin();
        $central = $this->centralAdmin();
        $superAdminRole = Role::findByName(User::ROLE_SUPER_ADMIN);

        $this->assertFalse($admin->can('update', $default), 'Standardrolle bearbeitet nur die zentrale Verwaltung');
        $this->assertFalse($admin->can('delete', $default));
        $this->assertTrue($central->can('update', $default));
        $this->assertFalse($central->can('delete', $default));
        $this->assertFalse($central->can('update', $superAdminRole));
        $this->assertFalse($central->can('delete', $superAdminRole));
        $this->assertTrue($admin->can('delete', $this->makeRecord($this->own)));
    }

    public function test_profile_becoming_an_app_role_loses_its_system_rights_with_a_warning(): void
    {
        $profile = $this->makeRecord(null);
        $profile->givePermissionTo(['menus.view', 'users.view']);
        $this->actingAs($this->centralAdmin());

        Livewire::test(EditRole::class, ['record' => $profile->getKey()])
            ->assertDontSee(__('roles.form.app_role_removes_system_rights', ['rights' => __('roles.resources.users').': '.__('roles.actions.view')]))
            ->set('data.app_id', $this->own->id)
            ->assertSee(__('roles.form.app_role_removes_system_rights', ['rights' => __('roles.resources.users').': '.__('roles.actions.view')]))
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();
        $this->assertSame([$this->own->id, ['menus.view']], [$profile->app_id, $profile->permissions->pluck('name')->all()]);
    }
}
