<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Database\Seeders\LagerDemoSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Messfall Zeilenrechte (B-020 Z2b, ROW_ACCESS.md §9): Lager-Demo mit vervielfachten Lagerbewegungen, eine Person mit
 * zwei Rollen mit Pfaden (`fk IN (…) OR fk IN (…)`), verglichen mit dem Super-Admin. Nur mit SAFT_MEASURE=1, auf MySQL
 * und MariaDB vor allem:
 *
 *   SAFT_MEASURE=1 vendor/bin/phpunit -c phpunit.mysql.xml --filter RowAccessMeasureTest
 *
 * Die Zeiten stehen in der Ausgabe (STDERR); die Grenze ist grosszügig, sie fängt nur grobe Ausreisser.
 */
class RowAccessMeasureTest extends DynamicDataTestCase
{
    private const int ROWS = 50_000;

    private const int RUNS = 5;

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('SAFT_MEASURE') !== '1') {
            $this->markTestSkipped('Messfall nur mit SAFT_MEASURE=1.');
        }

        $this->seed(LagerDemoSeeder::class);
        $this->multiplyMovements();
    }

    public function test_two_roles_with_paths_on_many_movements(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN));
        $all = $this->measure();

        $this->actingAs($this->person());
        $restricted = $this->measure();

        $expected = DynamicRecord::forTableName('lager_bewegungen')->newQuery()->withoutRowAccess()
            ->where(static fn ($q) => $q
                ->whereIn('artikel_id', DynamicRecord::forTableName('lager_artikel')->newQuery()->withoutRowAccess()->withTrashed()->where('mindestbestand', '>', 20)->select('id'))
                ->orWhereIn('lagerort_id', DynamicRecord::forTableName('lager_orte')->newQuery()->withoutRowAccess()->withTrashed()->where('temperatur_c', '<', 10)->select('id')))
            ->count();

        fwrite(STDERR, sprintf(
            "\n[Messfall %s] %d Bewegungen; Super-Admin: Anzahl %d in %.1f ms, Seite %.1f ms; zwei Rollen mit Pfaden: Anzahl %d in %.1f ms, Seite %.1f ms\n",
            DB::connection('app_data')->getDriverName(), $all['count'], $all['count'], $all['count_ms'], $all['page_ms'],
            $restricted['count'], $restricted['count_ms'], $restricted['page_ms'],
        ));

        $this->assertSame($expected, $restricted['count'], 'Gleiche Menge wie die Bedingung von Hand.');
        $this->assertGreaterThan(0, $restricted['count']);
        $this->assertLessThan($all['count'], $restricted['count']);
        $this->assertLessThan(max(10 * ($all['count_ms'] + $all['page_ms']), 1000), $restricted['count_ms'] + $restricted['page_ms'], 'Grober Ausreisser.');
    }

    /** @return array{count: int, count_ms: float, page_ms: float} Median aus RUNS Läufen */
    private function measure(): array
    {
        $counts = [];
        $pages = [];
        $count = 0;

        for ($run = 0; $run < self::RUNS; $run++) {
            app()->forgetScopedInstances();
            $start = hrtime(true);
            $count = DynamicRecord::forTableName('lager_bewegungen')->newQuery()->count();
            $counts[] = (hrtime(true) - $start) / 1e6;

            $start = hrtime(true);
            DynamicRecord::forTableName('lager_bewegungen')->newQuery()->orderByDesc('zeitpunkt')->orderByDesc('id')->limit(25)->get();
            $pages[] = (hrtime(true) - $start) / 1e6;
        }

        sort($counts);
        sort($pages);

        return ['count' => $count, 'count_ms' => $counts[intdiv(self::RUNS, 2)], 'page_ms' => $pages[intdiv(self::RUNS, 2)]];
    }

    /** Person mit zwei Rollen: Bewegungen von Artikeln mit hohem Mindestbestand bzw. in Kühlräumen. */
    private function person(): User
    {
        $user = User::factory()->create();
        $movements = app(CustomTableLookup::class)->byName('lager_bewegungen');

        foreach (['Disposition' => 'artikel_id.mindestbestand > 20', 'Kühlräume' => 'lagerort_id.temperatur_c < 10'] as $name => $formula) {
            $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
            $role->givePermissionTo(CustomTable::query()->where('name', 'like', 'lager_%')->pluck('name')
                ->map(static fn (string $table): string => DataPermissions::name($table, 'view'))->all());
            RowRestriction::query()->create([
                'role_id' => $role->id,
                'custom_table_id' => $movements->id,
                'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $movements),
            ]);
            $user->assignRole($role);
        }

        return $user;
    }

    /** Die Bewegungen der Demo vervielfachen, bis ROWS erreicht sind (Testdaten, am Schreibweg vorbei). */
    private function multiplyMovements(): void
    {
        $table = DB::connection('app_data')->table(app(DynamicDataNamespace::class)->qualify('lager_bewegungen'));
        $rows = $table->get()->map(static function (object $row): array {
            $values = (array) $row;
            unset($values['id']);

            return $values;
        })->all();

        for ($total = count($rows); $total < self::ROWS; $total += count($rows)) {
            foreach (array_chunk($rows, 500) as $chunk) {
                $table->insert($chunk);
            }
        }
    }
}
