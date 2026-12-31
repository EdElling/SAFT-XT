<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\RunListTabs;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\AppFilter;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Liste „Einmalig“ (B-051 P6a.1a, Nr. 65, B-275, Nr. 117): Instanzen mit eigener Definition, vom Assistenten
 * vorgeschlagen oder im Editor einmal ausgeführt (Spalte und Filter „Herkunft“), sichtbar wie jede Instanz
 * (ProcessInstanceResource::getEloquentQuery(): eigene und die der Apps, deren Läufe die Person verwaltet).
 */
class ListAssistantRuns extends ListRecords
{
    use HasAppTabs;
    use RunListTabs;

    protected static string $resource = ProcessInstanceResource::class;

    /** Herkünfte einer einmaligen Instanz. */
    public const array ORIGINS = [ProcessInstance::MANUAL, ProcessInstance::ASSISTANT];

    /** Status, die eine einmalige Instanz haben kann, in der Reihenfolge seines Lebens. */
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

    /** Von welcher Liste aus geöffnet (runs, processes): Vorgabe des Filters „Art“ und Ziel des ersten Reiters. */
    #[Url]
    public ?string $from = null;

    /** Die Policy kennt kein viewAny: Die Liste zeigt ohnehin nur, was die Person sehen darf. */
    public static function canAccess(array $parameters = []): bool
    {
        return auth()->user() instanceof User;
    }

    /** Mehrere Rechte öffnen die Liste: Apps nach ProcessPermissions::listAppIds(). */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        return $user instanceof User ? ProcessPermissions::listAppIds($user, self::onceRunsQuery()) : [];
    }

    protected function runListTab(): string
    {
        return 'assistant';
    }

    /** Die Filter bleiben in der Sitzung: Wer von „Läufe“ bzw. „Prozesse“ kommt, sieht trotzdem deren Art. */
    public function mount(): void
    {
        parent::mount();

        if (in_array($this->from, ['runs', 'processes'], true)) {
            $this->tableFilters['kind'] = ['value' => $this->from === 'processes' ? ProcessFormat::PROCESS : ProcessFormat::RUN];
        }
    }

    protected function runListOrigin(): string
    {
        return $this->from === 'processes' ? 'processes' : 'runs';
    }

    protected function appTabsQuery(): Builder
    {
        return self::onceRunsQuery();
    }

    public function getTitle(): string
    {
        return __('processes.ui.once_runs.title');
    }

    public function getSubheading(): ?string
    {
        return __('processes.ui.once_runs.description');
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return $this->from === 'processes'
            ? [ProcessResource::getUrl('index') => __('processes.flow.plural'), __('processes.ui.once_runs.title')]
            : [ProcessDefinitionResource::getUrl('index') => __('processes.ui.plural'), __('processes.ui.once_runs.title')];
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->whereNotNull('definition')->with(['user', 'app']))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('processes.monitoring.search'))
            ->recordUrl(static fn (ProcessInstance $record): string => ProcessInstanceResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('processes.ui.once_runs.empty'))
            ->columns([
                TextColumn::make('started_at')->label(__('processes.ui.fields.started'))->dateTime('d.m.Y H:i:s'),
                TextColumn::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayStatus(true))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('processes.status.'.$state))
                    ->color(static fn (string $state): string => ProcessDefinitionsTable::color($state)),
                TextColumn::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayName())
                    ->searchable(query: static fn (Builder $query, string $search): Builder => ProcessInstance::whereNameContains($query, $search)),
                // Lauf oder Prozess (B-051 P6a.2a).
                TextColumn::make('kind')->label(__('processes.monitoring.kind'))
                    ->state(static fn (ProcessInstance $record): string => __('processes.monitoring.kinds.'.($record->isProcess() ? ProcessFormat::PROCESS : ProcessFormat::RUN))),
                TextColumn::make('origin')->label(__('processes.monitoring.origin'))
                    ->formatStateUsing(static fn (string $state): string => __('processes.monitoring.origins.'.$state)),
                TextColumn::make('user.name')->label(__('processes.ui.fields.person'))->searchable(),
                AppFilter::column(),
                TextColumn::make('hits')->label(__('processes.ui.fields.hits'))->numeric()
                    ->state(static fn (ProcessInstance $record): int => count($record->hitVersions())),
                TextColumn::make('finished_at')->label(__('processes.ui.fields.finished'))->dateTime('d.m.Y H:i:s')->placeholder('–'),
                TextColumn::make('message')->label(__('processes.ui.fields.message'))->searchable()->wrap()->placeholder('–'),
            ])
            ->filters([
                // Lauf oder Prozess (B-051 P6a.2a): vorgewählt nach der Liste, von der aus geöffnet.
                SelectFilter::make('kind')
                    ->label(__('processes.monitoring.kind'))
                    ->options([ProcessFormat::RUN => __('processes.monitoring.kinds.run'), ProcessFormat::PROCESS => __('processes.monitoring.kinds.process')])
                    ->default(fn (): ?string => match ($this->from) {
                        'processes' => ProcessFormat::PROCESS,
                        'runs' => ProcessFormat::RUN,
                        default => null,
                    })
                    ->query(static fn (Builder $query, array $data): Builder => self::onceKind($query, is_string($data['value'] ?? null) ? $data['value'] : null)),
                SelectFilter::make('origin')
                    ->label(__('processes.monitoring.origin'))
                    ->options(static fn (): array => collect(self::ORIGINS)
                        ->mapWithKeys(static fn (string $origin): array => [$origin => __('processes.monitoring.origins.'.$origin)])->all()),
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->options(static fn (): array => collect(self::STATUSES)
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.status.'.$status)])->all()),
            ]);
    }
}
