<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\AppFilter;
use App\Filament\Support\ValidityColumn;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Automatisierung › Überwachung (B-142 P3.4b, ARCHITECTURE Nr. 90, PROCESSES.md §7.7, §12): die Instanzen der Apps, in
 * denen die Person Prozesse verwaltet oder überwacht, über Läufe und Prozesse hinweg, auch einmalige. Was sie
 * sieht, bestimmt ProcessPermissions::instanceScope(); ein Klick öffnet die Instanzseite mit den Knöpfen aus §7.7.
 * Gegliedert wird über Filter, nicht über Reiter je Art (WORKFLOWS.md §9 Leitplanke 8).
 */
class ListProcessInstances extends ListRecords
{
    use HasAppTabs;

    protected static string $resource = ProcessInstanceResource::class;

    /** Zustände im Filter, in der Reihenfolge des Lebens einer Instanz. */
    public const array STATUSES = [
        ProcessInstance::RUNNING,
        ProcessInstance::WAITING,
        ProcessInstance::PAUSED,
        ProcessInstance::FAILED,
        ProcessInstance::DONE,
        ProcessInstance::CANCELLED,
        ProcessInstance::UNDONE,
    ];

    /** Vorgabe des Filters „Zustand“: was Aufmerksamkeit braucht. */
    public const array ATTENTION = [ProcessInstance::RUNNING, ProcessInstance::WAITING, ProcessInstance::PAUSED, ProcessInstance::FAILED];

    /** Die Policy kennt kein viewAny (die Instanzseite steht allen offen, die ihre Instanz sehen): Zugang hier. */
    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return $user instanceof User && ProcessPermissions::seesMonitoring($user);
    }

    public function getTitle(): string
    {
        return __('processes.monitoring.title');
    }

    public function getSubheading(): ?string
    {
        return __('processes.monitoring.description');
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [ProcessInstanceResource::getUrl('index') => __('processes.monitoring.title')];
    }

    /** Apps, in denen die Person verwaltet oder überwacht; null: alle. */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        return $user instanceof User ? ProcessPermissions::monitoringAppIds($user) : [];
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['user', 'app', 'recordTable', 'process_definition.owner']))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('processes.monitoring.search'))
            ->recordUrl(static fn (ProcessInstance $record): string => ProcessInstanceResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading(__('processes.monitoring.empty'))
            ->columns([
                TextColumn::make('started_at')->label(__('processes.ui.fields.started'))->dateTime('d.m.Y H:i:s')->placeholder('–'),
                TextColumn::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayStatus(true))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('processes.status.'.$state))
                    ->color(static fn (string $state): string => ProcessDefinitionsTable::color($state)),
                TextColumn::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessInstance $record): string => $record->displayName())
                    ->searchable(query: static fn (Builder $query, string $search): Builder => ProcessInstance::whereNameContains($query, $search)),
                TextColumn::make('kind')->label(__('processes.monitoring.kind'))
                    ->state(static fn (ProcessInstance $record): ?string => ($kind = self::kindOf($record)) === null ? null : __('processes.monitoring.kinds.'.$kind))
                    ->placeholder('–'),
                ValidityColumn::make(),
                TextColumn::make('record_key')->label(__('processes.flow.record'))
                    ->state(static fn (ProcessInstance $record): ?string => ProcessInstanceResource::recordLabel($record))
                    ->placeholder('–')
                    ->toggleable(),
                TextColumn::make('origin')->label(__('processes.monitoring.origin'))
                    ->formatStateUsing(static fn (string $state): string => __('processes.monitoring.origins.'.$state))
                    ->toggleable(),
                TextColumn::make('user.name')->label(__('processes.ui.fields.person'))->searchable()->placeholder('–'),
                AppFilter::column(),
                TextColumn::make('finished_at')->label(__('processes.ui.fields.finished'))->dateTime('d.m.Y H:i:s')->placeholder('–')->toggleable(),
                TextColumn::make('message')->label(__('processes.ui.fields.message'))->searchable()->wrap()->placeholder('–'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->multiple()
                    ->default(self::ATTENTION)
                    ->options(static fn (): array => collect(self::STATUSES)
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.status.'.$status)])->all()),
                SelectFilter::make('kind')
                    ->label(__('processes.monitoring.kind'))
                    ->options(static fn (): array => collect([ProcessFormat::RUN, ProcessFormat::PROCESS])
                        ->mapWithKeys(static fn (string $kind): array => [$kind => __('processes.monitoring.kinds.'.$kind)])->all())
                    ->query(static function (Builder $query, array $data): Builder {
                        $kind = $data['value'] ?? null;

                        // Eine einmalige Instanz trägt ihre Art in der eigenen Definition; ist die Definition gelöscht,
                        // kennt SAFT die Art nicht mehr.
                        return blank($kind) ? $query : $query->where(static fn (Builder $query): Builder => $query
                            ->whereHas('process_definition', static fn (Builder $definition): Builder => $definition->where('kind', $kind))
                            ->orWhere('definition->kind', $kind));
                    }),
                ValidityColumn::instances(),
                // Lauf oder Prozess (B-273 W3): Ziel des Links „Instanzen“ einer Kachel auf der Seite „Automatisierung“.
                SelectFilter::make('process_definition_id')
                    ->label(__('automation.monitor.definition'))
                    ->searchable()
                    ->options(static fn (): array => ProcessDefinition::query()
                        ->whereIn('id', ProcessInstanceResource::getEloquentQuery()->whereNotNull('process_definition_id')->select('process_definition_id'))
                        ->orderBy('key')->get()
                        ->mapWithKeys(static fn (ProcessDefinition $definition): array => [(int) $definition->id => $definition->displayName()])->all()),
                SelectFilter::make('origin')
                    ->label(__('processes.monitoring.origin'))
                    ->options(static fn (): array => collect(ProcessInstance::ORIGINS)
                        ->mapWithKeys(static fn (string $origin): array => [$origin => __('processes.monitoring.origins.'.$origin)])->all()),
                SelectFilter::make('user_id')
                    ->label(__('processes.ui.fields.person'))
                    ->searchable()
                    ->options(static fn (): array => User::query()
                        ->whereIn('id', ProcessInstanceResource::getEloquentQuery()->whereNotNull('user_id')->select('user_id'))
                        ->orderBy('name')->pluck('name', 'id')->all()),
            ]);
    }

    /** Art einer Instanz für die Anzeige: Lauf oder Prozess, auch einmalig; null, wenn ihre Definition gelöscht ist. */
    public static function kindOf(ProcessInstance $instance): ?string
    {
        return match (true) {
            $instance->document() === [] => null,
            $instance->isProcess() => ProcessFormat::PROCESS,
            default => ProcessFormat::RUN,
        };
    }
}
