<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\MyTasks\Tables\MyTasksTable;
use App\Filament\Widgets\Concerns\RequiresPermissions;
use App\Models\HumanTask;
use App\Models\User;
use App\Processes\HumanTasks;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Meine Aufgaben auf dem Dashboard (B-142 P3.3, PROCESSES.md §10): die offenen Aufgaben der Person nach Frist, höchstens
 * zehn, mit der Anzahl im Kopf und dem Weg zur ganzen Liste. Recht widgets.my_tasks (persönlich).
 */
class MyTasksWidget extends TableWidget
{
    use RequiresPermissions;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    protected static function requiredPermissions(): array
    {
        return ['widgets.my_tasks'];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => __('dashboard.my_tasks_count', ['count' => count($this->openIds())]))
            ->query(fn () => MyTasksTable::byDue(HumanTask::query()->with(['app', 'record_table'])->whereIn('id', $this->openIds() ?: [0]))->limit(10))
            ->paginated(false)
            ->recordUrl(static fn (HumanTask $record): string => MyTaskResource::getUrl('view', ['record' => $record]))
            ->columns(MyTasksTable::columns(withStatus: false))
            ->headerActions([
                Action::make('all')->label(__('dashboard.my_tasks_all'))->link()->url(MyTaskResource::getUrl('index')),
            ])
            ->emptyStateHeading(__('dashboard.no_tasks'));
    }

    /** @return list<int> */
    private function openIds(): array
    {
        $user = auth()->user();

        return $user instanceof User ? app(HumanTasks::class)->visibleOpenIds($user) : [];
    }
}
