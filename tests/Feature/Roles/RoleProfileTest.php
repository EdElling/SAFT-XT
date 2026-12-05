<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** Rollen ohne App als Profile für alle Apps (B-186, Architekturentscheidung Nr. 35). */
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
        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'leitung', 'app_id' => null])
            ->assertSee(__('roles.form.profile_hint'))
            ->assertSchemaComponentHidden('data-rights')
            ->assertSchemaComponentHidden('menu-entries')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(Role::findByName('leitung')->app_id);

        // Ohne Angabe der App (Seeder, Plugins) gehört eine neue Rolle weiterhin zur einzigen App.
        $this->assertSame($this->saftApp->id, Role::query()->create(['name' => 'ohne-angabe', 'guard_name' => 'web'])->app_id);
    }

    public function test_switching_to_profile_removes_app_rights_and_keeps_general_rights(): void
    {
        $role = $this->appRole();

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->assertDontSee(__('roles.form.profile_removes_rights'))
            ->set('data.app_id', null)
            ->assertSee(__('roles.form.profile_removes_rights'))
            ->call('save')
            ->assertHasNoFormErrors();

        $role->refresh();
        $this->assertTrue($role->isProfile());
        $this->assertSame(['reports.view'], $role->permissions->pluck('name')->all());
        $this->assertSame(0, $role->rowRestrictions()->count());
        $this->assertSame(0, $role->hiddenMenus()->count());
    }

    public function test_copy_without_app_creates_a_profile_with_general_rights_only(): void
    {
        $role = $this->appRole();

        Livewire::test(ListRoles::class)
            ->callAction(TestAction::make('copyRole')->table($role), ['name' => 'profil', 'app_id' => null])
            ->assertHasNoFormErrors();

        $copy = Role::findByName('profil');
        $this->assertNull($copy->app_id);
        $this->assertSame(['reports.view'], $copy->permissions->pluck('name')->all());
        $this->assertSame(0, $copy->rowRestrictions()->count());
        $this->assertSame(0, $copy->hiddenMenus()->count());
    }

    public function test_role_choices_name_the_app(): void
    {
        $this->appRole();

        $options = Role::optionsWithApp();

        $this->assertSame('vertrieb ('.$this->saftApp->name.')', $options['vertrieb']);
        $this->assertSame(User::ROLE_DEFAULT.' ('.__('apps.system').')', $options[User::ROLE_DEFAULT]);
        $this->assertArrayNotHasKey(User::ROLE_SUPER_ADMIN, $options);
    }
}
