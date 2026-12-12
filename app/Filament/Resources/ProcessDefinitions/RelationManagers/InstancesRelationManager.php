<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\RelationManagers;

use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Instanzen eines Laufs (PROCESSES.md §12): wer die Läufe der App verwaltet, sieht alle, sonst nur die eigenen
 * (ProcessInstancePolicy). Ein Klick öffnet die Instanzseite.
 */
class InstancesRelationManager extends RelationManager
{
    protected static string $relationship = 'instances';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('processes.ui.instances');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $all = $user instanceof User && $user->can('update', $this->getOwnerRecord());

        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user')
                ->when(! $all, static fn (Builder $query): Builder => $query->where('user_id', $user?->getAuthIdentifier())))
            ->defaultSort('id', 'desc')
            ->recordUrl(static fn (ProcessInstance $record): string => ProcessInstanceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('started_at')->label(__('processes.ui.fields.started'))->dateTime('d.m.Y H:i:s'),
                TextColumn::make('status')
                    ->label(__('processes.ui.fields.status'))
                    // Abgelaufen, aber noch nicht abgebrochen: „Verfallen“ wie in der Übersicht (B-223).
                    ->state(static fn (ProcessInstance $record): string => $record->displayStatus(true))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('processes.status.'.$state))
                    ->color(static fn (string $state): string => ProcessDefinitionsTable::color($state)),
                // Prozess für einen Datensatz (B-142 P3.2): welcher, mit der heutigen Bezeichnung, wenn die Person ihn sieht.
                TextColumn::make('record_key')->label(__('processes.flow.record'))
                    ->visible(fn (): bool => ($owner = $this->getOwnerRecord()) instanceof ProcessDefinition && $owner->startsForRecord())
                    ->state(static fn (ProcessInstance $record): ?string => ProcessInstanceResource::recordLabel($record))
                    ->placeholder('–'),
                TextColumn::make('user.name')->label(__('processes.ui.fields.user'))
                    ->placeholder(static fn (ProcessInstance $record): string => $record->scheduled() ? __('processes.ui.by_schedule') : '–'),
                TextColumn::make('process_version.version')->label(__('processes.ui.fields.version')),
                TextColumn::make('finished_at')->label(__('processes.ui.fields.finished'))->dateTime('d.m.Y H:i:s')->placeholder('–'),
                TextColumn::make('message')->label(__('processes.ui.fields.message'))->wrap()->placeholder('–'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->options(static fn (): array => collect([...ProcessInstance::OPEN, ProcessInstance::DONE, ProcessInstance::FAILED, ProcessInstance::CANCELLED, ProcessInstance::UNDONE])
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.status.'.$status)])->all()),
            ]);
    }
}
