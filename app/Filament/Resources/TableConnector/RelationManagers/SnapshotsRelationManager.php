<?php

declare(strict_types=1);

namespace App\Filament\Resources\TableConnector\RelationManagers;

use App\Apps\AppPermissions;
use App\Exceptions\BusinessRuleException;
use App\ExternalData\Snapshots\SnapshotService;
use App\Filament\Resources\ScheduledTasks\ScheduledTaskResource;
use App\Filament\Resources\TableConnector\TableConnectorResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Filament\Support\RowIcons;
use App\Models\CustomTable;
use App\Models\DataSnapshot;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Support\AppLocale;
use App\Tasks\SnapshotSchedules;
use App\Tasks\Types\SnapshotRefreshTask;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * Datenstände einer angebundenen Tabelle: Liste, „Jetzt aktualisieren“, Aufbewahrung und Löschen.
 * Ansehen mit table_connector.view, alles Ändernde mit table_connector.update. Gezogen wird ein Stand als Arbeit
 * (Fundament 2, F3b): kleine Tabellen sind nach der kurzen Mitarbeit im Request fertig, grosse laufen im Hintergrund –
 * der Stand „läuft“ verweist auf seine Arbeit, die Liste fragt derweil nach.
 */
class SnapshotsRelationManager extends RelationManager
{
    protected static string $relationship = 'snapshots';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('snapshots.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return TableConnectorResource::allows('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return ! $this->allowed('update');
    }

    /** Recht table_connector.<ability> in der App der angebundenen Tabelle (B-187 A1). */
    private function allowed(string $ability): bool
    {
        return TableConnectorResource::allows($ability, $this->getOwnerRecord());
    }

