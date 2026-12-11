<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Tables;

use App\Filament\Resources\Rules\RuleResource;
use App\Filament\Support\AppFilter;
use App\Filament\Support\RowIcons;
use App\Models\ProcessDefinition;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Liste „Regeln“: Name, Grundtabelle, Reihenfolge, aktiv, Versionen; Bearbeiten, Löschen. */
class RulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(static fn (Builder $query): Builder => $query->orderBy('custom_table_id')->orderBy('sort_order')->orderBy('key'))
            ->recordUrl(static fn (ProcessDefinition $record): string => RuleResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName())
                    ->description(static fn (ProcessDefinition $record): string => (string) $record->key)
                    ->searchable(['key'])
                    ->wrap(),
                TextColumn::make('table')
                    ->label(__('rules.ui.fields.table'))
                    ->state(static fn (ProcessDefinition $record): ?string => $record->customTable->label ?? self::draftTable($record))
                    ->placeholder('–'),
                TextColumn::make('sort_order')->label(__('rules.ui.fields.sort_order'))->sortable(),
                IconColumn::make('is_active')->label(__('processes.ui.fields.is_active'))->boolean(),
                TextColumn::make('current_version')
                    ->label(__('processes.ui.fields.approved_version'))
                    ->placeholder('–'),
                TextColumn::make('latest_version')
                    ->label(__('processes.ui.fields.latest_version'))
                    ->state(static function (ProcessDefinition $record): string {
                        $latest = $record->latestVersion();

                        return $latest === null ? '–' : $latest->version.($latest->isApproved() ? '' : ' ('.__('processes.ui.versions.draft_short').')');
                    })
                    ->toggleable(),
                AppFilter::column(),
            ])
            ->recordActions(RowIcons::of([
                EditAction::make()->iconButton()->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()->iconButton()->tooltip(__('filament-actions::delete.single.label')),
            ]));
    }

    /** Noch nicht freigegeben: der Name der Tabelle aus dem Entwurf. */
    private static function draftTable(ProcessDefinition $record): ?string
    {
        $name = $record->latestVersion()?->document()['trigger']['table'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
