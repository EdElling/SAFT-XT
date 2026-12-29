<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Apps\GrantablePermissions;
use App\Filament\Pages\AutomationRightsPage;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessGroups\Pages\EditProcessGroup;
use App\Filament\Resources\ProcessGroups\Tables\ProcessGroupsTable;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\App;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessVersion;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Processes\EffectTargets;
use App\Processes\HumanTasks;
use App\Processes\Overview\AutomationRights;
use App\Processes\Overview\AutomationTiles;
use App\Processes\ProcessGroupKeys;
use App\Processes\ProcessPermissions;
use App\Processes\StartRoles;
use App\Processes\StartSource;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/**
 * Startrecht je Gruppe, Pflege von beiden Seiten und Matrix „Wer darf was“ (B-273 W4, ARCHITECTURE Nr. 108,
 * WORKFLOWS.md §6 Punkte 1–3, Fragen 4 und 5).
 */
final class AutomationStartRightsTest extends ProcessTestCase
{
    private App $saftApp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->saftApp = App::query()->findOrFail($this->table()->app_id);
        $this->admin->forceFill(['current_app_id' => $this->saftApp->id])->save();
    }

    private function group(string $de = 'Fakturierung'): ProcessGroup
    {
        return ProcessGroup::query()->create(['app_id' => $this->saftApp->id, 'name' => ['de' => $de], 'sort_order' => 1]);
    }

    private function role(string $name, array $permissions = []): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web', 'app_id' => $this->saftApp->id]);
        $role->givePermissionTo($permissions);

        return $role;
    }

    private function member(Role $role): User
    {
        $user = User::factory()->create(['current_app_id' => $this->saftApp->id])->assignRole($role);

        return $user->refresh();
    }

    public function test_group_right_adds_to_the_right_per_definition(): void
    {
        $group = $this->group();
        $inGroup = $this->define($this->dunning());
        $inGroup->update(['process_group_id' => $group->id]);
        $outside = $this->define($this->dunning(['key' => 'aussen']));
        $other = $this->group('Zahlungen');

        $viaGroup = $this->member($this->role('Sekretariat', [$group->startPermission()]));
        $both = $this->member($this->role('Leitung', [$group->startPermission(), $outside->runPermission()]));
        $foreign = $this->member($this->role('Kasse', [$other->startPermission()]));

        $this->assertTrue(ProcessPermissions::canStart($viaGroup, $inGroup));
        $this->assertSame(StartSource::Group, ProcessPermissions::startSource($viaGroup, $inGroup));
        $this->assertFalse(ProcessPermissions::canStart($viaGroup, $outside), 'Das Gruppenrecht gilt nur in der Gruppe.');
        $this->assertSame([$inGroup->id], ProcessPermissions::startableIds($viaGroup));
        $this->assertSame(StartSource::Direct, ProcessPermissions::startSource($both, $outside), 'Additiv: das Recht je Definition bleibt.');
        $this->assertFalse(ProcessPermissions::canStart($foreign, $inGroup));
        $this->assertSame(StartSource::Manage, ProcessPermissions::startSource($this->member($this->role('Verwaltung', [ProcessPermissions::MANAGE])), $outside));

        // Verlässt die Definition die Gruppe, entfällt das geerbte Recht.
        $inGroup->update(['process_group_id' => null]);
        $this->assertFalse(ProcessPermissions::canStart($viaGroup, $inGroup->refresh()));
    }

    public function test_group_right_lives_and_dies_with_the_group(): void
    {
        $group = $this->group();
        $name = $group->startPermission();
        $this->assertTrue(Permission::query()->where('name', $name)->exists());

        $group->update(['name' => ['de' => 'Rechnungswesen']]);
        $this->assertSame($name, $group->refresh()->startPermission(), 'Umbenennen ändert den Schlüssel nicht.');

        $role = $this->role('Sekretariat', [$name]);
        $this->assertStringContainsString('Sekretariat', ProcessGroupsTable::deleteHint($group, 0));
        $this->assertStringContainsString(__('automation.groups.permission', ['name' => 'Rechnungswesen']), ProcessGroupsTable::deleteHint($group, 0));

        $group->delete();

        $this->assertFalse(Permission::query()->where('name', $name)->exists());
        $this->assertSame([], $role->refresh()->permissions->pluck('name')->all());
    }

    public function test_group_right_is_grantable_only_in_its_app_and_labelled_in_the_role_form(): void
    {
        $group = $this->group();
        $shop = App::query()->create(['name' => ['de' => 'Shop'], 'prefix' => 'shop', 'sort_order' => 2]);

        $this->assertSame([$group->startPermission()], GrantablePermissions::filter([$group->startPermission()], $this->saftApp->id, false));
        $this->assertSame([], GrantablePermissions::filter([$group->startPermission()], $shop->id, true));
        $this->assertTrue(RoleForm::appSpecific($group->startPermission()));
        $this->assertSame('Gruppe starten: Fakturierung', RoleForm::label($group->startPermission()));
        $this->assertContains('Gruppe starten: Fakturierung', RoleForm::permissionOptions($this->saftApp->id, true));
    }

    public function test_start_roles_field_writes_the_same_right_as_the_role_form(): void
    {
        $group = $this->group();
        $run = $this->define($this->dunning());
        $run->update(['process_group_id' => $group->id]);
        $office = $this->role('Sekretariat', [$group->startPermission()]);
        $board = $this->role('Leitung');

        Livewire::test(EditProcessDefinition::class, ['record' => $run->uuid])
            ->assertFormFieldExists('start_roles')
            ->assertSee(__('automation.start_roles.via_group', ['group' => 'Fakturierung', 'roles' => 'Sekretariat']))
            ->fillForm(['start_roles' => [(string) $board->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($board->refresh()->hasPermissionTo($run->runPermission()));

        Livewire::test(EditProcessGroup::class, ['record' => $group->uuid])
            ->assertFormSet(['start_roles' => [(string) $office->id]])
            ->fillForm(['start_roles' => [(string) $board->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($office->refresh()->hasPermissionTo($group->startPermission()));
        $this->assertTrue($board->refresh()->hasPermissionTo($group->startPermission()));

        Livewire::test(EditProcessDefinition::class, ['record' => $run->uuid])
            ->fillForm(['start_roles' => []])
            ->call('save');

        $this->assertFalse($board->refresh()->hasPermissionTo($run->runPermission()));
    }

    public function test_without_roles_update_the_start_roles_are_read_only(): void
    {
        $run = $this->define($this->dunning());
        $office = $this->role('Sekretariat', [$run->runPermission()]);
        $manager = $this->member($this->role('Verwaltung', [ProcessPermissions::MANAGE, ...self::dataRights('view', 'update')]));
        $this->actingAs($manager);

        Livewire::test(EditProcessDefinition::class, ['record' => $run->uuid])
            ->assertFormFieldHidden('start_roles')
            ->assertSee(__('automation.start_roles.read_only', ['roles' => 'Sekretariat']));

        StartRoles::sync($manager, $run->runPermission(), $this->saftApp->id, []);
        $this->assertTrue($office->refresh()->hasPermissionTo($run->runPermission()), 'Ohne Rollen: bearbeiten ändert sich nichts.');
    }

    public function test_matrix_shows_where_each_role_may_start_and_is_responsible(): void
    {
        $group = $this->group();
        $run = $this->define($this->dunning());
        $run->update(['process_group_id' => $group->id]);
        $process = $this->approvalProcess('freigabe', 'Buchhaltung');
        $rule = ProcessDefinition::query()->create(['app_id' => $this->saftApp->id, 'key' => 'knopf', 'kind' => 'rule', 'name' => ['de' => 'Knopf']]);
        Permission::findOrCreate($rule->runPermission(), 'web');
        ProcessDefinition::query()->create(['app_id' => $this->saftApp->id, 'key' => 'still', 'kind' => 'rule', 'name' => ['de' => 'Ohne Knopf']]);

        $this->role('Buchhaltung', [$group->startPermission(), $run->runPermission(), $rule->runPermission()]);
        $this->role('Leitung', [ProcessPermissions::MANAGE]);

        $matrix = app(AutomationRights::class)->build($this->saftApp);
        $rows = collect($matrix['sections'])->mapWithKeys(static fn (array $section): array => [$section['title'] => collect($section['rows'])->keyBy(static fn (array $row): string => $row['definition']->key)]);

        $this->assertSame([['name' => 'Buchhaltung', 'manages' => false], ['name' => 'Leitung', 'manages' => true]], $matrix['roles']);
        $this->assertSame(['Fakturierung', __('automation.other'), __('automation.rights.buttons')], $rows->keys()->all());
        $this->assertSame([StartSource::Direct, StartSource::Group], $rows['Fakturierung']['mahnlauf']['cells'][0]['start']);
        $this->assertSame([StartSource::Manage], $rows['Fakturierung']['mahnlauf']['cells'][1]['start']);
        $this->assertSame([[], true], [$rows[__('automation.other')]['freigabe']['cells'][0]['start'], $rows[__('automation.other')]['freigabe']['cells'][0]['task']]);
        $this->assertFalse($rows[__('automation.other')]['freigabe']['cells'][1]['task']);
        $this->assertSame([['command' => 'notify', 'table' => null]], $rows[__('automation.other')]['freigabe']['effect']);
        $this->assertSame(['knopf'], $rows[__('automation.rights.buttons')]->keys()->all(), 'Regeln nur mit Knopf.');
        $this->assertSame([StartSource::Direct], $rows[__('automation.rights.buttons')]['knopf']['cells'][0]['start']);

        $this->actingAs($this->admin);
        $this->get(AutomationRightsPage::getUrl())->assertOk()
            ->assertSee('data-rights-row="mahnlauf"', false)->assertSee('data-rights-start="group"', false)
            ->assertSee('data-rights-task', false)->assertSee(__('automation.rights.manages'))
            ->assertSee('color: var(--info-600)', false);
        // Befehle ohne eigene Bezeichnung der Wirkung tragen die des Befehlskatalogs.
        $this->assertSame('Dokument erzeugen (document.generate)', ProcessDefinitionForm::effectLabel(['command' => 'document.generate', 'table' => null], new EffectTargets($this->saftApp->id)));
        $this->assertSame($process->id, $rows[__('automation.other')]['freigabe']['definition']->id);
    }

    /** B-305: Die Wirkung nennt Prozess, Auswertung, Menüeintrag, Arbeit und Tabelle beim Namen; Ziele anderer Apps bleiben Schlüssel. */
    public function test_effect_names_its_targets_within_the_app(): void
    {
        ProcessDefinition::query()->create(['app_id' => $this->saftApp->id, 'key' => 'zahlung_ueberwachen', 'kind' => 'process', 'name' => ['de' => 'Zahlung überwachen']]);
        $report = Report::query()->create(['name' => 'Offene Posten', 'app_id' => $this->saftApp->id, 'owner_id' => $this->admin->id, 'is_shared' => true, 'definition' => ['base' => $this->table()->id]]);
        $menu = Menu::query()->create(['app_id' => $this->saftApp->id, 'label' => ['de' => 'Berichte']]);
        $entries = [
            ['command' => 'process.start', 'table' => 'zahlung_ueberwachen'],
            ['command' => 'report.run', 'table' => (string) $report->uuid],
            ['command' => 'menu.update', 'table' => (string) $menu->uuid],
            ['command' => 'work.start', 'table' => 'unbekannt'],
            ['command' => 'record.update', 'table' => 'rechnungen'],
            ['command' => 'notify', 'table' => null],
        ];
        $names = static fn (?int $appId): array => array_map((new EffectTargets($appId))->name(...), $entries);

        $this->assertSame(['Zahlung überwachen', 'Offene Posten', 'Berichte', 'unbekannt', $this->table()->label, null], $names($this->saftApp->id));
        $this->assertSame(['zahlung_ueberwachen', (string) $report->uuid, (string) $menu->uuid], array_slice($names($this->saftApp->id + 1), 0, 3));

        $this->define($this->dunning(['key' => 'starter', 'kind' => 'process', 'params' => [], 'effect' => [['command' => 'process.start', 'process' => 'zahlung_ueberwachen']], 'steps' => []]), approve: false)
            ->versions()->first()->process_definition->forceFill(['current_version' => 1])->save();
        $this->actingAs($this->admin)->get(AutomationRightsPage::getUrl())->assertOk()->assertSee('Zahlung überwachen (process.start)');
    }

    public function test_matrix_is_open_to_managers_monitors_and_role_readers_only(): void
    {
        $run = $this->define($this->dunning());

        $this->actingAs($this->member($this->role('Start', [$run->runPermission(), ...self::dataRights('view')])));
        $this->get(AutomationRightsPage::getUrl())->assertForbidden();

        $this->actingAs($this->member($this->role('Rollen', ['roles.view'])));
        $this->get(AutomationRightsPage::getUrl())->assertOk()->assertSee('data-rights-matrix', false);

        $this->actingAs($this->member($this->role('Aufsicht', [ProcessPermissions::MONITOR])));
        $this->get(AutomationRightsPage::getUrl())->assertOk();
    }

    public function test_matrix_shows_an_empty_state_without_definitions(): void
    {
        $this->get(AutomationRightsPage::getUrl())->assertOk()->assertSee(__('automation.rights.empty'));
    }

    public function test_matrix_and_overview_queries_do_not_grow_with_the_number_of_definitions(): void
    {
        $group = $this->group();
        $person = $this->member($this->role('Sekretariat', [$group->startPermission(), ...self::dataRights('view', 'update')]));
        $this->role('Leitung', [ProcessPermissions::MANAGE]);
        $count = function (callable $work): int {
            app()->forgetInstance(HumanTasks::class);
            app()->forgetInstance(ProcessGroupKeys::class);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $work();
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };
        $matrix = fn (): array => app(AutomationRights::class)->build($this->saftApp);
        $board = fn (): mixed => app(AutomationTiles::class)->board($person, $this->saftApp);

        $this->define($this->dunning())->update(['process_group_id' => $group->id]);
        $count($matrix);
        $count($board);
        [$fewMatrix, $fewBoard] = [$count($matrix), $count($board)];

        foreach (['zwei', 'drei', 'vier', 'fuenf'] as $key) {
            $this->define($this->dunning(['key' => $key]))->update(['process_group_id' => $group->id]);
        }

        $this->assertCount(5, app(AutomationTiles::class)->board($person, $this->saftApp)->sections[0]['tiles']);
        $this->assertSame($fewMatrix, $count($matrix));
        $this->assertSame($fewBoard, $count($board));
    }

    /** Prozess mit einer Aufgabe an $role in einem verschachtelten Zweig, freigegebene Version 1 (nur das Dokument zählt). */
    private function approvalProcess(string $key, string $role): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->saftApp->id, 'key' => $key, 'kind' => 'process', 'name' => ['de' => 'Freigabe']]);
        ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => $key, 'trigger' => ['on' => 'manual'],
            'effect' => [['command' => 'notify']],
            'steps' => [['id' => 'wenn', 'block' => 'if', 'condition' => 'true', 'then' => [
                ['id' => 'ok', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => $role], 'title' => ['de' => 'Freigeben']],
            ]]],
        ]]);
        $definition->forceFill(['current_version' => 1])->saveQuietly();

        return $definition->refresh();
    }
}
