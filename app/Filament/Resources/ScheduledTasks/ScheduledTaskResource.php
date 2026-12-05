<?php

declare(strict_types=1);

namespace App\Filament\Resources\ScheduledTasks;

use App\Apps\AppPermissions;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\ScheduledTasks\Pages\CreateScheduledTask;
use App\Filament\Resources\ScheduledTasks\Pages\EditScheduledTask;
use App\Filament\Resources\ScheduledTasks\Pages\ListScheduledTasks;
use App\Filament\Resources\ScheduledTasks\RelationManagers\TaskRunsRelationManager;
use App\Filament\Resources\ScheduledTasks\Schemas\ScheduledTaskForm;
use App\Filament\Resources\ScheduledTasks\Tables\ScheduledTasksTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ScheduledTask;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Administration › Geplante Aufgaben. Rechte tasks.*; System-Aufgaben lassen sich nicht löschen. */
class ScheduledTaskResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ScheduledTask::class;

    protected static ?string $slug = 'scheduled-tasks';

    protected static bool $shouldRegisterNavigation = false;

    /** Rechte über die Policy (ScheduledTaskPolicy), je App (B-187 A1); die Liste zeigt nur Einträge erlaubter Apps. */
    /** Aufgabenarten ohne App-Bezug nur mit dem Recht über ein Profil (B-187 A1). */
    public static function authorizeType(Model $record, User $user, string $action): void
    {
        abort_if($record instanceof ScheduledTask && ScheduledTask::typeNeedsProfile($record->type)
            && ! AppPermissions::can($user, "tasks.{$action}", null), 403);
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return AppPermissions::scope(parent::getEloquentQuery(), $user instanceof User ? $user : null, 'tasks.view');
    }

    public static function getModelLabel(): string
    {
        return __('tasks.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('tasks.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof ScheduledTask ? $record->displayName() : '';
    }

    public static function form(Schema $schema): Schema
    {
        return ScheduledTaskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScheduledTasksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [TaskRunsRelationManager::class, ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScheduledTasks::route('/'),
            'create' => CreateScheduledTask::route('/create'),
            'edit' => EditScheduledTask::route('/{record}/edit'),
        ];
    }
}
