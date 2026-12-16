<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomTables\Pages;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Apps\AppInterfaces;
use App\DynamicData\Assistant\TableAssistant;
use App\DynamicData\Assistant\TableAssistantResult;
use App\DynamicData\DataAccess;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Rules\TableRule;
use App\DynamicData\Rules\TableRuleNormalizer;
use App\DynamicData\Usages\TableUsages;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Filament\Concerns\DetectsConcurrentEdits;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\CustomTables\CustomTableResource;
use App\Filament\Resources\Processes\Actions\EnablePatternAction;
use App\Filament\Support\CreateMenuEntryAction;
use App\Models\CustomTable;
use App\Models\User;
use App\Services\DynamicSchemaService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Callout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditCustomTable extends EditRecord
{
    use ChatsWithAssistant;
    use DetectsConcurrentEdits;
    use LimitsFormWidth;

    protected static string $resource = CustomTableResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->loadAssistant();
    }

    // --- KI-Assistent „Mit KI anpassen“ (Andockfenster, ChatsWithAssistant) -------------

    protected function assistantName(): string
    {
        return 'tables_edit';
    }

    protected function assistantSubject(): ?int
    {
        return (int) $this->getRecord()->getKey();
    }

    protected function assistantAvailable(): bool
    {
        /** @var CustomTable $table */
        $table = $this->getRecord();

        return TableAssistant::availableFor(self::user(), $table) && (self::user()?->can('update', $table) ?? false);
    }

    /** Ein Vorschlag wartet im Verlauf auf „Übernehmen“; eine Rückfrage ersetzt ihn nicht. */
    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        /** @var CustomTable $table */
        $table = $this->getRecord();
        $result = app(TableAssistant::class)->proposeChanges($user, $table, $prompt, $history);

        return match ($result->status) {
            TableAssistantResult::ERROR => FormAssistantTurn::error((string) $result->message),
            TableAssistantResult::QUESTION => new FormAssistantTurn(FormAssistantTurn::QUESTION, (string) $result->message, $result->history, options: $result->options),
            default => new FormAssistantTurn(FormAssistantTurn::PROPOSAL, __('tables_assistant.conversation.proposal'), $result->history, $result->summary, pending: $result->proposal ?? ['add' => [], 'change' => []]),
        };
    }

    /** Führt die Änderungen über den TableAssistant aus (DynamicSchemaService) und meldet, was nicht ging. */
    protected function applyAssistantPending(array $pending): array
    {
        /** @var CustomTable $table */
        $table = $this->getRecord();
        abort_unless(self::user()?->can('update', $table) ?? false, 403);
        /** @var array{add: list<array<string, mixed>>, change: list<array{name: string, data: array<string, mixed>}>} $pending */
        $results = app(TableAssistant::class)->apply($table, $pending);
        $failed = array_values(array_filter($results, fn (array $r): bool => ! $r['ok']));

        $failed === []
            ? Notification::make()->success()->title(__('tables_assistant.applied_all'))->body(implode("\n", array_column($results, 'text')))->send()
            : Notification::make()->warning()->title(__('tables_assistant.applied_some'))->body(implode("\n", array_column($failed, 'text')))->persistent()->send();

        return array_map(static fn (array $r): string => ($r['ok'] ? '' : '✗ ').$r['text'], $results);
    }

    /** Neu laden, damit das Formular die geänderten Felder zeigt; das Gespräch lädt mit. */
    protected function afterAssistantApplied(): void
    {
        $this->redirect(static::getUrl(['record' => $this->getRecord()]));
    }

    protected function assistantTexts(): array
    {
        $user = self::user();

        return [
            'title' => __('tables_assistant.edit_heading_table', ['table' => (string) $this->getRecord()->getAttribute('label')]),
            'intro' => __('tables_assistant.edit_help'),
            'placeholder' => __('tables_assistant.edit_placeholder'),
            'placeholder_followup' => __('tables_assistant.conversation.followup'),
            'privacy' => __('tables_assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user === null ? 0 : AiUsage::remainingToday($user),
        ];
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var CustomTable $record */
        $record = $this->getRecord();

        return [...$data, 'validation_rules' => TableRuleNormalizer::toRows($record->loadMissing('fields')),
            // Schnittstelle (B-107): freigegebene Felder; neu freigegeben sind die Anzeigefelder vorgeschlagen.
            // Genutzte Felder stehen fest als Text darüber, nicht in der Auswahl.
            'shared_fields' => $record->fields->where('is_shared', true)->pluck('name')->diff(app(AppInterfaces::class)->usedFields($record))->values()->all()];
    }

    /** @param CustomTable $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $service = app(DynamicSchemaService::class);
        /** @var CustomTable $record */
        // Gesperrte Felder (Freigabe genutzt) schickt das Formular nicht mit: dann gilt der bisherige Stand.
        $interfaces = app(AppInterfaces::class);
        $fields = array_values(array_unique([...array_map('strval', (array) ($data['shared_fields'] ?? [])), ...$interfaces->usedFields($record)]));
        $service->updateInterface($record, (bool) ($data['is_shared'] ?? $record->is_shared), $fields);

        return $service->updateTable($record->refresh(), Arr::only($data, ['label', 'description', 'icon', 'is_active', 'is_personal', 'export_enabled', 'import_enabled', 'bulk_enabled', 'detail_field_ids', 'validation_rules']));
    }

    /** Hinweis, wenn vorhandene Datensätze eine Regel schon verletzen (gespeichert wird trotzdem). */
    protected function afterSave(): void
    {
        /** @var CustomTable $record */
        $record = $this->getRecord()->refresh()->load('fields');
        $service = app(DynamicSchemaService::class);
        $lines = [];
        $origin = 0;

        // Die Zeilen stehen jetzt in gespeicherter Reihenfolge: „origin“ nachführen (TableRuleNormalizer).
        foreach (array_keys((array) ($this->data['validation_rules'] ?? [])) as $key) {
            $this->data['validation_rules'][$key]['origin'] = $origin++;
        }

        foreach ($record->tableRules() as $rule) {
            if ($rule->source === TableRule::SOURCE_DESIGNER && ($count = $service->ruleViolations($record, $rule)) > 0) {
                $lines[] = trans_choice('tables.rules.violations', $count, ['count' => $count, 'rule' => TableRuleNormalizer::describe($rule, $record)]);
            }
        }

        if ($lines !== []) {
            Notification::make()
                ->title(__('tables.rules.violations_title'))
                ->body(implode(' ', $lines))
                ->warning()
                ->persistent()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->assistantToggleAction(),
            Action::make('openData')
                ->label(__('tables.actions.open_data'))
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->visible(fn (CustomTable $record): bool => DataAccess::current($record, 'view'))
                ->url(fn (CustomTable $record): string => DynamicDataPage::getUrl(['table' => $record->name])),
            CreateMenuEntryAction::make(),
            EnablePatternAction::forTable(),
            Action::make('dropTable')
                ->label(__('common.delete_permanently'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                // Immer sichtbar, bei aktiven Tabellen gesperrt mit Hinweis: Schutz vor versehentlichem Löschen.
                ->visible(fn (CustomTable $record): bool => ! $record->isExternal())
                ->disabled(fn (CustomTable $record): bool => $record->is_active)
                ->tooltip(fn (CustomTable $record): ?string => $record->is_active ? __('tables.actions.drop_deactivate_first') : null)
                ->authorize(fn (CustomTable $record): bool => auth()->user()?->can('delete', $record) ?? false)
                ->modalHeading(__('tables.actions.drop_heading'))
                ->modalDescription(fn (CustomTable $record): string => __('tables.actions.drop_description', ['name' => $record->name]))
                ->schema([
                    // Nur zur Information: was nach dem Löschen nicht mehr funktioniert (Details im Reiter „Verwendet in“).
                    Callout::make(__('tables.usages.drop_heading'))
                        ->description(fn (CustomTable $record): string => self::usageSummary($record))
                        ->warning()
                        ->visible(fn (CustomTable $record): bool => app(TableUsages::class)->counts($record) !== []),
                    // Dateien aus Dateifeldern werden mitgelöscht (B-021).
                    Callout::make(fn (CustomTable $record): ?string => RecordFiles::dropWarning($record))
                        ->danger()
                        ->visible(fn (CustomTable $record): bool => RecordFiles::dropWarning($record) !== null),
                    TextInput::make('confirmation')
                        ->label(fn (CustomTable $record): string => __('tables.confirm_name', ['name' => $record->name]))
                        ->required(),
                ])
                ->action(function (CustomTable $record, array $data): void {
                    app(DynamicSchemaService::class)->dropTable($record, (string) $data['confirmation']);

                    Notification::make()->title(__('tables.actions.dropped', ['name' => $record->name]))->success()->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }

    /** „3 Auswertungen, 1 Menüeintrag, 2 Rollen“ für die Warnung beim Löschen. */
    public static function usageSummary(CustomTable $table): string
    {
        $parts = [];

        foreach (app(TableUsages::class)->counts($table) as $area => $count) {
            $parts[] = trans_choice('tables.usages.counts.'.$area, $count, ['count' => $count]);
        }

        return __('tables.usages.drop_description', ['list' => implode(', ', $parts)]);
    }
}
