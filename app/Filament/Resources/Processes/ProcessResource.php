<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\ProcessDefinitions\RelationManagers\InstancesRelationManager;
use App\Filament\Resources\Processes\Pages\CreateProcess;
use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Filament\Resources\Processes\Pages\ViewProcess;
use App\Filament\Resources\Processes\Schemas\ProcessForm;
use App\Filament\Resources\Processes\Schemas\ProcessInfolist;
use App\Filament\Resources\Processes\Tables\ProcessesTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatisierung › Prozesse (B-142 P3.1, PROCESSES.md §7, §12): Definitionen `saft-process/1` der Art „process“ je
 * App, Abläufe mit Wartepunkten. Wer die Prozesse einer App verwaltet, legt an, bearbeitet das JSON (jede Änderung eine
 * neue Version; seit P5.3a dazu das Formular „Ablauf“, Nr. 99), gibt frei und schaltet aktiv; wer das Recht je Definition
 * hat, sieht die aktiven Prozesse zum Starten und seine Instanzen. Ein Prozess kann mehrmals gleichzeitig laufen.
 * Persönliche Prozesse gibt es nicht. Im Menü über die menus-Tabelle (automation.processes).
 */
class ProcessResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ProcessDefinition::class;

    protected static ?string $slug = 'processes';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    /** Ziel des Systemmenüs automation.processes (Migration 151, MenuSeeder::AUTOMATION_ENTRIES). */
    public const string INDEX_ROUTE = 'filament.admin.resources.processes.index';

    public static function getModelLabel(): string
    {
        return __('processes.flow.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('processes.flow.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof ProcessDefinition ? $record->displayName() : '';
    }

    /** Wer die Prozesse mindestens einer App verwaltet oder mindestens einen Prozess starten darf. */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ProcessPermissions::seesProcesses($user);
    }

    /**
     * Prozesse der Apps, die die Person verwaltet, und die aktiven, die sie starten darf (Nr. 60).
     *
     * @return Builder<ProcessDefinition>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = ProcessDefinition::query()->processes()->with(['app']);

        return $user instanceof User ? ProcessPermissions::scope($query, $user, ProcessFormat::PROCESS) : $query->whereKey([]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProcessForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProcessInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProcessesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [InstancesRelationManager::class, ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProcesses::route('/'),
            'create' => CreateProcess::route('/create'),
            'view' => ViewProcess::route('/{record}'),
            'edit' => EditProcess::route('/{record}/edit'),
        ];
    }
}
