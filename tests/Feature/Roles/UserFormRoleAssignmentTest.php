<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\Apps\AssignableRoles;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\App;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/**
 * Rollenauswahl im Benutzerformular (B-187 A3, APP_ADMIN.md §7): angeboten wird nur, was die bearbeitende Person
 * zuweisen darf (roles.assign in der App der Rolle, Profile nur zentral, super-admin nur für Super-Admins); übrige Rollen
 * der Person bleiben erhalten; ein manipulierter Wert endet auf dem Server in 403. Dazu Migration 116.
 */
class UserFormRoleAssignmentTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private App $own;

    private App $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
        app()->setLocale('de');
        $this->own = App::query()->create(['name' => ['de' => 'Eigene'], 'prefix' => 'eig', 'sort_order' => 10, 'is_active' => true]);
        $this->foreign = App::query()->create(['name' => ['de' => 'Fremde'], 'prefix' => 'fre', 'sort_order' => 11, 'is_active' => true]);
    }

    private function role(string $name, ?App $app, array $permissions = []): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web', 'app_id' => $app?->id]);
        $role->givePermissionTo($permissions);

        return $role;
    }

    /**
     * Zentrale Benutzerverwaltung über ein Profil (users.*), „Rollen: zuweisen“ nur in der App „Eigene“.
     */
    private function editorAssigningOnlyOwnApp(): User
    {
        $profile = $this->role('benutzerverwaltung', null, ['users.view', 'users.update', 'users.create']);
        $appRole = $this->role('eig-zuweisen', $this->own, ['roles.assign']);

        return User::factory()->create()->assignRole($profile)->assignRole($appRole);
    }

    /** @return list<string> angebotene Rollen der Auswahl (über alle Gruppen) */
    private function offered(mixed $page): array
    {
        return array_values(array_merge([], ...array_values($this->roleGroups($page))));
    }

    /** @return array<string, array<int|string, string>> Auswahl gegliedert nach Profilen und Apps (B-220) */
    private function roleGroups(mixed $page): array
    {
        return $page->instance()->form->getComponent('roles')->getOptions();
    }

    private function save(User $target, array $roleIds): void
    {
        try {
            Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
                ->fillForm(['roles' => array_map('strval', $roleIds)])
                ->call('save');
        } catch (HttpExceptionInterface) {
            // abgelehnt – geprüft wird der Zustand
        }
    }

    public function test_only_assignable_roles_are_offered_and_others_are_kept(): void
    {
        $ownRole = $this->role('eig-lager', $this->own);
        $foreignRole = $this->role('fre-personal', $this->foreign);
        $profile = $this->role('auswerten', null);
        $target = User::factory()->create()->assignRole($foreignRole)->assignRole($profile);
        $this->actingAs($this->editorAssigningOnlyOwnApp());

        $page = Livewire::test(EditUser::class, ['record' => $target->getRouteKey()]);
        $offered = $this->offered($page);
        $this->assertContains('eig-lager (Eigene)', $offered);
        $this->assertNotContains('fre-personal (Fremde)', $offered);
        $this->assertNotContains('auswerten', $offered);
        $this->assertNotContains(User::ROLE_SUPER_ADMIN, $offered);
        $page->assertSee(__('users.form.other_roles', ['roles' => __('roles.profiles.plural').': auswerten · '.__('roles.plural').': fre-personal (Fremde)']));

        $page->fillForm(['roles' => [(string) $ownRole->id]])->call('save')->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(['eig-lager', 'fre-personal', 'auswerten'], $target->fresh()?->roles->pluck('name')->all());
    }

    public function test_manipulated_values_are_rejected_on_the_server(): void
    {
        $foreignRole = $this->role('fre-personal', $this->foreign, ['roles.update']);
        $profile = $this->role('zentral', null, ['users.delete']);
        $kept = $this->role('fre-alt', $this->foreign);
        $editor = $this->editorAssigningOnlyOwnApp();
        $target = User::factory()->create()->assignRole($kept);
        $this->actingAs($editor);

        $this->save($editor, [$foreignRole->id]);
        $this->save($editor, [$profile->id]);
        $this->save($editor, [Role::findByName(User::ROLE_SUPER_ADMIN, 'web')->id]);

        $roles = $editor->fresh()?->roles->pluck('name')->all() ?? [];
        $this->assertNotContains('fre-personal', $roles, 'Rolle einer fremden App');
        $this->assertNotContains('zentral', $roles, 'Profil ohne zentrales Recht');
        $this->assertNotContains(User::ROLE_SUPER_ADMIN, $roles);

        // Entziehen einer Rolle, die die Person nicht zuweisen darf, ist ebenso verweigert.
        $this->expectException(HttpExceptionInterface::class);
        AssignableRoles::authorize($editor, [$kept->id], []);
    }

    /** Unabhängig von der Prüfung der Auswahl: Filament speichert die Rollen direkt nach beforeSave(). */
    public function test_the_page_itself_rejects_a_foreign_role_before_roles_are_saved(): void
    {
        $foreignRole = $this->role('fre-personal', $this->foreign);
        $target = User::factory()->create();
        $this->actingAs($this->editorAssigningOnlyOwnApp());
        $page = Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])->set('data.roles', [(string) $foreignRole->id]);

        $this->expectException(HttpExceptionInterface::class);
        (new ReflectionMethod(EditUser::class, 'beforeSave'))->invoke($page->instance());
    }

    public function test_create_rejects_a_foreign_role(): void
    {
        $foreignRole = $this->role('fre-personal', $this->foreign);
        $this->actingAs($this->editorAssigningOnlyOwnApp());

        try {
            Livewire::test(CreateUser::class)
                ->fillForm(['name' => 'Neu', 'email' => 'neu@example.test', 'password' => 'Geheim-12345!x', 'password_confirmation' => 'Geheim-12345!x', 'roles' => [(string) $foreignRole->id]])
                ->call('create');
        } catch (HttpExceptionInterface) {
            // abgelehnt
        }

        $this->assertFalse(User::query()->where('email', 'neu@example.test')->exists());
    }

    public function test_central_administration_assigns_everything_but_super_admin(): void
    {
        $central = $this->role('admin-zentral', null, ['users.view', 'users.update', 'roles.assign']);
        $this->role('fre-personal', $this->foreign);
        $this->role('auswerten', null);
        $target = User::factory()->create();
        $this->actingAs(User::factory()->create()->assignRole($central));

        $page = Livewire::test(EditUser::class, ['record' => $target->getRouteKey()]);
        $offered = $this->offered($page);

        // Gegliedert (B-220): Profile, dann Rollen mit App in Klammern.
        $this->assertSame([__('roles.profiles.plural'), __('roles.plural')], array_keys($this->roleGroups($page)));
        $this->assertContains('fre-personal (Fremde)', $this->roleGroups($page)[__('roles.plural')]);
        $this->assertContains('auswerten', $offered);
        $this->assertContains('auswerten', $offered);
        $this->assertNotContains(User::ROLE_SUPER_ADMIN, $offered);
    }

    public function test_migration_gives_roles_assign_to_profiles_and_people_with_users_update(): void
    {
        Permission::query()->where('name', 'roles.assign')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $profile = $this->role('verwaltung', null, ['users.update']);
        $appRole = $this->role('eig-admin', $this->own, ['roles.update']);
        $direct = User::factory()->create();
        $direct->givePermissionTo('users.update');

        (require database_path('migrations/0001_01_01_000116_add_roles_assign_permission.php'))->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue($profile->fresh()?->hasPermissionTo('roles.assign'));
        $this->assertFalse($appRole->fresh()?->hasPermissionTo('roles.assign'));
        $this->assertTrue($direct->fresh()?->getDirectPermissions()->contains('name', 'roles.assign'));
    }
}
