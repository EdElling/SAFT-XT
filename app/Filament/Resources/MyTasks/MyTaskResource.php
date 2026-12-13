<?php

declare(strict_types=1);

namespace App\Filament\Resources\MyTasks;

use App\DynamicData\DataMenu;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\MyTasks\Pages\ListMyTasks;
use App\Filament\Resources\MyTasks\Pages\ViewMyTask;
use App\Filament\Resources\MyTasks\Tables\MyTasksTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\HumanTask;
use App\Models\User;
use App\Processes\HumanTasks;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Meine Aufgaben (B-142 P3.3, PROCESSES.md §10, ARCHITECTURE Nr. 88): Systemseite je Person über alle Apps mit den
 * Aufgaben für Menschen, die ihr bzw. ihrer Rolle zugewiesen sind (und, für die Verwaltung der Prozesse einer App, alle
 * offenen dieser App), dazu den selbst erledigten. Eine Aufgabe an einem Datensatz sieht nur, wer ihn lesen darf
 * (HumanTasks). Erledigt wird auf der Seite der Aufgabe. Im Menü über die menus-Tabelle (my_tasks).
 */
class MyTaskResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = HumanTask::class;

    protected static ?string $slug = 'my-tasks';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    /** Ziel des Systemmenüs my_tasks (Migration 157, MenuSeeder). */
    public const string INDEX_ROUTE = 'filament.admin.resources.my-tasks.index';

    public static function getModelLabel(): string
    {
        return __('human_tasks.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('human_tasks.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('human_tasks.title');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof HumanTask ? $record->displayTitle() : '';
    }

    /** Jede angemeldete Person: Sie sieht nur ihre Aufgaben. */
    public static function canAccess(): bool
    {
        return auth()->user() instanceof User;
    }

    public static function canViewAny(): bool
    {
        return self::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $record instanceof HumanTask && app(HumanTasks::class)->canSee($user, $record);
    }

    /** @return Builder<HumanTask> */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return HumanTask::query()->whereKey([]);
        }

        return app(HumanTasks::class)->visibleQuery($user)->with(['app', 'record_table', 'role', 'completer', 'process_instance.process_definition']);
    }

    public static function table(Table $table): Table
    {
        return MyTasksTable::configure($table);
    }

    /** Link auf den Datensatz der Aufgabe in der Datenansicht, wenn die Person ihn lesen darf. */
    public static function recordUrl(HumanTask $task): ?string
    {
        $table = $task->record_table;

        if ($table === null || $task->record_key === null || app(HumanTasks::class)->recordLabel($task) === null) {
            return null;
        }

        return DynamicDataPage::urlFor($table->name, $table->hasSingleKey() ? $task->record_key : null, DataMenu::firstMenuIdFor($table->name));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMyTasks::route('/'),
            'view' => ViewMyTask::route('/{record}'),
        ];
    }
}
