<?php

declare(strict_types=1);

namespace Tests\Feature\ExternalData;

use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\ExternalData\TableConnectorService;
use App\Models\CustomTable;
use App\Models\DatabaseConnection;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Database\Seeders\ExternalResearchDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmin;
use Tests\Concerns\UsesExternalResearchDatabase;
use Tests\TestCase;

/**
 * Zeilenrechte auf angebundenen Tabellen ohne Schlüssel (B-020 Z2b-a′): Die Einschränkung wirkt über die eigenen
 * Spalten; „keine“ braucht keinen Schlüssel.
 */
class RowAccessExternalTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;
    use UsesExternalResearchDatabase;

    private DatabaseConnection $connection;

    private ExternalResearchDatabase $fixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
        $this->fixture = $this->prepareExternalDatabase();
        $this->connection = $this->researchConnection();
    }

    /** @param  array<string, mixed>|null  $tree */
    private function person(CustomTable $table, ?array $tree): void
    {
        $role = Role::query()->create(['name' => 'Protokoll', 'guard_name' => 'web']);
        $role->givePermissionTo(DataPermissions::name($table->name, 'view'));
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $table->id, 'view_filter' => $tree]);
        $this->actingAs(User::factory()->create()->assignRole($role));
    }

    /**
     * Feld-IDs im Baum durch eine unbekannte ersetzen: Die Einschränkung ist dann ungültig und lässt nichts durch.
     *
     * @param  array<string, mixed>  $tree
     * @return array<string, mixed>
     */
    private function broken(array $tree): array
    {
        array_walk_recursive($tree, static function (mixed &$value, int|string $key): void {
            if ($key === 'field_id') {
                $value = 999999;
            }
        });

        return $tree;
    }

    public function test_keyless_table_is_filtered_by_its_own_columns_and_none_needs_no_key(): void
    {
        $log = app(TableConnectorService::class)->connect($this->connection, 'public', 'importprotokoll', ['name' => 'importprotokoll'])->fresh('fields');
        $this->assertFalse($log->hasKey());
        $expected = $this->fixture->connection()->table('public.importprotokoll')->where('zeilen', '>', 100)->count();
        $this->assertGreaterThan(0, $expected);
        $tree = app(RowFilterAnalyzer::class)->compile('zeilen > 100', $log);

        $this->person($log, $tree);
        $this->assertSame($expected, DynamicRecord::forTable($log)->newQuery()->count());

        RowRestriction::query()->update(['view_filter' => $this->broken($tree)]);
        $this->actingAs(User::query()->latest('id')->firstOrFail()->fresh());
        app()->forgetScopedInstances();
        $this->assertSame(0, DynamicRecord::forTable($log)->newQuery()->count());
    }
}
