<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\RelationManagers\InstancesRelationManager;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionInfolist;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatisierung › Läufe (B-142 P1a.2, PROCESSES.md §8.5, §12): Definitionen `saft-process/1` der Art „run“ je App.
 * Wer die Läufe einer App verwaltet, legt an, bearbeitet das JSON (jede Änderung eine neue Version), gibt frei und
 * schaltet aktiv; wer nur das Recht je Definition hat, sieht die aktiven Läufe zum Starten und seine Instanzen. Im Menü
 * über die menus-Tabelle (system_key automation.runs), nicht über Filament.
 */
class ProcessDefinitionResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ProcessDefinition::class;

    protected static ?string $slug = 'process-definitions';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    /** Ziel des Systemmenüs automation.runs (Migration 123, MenuSeeder::AUTOMATION_ENTRIES). */
    public const string INDEX_ROUTE = 'filament.admin.resources.process-definitions.index';

    public static function getModelLabel(): string
    {
        return __('processes.ui.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('processes.ui.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof ProcessDefinition ? $record->displayName() : '';
    }

    /**
     * Definitionen der Apps, deren Läufe die Person verwaltet (auch persönliche), die aktiven, die sie starten darf
     * (Nr. 60), und ihre eigenen persönlichen (Nr. 51).
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = ProcessDefinition::query()->runs()->with(['app', 'owner']);

        return $user instanceof User ? ProcessPermissions::scope($query, $user) : $query->whereKey([]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProcessDefinitionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProcessDefinitionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProcessDefinitionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [InstancesRelationManager::class, ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProcessDefinitions::route('/'),
            'create' => CreateProcessDefinition::route('/create'),
            'view' => ViewProcessDefinition::route('/{record}'),
            'edit' => EditProcessDefinition::route('/{record}/edit'),
        ];
    }
}
