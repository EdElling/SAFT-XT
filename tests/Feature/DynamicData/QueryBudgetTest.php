<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\DetailRelations;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Database\Seeders\LagerDemoSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * Obergrenze der Abfragen je Seite (B-150): Auf dem Webspace kostet jede Abfrage eine Rundreise zum Datenbankrechner
 * (Strato rund 2,2 ms). Lager-Demo, Lagerorte mit drei Detailtabellen; Messung 26.11.2026 nach B-150 (PostgreSQL, frischer
 * Request): 47 Abfragen beim Aufruf der Seite mit Auswahl, 32 je Klick (vorher mindestens 101 und 58).
 *
 * Zeilenrechte (B-020 Z2b, ROW_ACCESS.md §9): Für eine Person mit Rollen liest RowAccess die Einschränkungen einmal je
 * Request (+1 Abfrage), mit und ohne Einschränkung; für den Super-Admin keine. Die Grenzen gelten mit dieser Abfrage.
 */
class QueryBudgetTest extends DynamicDataTestCase
{
    private const int PAGE_BUDGET = 50;

    private const int CLICK_BUDGET = 35;

    /** @var list<int> */
    private array $orte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LagerDemoSeeder::class);
        $this->actingAs($this->superAdmin());
        $this->orte = DynamicRecord::forTableName('lager_orte')->orderBy('id')->pluck('id')->all();
    }

    public function test_page_with_selection_stays_within_query_budget(): void
    {
        $this->get('/admin/data/lager_orte')->assertOk();
        $this->freshRequest();

        $count = $this->countQueries(fn () => $this->get('/admin/data/lager_orte?sel='.$this->orte[1])->assertOk());

        $this->assertLessThanOrEqual(self::PAGE_BUDGET, $count, "Seite mit Auswahl: $count Abfragen.");
    }

    public function test_row_click_stays_within_query_budget(): void
    {
        $page = Livewire::test(DynamicDataPage::class, ['table' => 'lager_orte'])->call('selectRecord', $this->orte[0]);
        $this->freshRequest();

        $count = $this->countQueries(fn () => $page->call('selectRecord', $this->orte[2]));

        $this->assertLessThanOrEqual(self::CLICK_BUDGET, $count, "Klick auf einen Lagerort: $count Abfragen.");
    }

    public function test_row_restrictions_cost_one_query_per_request_and_none_for_the_super_admin(): void
    {
        $this->freshRequest();
        $this->assertSame(0, $this->countQueries(fn () => $this->get('/admin/data/lager_orte?sel='.$this->orte[1])->assertOk(), 'row_restrictions'));
        $this->freshRequest();

        $cold = DynamicRecord::forTableName('lager_orte')->newQuery()->where('temperatur_c', '<', 10)->orderBy('id')->pluck('id')->all();
        $this->assertGreaterThanOrEqual(2, count($cold), 'Lager-Demo mit mindestens zwei Kühlräumen.');
        $this->actingAs($this->restrictedPerson());
        $this->get('/admin/data/lager_orte')->assertOk();
        $this->freshRequest();

        $count = $this->countQueries(fn () => $this->get('/admin/data/lager_orte?sel='.$cold[1])->assertOk());
        $this->freshRequest();
        $restrictions = $this->countQueries(fn () => $this->get('/admin/data/lager_orte?sel='.$cold[1])->assertOk(), 'row_restrictions');

        $this->assertSame(1, $restrictions, 'Einschränkungen einmal je Request.');
        $this->assertLessThanOrEqual(self::PAGE_BUDGET, $count, "Seite mit Auswahl, eingeschränkte Rolle: $count Abfragen.");

        $page = Livewire::test(DynamicDataPage::class, ['table' => 'lager_orte'])->call('selectRecord', $cold[0]);
        $this->freshRequest();
        $click = $this->countQueries(fn () => $page->call('selectRecord', $cold[1]));
        $this->freshRequest();
        $clickRestrictions = $this->countQueries(fn () => $page->call('selectRecord', $cold[0]), 'row_restrictions');

        $this->assertSame(1, $clickRestrictions, 'Einschränkungen einmal je Klick.');
        $this->assertLessThanOrEqual(self::CLICK_BUDGET, $click, "Klick, eingeschränkte Rolle: $click Abfragen.");
    }

    /** Rolle mit allen Rechten auf die Lager-Tabellen; Lagerorte eingeschränkt, Bestände „wie Master-Tabelle“. */
    private function restrictedPerson(): User
    {
        $role = Role::query()->create(['name' => 'Kühlräume', 'guard_name' => 'web']);
        $tables = CustomTable::query()->where('name', 'like', 'lager_%')->get();
        $role->givePermissionTo($tables->flatMap(static fn (CustomTable $table): array => array_map(
            static fn (string $action): string => DataPermissions::name($table->name, $action),
            ['view', 'create', 'update', 'delete'],
        ))->all());

        foreach (['lager_orte' => 'temperatur_c < 10', 'lager_bestaende' => 'master(lagerort_id)'] as $name => $formula) {
            $table = app(CustomTableLookup::class)->byName($name);
            RowRestriction::query()->create([
                'role_id' => $role->id,
                'custom_table_id' => $table->id,
                'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $table),
            ]);
        }

        return User::factory()->create()->assignRole($role);
    }

    public function test_detail_candidates_follow_structure_change_in_same_request(): void
    {
        $before = DetailRelations::candidates('lager_orte')->count();

        $this->service()->addField($this->table('lager_mitarbeitende'), [
            'name' => 'stammlager_id', 'label' => 'Stammlager', 'type' => 'relation',
            'options' => ['table' => 'lager_orte', 'display_field' => 'bezeichnung'],
        ]);

        $this->assertSame($before + 1, DetailRelations::candidates('lager_orte')->count(), 'Neues Verknüpfungsfeld im selben Request sichtbar.');
    }

    /** Wie ein neuer Request: je Request gemerkte Angaben verwerfen. */
    private function freshRequest(): void
    {
        app()->forgetScopedInstances();
        DynamicRecord::forget();
    }

    /** Abfragen während $run, mit $table nur die auf diese Tabelle. */
    private function countQueries(callable $run, ?string $table = null): int
    {
        $count = 0;
        $listening = true;
        DB::listen(function (QueryExecuted $query) use (&$count, &$listening, $table): void {
            if ($listening && ($table === null || str_contains($query->sql, $table))) {
                $count++;
            }
        });
        $run();
        $listening = false;

        return $count;
    }

    private function table(string $name): CustomTable
    {
        return CustomTable::query()->where('name', $name)->firstOrFail();
    }
}
