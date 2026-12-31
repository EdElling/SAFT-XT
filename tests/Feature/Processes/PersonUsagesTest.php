<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\DataPermissions;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\RelationManagers\PersonUsagesRelationManager;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Processes\FixedRecipients;
use App\Processes\PersonUsage;
use App\Processes\ProcessUsages;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Nutzungen einer Person als fest gewählter Empfänger (`to.users`, B-292, ARCHITECTURE Nr. 114): Erhebung, Reiter am
 * Benutzer, Hinweise vor dem Wegfall, Namen nur mit Recht auf die Prozesse der App.
 */
final class PersonUsagesTest extends RuleTestCase
{
    private User $anna;

    private User $ben;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');

        $this->anna = $this->member('Anna Muster');
        $this->ben = $this->member('Ben Beispiel');
    }

    private function member(string $name): User
    {
        $role = Role::query()->create(['name' => 'Rolle '.$name, 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $role->givePermissionTo([DataPermissions::name('anmeldungen', 'view'), ...self::dataRights('view')]);

        return User::factory()->create(['name' => $name])->assignRole($role);
    }

    /**
     * @param  array<string, mixed>  $to
     * @return array<string, mixed>
     */
    private function document(string $key, array $to, string $command = 'notify'): array
    {
        return $this->rule($key, ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => $command, 'to' => $to, ($command === 'mail' ? 'subject' : 'title') => ['de' => 'Neu {{name}}']],
        ], phase: 'after');
    }

    /** @return list<PersonUsage> */
    private function usages(User $person): array
    {
        return app(ProcessUsages::class)->ofPeople([$person->id])[$person->id];
    }

    /** Benutzerverwaltung ohne Rechte auf Prozesse. */
    private function userAdmin(string ...$more): User
    {
        $profile = Role::query()->create(['name' => 'Benutzerverwaltung', 'guard_name' => 'web']);
        $profile->givePermissionTo(['users.view', 'users.update', 'users.delete', ...$more]);

        return User::factory()->create()->assignRole($profile);
    }

    public function test_it_finds_current_and_draft_versions_and_tells_who_is_the_only_recipient(): void
    {
        $both = $this->defineRule($this->document('beide', ['users' => [$this->anna->id, $this->ben->id]]));
        $this->defineRule($this->document('mit_rolle', ['role' => 'Rolle Ben Beispiel', 'users' => [$this->anna->id]], 'mail'));
        $mail = $this->defineRule($this->document('nur_anna', ['users' => [$this->anna->id]], 'mail'));
        $this->defineRule($this->document('mit_adresse', ['address' => 'a@example.org', 'users' => [$this->anna->id]], 'mail'));
        $draft = $this->defineRule($this->document('entwurf', ['users' => [$this->ben->id]]));
        ProcessVersion::query()->create(['process_definition_id' => $draft->id, 'version' => 2, 'definition' => $this->document('entwurf', ['users' => [$this->anna->id]])]);

        $usages = collect($this->usages($this->anna))->keyBy(static fn (PersonUsage $u): string => (string) $u->usage->definition?->key);

        $this->assertSame(['beide', 'mit_rolle', 'nur_anna', 'mit_adresse', 'entwurf'], $usages->keys()->all());
        $this->assertSame(['nur_anna'], $usages->filter->sole()->keys()->all());
        $this->assertTrue($usages['nur_anna']->blocksSaving());
        $this->assertSame([ProcessUsages::DRAFT => [2]], $usages['entwurf']->usage->roles);
        $this->assertSame([ProcessUsages::CURRENT => [1]], $usages['beide']->usage->roles);

        // Fallen beide zusammen weg, bleibt auch dort niemand; eine Nachricht hält aber kein Speichern auf.
        $together = collect(app(ProcessUsages::class)->ofPeople([$this->anna->id, $this->ben->id])[$this->anna->id])
            ->first(static fn (PersonUsage $u): bool => $u->usage->definition?->is($both) ?? false);
        $this->assertTrue($together->sole());
        $this->assertFalse($together->blocksSaving());

        $this->anna->update(['is_active' => false]);
        $gone = collect($this->usages($this->anna))->first(static fn (PersonUsage $u): bool => $u->usage->definition?->is($mail) ?? false);
        $this->assertFalse($gone->receives());
        $this->assertTrue($gone->sole());
    }

    public function test_a_run_with_a_recipient_inside_nested_steps_is_found(): void
    {
        $run = $this->dunning();
        $run['steps'][2]['do'][1]['then'][0]['to'] = ['users' => [$this->anna->id]];
        $this->define($run);

        $usages = $this->usages($this->anna);

        $this->assertCount(1, $usages);
        $this->assertSame('rechnungen', $usages[0]->places[0]->table?->name);
        $this->assertTrue($usages[0]->sole());
        $this->assertFalse($usages[0]->blocksSaving());
    }

    public function test_the_tab_names_definitions_only_for_those_who_manage_the_processes(): void
    {
        $definition = $this->defineRule($this->document('melden', ['users' => [$this->anna->id]]));
        $tab = fn () => Livewire::test(PersonUsagesRelationManager::class, ['ownerRecord' => $this->anna, 'pageClass' => EditUser::class]);

        $this->actingAs($this->admin);
        $tab()->assertSee($definition->displayName())->assertSee(__('users.usages.sole'));

        $this->actingAs($this->userAdmin());
        $tab()->assertDontSee($definition->displayName())
            ->assertSee(trans_choice('users.usages.hidden', 1, ['count' => 1]))
            ->assertDontSee(__('users.usages.sole'));
    }

    public function test_deactivating_in_the_form_warns_before_saving(): void
    {
        $this->defineRule($this->document('melden', ['users' => [$this->anna->id]], 'mail'));
        $this->actingAs($this->admin);

        Livewire::test(EditUser::class, ['record' => $this->anna->getRouteKey()])
            ->assertDontSee(__('users.usages.hint.heading'))
            ->fillForm(['is_active' => false])
            ->assertSee(__('users.usages.hint.heading'))
            ->assertSee('Datensätze lassen sich danach nicht mehr speichern')
            ->call('save')->assertHasNoFormErrors();

        $this->assertFalse($this->anna->refresh()->is_active);
    }

    public function test_deleting_warns_and_still_deletes(): void
    {
        $definition = $this->defineRule($this->document('melden', ['users' => [$this->anna->id, $this->ben->id]]));
        $this->actingAs($this->userAdmin());

        Livewire::test(EditUser::class, ['record' => $this->anna->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(__('users.usages.hint.heading'))
            ->assertMountedActionModalDontSee($definition->displayName())
            ->callMountedAction();
        $this->assertSoftDeleted($this->anna);

        $this->actingAs($this->admin);
        $other = User::factory()->create(['name' => 'Olga Ohne']);
        Livewire::test(ListUsers::class)
            ->selectTableRecords([$this->ben->id, $other->id])
            ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertMountedActionModalSee('Ben Beispiel: bekommt danach nichts mehr aus')
            ->callMountedAction();
        $this->assertSoftDeleted($this->ben);
        $this->assertSoftDeleted($other);
    }

    public function test_removing_a_member_warns_only_if_the_person_really_drops_out(): void
    {
        $this->defineRule($this->document('melden', ['users' => [$this->anna->id]]));
        $role = $this->anna->roles()->firstOrFail();
        $this->actingAs($this->admin);
        $open = fn () => Livewire::test(MembersRelationManager::class, ['ownerRecord' => $role, 'pageClass' => EditRole::class])
            ->mountAction(TestAction::make(DetachAction::class)->table($this->anna));

        $open()->assertMountedActionModalSee(__('users.usages.hint.heading'));

        // Eine zweite Rolle hält die Person in der App und lässt sie die Tabelle sehen.
        $this->anna->assignRole('Rolle Ben Beispiel');
        $open()->assertMountedActionModalDontSee(__('users.usages.hint.heading'));
    }

    public function test_a_role_manager_learns_nothing_about_other_apps(): void
    {
        $this->defineRule($this->document('melden', ['users' => [$this->anna->id]]));
        $foreign = App::query()->create(['name' => ['de' => 'Fremde'], 'prefix' => 'fre', 'sort_order' => 90, 'is_active' => true]);
        $role = Role::query()->create(['name' => 'fremd', 'guard_name' => 'web', 'app_id' => $foreign->id]);
        $this->anna->assignRole($role);
        $this->actingAs($this->admin);

        Livewire::test(MembersRelationManager::class, ['ownerRecord' => $role, 'pageClass' => EditRole::class])
            ->mountAction(TestAction::make(DetachAction::class)->table($this->anna))
            ->assertMountedActionModalDontSee(__('users.usages.hint.heading'));
    }

    public function test_changing_roles_in_the_form_reports_the_loss_after_saving(): void
    {
        $this->defineRule($this->document('melden', ['users' => [$this->anna->id]]));
        $this->actingAs($this->admin);

        Livewire::test(EditUser::class, ['record' => $this->anna->getRouteKey()])->call('save')
            ->assertNotNotified(__('users.usages.hint.lost', ['name' => 'Anna Muster']));
        Livewire::test(EditUser::class, ['record' => $this->anna->getRouteKey()])
            ->fillForm(['roles' => []])->call('save')
            ->assertNotified(__('users.usages.hint.lost', ['name' => 'Anna Muster']));
    }

    public function test_a_trashed_person_keeps_the_name(): void
    {
        $this->anna->delete();

        $this->assertSame(['Anna Muster'], app(FixedRecipients::class)->gone([$this->anna->id], (int) $this->rulesTable()->app_id, $this->rulesTable()));
        $this->assertInstanceOf(ProcessDefinition::class, $this->defineRule($this->document('melden', ['users' => [$this->anna->id]])));
    }
}
