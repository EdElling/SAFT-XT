<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\ExternalData\TableConnectorService;
use App\Filament\Resources\TableConnector\Pages\CreateConnectedTable;
use App\Filament\Resources\TableConnector\Pages\EditConnectedTable;
use App\Filament\Resources\TableConnector\TableConnectorResource;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DatabaseConnection;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ExternalResearchDatabase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Tests\Concerns\UsesExternalResearchDatabase;

/**
 * Angebundene Tabellen enden an ihrer App (B-187 A1); Anbinden braucht bis A6 zusätzlich database_connections.view über
 * ein Profil (APP_ADMIN.md §8).
 */
class ConnectedTableBoundaryTest extends AppBoundaryTestCase
{
    use UsesExternalResearchDatabase;

    private DatabaseConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareExternalDatabase();
        $this->connection = $this->researchConnection();
    }

    protected function permissionPrefix(): string
    {
        return 'table_connector';
    }

    protected function profilePermissions(): array
    {
        return ['database_connections.view'];
    }

    /** Die Ressource prüft table_connector.* selbst (TableConnectorResource::allows), nicht die Policy der Tabellen. */
    protected function allows(User $user, string $ability, Model $record): bool
    {
        $this->actingAs($user);

        return TableConnectorResource::allows($ability, $record);
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    protected function makeRecord(?App $app): Model
    {
        return app(TableConnectorService::class)->connect($this->connection, ExternalResearchDatabase::SCHEMA, 'laender',
            ['name' => ($app?->tablePrefix() ?? '').'laender_'.substr(md5(uniqid()), 0, 5), 'app_id' => $app?->id, 'menu_group' => null]);
    }

    protected function listQuery(): Builder
    {
        return TableConnectorResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return TableConnectorResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return TableConnectorResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateConnectedTable::class)
            ->fillForm(['database_connection_id' => $this->connection->id])
            ->fillForm(['external_table' => 'organisationen'])
            ->fillForm(['name' => ($app?->tablePrefix() ?? '').'org_'.substr(md5(uniqid()), 0, 5), 'menu_group' => null])
            ->set('data.app_id', $app?->id)
            ->call('create'));
    }

    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditConnectedTable::class, ['record' => $record->getKey()])
            ->set('data.app_id', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return CustomTable::query()->external()->inApp($app?->id)->where('external_table', 'organisationen')->count();
    }

    public function test_connecting_needs_the_connection_right_of_a_profile(): void
    {
        $role = Role::query()->create(['name' => 'ohne-verbindung', 'guard_name' => 'web', 'app_id' => $this->own->id]);
        $role->givePermissionTo($this->permissions());
        $this->actingAs(User::factory()->create()->assignRole($role));

        $this->assertFalse(TableConnectorResource::allows('create'));
        $this->get(TableConnectorResource::getUrl('create'))->assertForbidden();
    }
}
