<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Auth\RoleSimulation;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\RowAccess\RowAccess;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\Usages\TableUsage;
use App\DynamicData\Usages\TableUsages;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Dienst RowAccess (B-020 Z2a, ARCHITECTURE Nr. 37/39): Oder über Rollen, Klammerung sehen ∧ ändern, Super-Admin,
 * Ansicht als Rolle, Schlüssel je Person, zu bei Fehler; Verwendungen von Feldern in Einschränkungen. Noch ohne
 * Wirkung auf Lesestellen: die Regel wird hier direkt an eine Abfrage gehängt.
 */
class RowAccessTest extends DynamicDataTestCase
{
    private CustomTable $kurse;

    private CustomTable $lektionen;

    private CustomTable $anmeldungen;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->kurse = $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'archiviert']]]],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user'],
        ]);
        $this->lektionen = $this->service()->createTable(['name' => 'lektionen', 'label' => 'Lektionen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'thema', 'label' => 'Thema', 'type' => 'string'],
        ]);
        $this->anmeldungen = $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'teilnehmer', 'label' => 'Teilnehmer', 'type' => 'user'],
        ]);

        foreach (['a' => ['offen', 1], 'b' => ['offen', 5], 'c' => ['archiviert', 5], 'd' => ['archiviert', 1]] as $key => [$status, $stufe]) {
            $this->ids[$key] = $this->record($this->kurse, ['titel' => $key, 'status' => $status, 'stufe' => $stufe]);
        }
    }

    /** @param  array<string, mixed>  $values */
    private function record(CustomTable $table, array $values): int
    {
        $record = DynamicRecord::forTable($table);
        $record->forceFill($values)->save();

        return (int) $record->getKey();
    }

    /** @param  list<string>  $actions */
    private function role(string $name, CustomTable $table, array $actions, ?string $view = null, ?string $change = null): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
        $role->givePermissionTo(array_map(static fn (string $action): string => DataPermissions::name($table->name, $action), $actions));

        if ($view !== null || $change !== null) {
            $this->restrict($role, $table, $view, $change);
        }

        return $role;
    }

    private function restrict(Role $role, CustomTable $table, ?string $view, ?string $change = null): RowRestriction
    {
        $fresh = app(CustomTableLookup::class)->byName($table->name);
        $analyzer = app(RowFilterAnalyzer::class);

        return RowRestriction::query()->updateOrCreate(['role_id' => $role->id, 'custom_table_id' => $table->id], [
            'view_filter' => $view === null ? null : $analyzer->compile($view, $fresh),
            'change_filter' => $change === null ? null : $analyzer->compile($change, $fresh),
        ]);
    }

    /** @return list<string> Titel der zugelassenen Kurse */
    private function allowed(string $action = 'view', ?CustomTable $table = null, string $column = 'titel'): array
    {
        $table ??= $this->kurse;
        $model = DynamicRecord::forTable($table);
        $query = $model->newQuery();
        app(RowAccess::class)->rule($table, $action)->apply($query, $model->getTable(), 'id');

        return $query->orderBy('id')->pluck($column)->map(static fn (mixed $v): string => (string) $v)->all();
    }

    private function person(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->assignRole($roles);
        Auth::setUser($user->fresh());

        return $user;
    }

    public function test_roles_are_combined_with_or_and_a_role_without_restriction_allows_all(): void
    {
        $offen = $this->role('Offen', $this->kurse, ['view'], "status = 'offen'");
        $hoch = $this->role('Hoch', $this->kurse, ['view'], 'stufe > 3');
        $this->person($offen, $hoch);

        $this->assertSame(['a', 'b', 'c'], $this->allowed());

        $this->person($offen, $this->role('Alle', $this->kurse, ['view']));
        $this->assertSame(['a', 'b', 'c', 'd'], $this->allowed());
    }

    public function test_without_permission_nothing_and_without_person_everything(): void
    {
        $this->person($this->role('Andere', $this->lektionen, ['view']));
        $this->assertSame([], $this->allowed());

        Auth::logout();
        $this->assertSame(['a', 'b', 'c', 'd'], $this->allowed(), 'ohne Person ist der Scope aus (Nr. 37)');
    }

    public function test_changing_brackets_view_and_change_per_role(): void
    {
        // Rolle A darf ändern, wo status offen und stufe > 3; Rolle B sieht alles, darf aber nicht ändern (Nr. 39).
        $a = $this->role('A', $this->kurse, ['view', 'update'], "status = 'offen'", 'stufe > 3');
        $b = $this->role('B', $this->kurse, ['view']);
        $this->person($a, $b);

        $this->assertSame(['a', 'b', 'c', 'd'], $this->allowed('view'));
        $this->assertSame(['b'], $this->allowed('update'));
        $this->assertSame([], $this->allowed('delete'));
    }

    public function test_super_admin_sees_all_and_the_simulation_applies_restrictions_without_user(): void
    {
        $role = $this->role('Verantwortliche', $this->kurse, ['view'], 'verantwortlich = user() or stufe = 5');
        $admin = $this->superAdmin();
        DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify('kurse'))->where('id', $this->ids['a'])->update(['verantwortlich' => $admin->id]);
        Auth::setUser($admin);

        $this->assertSame(['a', 'b', 'c', 'd'], $this->allowed());

        // Ansicht als Rolle ohne Person: user() ist leer (Z2a-g), es bleibt stufe = 5.
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id]));
        $this->assertSame(['b', 'c'], $this->allowed());

        // Ansicht als Rolle und Person (Z2d): user() ist die gewählte Person, der Schlüssel wechselt mit.
        $anna = User::factory()->create();
        DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify('kurse'))->where('id', $this->ids['d'])->update(['verantwortlich' => $anna->id]);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id], (int) $anna->id));
        $this->assertSame(['b', 'c', 'd'], $this->allowed());
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id], (int) $admin->id));
        $this->assertSame(['a', 'b', 'c'], $this->allowed());
        $this->assertSame([], app(RowAccess::class)->restrictingRoles($this->lektionen), 'Ohne Recht auf die Tabelle kein Hinweis.');
        $this->assertSame(['Verantwortliche'], app(RowAccess::class)->restrictingRoles($this->kurse));
    }

    public function test_rule_for_a_given_person_follows_her_roles_without_changing_the_login(): void
    {
        $admin = $this->superAdmin();
        Auth::setUser($admin);
        $anna = User::factory()->create();
        $this->person($this->role('Offene', $this->kurse, ['view'], "status = 'offen'"));
        Auth::setUser($admin);
        DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify('kurse'))->where('id', $this->ids['a'])->update(['verantwortlich' => $anna->id]);
        $lehrer = Role::query()->create(['name' => 'Lehrer', 'guard_name' => 'web']);
        $lehrer->givePermissionTo(DataPermissions::name('kurse', 'view'));
        $this->restrict($lehrer, $this->kurse, "status = 'offen'");
        $anna->assignRole($lehrer);
        $analyzer = app(RowFilterAnalyzer::class);

        // user() ist Anna; master() auf Kurse folgt Annas Rollen (nur offene Kurse).
        $model = DynamicRecord::forTable($this->kurse);
        $query = $model->newQuery();
        app(RowAccess::class)->ruleForPerson($anna->fresh(), $this->kurse, $analyzer->compile('verantwortlich = user()', $this->kurse))->apply($query, $model->getTable(), 'id');
        $this->assertSame(['a'], $query->pluck('titel')->all());

        $this->record($this->lektionen, ['kurs' => $this->ids['a'], 'thema' => 'A1']);
        $this->record($this->lektionen, ['kurs' => $this->ids['c'], 'thema' => 'C1']);
        $model = DynamicRecord::forTable($this->lektionen);
        $query = $model->newQuery();
        app(RowAccess::class)->ruleForPerson($anna->fresh(), $this->lektionen, $analyzer->compile('master(kurs)', $this->lektionen))->apply($query, $model->getTable(), 'id');
        $this->assertSame(['A1'], $query->pluck('thema')->all());
        $this->assertSame($admin->id, Auth::id(), 'Die Anmeldung bleibt.');
    }

    public function test_two_people_in_one_process_get_their_own_rows(): void
    {
        $role = $this->role('Verantwortliche', $this->kurse, ['view'], 'verantwortlich = user()');
        $anna = User::factory()->create()->assignRole($role);
        $ben = User::factory()->create()->assignRole($role);
        $table = app(DynamicDataNamespace::class)->qualify('kurse');
        DB::connection('app_data')->table($table)->where('id', $this->ids['a'])->update(['verantwortlich' => $anna->id]);
        DB::connection('app_data')->table($table)->where('id', $this->ids['b'])->update(['verantwortlich' => $ben->id]);

        Auth::setUser($anna);
        $this->assertSame(['a'], $this->allowed());
        Auth::setUser($ben);
        $this->assertSame(['b'], $this->allowed());
        Auth::setUser($anna);
        $this->assertSame(['a'], $this->allowed());
    }

    public function test_an_invalid_restriction_closes_only_its_role(): void
    {
        $kaputt = $this->role('Kaputt', $this->kurse, ['view']);
        RowRestriction::query()->create(['role_id' => $kaputt->id, 'custom_table_id' => $this->kurse->id, 'view_filter' => ['op' => '=', 'left' => ['field_id' => 999999], 'right' => ['num' => '1']]]);
        $this->person($kaputt);
        $this->assertSame([], $this->allowed());

        $this->person($kaputt, $this->role('Hoch', $this->kurse, ['view'], 'stufe > 3'));
        $this->assertSame(['b', 'c'], $this->allowed());
    }

    public function test_master_follows_the_restrictions_of_all_roles_of_the_person(): void
    {
        $lektionA = $this->record($this->lektionen, ['kurs' => $this->ids['a'], 'thema' => 'A']);
        $this->record($this->lektionen, ['kurs' => $this->ids['c'], 'thema' => 'C']);
        $this->record($this->lektionen, ['thema' => 'ohne']);
        $role = $this->role('Lehrperson', $this->kurse, ['view'], "status = 'offen' and stufe = 1");
        $role->givePermissionTo(DataPermissions::name('lektionen', 'view'));
        $this->restrict($role, $this->lektionen, 'master(kurs)');
        $this->person($role);

        $this->assertSame(['A'], $this->allowed('view', $this->lektionen, 'thema'));
        $this->assertSame((string) $lektionA, (string) DynamicRecord::forTable($this->lektionen)->newQuery()->where('thema', 'A')->value('id'));
    }

    public function test_restrictions_are_read_once_per_key_and_flushed_on_save(): void
    {
        $role = $this->role('Offen', $this->kurse, ['view'], "status = 'offen'");
        $role->givePermissionTo(DataPermissions::name('lektionen', 'view'));
        $this->person($role);
        $access = app(RowAccess::class);

        DB::enableQueryLog();
        $access->rule($this->kurse);
        $access->rule($this->lektionen);
        $access->rule($this->kurse, 'export');
        $reads = collect(DB::getQueryLog())->filter(static fn (array $q): bool => str_contains($q['query'], 'row_restrictions'))->count();
        DB::disableQueryLog();

        $this->assertSame(1, $reads);

        $this->restrict($role, $this->kurse, 'stufe = 5');
        $this->assertSame(['b', 'c'], $this->allowed());
    }

    public function test_restrictions_are_logged_and_go_with_role_and_table(): void
    {
        $admin = $this->superAdmin();
        Auth::setUser($admin);
        $role = $this->role('Offen', $this->kurse, ['view'], "status = 'offen'");
        $restriction = RowRestriction::query()->where('role_id', $role->id)->sole();

        $entry = Activity::query()->where('subject_type', $restriction->getMorphClass())->where('subject_id', $restriction->id)->sole();
        $this->assertSame($admin->id, (int) $entry->causer_id);

        // Beide leer: die Zeile entfällt.
        $restriction->update(['view_filter' => null]);
        $this->assertSame(0, RowRestriction::query()->count());

        $this->restrict($role, $this->kurse, "status = 'offen'");
        $role->delete();
        $this->assertSame(0, RowRestriction::query()->count());
    }

    public function test_fields_used_in_restrictions_cannot_be_removed_deactivated_or_changed_in_type(): void
    {
        $role = $this->role('Lehrperson', $this->lektionen, ['view'], 'kurs.stufe = 1');
        $stufe = $this->kurse->fields()->where('name', 'stufe')->firstOrFail();
        $kurs = $this->lektionen->fields()->where('name', 'kurs')->firstOrFail();
        $message = __('tables.errors.used_in_row_restriction', ['name' => 'stufe', 'restriction' => 'Lehrperson › lektionen']);

        foreach ([
            fn () => $this->service()->updateField($stufe, ['is_active' => false]),
            fn () => $this->service()->updateField($stufe, ['type' => 'decimal']),
        ] as $change) {
            try {
                $change();
                $this->fail('nicht gesperrt');
            } catch (BusinessRuleException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        // Entfernen: Ein inaktives Feld kommt nur über einen älteren Baum in eine Einschränkung.
        $alt = $this->service()->addField($this->kurse, ['name' => 'alt', 'label' => 'Alt', 'type' => 'integer']);
        $this->service()->updateField($alt, ['is_active' => false]);
        $this->restrict($role, $this->kurse, null)->forceFill(['view_filter' => ['op' => '=', 'left' => ['field_id' => $alt->id], 'right' => ['num' => '1']]])->save();

        try {
            $this->service()->dropField($alt->fresh(), 'alt');
            $this->fail('Entfernen nicht gesperrt');
        } catch (BusinessRuleException $e) {
            $this->assertSame(__('tables.errors.used_in_row_restriction', ['name' => 'alt', 'restriction' => 'Lehrperson › kurse']), $e->getMessage());
        }

        $this->expectExceptionMessage(__('tables.errors.used_in_row_restriction', ['name' => 'kurs', 'restriction' => 'Lehrperson › lektionen']));
        $this->service()->createTable(['name' => 'themen', 'label' => 'Themen'], [['name' => 'titel', 'label' => 'Titel', 'type' => 'string']]);
        $this->service()->updateField($kurs, ['options' => [...$kurs->optionsArray(), 'table' => 'themen']]);
    }

    public function test_renaming_is_free_and_the_restriction_keeps_working(): void
    {
        $role = $this->role('Lehrperson', $this->lektionen, ['view'], 'kurs.stufe = 1');
        $this->record($this->lektionen, ['kurs' => $this->ids['a'], 'thema' => 'A']);
        $this->record($this->lektionen, ['kurs' => $this->ids['b'], 'thema' => 'B']);
        $this->service()->updateField($this->kurse->fields()->where('name', 'stufe')->firstOrFail(), ['name' => 'niveau']);
        $this->person($role);

        $this->assertSame(['A'], $this->allowed('view', $this->lektionen, 'thema'));
        $this->assertSame('kurs.niveau = 1', RowFilterTree::print((array) RowRestriction::query()->sole()->view_filter));
    }

    public function test_tables_used_in_exists_cannot_be_dropped_and_appear_in_usages(): void
    {
        $this->role('Teilnehmende', $this->kurse, ['view'], 'exists(anmeldungen, teilnehmer = user())');
        $usages = collect(app(TableUsages::class)->of($this->anmeldungen))->where('area', TableUsage::ROW_RESTRICTION)->values();

        $this->assertCount(1, $usages);
        $this->assertSame('Teilnehmende › kurse', $usages[0]->name);
        $this->assertSame(__('tables.usages.row_restriction_other'), $usages[0]->detail);
        $this->assertSame(__('tables.usages.row_restriction_own'), collect(app(TableUsages::class)->of($this->kurse))->firstWhere('area', TableUsage::ROW_RESTRICTION)?->detail);

        $this->service()->updateTable($this->anmeldungen, ['is_active' => false]);
        $this->expectExceptionMessage(__('tables.errors.table_used_in_row_restriction', ['name' => 'anmeldungen', 'restriction' => 'Teilnehmende › kurse']));
        $this->service()->dropTable($this->anmeldungen->fresh(), 'anmeldungen');
    }

    public function test_dropping_the_restricted_table_removes_its_restrictions(): void
    {
        $this->role('Lehrperson', $this->lektionen, ['view'], 'kurs.stufe = 1');
        $this->service()->updateTable($this->lektionen, ['is_active' => false]);
        $this->service()->dropTable($this->lektionen->fresh(), 'lektionen');

        $this->assertSame(0, RowRestriction::query()->count());
    }
}
