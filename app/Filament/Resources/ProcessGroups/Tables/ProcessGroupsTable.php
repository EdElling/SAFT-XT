<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups\Tables;

use App\Filament\Support\AppFilter;
use App\Filament\Support\RowIcons;
use App\Models\ProcessGroup;
use App\Processes\StartRoles;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Liste der Gruppen (B-273 W3, Nr. 107) in ihrer Reihenfolge, mit Zahl der Läufe und Prozesse. */
final class ProcessGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->emptyStateHeading(__('automation.groups.empty'))
            ->emptyStateDescription(__('automation.groups.empty_help'))
            ->columns([
                TextColumn::make('sort_order')->label(__('automation.groups.sort_order'))->sortable(),
                TextColumn::make('name')->label(__('automation.groups.name'))
                    ->state(static fn (ProcessGroup $record): string => $record->displayName())
                    ->description(static fn (ProcessGroup $record): string => (string) $record->getTranslation('description', app()->getLocale())),
                TextColumn::make('process_definitions_count')->label(__('automation.groups.definitions')),
                AppFilter::column(),
            ])
            ->recordActions(RowIcons::of([
                EditAction::make()->iconButton()->tooltip(__('filament-actions::edit.single.label')),
                // Die Definitionen laufen ohne Gruppe weiter („Weitere“); die Nachfrage nennt ihre Zahl.
                DeleteAction::make()->iconButton()->tooltip(__('filament-actions::delete.single.label'))
                    ->modalDescription(static fn (ProcessGroup $record): string => self::deleteHint($record, (int) $record->process_definitions_count)),
            ]));
    }

    /**
     * Nachfrage beim Löschen: Was mit den Definitionen geschieht und, wenn Rollen es haben, dass das Startrecht der Gruppe
     * entfällt (B-273 W4, Nr. 108).
     */
    public static function deleteHint(ProcessGroup $group, int $definitions): string
    {
        $hint = trans_choice('automation.groups.delete_hint', $definitions, ['count' => $definitions]);
        $roles = StartRoles::holders($group->startPermission(), (int) $group->app_id);

        return $roles === [] ? $hint : $hint.' '.__('automation.groups.delete_rights', ['name' => $group->displayName(), 'roles' => implode(', ', $roles)]);
    }
}
