<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\Filament\Resources\Profiles\Pages\ListProfiles;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\App;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Livewire\Livewire;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Rollen und Profile getrennt in der Oberfläche (B-220): „Rollen“ zeigt nur Rollen mit App, „Profile“ nur Rollen ohne
 * App und nur für die zentrale Verwaltung. Die Rechteprüfung bleibt die von RoleBoundaryTest.
 */
class ProfileResourceTest extends DynamicDataTestCase
{
    private App $own;

    private Role $appRole;

    private Role $profile;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->seed(MenuSeeder::class);
        $this->own = App::query()->create(['name' => ['de' => 'Eigene'], 'prefix' => 'eig', 'sort_order' => 10, 'is_active' => true]);
        $this->appRole = Role::query()->create(['name' => 'lagerist', 'guard_name' => 'web', 'app_id' => $this->own->id]);
        $this->profile = Role::query()->create(['name' => 'leitung', 'guard_name' => 'web', 'app_id' => null]);
    }

    private function central(): User
    {
        $role = Role::query()->create(['name' => 'zentral', 'guard_name' => 'web', 'app_id' => null]);
        $role->givePermissionTo(['roles.view', 'roles.create', 'roles.update', 'roles.delete']);

        return User::factory()->create()->assignRole($role);
    }

    /** Person mit allen Rollen-Rechten über eine Rolle der App „Eigene“. */
    private function appAdmin(): User
    {
        $role = Role::query()->create(['name' => 'eig-admin', 'guard_name' => 'web', 'app_id' => $this->own->id]);
        $role->givePermissionTo(['roles.view', 'roles.create', 'roles.update', 'roles.delete']);

        return User::factory()->create()->assignRole($role);
    }

    public function test_roles_list_only_roles_with_an_app_and_profiles_have_their_own_list(): void
    {
        $this->actingAs($this->central());

        $roles = Livewire::test(ListRoles::class);
        $this->assertArrayNotHasKey('system', $roles->instance()->getTabs());
        $roles->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$this->appRole])
            ->assertCanNotSeeTableRecords([$this->profile]);
        $this->assertSame(Role::query()->whereNotNull('app_id')->count(), (int) $roles->instance()->getTabs()['all']->getBadge(), 'Anzahl ohne Profile');

        Livewire::test(ListProfiles::class)
            ->assertCanSeeTableRecords([$this->profile, Role::findByName(User::ROLE_DEFAULT)])
            ->assertCanNotSeeTableRecords([$this->appRole])
            ->assertTableColumnDoesNotExist('app.name');
    }

    public function test_old_addresses_of_profiles_lead_to_the_profile_pages(): void
    {
        $this->actingAs($this->central());

        $this->get(RoleResource::getUrl('index', ['tab' => 'system']))->assertRedirect(ProfileResource::getUrl());
        $this->get(RoleResource::getUrl('edit', ['record' => $this->profile]))->assertRedirect(ProfileResource::getUrl('edit', ['record' => $this->profile]));
        $this->get(RoleResource::getUrl('view', ['record' => $this->profile]))->assertRedirect(ProfileResource::getUrl('view', ['record' => $this->profile]));
        $this->get(RoleResource::getUrl('edit', ['record' => $this->appRole]))->assertOk();
        $this->get(ProfileResource::getUrl('edit', ['record' => $this->appRole]))->assertNotFound();
    }

    public function test_profiles_and_their_menu_entry_only_for_the_central_administration(): void
    {
        $this->assertTrue(Menu::query()->where('system_key', 'admin.access.profiles')->where('route', 'filament.admin.resources.profiles.index')->exists());

        $this->actingAs($this->central());
        $this->get(ProfileResource::getUrl())->assertOk()->assertSee('leitung');
        $this->get('/admin')->assertOk()->assertSee(ProfileResource::getUrl(), false)->assertSee(RoleResource::getUrl(), false);

        $this->actingAs($this->appAdmin());
        $this->get(ProfileResource::getUrl())->assertForbidden();
        $this->get(ProfileResource::getUrl('edit', ['record' => $this->profile]))->assertNotFound();
        $this->get('/admin')->assertOk()->assertDontSee(ProfileResource::getUrl(), false)->assertSee(RoleResource::getUrl(), false);
    }

    public function test_copy_as_profile_only_for_the_central_administration(): void
    {
        $this->actingAs($this->appAdmin());
        Livewire::test(EditRole::class, ['record' => $this->appRole->getRouteKey()])->assertActionHidden('copyAsProfile');

        $this->actingAs($this->central());
        Livewire::test(EditRole::class, ['record' => $this->appRole->getRouteKey()])->assertActionVisible('copyAsProfile');
    }
}
