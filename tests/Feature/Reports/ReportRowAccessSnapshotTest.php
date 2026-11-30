<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\ExternalData\Snapshots\SnapshotService;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Reports\ReportDefinition;
use App\Reports\ReportRunner;
use Database\Seeders\ExternalResearchDatabase;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\InteractsWithAdmin;
use Tests\Concerns\UsesExternalResearchDatabase;
use Tests\Support\CoversReadSite;
use Tests\TestCase;

/**
 * Zeilenrechte auf Datenständen in Auswertungen (B-020 Z2c-c, Z2c-d): Die Einschränkung einer angebundenen Tabelle wirkt
 * auf die Kopie über deren eigene Spalten; Pfade gehen auf den Datenstand des Masters (ohne Stand nicht erfüllt); fehlt
 * eine Spalte im Datenstand, lässt die Einschränkung nichts durch und die Auswertung läuft weiter.
 */
#[CoversReadSite('app/Reports/ReportQuery.php')]
class ReportRowAccessSnapshotTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;
    use UsesExternalResearchDatabase;

    protected array $connectionsToTransact = [null, 'app_data'];

    private ExternalResearchDatabase $fixture;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->seedAdminStructure();
        $this->fixture = $this->prepareExternalDatabase();
        $this->connectResearchDemoTables($this->researchConnection());
        $this->admin = $this->superAdmin();
        $this->refresh('fdb_projekte');
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    private function refresh(string $name): void
    {
        app(SnapshotService::class)->refresh($this->table($name), $this->admin);
    }

    private function person(string $formula): User
    {
        $projekte = $this->table('fdb_projekte');
        $role = Role::query()->create(['name' => 'Projekte', 'guard_name' => 'web']);
        $role->givePermissionTo(DataPermissions::name('fdb_projekte', 'view'));
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $projekte->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $projekte)]);
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /** @return list<string> Kurznamen der Projekte, die die Auswertung liefert */
    private function projects(User $user): array
    {
        $field = $this->table('fdb_projekte')->fields->firstWhere('name', 'kurzname');
        $definition = ReportDefinition::fromArray([
            'base' => $this->table('fdb_projekte')->id,
            'fields' => [['key' => 'k', 'path' => [], 'field' => $field->id]],
            'sort' => [['key' => 'k', 'dir' => 'asc']],
        ]);

        return array_column(app(ReportRunner::class)->run($definition, $user)->rows, 'k');
    }

    /**
     * @param  callable(Builder): mixed  $where
     * @return list<string>
     */
    private function expected(callable $where): array
    {
        $query = $this->fixture->connection()->table(ExternalResearchDatabase::SCHEMA.'.projekte as p')
            ->join(ExternalResearchDatabase::SCHEMA.'.personen as l', 'l.id', '=', 'p.projektleiter_id')
            ->orderBy('p.kurzname');
        $where($query);

        return $query->pluck('p.kurzname')->map(static fn (mixed $v): string => (string) $v)->all();
    }

    public function test_own_columns_of_the_snapshot(): void
    {
        $budgets = $this->fixture->connection()->table(ExternalResearchDatabase::SCHEMA.'.projekte')->whereNotNull('budget')->orderBy('budget')->pluck('budget')->all();
        $threshold = (string) $budgets[intdiv(count($budgets), 2)];
        $expected = $this->expected(static fn ($q) => $q->where('p.budget', '>', $threshold));
        $this->assertNotSame([], $expected);

        $this->assertSame($expected, $this->projects($this->person('budget > '.$threshold)));
        $this->actingAs($this->admin);
        $this->assertGreaterThan(count($expected), count($this->projects($this->admin)));
    }

    public function test_path_goes_to_the_snapshot_of_the_master_and_needs_one(): void
    {
        $dates = $this->fixture->connection()->table(ExternalResearchDatabase::SCHEMA.'.personen')->whereNotNull('geburtsdatum')->orderBy('geburtsdatum')->pluck('geburtsdatum')->all();
        $date = substr((string) $dates[intdiv(count($dates), 2)], 0, 10);
        $expected = $this->expected(static fn ($q) => $q->where('l.geburtsdatum', '<', $date));
        $this->assertNotSame([], $expected);
        $user = $this->person("projektleiter_id.geburtsdatum < '{$date}'");

        // Personen haben noch keinen Datenstand: die Bedingung ist nicht erfüllt.
        $this->assertSame([], $this->projects($user));

        $this->refresh('fdb_personen');
        $this->actingAs($user->fresh());
        app()->forgetScopedInstances();
        $this->assertSame($expected, $this->projects($user));
    }

    public function test_missing_column_in_the_snapshot_lets_nothing_through(): void
    {
        $projekte = $this->table('fdb_projekte');
        // Feld nach dem Datenstand angelegt: Die Kopie kennt die Spalte nicht.
        CustomField::query()->create(['custom_table_id' => $projekte->id, 'name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer', 'is_active' => true, 'sort_order' => 99]);
        Log::spy();

        $this->assertSame([], $this->projects($this->person('stufe > 1')));
        Log::shouldHaveReceived('warning')->with('row_access.snapshot_column', ['table' => 'fdb_projekte', 'column' => 'stufe']);
    }
}
