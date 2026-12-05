<?php

declare(strict_types=1);

namespace App\Filament\Resources\TableConnector;

use App\Apps\AppPermissions;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\TableConnector\Pages\CreateConnectedTable;
use App\Filament\Resources\TableConnector\Pages\EditConnectedTable;
use App\Filament\Resources\TableConnector\Pages\ListConnectedTables;
use App\Filament\Resources\TableConnector\RelationManagers\ConnectedColumnsRelationManager;
use App\Filament\Resources\TableConnector\RelationManagers\SnapshotsRelationManager;
use App\Filament\Resources\TableConnector\Schemas\ConnectedTableForm;
use App\Filament\Resources\TableConnector\Tables\ConnectedTablesTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\CustomTable;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Table-Connector: Tabellen und Views externer Datenbanken anbinden (Metadaten in custom_tables
 * mit Quelle „extern“). Eigene Rechte table_connector.*, getrennt vom Table-Designer.
 */
class TableConnectorResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = CustomTable::class;

    protected static ?string $slug = 'table-connector';

    protected static ?string $recordTitleAttribute = 'label';

    protected static bool $shouldRegisterNavigation = false;

    /** Filament-Aktion => Recht table_connector.<recht>; alles andere ist nicht vorgesehen. */
    private const array ABILITIES = [
        'viewAny' => 'view',
        'view' => 'view',
        'create' => 'create',
        'update' => 'update',
        'delete' => 'delete',
    ];

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $ability = self::ABILITIES[$action instanceof UnitEnum ? $action->name : $action] ?? null;

        return $ability !== null && self::allows($ability, $record) ? Response::allow() : Response::deny();
    }

    /**
     * Recht table_connector.<ability> in der App der Tabelle, ohne Tabelle in mindestens einer App (B-187 A1, Nr. 60).
     * Anbinden braucht bis zur Freigabe von Verbindungen je App (APP_ADMIN.md §8, A6) zusätzlich das Systemrecht
     * database_connections.view, also ein Profil: Eine Verbindung öffnet eine ganze fremde Datenbank.
     */
    public static function allows(string $ability, ?Model $record = null): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        $permission = "table_connector.{$ability}";

        if ($record instanceof CustomTable) {
            return AppPermissions::can($user, $permission, $record->app_id);
        }

        return AppPermissions::anywhere($user, $permission)
            && ($ability !== 'create' || $user->can('database_connections.view'));
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return AppPermissions::scope(parent::getEloquentQuery()->external(), $user instanceof User ? $user : null, 'table_connector.view');
    }

    public static function getModelLabel(): string
    {
        return __('table_connector.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('table_connector.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return ConnectedTableForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConnectedTablesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ConnectedColumnsRelationManager::class,
            SnapshotsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConnectedTables::route('/'),
            'create' => CreateConnectedTable::route('/create'),
            'edit' => EditConnectedTable::route('/{record}/edit'),
        ];
    }
}
