<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Tables;

use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Support\AppFilter;
use App\Filament\Support\ProcessGroupSelect;
use App\Filament\Support\RowIcons;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Liste „Prozesse“: Name, aktiv, Versionen, offene Instanzen; Starten, Bearbeiten (verwalten), Löschen. */
class ProcessesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('key')
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('process_group'))
            ->recordUrl(static fn (ProcessDefinition $record): string => ProcessResource::getUrl(
                auth()->user()?->can('update', $record) ? 'edit' : 'view',
                ['record' => $record],
            ))
            ->columns([
                TextColumn::make('name')
                    ->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName())
                    ->description(static fn (ProcessDefinition $record): string => (string) $record->key)
                    ->searchable(['key'])
                    ->wrap(),
                ProcessDefinitionsTable::activeColumn(),
                TextColumn::make('current_version')
                    ->label(__('processes.ui.fields.approved_version'))
                    ->placeholder('–'),
                TextColumn::make('latest_version')
                    ->label(__('processes.ui.fields.latest_version'))
                    ->state(static fn (ProcessDefinition $record): string => self::latest($record))
                    ->toggleable(),
                TextColumn::make('open_instances')
                    ->label(__('processes.flow.open_instances'))
                    ->state(static fn (ProcessDefinition $record): int => self::open($record))
                    ->badge()
                    ->color(static fn (int $state): string => $state > 0 ? 'info' : 'gray'),
                ProcessGroupSelect::column(),
                AppFilter::column(),
            ])
            ->filters([ProcessGroupSelect::filter()])
            ->recordActions(RowIcons::of([
                StartProcessAction::make()->iconButton(),
                EditAction::make()->iconButton()->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()->iconButton()->tooltip(__('filament-actions::delete.single.label')),
            ]));
    }

    private static function latest(ProcessDefinition $record): string
    {
        $latest = $record->latestVersion();

        return $latest === null ? '–' : $latest->version.($latest->isApproved() ? '' : ' ('.__('processes.ui.versions.draft_short').')');
    }

    /** Offene Instanzen, die die Person sieht: mit *verwalten* alle, sonst die eigenen. */
    private static function open(ProcessDefinition $record): int
    {
        $user = auth()->user();

        return $record->instances()->whereIn('status', ProcessInstance::OPEN)
            ->when(! ($user?->can('update', $record) ?? false), static fn ($query) => $query->where('user_id', $user?->getAuthIdentifier()))
            ->count();
    }
}