    private function ownerTable(): CustomTable
    {
        /** @var CustomTable $table */
        $table = $this->getOwnerRecord();

        return $table;
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** Zeitpläne, die diese Tabelle aktualisieren (direkt oder über die Verbindung), mit Link zur Aufgabe. */
    private function scheduleLine(): string
    {
        $tasks = app(SnapshotSchedules::class)->for($this->ownerTable());

        if ($tasks->isEmpty()) {
            return e(__('tasks.snapshot_no_schedule'));
        }

        $items = $tasks->map(function (ScheduledTask $task): string {
            $text = e(__('tasks.snapshot_schedule_item', [
                'schedule' => $task->schedule()->describe(),
                'next' => $task->next_run_at?->format('d.m.Y H:i') ?? '–',
            ]));

            return (self::user()?->can('view', $task) ?? false)
                ? '<a class="underline" href="'.e(ScheduledTaskResource::getUrl('edit', ['record' => $task])).'">'.$text.'</a>'
                : $text;
        });

        return e(__('tasks.snapshot_schedules', ['schedules' => ''])).$items->implode('; ');
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(fn (): HtmlString => new HtmlString(e(__('snapshots.description')).'<br><span data-snapshot-schedule>'.$this->scheduleLine().'</span>'))
            ->modifyQueryUsing(fn ($query) => $query->with(['creator', 'work']))
            ->poll(fn (): ?string => $this->ownerTable()->snapshots()->where('status', DataSnapshot::RUNNING)->exists() ? '5s' : null)
            ->defaultSort('started_at', 'desc')
            ->emptyStateHeading(__('snapshots.none'))
            ->columns([
                TextColumn::make('started_at')
                    ->label(__('snapshots.time'))
                    ->dateTime('d.m.Y H:i:s'),
                TextColumn::make('status')
                    ->label(__('snapshots.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('snapshots.statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        DataSnapshot::COMPLETE => 'success',
                        DataSnapshot::FAILED => 'danger',
                        default => 'warning',
                    })
                    // Ein laufender Stand führt zu seiner Arbeit (Fortschritt, Abbrechen).
                    ->url(fn (DataSnapshot $record): ?string => $record->isRunning() && $record->work !== null && (self::user()?->can('view', $record->work) ?? false)
                        ? WorkItemResource::getUrl('view', ['record' => $record->work])
                        : null),
                TextColumn::make('row_count')
                    ->label(__('snapshots.rows'))
                    ->numeric(thousandsSeparator: '\'')
                    ->alignEnd(),
                TextColumn::make('creator.name')->label(__('snapshots.by'))->placeholder(__('snapshots.automatic')),
                TextColumn::make('message')->label(__('snapshots.message'))->wrap(),
            ])
            ->headerActions([
                Action::make('setupSchedule')
                    ->label(__('tasks.setup_snapshot_schedule'))
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->visible(fn (): bool => ($user = self::user()) !== null && AppPermissions::can($user, 'tasks.create', $this->ownerTable()->app_id))
                    ->url(fn (): string => ScheduledTaskResource::getUrl('create', ['type' => SnapshotRefreshTask::KEY, 'table' => $this->ownerTable()->id])),
                Action::make('refreshSnapshot')
                    ->label(__('snapshots.refresh'))
                    ->icon('heroicon-o-arrow-path')
                    ->authorize(fn (): bool => $this->allowed('update'))
                    // Als Arbeit mit 5 s Mitarbeit: fertig → Meldung wie bisher, sonst Hinweis mit Link auf die Arbeit.
                    ->action(function (): void {
                        try {
                            $item = app(SnapshotService::class)->start($this->ownerTable(), self::user(), 5.0);
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }

                        if ($item->status === WorkItem::DONE) {
                            Notification::make()->success()->title((string) $item->message)->send();
                        } elseif ($item->isOpen()) {
                            Notification::make()->info()->title(__('snapshots.started'))
                                ->actions([Action::make('open')->label(__('work.notifications.open'))->url(WorkItemResource::getUrl('view', ['record' => $item]))])
                                ->send();
                        } else {
                            Notification::make()->danger()->title((string) $item->message)->persistent()->send();
                        }
                    }),
                Action::make('retention')
                    ->label(__('snapshots.retention'))
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->authorize(fn (): bool => $this->allowed('update'))
                    ->fillForm(fn (): array => [
                        'snapshot_keep' => $this->ownerTable()->snapshot_keep,
                        'snapshot_max_days' => $this->ownerTable()->snapshot_max_days,
                    ])
                    ->schema([
                        TextInput::make('snapshot_keep')
                            ->label(__('snapshots.keep'))
                            ->helperText(__('snapshots.keep_help'))
                            ->integer()
                            ->required()
                            ->minValue(1)
                            ->maxValue(100),
                        TextInput::make('snapshot_max_days')
                            ->label(__('snapshots.max_days'))
                            ->helperText(__('snapshots.max_days_help'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(3650),
                    ])
                    ->action(function (array $data): void {
                        $table = $this->ownerTable();
                        $table->update([
                            'snapshot_keep' => (int) $data['snapshot_keep'],
                            'snapshot_max_days' => filled($data['snapshot_max_days'] ?? null) ? (int) $data['snapshot_max_days'] : null,
                        ]);
                        app(SnapshotService::class)->prune($table);
                        Notification::make()->success()->title(__('snapshots.retention_saved'))->send();
                    }),
                Action::make('deleteAllSnapshots')
                    ->label(__('snapshots.delete_all'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('snapshots.delete_all_heading'))
                    ->modalDescription(__('snapshots.delete_all_description'))
                    ->authorize(fn (): bool => $this->allowed('update'))
                    ->visible(fn (): bool => $this->ownerTable()->snapshots()->exists())
                    ->action(function (): void {
                        app(SnapshotService::class)->deleteAll($this->ownerTable(), self::user());
                        Notification::make()->success()->title(__('snapshots.deleted_all'))->send();
                    }),
            ])
            ->recordActions(RowIcons::of([
                Action::make('deleteSnapshot')
                    ->label(__('snapshots.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (DataSnapshot $record): string => __('snapshots.delete_heading', ['time' => AppLocale::dateTime($record->started_at) ?? '–']))
                    ->authorize(fn (): bool => $this->allowed('update'))
                    ->action(function (DataSnapshot $record): void {
                        app(SnapshotService::class)->delete($record, self::user());
                        Notification::make()->success()->title(__('snapshots.deleted'))->send();
                    }),
            ]));
    }
}
