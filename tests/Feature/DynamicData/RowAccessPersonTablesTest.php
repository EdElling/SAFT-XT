<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Auth\RoleSimulation;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\RowAccess\RowAccess;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterSummary;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\RowAccess\RowRestrictionUsages;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Personen-Tabellen in Einschränkungen (B-020 Z4, ARCHITECTURE Nr. 77): `me('tabelle')[.feld]` als feste Werte aus dem
 * eigenen Datensatz der Person und `has_role('Name')` als festes Wahr bzw. Falsch.
 */
class RowAccessPersonTablesTest extends DynamicDataTestCase
{
    private CustomTable $mitarbeitende;

    private CustomTable $kunden;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->service()->createTable(['name' => 'regionen', 'label' => 'Regionen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->mitarbeitende = $this->service()->createTable(['name' => 'mitarbeitende', 'label' => 'Mitarbeitende'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
            ['name' => 'gebiet', 'label' => 'Gebiet', 'type' => 'select', 'options' => ['options' => [['value' => 'Nord'], ['value' => 'Süd']]]],
            ['name' => 'region', 'label' => 'Region', 'type' => 'relation', 'options' => ['table' => 'regionen', 'display_field' => 'name']],
            ['name' => 'filiale', 'label' => 'Filiale', 'type' => 'string'],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
        ]);
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string'],
            ['name' => 'gebiet', 'label' => 'Gebiet', 'type' => 'select', 'options' => ['options' => [['value' => 'Nord'], ['value' => 'Süd']]]],
            ['name' => 'region', 'label' => 'Region', 'type' => 'relation', 'options' => ['table' => 'regionen', 'display_field' => 'name']],
            ['name' => 'filiale', 'label' => 'Filiale', 'type' => 'string'],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
            ['name' => 'betreuung', 'label' => 'Betreuung', 'type' => 'relation', 'options' => ['table' => 'mitarbeitende', 'display_field' => 'name']],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user'],
        ]);
        $regionen = $this->table('regionen');
        $this->ids['r_nord'] = $this->record($regionen, ['name' => 'Nord']);
        $this->ids['r_sued'] = $this->record($regionen, ['name' => 'Süd']);

        foreach ([
            'alpha' => ['Nord', 'r_nord', 'Basel'],
            'beta' => ['Süd', 'r_sued', 'Bern'],
            'gamma' => ['Nord', 'r_nord', 'BERN'],
            'delta' => [null, null, null],
        ] as $firma => [$gebiet, $region, $filiale]) {
            $this->ids[$firma] = $this->record($this->kunden, ['firma' => $firma, 'gebiet' => $gebiet, 'region' => $region === null ? null : $this->ids[$region], 'filiale' => $filiale]);
        }
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /** @param  array<string, mixed>  $values */
    private function record(CustomTable $table, array $values): int
    {
        $record = DynamicRecord::forTable($table);
        $record->forceFill($values)->save();

        return (int) $record->getKey();
    }

    /** @param  list<string>  $actions */
    private function role(string $name, ?string $view = null, array $actions = ['view']): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
        $role->givePermissionTo(array_map(fn (string $action): string => DataPermissions::name($this->kunden->name, $action), $actions));

        if ($view !== null) {
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->kunden->id, 'view_filter' => $this->compile($view)]);
        }

        return $role;
    }

    /** @return array<string, mixed> */
    private function compile(string $formula, string $table = 'kunden'): array
    {
        return app(RowFilterAnalyzer::class)->compile($formula, $this->table($table));
    }

    /** @param  array<string, mixed>  $values */
    private function employee(User $user, array $values): int
    {
        return $this->record($this->mitarbeitende, ['benutzer' => $user->id, ...$values]);
    }

    private function person(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->assignRole($roles);
        Auth::setUser($user->fresh());

        return $user;
    }

    /** @return list<string> Firmen, die die Person sieht */
    private function visible(): array
    {
        app(RowAccess::class)->flush();
        $model = DynamicRecord::forTable($this->kunden);
        $query = $model->newQuery()->withoutRowAccess();
        app(RowAccess::class)->rule($this->kunden)->apply($query, $model->getTable(), 'id');

        return $query->orderBy('id')->pluck('firma')->map(static fn (mixed $v): string => (string) $v)->all();
    }

    public function test_me_compares_with_the_values_of_the_own_record(): void
    {
        $role = $this->role('Aussendienst', 'gebiet = me(\'mitarbeitende\').gebiet');
        $anna = $this->person($role);
        $this->assertSame([], $this->visible(), 'Kein eigener Datensatz: nichts.');

        $this->employee($anna, ['name' => 'Anna', 'gebiet' => 'Nord', 'region' => $this->ids['r_nord'], 'filiale' => 'bern']);
        $this->assertSame(['alpha', 'gamma'], $this->visible());

        foreach ([
            'region = me(\'mitarbeitende\').region' => ['alpha', 'gamma'],
            'me(\'mitarbeitende\').region = region' => ['alpha', 'gamma'],
            'filiale = me(\'mitarbeitende\').filiale' => ['beta', 'gamma'],
            'gebiet <> me(\'mitarbeitende\').gebiet' => ['beta'],
            'filiale <> me(\'mitarbeitende\').filiale' => ['alpha'],
            'stufe = me(\'mitarbeitende\').stufe' => [],
            'stufe <> me(\'mitarbeitende\').stufe' => [],
        ] as $formula => $expected) {
            RowRestriction::query()->where('role_id', $role->id)->update(['view_filter' => json_encode($this->compile($formula))]);
            $this->assertSame($expected, $this->visible(), $formula);
        }
    }

    public function test_several_own_records_combine_with_or_and_the_trash_does_not_count(): void
    {
        $anna = $this->person($this->role('Aussendienst', 'region = me(\'mitarbeitende\').region'));
        $this->employee($anna, ['name' => 'Anna Nord', 'region' => $this->ids['r_nord']]);
        $sued = $this->employee($anna, ['name' => 'Anna Süd', 'region' => $this->ids['r_sued']]);
        $this->employee(User::factory()->create(), ['name' => 'Fremd', 'region' => $this->ids['r_sued']]);
        $this->assertSame(['alpha', 'beta', 'gamma'], $this->visible());

        DynamicRecord::forTable($this->mitarbeitende)->newQuery()->withoutRowAccess()->findOrFail($sued)->delete();
        $this->assertSame(['alpha', 'gamma'], $this->visible());
    }

    public function test_me_without_field_is_the_own_record_for_a_relation_to_the_person_table(): void
    {
        $role = $this->role('Betreuung', 'betreuung = me(\'mitarbeitende\')');
        $anna = $this->person($role);
        $mine = $this->employee($anna, ['name' => 'Anna']);
        $other = $this->employee(User::factory()->create(), ['name' => 'Ben']);
        DB::connection('app_data')->table(DynamicRecord::forTable($this->kunden)->getTable())->where('id', $this->ids['alpha'])->update(['betreuung' => $mine]);
        DB::connection('app_data')->table(DynamicRecord::forTable($this->kunden)->getTable())->where('id', $this->ids['beta'])->update(['betreuung' => $other]);

        $this->assertSame(['alpha'], $this->visible());
        RowRestriction::query()->where('role_id', $role->id)->update(['view_filter' => json_encode($this->compile('betreuung <> me(\'mitarbeitende\')'))]);
        $this->assertSame(['beta'], $this->visible(), 'Leere Verknüpfung ist auch nicht „ungleich“.');
    }

    public function test_simulation_uses_the_chosen_person_and_without_person_me_is_empty(): void
    {
        $role = $this->role('Aussendienst', 'gebiet = me(\'mitarbeitende\').gebiet or stufe = 9');
        $anna = User::factory()->create();
        $this->employee($anna, ['name' => 'Anna', 'gebiet' => 'Süd']);
        $admin = $this->superAdmin();
        Auth::setUser($admin);

        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id]));
        $this->assertSame([], $this->visible());
        $this->assertTrue(app(RowAccess::class)->userBlankWithoutPerson($this->kunden), 'Hinweis „ohne Person leer“ gilt auch für me().');
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id], (int) $anna->id));
        $this->assertSame(['beta'], $this->visible());
    }

    public function test_has_role_is_a_fixed_condition_from_the_roles_of_the_person(): void
    {
        $leitung = $this->role('Leitung', null, []);
        $aussendienst = $this->role('Aussendienst', 'has_role(\'Leitung\') or gebiet = \'Nord\'');
        $this->person($aussendienst);
        $this->assertSame(['alpha', 'gamma'], $this->visible());

        $this->person($aussendienst, $leitung);
        $this->assertSame(['alpha', 'beta', 'gamma', 'delta'], $this->visible());

        RowRestriction::query()->where('role_id', $aussendienst->id)->update(['view_filter' => json_encode($this->compile('has_role(\'leitung\') and gebiet = \'Nord\''))]);
        $this->assertSame(['alpha', 'gamma'], $this->visible(), 'Name ohne Gross-/Kleinschreibung.');

        // Unter „Ansicht als Rolle“ zählen die simulierten Rollen.
        $admin = $this->superAdmin();
        Auth::setUser($admin);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $aussendienst->id]));
        $this->assertSame([], $this->visible());
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $aussendienst->id, (int) $leitung->id]));
        $this->assertSame(['alpha', 'gamma'], $this->visible());
    }

    public function test_renaming_a_role_keeps_the_restriction_and_a_deleted_role_closes_it(): void
    {
        $leitung = $this->role('Leitung', null, []);
        $aussendienst = $this->role('Aussendienst', 'has_role(\'Leitung\') or gebiet = \'Süd\'');
        $leitung->update(['name' => 'Geschäftsleitung']);
        $tree = RowRestriction::query()->where('role_id', $aussendienst->id)->sole()->view_filter;

        $this->assertSame("has_role('Geschäftsleitung') or gebiet = 'Süd'", RowFilterTree::print($tree));
        $this->assertSame('Nur Kunden, bei denen die Person die Rolle „Geschäftsleitung“ hat oder „Gebiet“ „Süd“ ist.', app(RowFilterSummary::class)->sentence($this->kunden, $tree));

        $this->person($aussendienst);
        $this->assertSame(['beta'], $this->visible());
        $leitung->delete();
        $this->assertSame([], $this->visible(), 'Zu bei Fehler.');
    }

    public function test_print_summary_and_usages(): void
    {
        $tree = $this->compile('region = me(\'mitarbeitende\', \'benutzer\').region and betreuung <> me(\'mitarbeitende\')');

        $this->assertSame("region = me('mitarbeitende', 'benutzer').region and betreuung <> me('mitarbeitende')", RowFilterTree::print($tree));
        $this->assertSame(
            'Nur Kunden, bei denen „Region“ gleich „Region“ des eigenen Datensatzes in „Mitarbeitende“ ist und „Betreuung“ nicht der eigene Datensatz in „Mitarbeitende“ ist.',
            app(RowFilterSummary::class)->sentence($this->kunden, $tree),
        );
        $this->assertTrue(RowFilterTree::usesUser($tree));

        $role = $this->role('Aussendienst', 'region = me(\'mitarbeitende\').region');
        $field = static fn (string $name): CustomField => CustomField::query()->where('custom_table_id', app(CustomTableLookup::class)->byName('mitarbeitende')->id)->where('name', $name)->sole();
        $this->assertSame([(int) $role->id], app(RowRestrictionUsages::class)->usingField($field('benutzer'))->pluck('role_id')->map(static fn (mixed $id): int => (int) $id)->all());
        $this->assertCount(1, app(RowRestrictionUsages::class)->usingField($field('region')));
        $this->assertCount(0, app(RowRestrictionUsages::class)->usingField($field('filiale')));
        $this->assertCount(1, app(RowRestrictionUsages::class)->usingTable($this->mitarbeitende), 'Die Personen-Tabelle ist in Gebrauch.');
    }

    public function test_the_own_record_is_read_once_per_person(): void
    {
        $role = $this->role('Aussendienst', 'gebiet = me(\'mitarbeitende\').gebiet');
        $anna = $this->person($role);
        $this->employee($anna, ['name' => 'Anna', 'gebiet' => 'Nord']);
        app(RowAccess::class)->flush();
        $reads = 0;
        DB::connection('app_data')->listen(static function ($query) use (&$reads): void {
            $reads += str_contains($query->sql, 'mitarbeitende') ? 1 : 0;
        });

        foreach (['view', 'export'] as $action) {
            $model = DynamicRecord::forTable($this->kunden);
            $query = $model->newQuery()->withoutRowAccess();
            app(RowAccess::class)->rule($this->kunden, $action)->apply($query, $model->getTable(), 'id');
            $query->get();
        }

        $this->assertSame(1, $reads);
    }

    /** @return array<string, array{0: string, 1: string, 2: array<string, string>}> */
    public static function invalidFormulas(): array
    {
        return [
            'als Bedingung' => ["me('mitarbeitende')", 'me_position', []],
            'in isblank' => ["isblank(me('mitarbeitende'))", 'me_position', []],
            'Vergleichszeichen' => ["stufe > me('mitarbeitende').stufe", 'me_operator', ['operator' => '>']],
            'unbekannte Tabelle' => ["gebiet = me('nirgends').gebiet", 'me_table', ['table' => 'nirgends']],
            'ohne Benutzer-Feld' => ["region = me('regionen')", 'me_no_user_field', ['table' => 'regionen']],
            'falsches Benutzer-Feld' => ["gebiet = me('mitarbeitende', 'name').gebiet", 'me_user_field', ['field' => 'name', 'table' => 'mitarbeitende', 'fields' => 'benutzer']],
            'Datensatz gegen Text' => ["firma = me('mitarbeitende')", 'me_record', ['field' => 'firma', 'table' => 'mitarbeitende']],
            'Datensatz gegen andere Tabelle' => ["region = me('mitarbeitende')", 'me_record', ['field' => 'region', 'table' => 'mitarbeitende']],
            'zwei Ebenen' => ["firma = me('mitarbeitende').region.name", 'me_depth', []],
            'andere Art' => ["firma = me('mitarbeitende').gebiet", 'me_kind', ['field' => 'firma', 'other' => 'mitarbeitende.gebiet']],
            'unbekanntes Feld' => ["firma = me('mitarbeitende').nichts", 'unknown_field', ['field' => 'nichts', 'table' => 'mitarbeitende']],
            'Rolle ohne Text' => ['has_role(firma)', 'role_name', []],
            'unbekannte Rolle' => ["has_role('Niemand')", 'unknown_role', ['role' => 'Niemand', 'roles' => 'Aussendienst']],
        ];
    }

    /** @param  array<string, string>  $replace */
    #[DataProvider('invalidFormulas')]
    public function test_invalid_formulas_report_their_error(string $formula, string $key, array $replace): void
    {
        $this->role('Aussendienst');

        try {
            $this->compile($formula);
            $this->fail('Keine Meldung für '.$formula);
        } catch (FormulaException $e) {
            $this->assertStringEndsWith(__('row_access.errors.'.$key, $replace), $e->getMessage(), $formula);
        }
    }

    public function test_a_table_of_another_app_and_the_selection_context_are_rejected(): void
    {
        $other = App::query()->create(['name' => 'Andere', 'prefix' => 'andere', 'sort_order' => 3]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'andere_personen', 'label' => 'Personen'], [
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
            ['name' => 'gebiet', 'label' => 'Gebiet', 'type' => 'select', 'options' => ['options' => [['value' => 'Nord']]]],
        ]);

        try {
            $this->compile("gebiet = me('andere_personen').gebiet");
            $this->fail('Tabelle einer anderen App angenommen.');
        } catch (FormulaException $e) {
            $this->assertStringContainsString('andere_personen', $e->getMessage());
        }

        $this->role('Leitung');

        foreach (["gebiet = me('mitarbeitende').gebiet", "has_role('Leitung')"] as $formula) {
            try {
                app(RowFilterAnalyzer::class)->compileSelection(app(Parser::class)->parse($formula), $this->table('kunden'));
                $this->fail('In der Auswahl angenommen: '.$formula);
            } catch (FormulaException $e) {
                $this->assertStringContainsString(__('row_access.errors.unknown_function', ['function' => 'x']) === '' ? '' : '()', $e->getMessage(), $formula);
            }
        }
    }
}
