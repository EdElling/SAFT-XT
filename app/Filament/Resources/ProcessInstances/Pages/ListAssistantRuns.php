<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\RunListTabs;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\AppFilter;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Läufe des Assistenten (B-051 P6a.1a, Nr. 65): Instanzen ohne Definition, sichtbar wie jede Instanz
 * (ProcessInstanceResource::getEloquentQuery(): eigene und die der Apps, deren Läufe die Person verwaltet).
 */
class ListAssistantRuns extends ListRecords
{
    use HasAppTabs;
    use RunListTabs;

    protected static string $resource = ProcessInstanceResource::class;

    /** Status, die ein Lauf des Assistenten haben kann, in der Reihenfolge seines Lebens. */
    public const array STATUSES = [
        ProcessInstance::PROPOSED,
        ProcessInstance::RUNNING,
        ProcessInstance::PAUSED,
        ProcessInstance::DONE,
        ProcessInstance::FAILED,
        ProcessInstance::CANCELLED,
        ProcessInstance::UNDONE,
        ProcessInstance::REJECTED,
        ProcessInstance::REPLACED,
    ];

    /** Die Policy kennt kein viewAny: Die Liste zeigt ohnehin nur, was die Person sehen darf. */
    public static function canAccess(array $parameters = []): bool
    {
        return auth()->user() instanceof User;
    }

    /** Mehrere Rechte öffnen die Liste: Apps nach ProcessPermissions::listAppIds(). */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        return $user instanceof User ? ProcessPermissions::listAppIds($user, self::assistantRunsQuery()) : [];
    }

    protected function runListTab(): string
    {
        return 'assistant';
    }

    protected function appTabsQuery(): Builder
    {
        return self::assistantRunsQuery();
    }

    public function getTitle(): string
    {
        return __('processes.ui.assistant_runs.title');
    }

    public function getSubheading(): ?string
    {
        return __('processes.ui.assistant_runs.description');
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [ProcessDefinitionResource::getUrl('index') => __('processes.ui.plural'), __('processes.ui.assistant_runs.title')];
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->whereNull('process_definition_id')->where('origin', ProcessInstance::ASSISTANT)->with(['user', 'app']))
            ->defaultSort('id', 'desc')
            ->recordUrl(static fn (ProcessInstance $record): string => ProcessInstanceResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('processes.ui.assistant_runs.empty'))
            ->columns([
                TextColumn::make('started_at')->label(__('processes.ui.fields.started'))->dateTime('d.m.Y H:i:s'),
                TextColumn::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayStatus())
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('processes.status.'.$state))
                    ->color(static fn (string $state): string => ProcessDefinitionsTable::color($state)),
                TextColumn::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayName()),
                TextColumn::make('user.name')->label(__('processes.ui.fields.person')),
                AppFilter::column(),
                TextColumn::make('hits')->label(__('processes.ui.fields.hits'))->numeric()
                    ->state(static fn (ProcessInstance $record): int => count($record->hitVersions())),
                TextColumn::make('finished_at')->label(__('processes.ui.fields.finished'))->dateTime('d.m.Y H:i:s')->placeholder('–'),
                TextColumn::make('message')->label(__('processes.ui.fields.message'))->wrap()->placeholder('–'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->options(static fn (): array => collect(self::STATUSES)
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.status.'.$status)])->all()),
            ]);
    }
}
