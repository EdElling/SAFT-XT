<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups;

use App\Apps\AppPermissions;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\ProcessGroups\Pages\CreateProcessGroup;
use App\Filament\Resources\ProcessGroups\Pages\EditProcessGroup;
use App\Filament\Resources\ProcessGroups\Pages\ListProcessGroups;
use App\Filament\Resources\ProcessGroups\Schemas\ProcessGroupForm;
use App\Filament\Resources\ProcessGroups\Tables\ProcessGroupsTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ProcessGroup;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Automatisierung › Übersicht › Gruppen (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): Gruppen der Läufe und
 * Prozesse je App mit Name und Beschreibung je Sprache und Reihenfolge. Ohne Menüeintrag, erreichbar über die Seite
 * „Automatisierung“. Rechte über die Policy (*Prozesse: verwalten* in der App).
 */
class ProcessGroupResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ProcessGroup::class;

    protected static ?string $slug = 'process-groups';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    /** Nur Gruppen der Apps, deren Läufe und Prozesse die Person verwaltet. */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return AppPermissions::scope(parent::getEloquentQuery(), $user instanceof User ? $user : null, ProcessPermissions::MANAGE)
            ->withCount('process_definitions');
    }

    public static function getModelLabel(): string
    {
        return __('automation.groups.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('automation.groups.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return ProcessGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProcessGroupsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProcessGroups::route('/'),
            'create' => CreateProcessGroup::route('/create'),
            'edit' => EditProcessGroup::route('/{record}/edit'),
        ];
    }
}
