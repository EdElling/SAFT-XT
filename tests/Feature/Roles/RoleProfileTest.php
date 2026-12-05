<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\Filament\Resources\Profiles\Pages\CreateProfile;
use App\Filament\Resources\Profiles\Pages\EditProfile;
use App\Filament\Resources\Profiles\Pages\ListProfiles;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Rollen ohne App als Profile für alle Apps (B-186, Architekturentscheidung Nr. 35); seit B-220 eigene Seiten und ein
 * Wechsel nur über ausdrückliche Aktionen („Als Profil kopieren“, „In Rolle einer App umwandeln“).
 */
class RoleProfileTest extends DynamicDataTestCase
{
    private App $saftApp;

    private CustomTable $kunden;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());
        $this->saftApp = self::ensureTestApp();
        $this->kunden = $this->service()->createTable(['app_id' => $this->saftApp->id, 'name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string'],
        ]);
        app(DataMenu::class)->ensure($this->kunden);
    }

    /** Rolle der App mit Datenrecht, Einschränkung der Zeilenrechte und ausgeblendetem Menüeintrag. */
    private function appRole(): Role
    {
        $role = Role::query()->create(['name' => 'vertrieb', 'guard_name' => 'web', 'app_id' => $this->saftApp->id]);
        $role->givePermissionTo(['reports.view', DataPermissions::name('kunden', 'view')]);
        $role->rowRestrictions()->create(['custom_table_id' => $this->kunden->id, 'view_filter' => 'firma = "A"']);
        $role->hiddenMenus()->attach(Menu::query()->where('route', DataMenu::ROUTE)->value('id'));

        return $role;
    }

    public function test_profile_is_created_without_app_even_when_only_one_app_exists(): void
    {
        Livewire::test(CreateProfile::class)
            ->assertSee(__('roles.profiles.form_help'))
            ->assertFormFieldDoesNotExist('app_id')
            ->assertSchemaComponentHidden('data-rights')
            ->assertSchemaComponentHidden('menu-entries')
            ->fillForm(['name' => 'leitung'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(Role::findByName('leitung')->app_id);

        // Ohne Angabe der App (Seeder, Plugins) gehört eine neue Rolle weiterhin zur einzigen App.
        $this->assertSame($this->saftApp->id, Role::query()->create(['name' => 'ohne-angabe', 'guard_name' => 'web'])->app_id);
    }

    public function test_a_role_needs_an_app_and_becomes_no_profile_in_the_role_form(): void
    {
        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'ohne-app', 'app_id' => null])
            ->call('create')
            ->assertHasFormErrors(['app_id' => 'required']);
        $this->assertFalse(Role::query()->where('name', 'ohne-app')->exists());

        $role = $this->appRole();
        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->set('data.app_id', null)
            ->call('save')
            ->assertHasFormErrors(['app_id' => 'required']);
        $this->assertSame($this->saftApp->id, $role->fresh()?->app_id);
    }

    public function test_copy_as_profile_takes_general_rights_only_and_keeps_the_role(): void
    {
        $role = $this->appRole();

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->callAction('copyAsProfile', ['name' => 'profil'])
            ->assertHasNoFormErrors()
            ->assertRedirect(ProfileResource::getUrl('edit', ['record' => Role::findByName('profil')]));

        $copy = Role::findByName('profil');
        $this->assertNull($copy->app_id);
        $this->assertSame(['reports.view'], $copy->permissions->pluck('name')->all());
        $this->assertSame(0, $copy->rowRestrictions()->count());
        $this->assertSame(0, $copy->hiddenMenus()->count());
        $this->assertSame($this->saftApp->id, $role->fresh()?->app_id);
        $this->assertSame(1, $role->rowRestrictions()->count());
    }

    public function test_copy_of_a_profile_stays_a_profile(): void
    {
        $profile = Role::query()->create(['name' => 'leitung', 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo(['reports.view', 'users.view']);

        Livewire::test(ListProfiles::class)
            ->callAction(TestAction::make('copyRole')->table($profile), ['name' => 'leitung-kopie', 'app_id' => $this->saftApp->id])
            ->assertHasNoFormErrors();

        $copy = Role::findByName('leitung-kopie');
        $this->assertNull($copy->app_id);
        $this->assertEqualsCanonicalizing(['reports.view', 'users.view'], $copy->permissions->pluck('name')->all());
    }

    public function test_converting_a_profile_into_an_app_role_removes_system_rights_and_keeps_members(): void
    {
        $profile = Role::query()->create(['name' => 'leitung', 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo(['reports.view', 'users.view']);
        $member = User::factory()->create()->assignRole($profile);

        Livewire::test(EditProfile::class, ['record' => $profile->getRouteKey()])
            ->mountAction('convertProfile')
            ->assertActionMounted('convertProfile')
            ->assertMountedActionModalSee(__('roles.profiles.convert_removes_system_rights', ['rights' => __('roles.resources.users').': '.__('roles.actions.view')]))
            ->callMountedAction(['app_id' => $this->saftApp->id])
            ->assertHasNoFormErrors()
            ->assertRedirect(RoleResource::getUrl('edit', ['record' => $profile]));

        $profile->refresh();
        $this->assertSame([$this->saftApp->id, ['reports.view']], [$profile->app_id, $profile->permissions->pluck('name')->all()]);
        $this->assertTrue($member->fresh()?->hasRole('leitung'));
        $this->assertTrue(Activity::query()->where('subject_type', $profile->getMorphClass())->where('subject_id', $profile->id)
            ->get()->contains(fn (Activity $activity): bool => ($activity->attribute_changes['old']['permissions'] ?? null) === ['reports.view', 'users.view']),
            'Entfernte Systemrechte im Änderungsprotokoll');
    }

    public function test_role_choices_are_grouped_into_profiles_and_roles_sorted_by_app(): void
    {
        $this->appRole();
        $other = App::query()->create(['name' => ['de' => 'Archiv'], 'prefix' => 'arc', 'sort_order' => 99, 'is_active' => true]);
        Role::query()->create(['name' => 'zweit-rolle', 'guard_name' => 'web', 'app_id' => $other->id]);
        $app = $this->saftApp->displayName();

        $options = Role::groupedChoices();

        $this->assertSame([__('roles.profiles.plural'), __('roles.plural')], array_keys($options));
        $this->assertSame([User::ROLE_DEFAULT => User::ROLE_DEFAULT], $options[__('roles.profiles.plural')]);
        // Nach App-Name, dann Rollenname: „Archiv“ vor der Test-App.
        $this->assertSame(['zweit-rolle' => 'zweit-rolle (Archiv)', 'vertrieb' => 'vertrieb ('.$app.')'], $options[__('roles.plural')]);
        $this->assertSame(__('roles.profiles.plural').': '.User::ROLE_DEFAULT.' · '.__('roles.plural').': zweit-rolle (Archiv)', Role::groupedText(Role::query()->whereIn('name', [User::ROLE_DEFAULT, 'zweit-rolle'])->get()));
    }
}
