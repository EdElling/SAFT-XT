<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\Models\App;
use App\Models\IdentityProvider;
use App\Models\IdentityProviderRoleMapping;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/**
 * Migration 115 (B-187 A1, APP_ADMIN.md §9): Systemrechte aus Rollen mit App gehen in ein Profil `<rolle>-system` mit
 * denselben Mitgliedern und SSO-Zuordnungen; für die Personen ändert sich nichts.
 */
class SystemRightsProfileMigrationTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string MIGRATION = 'migrations/0001_01_01_000115_split_system_rights_from_app_roles.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
    }

    private function migrate(): void
    {
        (require database_path(self::MIGRATION))->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_system_rights_move_into_a_profile_with_the_same_members_and_sso_mappings(): void
    {
        $app = self::ensureTestApp();
        $admin = Role::query()->create(['name' => 'admin', 'guard_name' => 'web', 'app_id' => $app->id]);
        $admin->givePermissionTo(['users.update', 'settings.app.view', 'widgets.users_overview', 'menus.update', 'help.assistant']);
        $anna = User::factory()->create()->assignRole($admin);
        $ben = User::factory()->create()->assignRole($admin);
        $provider = IdentityProvider::query()->create(['type' => 'saml', 'name' => 'IdP', 'slug' => 'idp', 'settings' => []]);
        IdentityProviderRoleMapping::query()->create(['identity_provider_id' => $provider->id, 'external_value' => 'grp-admin', 'role_id' => $admin->id]);
        Role::query()->create(['name' => 'admin-system', 'guard_name' => 'web', 'app_id' => null]);
        $plain = Role::query()->create(['name' => 'lager', 'guard_name' => 'web', 'app_id' => $app->id]);
        $plain->givePermissionTo(['menus.view']);

        $this->migrate();

        $profile = Role::query()->where('name', 'admin-system-2')->sole();
        $this->assertNull($profile->app_id, 'Profil ohne App; der Name „admin-system“ war vergeben.');
        $this->assertEqualsCanonicalizing(['users.update', 'settings.app.view', 'widgets.users_overview'], $profile->permissions->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['menus.update', 'help.assistant'], $admin->fresh()->permissions->pluck('name')->all());
        $this->assertEqualsCanonicalizing([$anna->id, $ben->id], $profile->users()->pluck('users.id')->all());
        $this->assertSame(['grp-admin'], IdentityProviderRoleMapping::query()->where('role_id', $profile->id)->pluck('external_value')->all());
        $this->assertTrue($anna->fresh()->can('users.update'), 'Die Person behält das Systemrecht.');
        $this->assertSame(['menus.view'], $plain->fresh()->permissions->pluck('name')->all());
        $this->assertSame(1, Role::query()->where('name', 'like', '%-system%')->whereNull('app_id')->where('name', '!=', 'admin-system')->count(), 'Nur betroffene Rollen bekommen ein Profil.');
    }

    public function test_narrowed_roles_are_written_to_the_system_log_when_there_are_several_apps(): void
    {
        $app = self::ensureTestApp();
        App::query()->create(['name' => ['de' => 'Zweite'], 'sort_order' => 2]);
        Role::query()->create(['name' => 'gestalter', 'guard_name' => 'web', 'app_id' => $app->id])->givePermissionTo(['custom_tables.update']);
        Log::spy();

        $this->migrate();

        Log::shouldHaveReceived('warning')->withArgs(static fn (string $message, array $context): bool => $context['rollen'] === ['gestalter'])->once();
    }
}
