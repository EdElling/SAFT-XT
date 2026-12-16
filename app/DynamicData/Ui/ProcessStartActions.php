<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\Exceptions\BusinessRuleException;
use App\Filament\Support\ParamInputs;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessTriggers;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Workflow starten“ am Datensatz (B-272 W1, WORKFLOWS.md §3.2 Nr. 1, ARCHITECTURE Nr. 104): Prozesse der Tabelle mit
 * `trigger.manual`, die die Person starten darf (ProcessPermissions::canStartForRecord()). Eine Aktion in der Zeile, im
 * Dialog „Workflows“ und als Sammelaktion; der Dialog nimmt einen Prozess (bei mehreren zuerst die Wahl), zeigt seine
 * Zusammenfassung und baut die Parameter aus ParamInputs. Kein Dialog am Regel-Knopf (WORKFLOWS.md §9 Leitplanke 2).
 */
final class ProcessStartActions
{
    public const string ICON = 'heroicon-o-play-circle';

    /**
     * Aktionen je Zeile: „Workflow starten“ (wenn erlaubt) und der Dialog „Workflows“ (wenn die Tabelle Prozesse für
     * einen Datensatz hat). Aus derselben Abfrage wie die Regel-Knöpfe (TableDefinitions), ohne weitere beim Laden.
     *
     * @return list<Action>
     */
    public static function rowActions(CustomTable $table): array
    {
        if (! RecordWorkflows::available($table)) {
            return [];
        }

        return array_values(array_filter([self::record($table), RecordWorkflows::action($table, 'workflowsRow')]));
    }

    /** @return list<BulkAction> */
    public static function bulkActions(CustomTable $table): array
    {
        return array_values(array_filter([self::bulk($table)]));
    }

    /** Aktion für einen Datensatz; null, wenn die Person keinen Prozess der Tabelle von Hand starten darf. */
    public static function record(CustomTable $table, string $name = 'startWorkflow'): ?Action
    {
        $processes = self::processes($table);

        if ($processes === []) {
            return null;
        }

        return Action::make($name)
            ->label(__('processes.manual.action'))
            ->icon(self::ICON)
            ->hidden(static fn (?DynamicRecord $record): bool => $record === null || ($record->hasSoftDeleteColumn() && $record->trashed()))
            ->modalIcon(self::ICON)
            ->modalHeading(__('processes.manual.heading'))
            ->modalSubmitActionLabel(__('processes.manual.submit'))
            ->schema(static fn (?DynamicRecord $record): array => self::schema($table, $processes, $record === null ? [] : [$record->getKey()]))
            ->fillForm(static fn (): array => ['process' => count($processes) === 1 ? (string) $processes[0]->id : null])
            ->action(static function (array $data, Action $action, mixed $livewire, ?DynamicRecord $record) use ($table): void {
                self::start($table, $data, $record === null ? [] : [$record->getKey()], $action);
                $livewire->dispatch(DynamicRecordActions::REFRESH_EVENT);
            });
    }

    /** Sammelaktion für die markierten Datensätze (je Datensatz eine Instanz, höchstens processes.manual_start_max). */
    public static function bulk(CustomTable $table): ?BulkAction
    {
        $processes = self::processes($table);

        if ($processes === []) {
            return null;
        }

        return BulkAction::make('startWorkflowBulk')
            ->label(__('processes.manual.action'))
            ->icon(self::ICON)
            ->hidden(static function (HasTable $livewire): bool {
                $trashed = $livewire->getTableFilterState(TrashedFilter::class) ?? [];

                return filled($trashed['value'] ?? null);
            })
            ->modalIcon(self::ICON)
            ->modalHeading(__('processes.manual.heading'))
            ->modalSubmitActionLabel(__('processes.manual.submit'))
            ->schema(static fn (BulkAction $action): array => [
                Text::make(trans_choice('processes.manual.count', count(self::keys($action)), ['count' => count(self::keys($action)), 'max' => (int) config('processes.manual_start_max', 50)]))->color('gray'),
                ...self::schema($table, $processes, self::keys($action)),
            ])
            ->fillForm(static fn (): array => ['process' => count($processes) === 1 ? (string) $processes[0]->id : null])
            ->deselectRecordsAfterCompletion()
            ->action(static function (array $data, BulkAction $action, mixed $livewire) use ($table): void {
                self::start($table, $data, self::keys($action), $action);
                $livewire->dispatch(DynamicRecordActions::REFRESH_EVENT);
            });
    }

