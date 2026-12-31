<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Support\PersonalAutomationHint;
use App\Filament\Support\PersonUsageHint;
use App\Filament\Support\RowIcons;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('common.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('common.roles'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('common.active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label(__('users.table.last_login'))
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('common.created'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('common.active')),
                SelectFilter::make('roles')
                    ->label(__('common.role'))
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                Filter::make('without_roles')
                    ->label(__('users.table.without_role'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave('roles')),
                TernaryFilter::make('sso_linked')
                    ->label(__('users.table.sso_linked'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('social_accounts'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('social_accounts'),
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions(RowIcons::of([
                EditAction::make(),
                DeleteAction::make()->modalDescription(fn (): string => __('users.delete.soft'))
                    ->schema(static fn (User $record): array => [...PersonalAutomationHint::trashing([$record]), ...PersonUsageHint::leaving([$record])]),
                RestoreAction::make()
                    ->schema(static fn (User $record): array => PersonalAutomationHint::restoring([$record])),
                // Nur bei gelöschten Konten sichtbar (Filament), neben „Wiederherstellen“.
                ForceDeleteAction::make()->modalDescription(fn (): string => __('users.delete.force'))
                    ->schema(static fn (User $record): array => [...PersonalAutomationHint::erasing([$record]), ...PersonUsageHint::erasing([$record])]),
            ]))
            ->toolbarActions([
                BulkActionGroup::make([
                    // Pro Datensatz autorisieren: verhindert z. B. Selbst-Löschung per Bulk.
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete')
                        ->modalDescription(fn (): string => __('users.delete.soft'))
                        ->schema(static fn (Collection $records): array => [...PersonalAutomationHint::trashing($records), ...PersonUsageHint::leaving($records)]),
                    ForceDeleteBulkAction::make()->authorizeIndividualRecords('forceDelete')
                        ->modalDescription(fn (): string => __('users.delete.force'))
                        ->schema(static fn (Collection $records): array => [...PersonalAutomationHint::erasing($records), ...PersonUsageHint::erasing($records)]),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore')
                        ->schema(static fn (Collection $records): array => PersonalAutomationHint::restoring($records)),
                ]),
            ]);
    }
}
