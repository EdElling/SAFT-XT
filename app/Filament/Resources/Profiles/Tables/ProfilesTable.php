<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Tables;

use App\Filament\Resources\Roles\Actions\CopyRoleAction;
use App\Filament\Support\RowIcons;
use App\Models\Role;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Liste der Profile (B-220): wie die Rollenliste, ohne Spalte „App“. */
class ProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label(__('common.permissions'))
                    ->counts('permissions')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label(__('common.users'))
                    ->counts('users')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('common.changed'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions(RowIcons::of([
                ViewAction::make()->hidden(fn (Role $record): bool => auth()->user()?->can('update', $record) ?? false),
                EditAction::make(),
                CopyRoleAction::make(),
                DeleteAction::make(),
            ]))
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
