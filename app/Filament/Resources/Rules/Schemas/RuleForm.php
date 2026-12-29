<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Schemas;

use App\Filament\Resources\ProcessDefinitions\Schemas\ApprovalProblemSection;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Support\AppSelect;
use App\Filament\Support\TranslatableInputs;
use App\Models\ProcessDefinition;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleSummary;
use App\Support\Translations;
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
use Illuminate\Validation\Rule;

/**
 * Formular einer Regel (B-142 P2.1): Angaben der Definition, Reihenfolge, „Protokoll ausführlich“ (P2.3), das Formular
 * „Wenn … und … dann“ (P2.3, RuleWhenThenForm) und das JSON `saft-process/1` mit `kind: rule` im Gleichschritt; darunter
 * live Prüfergebnis, Zusammenfassung in Sätzen und deklarierte Wirkung, wie bei den Läufen (ProcessDefinitionForm).
 */
class RuleForm
{
    private const int DEBOUNCE_MS = 800;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            // Assistent als Andockfenster (B-258; Zustand in der Seite, AssistsRule). Fest positioniert.
            View::make('filament.assistant.dock')
                ->visible(static fn (mixed $livewire): bool => is_object($livewire) && method_exists($livewire, 'assistantView') && ! self::personal($livewire))
                ->viewData(static fn (mixed $livewire): array => ['assistant' => $livewire->assistantView()]),
            ApprovalProblemSection::make(),
            Section::make(__('rules.ui.model'))->columns(2)->schema([
                // Persönliche Regel (B-142 P2.4): Apps mit *Eigene Automatisierungen*. Nur eine Auswahl einbauen: eine
                // ausgeblendete zweite auf `app_id` überschriebe die Vorbelegung.
                AppSelect::make(permission: self::personal($schema->getLivewire()) ? ProcessPermissions::OWN : ProcessPermissions::MANAGE)
                    ->disabledOn('edit')->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('key')
                    ->hidden(self::personal(...))
                    ->label(__('processes.ui.fields.key'))
                    ->helperText(__('rules.ui.fields.key_help'))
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
                TextInput::make('sort_order')
                    ->label(__('rules.ui.fields.sort_order'))
                    ->helperText(__('rules.ui.fields.sort_order_help'))
                    ->integer()->minValue(0)->maxValue(9999)->default(0)->required()
                    ->hidden(self::personal(...)),
                Toggle::make('is_active')
                    ->label(__('processes.ui.fields.is_active'))
                    ->helperText(static fn (mixed $livewire): string => __(self::personal($livewire) ? 'rules.personal.is_active_help' : 'rules.ui.fields.is_active_help'))
                    // Aktiv geht nur mit freigegebener Version; die Freigabe schaltet selbst ein. Eine persönliche Regel
                    // gilt, sobald sie gültig gespeichert ist: beim Anlegen eingeschaltet und schaltbar (Abnahme 0.19, B1).
                    ->disabled(static fn (?ProcessDefinition $record, mixed $livewire): bool => $record?->current_version === null && ! ($record === null && self::personal($livewire)))
                    ->default(self::personal(...)),
                Toggle::make('log_verbose')
                    ->label(__('rules.ui.fields.log_verbose'))
                    ->helperText(__('rules.ui.fields.log_verbose_help'))
                    ->hidden(self::personal(...))
                    ->default(false),
            ]),
            // Nur eine der beiden Ansichten: beide teilen den Pfad `rule`, die ausgeblendete würde ihn sonst mit leeren Blöcken füllen.
            self::personal($schema->getLivewire()) ? RuleWhenThenForm::personalSection() : RuleWhenThenForm::section(),
            // Eingeklappt, auch beim Anlegen (B-258): Formular, Assistent, Prüfung und Zusammenfassung stehen vorn.
            Section::make(__('processes.ui.sections.json'))
                ->collapsible()
                ->collapsed()
                ->extraAttributes(['data-rule-json-section' => true])
                ->schema([
                    Text::make(static fn (?ProcessDefinition $record): string => ProcessDefinitionForm::versionsText($record))->color('gray'),
                    CodeEditor::make('document')
                        ->hiddenLabel()
                        ->language(Language::Json)
                        ->required()
                        ->live(debounce: self::DEBOUNCE_MS)
                        // Formular „Wenn … dann“ nachführen (P2.3): gültiges JSON füllt es neu.
                        ->afterStateUpdated(static function (mixed $livewire): void {
                            if (in_array(SyncsRuleDocument::class, class_uses_recursive($livewire), true)) {
                                $livewire->ruleJsonChanged();
                            }
                        })
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (ProcessDefinitionForm::decode($value)['error'] !== null) {
                                $fail(__('processes.ui.check.json_invalid', ['message' => (string) ProcessDefinitionForm::decode($value)['error']]));
                            }
                        }),
                ]),
            Section::make(__('processes.ui.sections.check'))->schema([
                View::make('filament.processes.check')->viewData(static fn (Get $get, ?ProcessDefinition $record, mixed $livewire): array => ProcessDefinitionForm::check($get('document'), $record === null ? $get('app_id') : $record->app_id, self::personal($livewire))),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (Get $get): array => ['lines' => self::summary($get('document'), $get('description'))]),
            ]),
            Section::make(__('processes.ui.sections.effect'))->hidden(self::personal(...))->schema([
                Text::make(__('rules.ui.effect_help'))->color('gray'),
                View::make('filament.processes.effect')->viewData(static fn (Get $get, ?ProcessDefinition $record): array => ['entries' => ProcessDefinitionForm::effect($get('document')), 'targets' => ProcessDefinitionForm::effectTargets($get('app_id'), $record)]),
            ]),
        ]);
    }

    /** Persönliche Regel (B-142 P2.4)? Die Seiten sagen es (SyncsRuleDocument::rulePersonal()). */
    public static function personal(mixed $livewire): bool
    {
        return is_object($livewire) && method_exists($livewire, 'rulePersonal') && $livewire->rulePersonal();
    }

    /** Gerüst einer persönlichen Benachrichtigung: angelegt oder geändert, nachher, „mich benachrichtigen“. */
    public static function personalTemplate(): string
    {
        return ProcessDefinitionForm::encode([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RULE,
            'trigger' => ['on' => 'record', 'table' => '', 'events' => [RuleFormat::CREATED, RuleFormat::UPDATED], 'when' => ''],
            'phase' => RuleFormat::AFTER,
            'effect' => [],
            'steps' => [['id' => 'mich', 'block' => RuleFormat::COMMAND, 'command' => RuleFormat::NOTIFY, 'to' => [RuleFormat::OWNER => true], 'title' => '']],
        ]);
    }

    /** Leeres Gerüst beim Anlegen. */
    public static function template(): string
    {
        return ProcessDefinitionForm::encode([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RULE,
            'trigger' => ['on' => 'record', 'table' => '', 'events' => [RuleFormat::CREATED, RuleFormat::UPDATED], 'when' => ''],
            'phase' => RuleFormat::BEFORE,
            'effect' => [],
            'steps' => [],
        ]);
    }

    /**
     * Zustand des Formulars „Wenn … dann“ zu einem JSON (P2.3): gesperrt, wenn es das Dokument nicht darstellen kann.
     *
     * @return array{rule: array<string, mixed>, rule_locked: bool}
     */
    public static function formState(string $json): array
    {
        $document = ProcessDefinitionForm::decode($json)['document'];
        $state = $document === null ? null : RuleDocumentForm::state($document);

        return ['rule' => $state ?? [], 'rule_locked' => $state === null];
    }

    /** @return list<array{depth: int, text: string, detail?: string}> */
    public static function summary(mixed $json, mixed $description = null): array
    {
        $document = ProcessDefinitionForm::decode($json)['document'];
        $description = is_array($description) || is_string($description) ? Translations::pick($description) : null;

        return $document === null ? [] : app(RuleSummary::class)->lines($document, $description);
    }
}
