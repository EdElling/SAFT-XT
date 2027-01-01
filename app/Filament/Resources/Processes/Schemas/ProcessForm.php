<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\Filament\Resources\ProcessDefinitions\Schemas\ApprovalProblemSection;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Concerns\SyncsProcessDocument;
use App\Filament\Support\AppSelect;
use App\Filament\Support\ProcessGroupSelect;
use App\Filament\Support\StartRolesField;
use App\Filament\Support\TranslatableInputs;
use App\Models\ProcessDefinition;
use App\Processes\Forms\ProcessDocumentForm;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Formular eines Prozesses (B-142 P3.1, PROCESSES.md §12): Angaben der Definition und das JSON `saft-process/1`,
 * darunter live Prüfergebnis, Zusammenfassung in Sätzen und deklarierte Wirkung (dieselben Ansichten wie bei den
 * Läufen). Seit B-142 P5.3a (Nr. 99) dazu das Formular „Ablauf“ (ProcessStepsForm) aus den Bausteinen von Nr. 84, im
 * Gleichschritt mit dem JSON. Ein ungültiger Entwurf lässt sich speichern; freigeben lässt sich nur ein gültiger.
 */
class ProcessForm
{
    private const int DEBOUNCE_MS = 800;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            // Assistent als Andockfenster (B-051 P6b.2a; Zustand in der Seite, AssistsProcess). Fest positioniert.
            View::make('filament.assistant.dock')
                ->visible(static fn (mixed $livewire): bool => is_object($livewire) && method_exists($livewire, 'assistantView'))
                ->viewData(static fn (mixed $livewire): array => ['assistant' => $livewire->assistantView()]),
            ApprovalProblemSection::make(),
            Section::make(__('processes.flow.model'))->columns(2)->schema([
                AppSelect::make(permission: ProcessPermissions::MANAGE)
                    ->disabledOn('edit')->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('key')
                    ->label(__('processes.ui.fields.key'))
                    ->helperText(__('processes.flow.key_help'))
                    ->required()
                    ->maxLength(64)
                    ->regex(ProcessFormat::NAME_PATTERN)
                    ->rule(static fn (?ProcessDefinition $record) => Rule::unique('process_definitions', 'key')->ignore($record?->id))
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TranslatableInputs::tabs([
                    ['name' => 'name', 'label' => __('processes.ui.fields.name'), 'required' => true, 'maxLength' => 120],
                    ['name' => 'description', 'label' => __('processes.ui.fields.description'), 'multiline' => true, 'maxLength' => 2000],
                ])->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('processes.ui.fields.is_active'))
                    ->helperText(__('processes.flow.is_active_help'))
                    // Aktiv geht nur mit freigegebener Version; die Freigabe schaltet selbst ein.
                    ->disabled(static fn (?ProcessDefinition $record): bool => $record?->current_version === null)
                    ->default(false),
                // Gruppe (B-273 W3, Nr. 107): ordnet die Kachel auf der Seite „Automatisierung“.
                ProcessGroupSelect::make(),
                // Starten dürfen (B-273 W4, Nr. 108): dasselbe Recht wie im Rollenformular.
                ...StartRolesField::make(
                    static fn (Model $record): ?string => $record instanceof ProcessDefinition ? $record->runPermission() : null,
                    __('automation.start_roles.help_definition'),
                    group: StartRolesField::groupOf(...),
                ),
                // Herkunft aus einem mitgelieferten Muster (B-272 W2, Nr. 106): eine neuere Fassung nur als Hinweis.
                Text::make(static fn (?ProcessDefinition $record): string => self::patternOrigin($record) ?? '')
                    ->color('gray')
                    ->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => self::patternOrigin($record) !== null),
                Text::make(static fn (?ProcessDefinition $record): string => self::patternNewer($record) ?? '')
                    ->color('warning')
                    ->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => self::patternNewer($record) !== null),
            ]),
            // Formular „Ablauf“ als Ansicht des JSON (B-142 P5.3a, Nr. 99).
            ProcessStepsForm::section(),
            // Beim Bearbeiten eingeklappt wie bei den Läufen: Formular, Prüfung und Zusammenfassung zeigen den Prozess.
            // Die Ansichtsseite hat kein Formular „Ablauf“ und zeigt das JSON offen.
            Section::make(__('processes.flow.json_section'))
                ->collapsible()
                ->collapsed(static fn (?ProcessDefinition $record, mixed $livewire): bool => $record !== null
                    && is_object($livewire) && in_array(SyncsProcessDocument::class, class_uses_recursive($livewire), true))
                ->extraAttributes(['data-process-json-section' => true])
                ->schema([
                    Text::make(__('processes.flow.json_help'))->color('gray'),
                    Text::make(static fn (?ProcessDefinition $record): string => ProcessDefinitionForm::versionsText($record))->color('gray'),
                    CodeEditor::make('document')
                        ->hiddenLabel()
                        ->language(Language::Json)
                        ->required()
                        ->live(debounce: self::DEBOUNCE_MS)
                        // Formular „Ablauf“ nachführen: gültiges JSON füllt es neu.
                        ->afterStateUpdated(static function (mixed $livewire): void {
                            if (is_object($livewire) && in_array(SyncsProcessDocument::class, class_uses_recursive($livewire), true)) {
                                $livewire->processJsonChanged();
                            }
                        })
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (ProcessDefinitionForm::decode($value)['error'] !== null) {
                                $fail(__('processes.ui.check.json_invalid', ['message' => (string) ProcessDefinitionForm::decode($value)['error']]));
                            }
                        }),
                ]),
            Section::make(__('processes.ui.sections.check'))->schema([
                View::make('filament.processes.check')->viewData(static fn (Get $get, ?ProcessDefinition $record): array => ProcessDefinitionForm::check($get('document'), $record === null ? $get('app_id') : $record->app_id)),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (Get $get): array => ['lines' => ProcessDefinitionForm::summary($get('document'), $get('description'))]),
            ]),
            Section::make(__('processes.diagram.title'))->description(__('processes.diagram.help'))->collapsible()->collapsed()
                ->extraAttributes(['data-flow-section' => true])
                ->schema([
                    View::make('filament.processes.diagram')->viewData(static fn (Get $get): array => ['diagram' => ProcessDefinitionForm::diagram($get('document'))]),
                ]),
            Section::make(__('processes.ui.sections.effect'))->schema([
                Text::make(__('processes.flow.effect_help'))->color('gray'),
                View::make('filament.processes.effect')->viewData(static fn (Get $get, ?ProcessDefinition $record): array => ['entries' => ProcessDefinitionForm::effect($get('document')), 'targets' => ProcessDefinitionForm::effectTargets($get('app_id'), $record)]),
            ]),
        ]);
    }

    /** „Muster: Freigabe einholen, Fassung 1“ für eine Kopie eines mitgelieferten Musters. */
    public static function patternOrigin(?ProcessDefinition $record): ?string
    {
        $pattern = app(ProcessPatterns::class)->get($record?->pattern);

        return $pattern === null || $record === null ? null : __('process_patterns.ui.origin').': '.__('process_patterns.ui.origin_value', ['pattern' => $pattern->name(), 'version' => (int) $record->pattern_version]);
    }

    public static function patternNewer(?ProcessDefinition $record): ?string
    {
        $newer = $record === null ? null : app(ProcessPatterns::class)->newerVersion($record);
        $pattern = app(ProcessPatterns::class)->get($record?->pattern);

        return $newer === null || $pattern === null ? null : __('process_patterns.ui.newer', ['pattern' => $pattern->name(), 'version' => $newer]);
    }

    /**
     * Zustand des Formulars „Ablauf“ zu einem JSON: gesperrt nur, wenn es kein Prozess ist.
     *
     * @return array{flow: array<string, mixed>, flow_locked: bool}
     */
    public static function formState(string $json): array
    {
        $document = ProcessDefinitionForm::decode($json)['document'];
        $state = $document === null ? null : ProcessDocumentForm::state($document);

        return ['flow' => $state ?? [], 'flow_locked' => $state === null];
    }

    /** Gerüst beim Anlegen: ein Wartepunkt als Beispiel, damit die Schreibweise sichtbar ist. */
    public static function template(): string
    {
        return ProcessDefinitionForm::encode([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'trigger' => ['on' => 'manual'],
            'params' => [],
            'effect' => [],
            'steps' => [
                ['block' => ProcessFormat::WAIT, 'id' => 'warten', 'for' => ['days' => 1]],
            ],
        ]);
    }
}
