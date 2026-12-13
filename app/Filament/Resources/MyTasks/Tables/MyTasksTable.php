<?php

declare(strict_types=1);

namespace App\Filament\Resources\MyTasks\Tables;

use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Models\HumanTask;
use App\Processes\HumanTasks;
use App\Reports\Dialects\QueryDialectResolver;
use App\Support\AppLocale;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Liste „Meine Aufgaben“ (B-142 P3.3), Spalten auch für das Widget auf dem Dashboard. */
final class MyTasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns(withStatus: true))
            ->defaultSort(static fn (Builder $query): Builder => self::byDue($query))
            ->filters([
                SelectFilter::make('status')
                    ->label(__('human_tasks.fields.status'))
                    ->options(collect(HumanTask::STATUSES)->mapWithKeys(static fn (string $status): array => [$status => __('human_tasks.status.'.$status)])->all())
                    ->default(HumanTask::OPEN),
            ])
            ->recordUrl(static fn (HumanTask $record): string => MyTaskResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('human_tasks.empty'))
            ->paginated([10, 25, 50]);
    }

    /**
     * Nach Frist, ohne Frist zuletzt (auf allen Datenbanken gleich, Nr. 73), dann die neuesten.
     *
     * @param  Builder<HumanTask>  $query
     * @return Builder<HumanTask>
     */
    public static function byDue(Builder $query): Builder
    {
        $dialect = app(QueryDialectResolver::class)->tryFor($query->getModel()->getConnection());
        $dialect === null ? $query->orderBy('due_at') : $dialect->orderByEmptyLast($query->getQuery(), $query->qualifyColumn('due_at'), 'asc');

        return $query->orderByDesc($query->qualifyColumn('id'));
    }

    /** @return list<TextColumn> */
    public static function columns(bool $withStatus): array
    {
        return array_values(array_filter([
            TextColumn::make('title')->label(__('human_tasks.fields.title'))
                ->state(static fn (HumanTask $record): string => $record->displayTitle())
                ->description(static fn (HumanTask $record): string => __('human_tasks.kinds.'.$record->kind))
                ->wrap(),
            TextColumn::make('record_key')->label(__('human_tasks.fields.record'))
                ->state(static fn (HumanTask $record): ?string => app(HumanTasks::class)->recordLabel($record))
                ->url(static fn (HumanTask $record): ?string => MyTaskResource::recordUrl($record))
                ->placeholder('–'),
            TextColumn::make('app.name')->label(__('human_tasks.fields.app'))->placeholder('–')->toggleable(),
            TextColumn::make('due_at')->label(__('human_tasks.fields.due'))
                ->state(static fn (HumanTask $record): ?string => AppLocale::dateTime($record->due_at))
                ->color(static fn (HumanTask $record): ?string => $record->overdue() ? 'danger' : null)
                ->placeholder('–'),
            $withStatus ? TextColumn::make('status')->label(__('human_tasks.fields.status'))->badge()
                ->formatStateUsing(static fn (string $state): string => __('human_tasks.status.'.$state))
                ->color(static fn (string $state): string => match ($state) {
                    HumanTask::OPEN => 'warning',
                    HumanTask::DONE => 'success',
                    default => 'gray',
                }) : null,
        ]));
    }
}
