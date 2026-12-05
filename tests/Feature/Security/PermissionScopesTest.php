<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Apps\AppPermissions;
use App\Apps\PermissionScope;
use App\Apps\PermissionScopes;
use App\Models\App;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Klassen der Rechte und ihre Wirkung (B-187 A1, ARCHITECTURE Nr. 60, APP_ADMIN.md §4). */
class PermissionScopesTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private App $own;

    private App $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
        $this->own = App::query()->create(['name' => ['de' => 'Eigene'], 'sort_order' => 10, 'is_active' => true]);
        $this->foreign = App::query()->create(['name' => ['de' => 'Fremde'], 'sort_order' => 11, 'is_active' => true]);
    }

    public function test_every_permission_has_exactly_one_scope(): void
    {
        $unassigned = Permission::query()->pluck('name')->reject(static fn (string $name): bool => PermissionScopes::of($name) !== null)->values()->all();

        $this->assertSame([], $unassigned, 'Recht ohne Klasse: in PermissionScopes eintragen (Nr. 60)');

        foreach ([...PermissionScopes::APP, ...PermissionScopes::SYSTEM, ...PermissionScopes::PERSONAL] as $entry) {
            $lists = array_filter([PermissionScopes::APP, PermissionScopes::SYSTEM, PermissionScopes::PERSONAL], static fn (array $list): bool => in_array($entry, $list, true));
            $this->assertCount(1, $lists, "{$entry} steht in mehr als einer Klasse");
        }
    }

    public function test_examples_of_the_three_scopes(): void
    {
        $this->assertSame(PermissionScope::App, PermissionScopes::of('custom_tables.update'));
        $this->assertSame(PermissionScope::App, PermissionScopes::of('data.kunden.view'));
        $this->assertSame(PermissionScope::App, PermissionScopes::of('apps.backup'));
        $this->assertSame(PermissionScope::System, PermissionScopes::of('apps.install'));
        $this->assertSame(PermissionScope::System, PermissionScopes::of('users.update'));
        $this->assertSame(PermissionScope::System, PermissionScopes::of('settings.app.update'));
        $this->assertSame(PermissionScope::Personal, PermissionScopes::of('help.assistant'));
        $this->assertNull(PermissionScopes::of('unbekannt.recht'));
    }

    public function test_a_role_with_app_grants_only_in_its_app_a_profile_everywhere_a_direct_right_everywhere(): void
    {
        $roleUser = $this->withRole($this->own->id, ['menus.update']);
        $profileUser = $this->withRole(null, ['menus.update']);
        $direct = $this->userWithPermissions(['menus.update']);

        $this->assertTrue(AppPermissions::can($roleUser, 'menus.update', $this->own->id));
        $this->assertFalse(AppPermissions::can($roleUser, 'menus.update', $this->foreign->id));
        $this->assertFalse(AppPermissions::can($roleUser, 'menus.update', null));
        $this->assertTrue(AppPermissions::anywhere($roleUser, 'menus.update'));
        $this->assertSame([$this->own->id], AppPermissions::appIds($roleUser, 'menus.update'));

        foreach ([$profileUser, $direct] as $user) {
            $this->assertTrue(AppPermissions::can($user, 'menus.update', $this->foreign->id));
            $this->assertTrue(AppPermissions::can($user, 'menus.update', null));
        }
    }

    public function test_inactive_apps_count_only_through_a_profile(): void
    {
        $roleUser = $this->withRole($this->own->id, ['menus.view']);
        $profileUser = $this->withRole(null, ['menus.view']);
        $this->own->update(['is_active' => false]);

        $this->assertSame([], AppPermissions::appIds($roleUser->fresh(), 'menus.view'));
        $this->assertFalse(AppPermissions::anywhere($roleUser->fresh(), 'menus.view'));
        $this->assertContains($this->own->id, AppPermissions::appIds($profileUser->fresh(), 'menus.view'));
    }

    public function test_storing_checks_the_new_and_on_a_change_also_the_old_app(): void
    {
        $user = $this->withRole($this->own->id, ['menus.update']);

        AppPermissions::authorizeStore($user, 'menus.update', $this->own->id, $this->own->id, true);
        $this->assertForbidden(fn () => AppPermissions::authorizeStore($user, 'menus.update', $this->foreign->id));
        $this->assertForbidden(fn () => AppPermissions::authorizeStore($user, 'menus.update', $this->own->id, $this->foreign->id, true));
        $this->assertForbidden(fn () => AppPermissions::authorizeStore($user, 'menus.update', null));
    }

    private function assertForbidden(\Closure $call): void
    {
        try {
            $call();
            $this->fail('403 erwartet');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    /** @param  list<string>  $permissions */
    private function withRole(?int $appId, array $permissions): User
    {
        $role = Role::query()->create(['name' => 'r-'.uniqid(), 'guard_name' => 'web', 'app_id' => $appId]);
        $role->givePermissionTo($permissions);

        return User::factory()->create()->assignRole($role);
    }
}
