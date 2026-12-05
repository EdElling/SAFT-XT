<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListAppMembers;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Roles\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\App;
use App\Models\IdentityProvider;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\DetachAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Mitglieder einer Rolle (B-187 A3, APP_ADMIN.md §7): Rollen der App zuweisen und entziehen mit „Rollen: zuweisen“ in
 * der App der Rolle, getrennt von „Rollen: bearbeiten“; nie Profile, nie super-admin, nie Rollen fremder Apps.
 */
class RoleMembersBoundaryTest extends DynamicDataTestCase
{
    private App $own;

    private App $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->own = App::query()->create(['name' => ['de' => 'Eigene'], 'prefix' => 'eig', 'sort_order' => 10, 'is_active' => true]);
        $this->foreign = App::query()->create(['name' => ['de' => 'Fremde'], 'prefix' => 'fre', 'sort_order' => 11, 'is_active' => true]);
    }

    private function role(?App $app, array $permissions = []): Role
    {
        $role = Role::query()->create(['name' => 'rolle-'.uniqid(), 'guard_name' => 'web', 'app_id' => $app?->id]);
        $role->givePermissionTo($permissions);

        return $role;
    }

    /** Person mit einer Rolle der App „Eigene“ und diesen Rechten. */
    private function appAdmin(array $permissions = ['roles.view', 'roles.assign']): User
    {
        return User::factory()->create()->assignRole($this->role($this->own, $permissions));
    }

    private function members(Role $role, string $page = ViewRole::class): mixed
    {
        return Livewire::test(MembersRelationManager::class, ['ownerRecord' => $role, 'pageClass' => $page]);
    }

    private function attach(Role $role, User $person): void
    {
        try {
            $this->members($role)->callAction(TestAction::make('addMember')->table(), ['user_id' => $person->id]);
        } catch (\Throwable) {
            // abgelehnt – geprüft wird der Zustand
        }
    }

    private function detach(Role $role, User $person): void
    {
        try {
            $this->members($role)->callAction(TestAction::make(DetachAction::class)->table($person));
        } catch (\Throwable) {
            // abgelehnt
        }
    }

    public function test_assign_and_remove_in_own_app_with_audit_on_the_person(): void
    {
        $admin = $this->appAdmin();
        $role = $this->role($this->own);
        $person = User::factory()->create();
        $this->actingAs($admin);

        $this->members($role)->assertActionVisible(TestAction::make('addMember')->table());
        $this->attach($role, $person);
        $this->assertTrue($person->fresh()?->hasRole($role));

        $entry = Activity::query()->where('subject_type', $person->getMorphClass())->where('subject_id', $person->id)->latest('id')->first();
        $this->assertNotNull($entry, 'Zuweisen steht im Änderungsprotokoll der Person');
        $this->assertSame($admin->id, (int) $entry->causer_id);
        $this->assertContains($role->name, $entry->attribute_changes['attributes']['roles']);

        $this->detach($role, $person);
        $this->assertFalse($person->fresh()?->hasRole($role));
        $this->assertSame(2, Activity::query()->where('subject_type', $person->getMorphClass())->where('subject_id', $person->id)->where('causer_id', $admin->id)->count());
    }

    public function test_no_members_tab_for_foreign_roles_profiles_and_super_admin(): void
    {
        $this->actingAs($this->appAdmin());

        $this->assertTrue(MembersRelationManager::canViewForRecord($this->role($this->own), ViewRole::class));
        $this->assertFalse(MembersRelationManager::canViewForRecord($this->role($this->foreign), ViewRole::class));
        $this->assertFalse(MembersRelationManager::canViewForRecord($this->role(null), ViewRole::class));
        $this->assertFalse(MembersRelationManager::canViewForRecord(Role::findByName(User::ROLE_SUPER_ADMIN, 'web'), ViewRole::class));
    }

    public function test_cannot_change_members_of_a_foreign_role_or_give_oneself_foreign_rights(): void
    {
        $admin = $this->appAdmin();
        $foreign = $this->role($this->foreign, ['roles.update', 'menus.update']);
        $profile = $this->role(null, ['users.update']);
        $member = User::factory()->create()->assignRole($foreign);
        $this->actingAs($admin);

        $this->attach($foreign, $admin);
        $this->attach($profile, $admin);
        $this->attach(Role::findByName(User::ROLE_SUPER_ADMIN, 'web'), $admin);
        $this->detach($foreign, $member);

        $admin = $admin->fresh();
        $this->assertFalse($admin?->hasRole($foreign), 'Rolle einer fremden App');
        $this->assertFalse($admin?->hasRole($profile), 'Profil');
        $this->assertFalse($admin?->isSuperAdmin(), 'super-admin');
        $this->assertTrue($member->fresh()?->hasRole($foreign), 'Mitglied einer fremden Rolle entfernt');
    }

    public function test_assign_without_update_and_update_without_assign(): void
    {
        $role = $this->role($this->own);
        $person = User::factory()->create();

        // Nur anzeigen und zuweisen: Ansehen und Mitglieder ja, Bearbeiten nein.
        $this->actingAs($assigner = $this->appAdmin());
        $this->get(RoleResource::getUrl('view', ['record' => $role]))->assertOk();
        $this->get(RoleResource::getUrl('edit', ['record' => $role]))->assertForbidden();
        $this->attach($role, $person);
        $this->assertTrue($person->fresh()?->hasRole($role));

        // Bearbeiten ohne zuweisen: Mitglieder nur lesen.
        $this->actingAs($this->appAdmin(['roles.view', 'roles.update']));
        $this->members($role, EditRole::class)
            ->assertActionHidden(TestAction::make('addMember')->table())
            ->assertActionHidden(TestAction::make(DetachAction::class)->table($person));
        $this->detach($role, $person);
        $this->assertTrue($person->fresh()?->hasRole($role));
        $this->assertFalse($assigner->fresh()?->can('update', $role));
    }

    public function test_role_of_an_inactive_app_grants_no_assignment(): void
    {
        $admin = $this->appAdmin();
        $role = $this->role($this->own);
        $person = User::factory()->create();
        $this->own->update(['is_active' => false]);
        $this->actingAs($admin->fresh() ?? $admin);

        $this->attach($role, $person);

        $this->assertFalse($person->fresh()?->hasRole($role));
    }

    public function test_only_active_people_and_no_super_admin_accounts(): void
    {
        $role = $this->role($this->own);
        $inactive = User::factory()->create(['is_active' => false]);
        $superAdmin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $superMember = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN)->assignRole($role);
        $this->actingAs($this->appAdmin());

        $this->attach($role, $inactive);
        $this->attach($role, $superAdmin);
        $this->detach($role, $superMember);

        $this->assertFalse($inactive->fresh()?->hasRole($role), 'inaktive Person');
        $this->assertFalse($superAdmin->fresh()?->hasRole($role), 'Super-Admin-Konto hinzugefügt');
        $this->assertTrue($superMember->fresh()?->hasRole($role), 'Super-Admin-Konto entfernt');
    }

    public function test_removing_oneself_is_allowed_with_its_own_confirmation(): void
    {
        $role = $this->role($this->own, ['roles.view', 'roles.assign']);
        $admin = User::factory()->create()->assignRole($role);
        $this->actingAs($admin);

        $this->members($role)->mountAction(TestAction::make(DetachAction::class)->table($admin))
            ->assertMountedActionModalSee(__('roles.members.remove_self'));
        $this->detach($role, $admin);

        $this->assertFalse($admin->fresh()?->hasRole($role));
    }

    public function test_hint_when_sso_role_sync_manages_the_role(): void
    {
        $role = $this->role($this->own);
        $provider = IdentityProvider::query()->create(['type' => 'saml', 'name' => 'Entra', 'slug' => 'entra', 'is_enabled' => true, 'settings' => ['role_sync' => true]]);
        $provider->roleMappings()->create(['external_value' => 'lager', 'role_id' => $role->id]);
        $this->actingAs($this->appAdmin());

        $this->members($role)->assertSee(__('roles.members.sso_managed', ['providers' => 'Entra']));
        $this->members($this->role($this->own))->assertDontSee('Rollenabgleich');
    }

    public function test_people_of_the_app_only_for_own_apps(): void
    {
        $inOwn = User::factory()->create(['name' => 'Anna Eigen'])->assignRole($this->role($this->own));
        $inForeign = User::factory()->create(['name' => 'Fritz Fremd'])->assignRole($this->role($this->foreign));
        $this->actingAs($this->appAdmin());

        $this->get(RoleResource::getUrl('members'))->assertOk();
        Livewire::test(ListAppMembers::class)
            ->assertCanSeeTableRecords([$inOwn])
            ->assertCanNotSeeTableRecords([$inForeign]);

        $this->actingAs(User::factory()->create()->assignRole($this->role($this->own, ['roles.assign'])));
        $this->get(RoleResource::getUrl('members'))->assertForbidden();
    }
}