    /**
     * Prozesse der Tabelle mit Start von Hand, die die angemeldete Person starten darf.
     *
     * @return list<ProcessDefinition>
     */
    public static function processes(CustomTable $table): array
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $table->hasSingleKey() || $table->isExternal()) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (array $trigger): ProcessDefinition => $trigger['definition'], app(ProcessTriggers::class)->manual((int) $table->id)),
            static fn (ProcessDefinition $definition): bool => ProcessPermissions::canStartForRecord($user, $definition, $table),
        ));
    }

    /**
     * Wahl des Prozesses (bei mehreren) und je Prozess Zusammenfassung und Parameter unter `p<id>`.
     *
     * @param  list<ProcessDefinition>  $processes
     * @param  list<int|string>  $keys
     * @return list<mixed>
     */
    private static function schema(CustomTable $table, array $processes, array $keys): array
    {
        $components = [
            Select::make('process')
                ->label(__('processes.manual.process'))
                ->options(collect($processes)->mapWithKeys(static fn (ProcessDefinition $definition): array => [(string) $definition->id => $definition->displayName()])->all())
                ->required()
                ->live()
                ->hidden(count($processes) === 1)
                ->dehydratedWhenHidden(),
        ];

        foreach ($processes as $definition) {
            $document = $definition->currentVersion()?->document() ?? [];
            $specs = array_values(array_filter((array) ($document['params'] ?? []), 'is_array'));
            $id = (string) $definition->id;

            $components[] = Group::make([
                Section::make(__('processes.flow.start_what'))->compact()->schema([
                    View::make('filament.processes.summary')->viewData([
                        'lines' => app(ProcessSummary::class)->lines($document, $definition->getTranslation('description', app()->getLocale()) ?: null, manualStart: false),
                    ]),
                ]),
                ...($specs === [] ? [Text::make(__('processes.flow.start_no_params'))->color('gray')] : ParamInputs::fields($specs, $definition->app_id, $table, $keys)),
            ])->statePath('p'.$id)->visible(static fn (Get $get): bool => (string) $get('process') === $id);
        }

        return $components;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int|string>  $keys
     */
    private static function start(CustomTable $table, array $data, array $keys, Action $action): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $definition = collect(self::processes($table))->first(static fn (ProcessDefinition $one): bool => (string) $one->id === (string) ($data['process'] ?? ''));

        if ($definition === null) {
            Notification::make()->danger()->title(__('processes.errors.manual_forbidden'))->send();
            $action->halt();

            return;
        }

        try {
            $result = app(ProcessService::class)->startManually($definition, $table, $keys, (array) ($data['p'.$definition->id] ?? []), $user);
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($definition->displayName())->body($e->getMessage())->persistent()->send();
            $action->halt();

            return;
        }

        $started = count($result['started']);
        $lines = array_filter([
            $result['running'] > 0 ? trans_choice('processes.manual.skipped_running', $result['running'], ['count' => $result['running']]) : null,
            $result['hidden'] > 0 ? trans_choice('processes.manual.skipped_hidden', $result['hidden'], ['count' => $result['hidden']]) : null,
        ]);

        Notification::make()->{$started === 0 ? 'warning' : 'success'}()
            ->title(trans_choice('processes.manual.started', $started, ['count' => $started, 'name' => $definition->displayName()]))
            ->body($lines === [] ? null : implode('<br>', array_map('e', $lines)))
            ->send();
    }

    /** @return list<int|string> markierte Datensätze ohne gelöschte */
    private static function keys(BulkAction $action): array
    {
        $query = $action->getSelectedRecordsQuery();
        $model = $query->getModel();

        if ($model instanceof DynamicRecord && $model->hasSoftDeleteColumn()) {
            $query->whereNull($model->qualifyColumn('deleted_at'));
        }

        return $query->reorder()->pluck($model->getQualifiedKeyName())->unique()->values()->all();
    }
}
