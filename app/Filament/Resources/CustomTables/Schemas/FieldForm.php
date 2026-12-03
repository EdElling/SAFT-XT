<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomTables\Schemas;

use App\Apps\AppInterfaces;
use App\DynamicData\Files\FileKinds;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Numbering\NumberAnalysis;
use App\DynamicData\Numbering\NumberCondition;
use App\DynamicData\Numbering\NumberConversion;
use App\DynamicData\Numbering\NumberCounter;
use App\DynamicData\Numbering\NumberPattern;
use App\DynamicData\Numbering\NumberSequences;
use App\DynamicData\RelationDisplay;
use App\DynamicData\Rules\CopySource;
use App\DynamicData\Rules\MeDefault;
use App\DynamicData\Rules\NowDefault;
use App\DynamicData\Rules\SequenceSuggester;
use App\DynamicData\Schema\FieldDefinitionNormalizer;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Schema\IdentifierValidator;
use App\DynamicData\Validation\FieldRuleCheck;
use App\Exceptions\BusinessRuleException;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Plugins\Api\FormulaFunction;
use App\Plugins\PluginDependencies;
use App\Plugins\PluginRegistry;
use App\Support\AppLocale;
use App\Support\Translations;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Formular für ein Feld des Table-Designers (Startfelder beim Anlegen, Feld-Editor).
 * Fachliche Prüfung erfolgt zusätzlich im DynamicSchemaService.
 */
final class FieldForm
{
    /** Felder, die sich in Formeln vergleichen lassen (if(), and/or), aber nicht rechnen: Text, Auswahl, Datum, Ja/Nein. */
    /** Schlüssel der Tooltips für die Rechenzeichen-Knöpfe (tables.formula.tips). */
    private const array TIP_KEYS = [
        '+' => 'plus', '-' => 'minus', '*' => 'times', '/' => 'divide', '(' => 'brackets', ')' => 'brackets', ',' => 'comma',
        '=' => 'equal', '<>' => 'not_equal', '<' => 'less', '>' => 'greater', 'and' => 'and', 'or' => 'or',
    ];

    private const array COMPARABLE = [FieldType::String, FieldType::Text, FieldType::Select, FieldType::Boolean, FieldType::Date, FieldType::DateTime];

    /**
     * @return list<Component|Field>
     */
    /** „Wird vom Plugin … gebraucht“ für Felder, die ein installiertes Plugin braucht. */
    public static function pluginHint(mixed $field): ?string
    {
        // Auch im Formular einer neuen Tabelle verwendet: dort ist der Datensatz die Tabelle, nicht ein Feld.
        return $field instanceof CustomField && $field->exists
            ? app(PluginDependencies::class)->hint((string) $field->custom_table?->name, $field->name)
            : null;
    }

    public static function components(?CustomTable $owner = null): array
    {
        return [
            // Kopf über die ganze Breite: Bezeichnung und Spaltenname nebeneinander, darunter der Typ (halbe Breite).
            Grid::make(2)->columnSpanFull()->inlineLabel()->schema([
                TranslatableInputs::make('label', __('common.label'), required: true, configure: static function ($input, string $locale): void {
                    if ($locale !== AppLocale::default()) {
                        return;
                    }

                    $input->live(onBlur: true)->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if (blank($get('name'))) {
                            $set('name', self::suggestName((string) $state));
                        }
                    });
                }),
                TextInput::make('name')
                    ->label(__('tables.fields.column_name'))
                    // Von einem Plugin gebraucht: Name und Typ fest (DynamicSchemaService prüft zusätzlich).
                    ->disabled(fn (mixed $record): bool => self::pluginHint($record) !== null)
                    ->dehydrated()
                    ->helperText(fn (mixed $record): string => self::pluginHint($record) ?? __('tables.fields.column_name_help'))
                    ->required()
                    ->maxLength(63)
                    ->rule(self::identifierRule()),
                Select::make('type')
                    ->label(__('common.type'))
                    // Benutzer (B-020 Z1-d): kein Typwechsel zu oder von „Benutzer“ – ein bestehendes Feld bietet nur passende.
                    ->options(static fn (mixed $record): array => self::typeChoices($record))
                    ->default(FieldType::String->value)
                    ->required()
                    ->live()
                    // Umstellen eines bestehenden Felds auf „Nummernkreis“ (N2): dieselben Vorgaben wie beim Anlegen.
                    ->afterStateUpdated(static function (Get $get, Set $set, ?string $state): void {
                        if ($state === FieldType::Number->value && blank($get('options.'.NumberPattern::PATTERN))) {
                            $set('options.'.NumberPattern::PATTERN, 'R-{YYYY}-{0000}');
                            $set('options.'.NumberPattern::RESET, 'yearly');
                            $set('options.'.NumberPattern::START, 1);
                        }
                    })
                    ->disabled(fn (mixed $record): bool => self::pluginHint($record) !== null)
                    ->dehydrated()
                    ->helperText(fn (mixed $record): string => self::pluginHint($record) ?? __('tables.fields.type_help')),
            ]),
            self::typeOptions($owner),
            self::numbering($owner),
            self::validation($owner),
            self::suggestion($owner),
            // Alle sichtbaren Schalter in einer Reihe über die ganze Breite.
            Fieldset::make(__('tables.fields.behaviour'))
                ->columnSpanFull()
                ->columns(static fn (Get $get): array => ['default' => 2, 'lg' => count(self::behaviourToggles((string) $get('type')))])
                ->schema([
                    Toggle::make('is_required')->label(__('tables.fields.required'))
                        ->visible(fn (Get $get): bool => in_array('is_required', self::behaviourToggles((string) $get('type')), true)),
                    // Nummernkreise sind immer eindeutig (B-135).
                    Toggle::make('is_unique')
                        ->label(__('tables.fields.unique'))
                        ->visible(fn (Get $get): bool => in_array('is_unique', self::behaviourToggles((string) $get('type')), true)),
                    Toggle::make('is_searchable')
                        ->label(__('tables.fields.searchable'))
                        ->visible(fn (Get $get): bool => in_array('is_searchable', self::behaviourToggles((string) $get('type')), true)),
                    Toggle::make('is_sortable')
                        ->label(__('tables.fields.index'))
                        ->helperText(__('tables.fields.index_help'))
                        ->visible(fn (Get $get): bool => in_array('is_sortable', self::behaviourToggles((string) $get('type')), true)),
                    Toggle::make('show_in_table')->label(__('tables.fields.show_in_table'))->default(true),
                    Toggle::make('show_in_form')->label(__('tables.fields.show_in_form'))->default(true),
                ]),
        ];
    }

    /**
     * Schalter unter „Verhalten“ je Feldtyp (bestimmt auch die Anzahl Spalten, damit sie in einer Reihe stehen).
     *
     * @return list<string>
     */
    private static function behaviourToggles(string $type): array
    {
        return array_values(array_filter([
            in_array($type, [FieldType::Computed->value, FieldType::Number->value], true) ? null : 'is_required',
            in_array($type, [FieldType::Text->value, FieldType::Boolean->value, FieldType::Computed->value, FieldType::File->value, FieldType::Number->value, FieldType::User->value], true) ? null : 'is_unique',
            in_array($type, [FieldType::String->value, FieldType::Text->value, FieldType::Select->value, FieldType::Number->value, FieldType::User->value], true) ? 'is_searchable' : null,
            // Benutzer-Felder haben immer einen Index und sind nicht sortierbar (Nr. 31).
            in_array($type, [FieldType::Text->value, FieldType::File->value, FieldType::User->value], true) ? null : 'is_sortable',
            'show_in_table',
            'show_in_form',
        ]));
    }

    /**
     * Typen zur Auswahl: neu alle; ein bestehendes Benutzer-Feld bleibt Benutzer, andere Felder werden es nicht (Z1-d).
     *
     * @return array<string, string>
     */
    private static function typeChoices(mixed $record): array
    {
        $options = FieldType::options();

        if (! $record instanceof CustomField || ! $record->exists) {
            return $options;
        }

        return $record->type === FieldType::User
            ? [FieldType::User->value => $options[FieldType::User->value]]
            : array_diff_key($options, [FieldType::User->value => true]);
    }

    /**
     * Formularzustand -> Eingabe für DynamicSchemaService.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function toServiceData(array $data): array
    {
        $options = (array) ($data['options'] ?? []);

        if (isset($options['options'])) {
            $options['options'] = array_values((array) $options['options']);
        }

        return [
            'name' => (string) ($data['name'] ?? ''),
            'label' => Translations::clean($data['label'] ?? null),
            'type' => (string) ($data['type'] ?? ''),
            'options' => $options,
            'validation_rules' => array_filter((array) ($data['validation_rules'] ?? []), static fn (mixed $v): bool => $v !== null && $v !== '' && $v !== false && $v !== []),
            ...array_map('boolval', array_intersect_key($data, array_flip([
                'is_required', 'is_unique', 'is_searchable', 'is_sortable', 'show_in_table', 'show_in_form',
            ]))),
        ];
    }

    /**
     * Datensatz -> Formularzustand (Bearbeiten).
     *
     * @return array<string, mixed>
     */
    public static function fillData(CustomField $field): array
    {
        return [
            ...$field->only(['name', 'is_required', 'is_unique', 'is_searchable', 'is_sortable', 'show_in_table', 'show_in_form']),
            'label' => $field->getTranslations('label'),
            'type' => $field->type->value,
            'options' => [
                ...self::optionsForForm($field->optionsArray()),
                // Nicht gespeichert heißt „mit Tausendertrennzeichen“ (Vorgabe).
                ...($field->type === FieldType::Integer ? [CustomField::GROUP_DIGITS => $field->groupsDigits()] : []),
            ],
            'validation_rules' => (array) ($field->validation_rules ?? []),
        ];
    }

    /**
     * Auswahlwerte: Bezeichnung als Feld je Sprache, auch wenn sie als einfacher Text gespeichert ist.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private static function optionsForForm(array $options): array
    {
        if (isset($options['table'])) {
            $options['display_fields'] = RelationDisplay::fields($options);
            $options['separator'] = RelationDisplay::separator($options);
        }

        if (isset($options['options'])) {
            $options['options'] = array_map(
                static fn (array $option): array => [...$option, 'label' => Translations::perLocale($option['label'] ?? null)],
                array_values((array) $options['options']),
            );
        }

        return $options;
    }

    public static function suggestName(string $label): string
    {
        $name = Str::of($label)->ascii('de')->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(63, '')->toString();

        return preg_match('/^[a-z]/', $name) === 1 ? $name : ($name === '' ? '' : 'f_'.$name);
    }

    /**
     * Gleiche Prüfung wie im Service, aber als Formular-Fehler am Feld.
     * Filament wertet Closures in rule() selbst aus – daher liefert die äußere Closure
     * die eigentliche Laravel-Validierungs-Closure zurück.
     */
    public static function identifierRule(bool $table = false): Closure
    {
        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($table): void {
            try {
                $validator = app(IdentifierValidator::class);
                $table ? $validator->assertValidTableName((string) $value) : $validator->assertValidColumnName((string) $value);
            } catch (BusinessRuleException $e) {
                $fail($e->getMessage());
            }
        };
    }

    private static function typeOptions(?CustomTable $owner): Fieldset
    {
        $is = static fn (FieldType ...$types): Closure => static fn (Get $get): bool => in_array($get('type'), array_map(static fn (FieldType $t): string => $t->value, $types), true);

        // Dezimalstellen: Dezimalzahl oder berechnetes Feld mit Dezimal-Ergebnis (nicht Ganzzahl oder Datum).
        $decimal = static fn (Get $get): bool => $get('type') === FieldType::Decimal->value
            || ($get('type') === FieldType::Computed->value && ! in_array($get('options.result'), ['integer', 'date', 'datetime'], true));

        return Fieldset::make(__('tables.fields.type_settings'))
            ->columnSpanFull()
            ->inlineLabel()
            ->columns(2)
            ->visible($is(FieldType::String, FieldType::Decimal, FieldType::Select, FieldType::Relation, FieldType::Computed, FieldType::File))
            ->schema([
                // Erste Zeile: beim berechneten Feld das Ergebnis, bei Dezimalzahlen (auch als Ergebnis) die Stellen.
                Grid::make(3)
                    ->schema([
                        Select::make('options.result')
                            ->label(__('tables.formula.result'))
                            ->options(['decimal' => FieldType::Decimal->label(), 'integer' => FieldType::Integer->label(), 'date' => FieldType::Date->label(), 'datetime' => FieldType::DateTime->label()])
                            ->default('decimal')
                            ->selectablePlaceholder(false)
                            ->live()
                            // Die Formel muss zur Ergebnisart passen (B-167): nach dem Wechsel gleich neu prüfen.
                            ->afterStateUpdated(static function (Select $component, Get $get): void {
                                if (blank($get('options.formula'))) {
                                    return;
                                }

                                $formula = preg_replace('/options\.result$/', 'options.formula', $component->getStatePath());
                                $component->getLivewire()->resetErrorBag($formula);
                                $component->getLivewire()->validateOnly($formula);
                            })
                            ->visible($is(FieldType::Computed)),
                        TextInput::make('options.precision')
                            ->label(__('tables.fields.precision'))
                            ->integer()->minValue(1)->maxValue(38)->default(12)
                            ->visible($decimal),
                        TextInput::make('options.scale')
                            ->label(__('tables.fields.scale'))
                            ->integer()->minValue(0)->maxValue(38)->default(2)
                            ->visible($decimal),
                    ])
                    ->visible($is(FieldType::Decimal, FieldType::Computed))
                    ->columnSpanFull(),
                ...self::formula($owner),
                // Dateien (B-021): erlaubte Arten, Höchstgrösse je Datei, Anzahl.
                CheckboxList::make('options.kinds')->inlineLabel(false)
                    ->label(__('tables.fields.file_kinds'))
                    ->helperText(__('tables.fields.file_kinds_help'))
                    ->options(FileKinds::options())
                    ->default([FileKinds::ANY])
                    // „Beliebig“ und bestimmte Arten schliessen sich aus: der neue Haken entfernt die anderen.
                    ->live()
                    ->afterStateUpdated(static function (Set $set, ?array $state, ?array $old): void {
                        $state ??= [];
                        $added = array_diff($state, $old ?? []);

                        $set('options.kinds', in_array(FileKinds::ANY, $added, true)
                            ? [FileKinds::ANY]
                            : array_values(array_diff($state, [FileKinds::ANY])));
                    })
                    ->columns(3)
                    ->visible($is(FieldType::File))
                    ->columnSpanFull(),
                TextInput::make('options.max_mb')
                    ->label(__('tables.fields.file_max_mb'))
                    ->integer()->minValue(1)->maxValue((int) config('dynamic_data.files.limit_max_mb', 200))
                    ->default((int) config('dynamic_data.files.default_max_mb', 10))
                    ->suffix('MB')
                    ->helperText(fn (): ?string => ($php = FileKinds::phpLimitMb()) === null ? null : __('tables.fields.file_php_limit', ['mb' => $php]))
                    ->visible($is(FieldType::File)),
                TextInput::make('options.max_files')
                    ->label(__('tables.fields.file_max_files'))
                    ->helperText(__('tables.fields.file_max_files_help'))
                    ->integer()->minValue(1)->maxValue((int) config('dynamic_data.files.max_files', 50))
                    ->default(1)
                    ->visible($is(FieldType::File)),
                TextInput::make('options.length')
                    ->label(__('tables.fields.length'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(FieldDefinitionNormalizer::MAX_STRING_LENGTH)
                    ->default(255)
                    ->visible($is(FieldType::String)),
                // Tabelle: Wert und Anzeige je Sprache; leere Übersetzungen zeigen grau, was stattdessen erscheint.
                Repeater::make('options.options')->inlineLabel(false)
                    ->label(__('tables.fields.options'))
                    ->table([
                        TableColumn::make(__('tables.fields.option_value'))->markAsRequired(),
                        ...array_map(static fn (string $locale): TableColumn => TableColumn::make(__('tables.fields.option_label').' '.strtoupper($locale)), AppLocale::active()),
                    ])
                    ->compact()
                    ->schema([
                        TextInput::make('value')->hiddenLabel()->label(__('tables.fields.option_value'))->required()->maxLength(FieldType::SELECT_LENGTH),
                        ...array_map(
                            static fn (string $locale): TextInput => TextInput::make('label.'.$locale)->hiddenLabel()->maxLength(255)
                                ->label(__('tables.fields.option_label').' '.strtoupper($locale))
                                ->placeholder(static fn (Get $get): ?string => $locale === AppLocale::default()
                                    ? $get('value')
                                    : (filled($get('label.'.AppLocale::default())) ? $get('label.'.AppLocale::default()) : $get('value'))),
                            AppLocale::active(),
                        ),
                    ])
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel(__('tables.fields.option_add'))
                    ->visible($is(FieldType::Select))
                    ->columnSpanFull(),
                Select::make('options.table')
                    ->label(__('tables.fields.relation_table'))
                    // Tabellen derselben App (B-107) und freigegebene Tabellen anderer Apps (Schnittstellen, mit App-Namen);
                    // beim Anlegen einer Tabelle zählt die im Formular gewählte App.
                    ->options(fn (Get $get): array => self::relationTargets($owner?->app_id ?? (filled($app = $get('../../app_id')) ? (int) $app : null)))
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('options.display_fields', []))
                    ->required($is(FieldType::Relation))
                    ->visible($is(FieldType::Relation)),
                Select::make('options.display_fields')
                    ->label(__('tables.fields.display_fields'))
                    ->helperText(__('tables.fields.display_fields_help'))
                    ->multiple()
                    // Das Trennzeichen erscheint erst ab zwei Feldern.
                    ->live()
                    ->options(fn (Get $get): array => CustomField::query()
                        ->whereHas('custom_table', fn ($q) => $q->where('name', (string) $get('options.table')))
                        ->where('type', '!=', FieldType::Relation->value)
                        // Tabelle einer anderen App: nur freigegebene Felder (Schnittstelle).
                        ->when(self::foreignTarget((string) $get('options.table'), $owner?->app_id ?? (filled($app = $get('../../app_id')) ? (int) $app : null)), fn ($q) => $q->where('is_shared', true))
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn (CustomField $field): array => [$field->name => (string) $field->label])
                        ->all())
                    ->required($is(FieldType::Relation))
                    ->visible($is(FieldType::Relation)),
                Select::make('options.separator')
                    ->label(__('tables.fields.separator'))
                    ->options(RelationDisplay::separatorOptions())
                    ->default(RelationDisplay::DEFAULT_SEPARATOR)
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::Relation->value && count((array) $get('options.display_fields')) > 1),
                // Kind-Datensätze mitkopieren (B-123): nicht für Selbstreferenzen und Tabellen anderer Apps.
                Toggle::make('options.'.FieldDefinitionNormalizer::COPY_WITH_PARENT)->inlineLabel(false)
                    ->label(__('tables.fields.copy_with_parent'))
                    ->helperText(__('tables.fields.copy_with_parent_help'))
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::Relation->value
                        && filled($get('options.table'))
                        && (string) $get('options.table') !== $owner?->name
                        && ! self::foreignTarget((string) $get('options.table'), $owner?->app_id ?? (filled($app = $get('../../app_id')) ? (int) $app : null)))
                    ->columnSpanFull(),
                Text::make(__('tables.fields.relation_help'))
                    ->visible($is(FieldType::Relation))
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Berechnetes Feld: Ergebnisart und Formel. Die Formel wird beim Verlassen geprüft (unbekannte
     * Felder, Funktionen, Kreisbezug); daneben die verfügbaren Felder und Funktionen.
     *
     * @return list<Component|Field>
     */
    private static function formula(?CustomTable $owner): array
    {
        $isComputed = static fn (Get $get): bool => $get('type') === FieldType::Computed->value;

        return [
            Textarea::make('options.formula')->inlineLabel(false)
                ->label(__('tables.formula.label'))
                ->rows(2)
                ->required(fn (Get $get): bool => $isComputed($get))
                ->live(debounce: 600)
                // Nach jeder Änderung neu prüfen: alter Fehler weg, neuer Fehler sofort sichtbar (nicht erst beim Speichern).
                // Ergibt die Formel ein Datum bzw. eine Zahl, passt sich die Ergebnisart an (B-167).
                ->afterStateUpdated(static function (Textarea $component, Get $get, Set $set, mixed $record) use ($owner): void {
                    $result = self::fittingResult($owner, (string) $component->getState(), (string) ($get('name') ?: ($record instanceof CustomField ? $record->name : '')), (string) ($get('options.result') ?: 'decimal'));

                    if ($result !== null) {
                        $set('options.result', $result);
                    }

                    $component->getLivewire()->resetErrorBag($component->getStatePath());
                    $component->getLivewire()->validateOnly($component->getStatePath());
                })
                ->extraInputAttributes(['data-formula-input' => true, 'spellcheck' => 'false', 'style' => 'font-family: ui-monospace, monospace'])
                ->rule(static fn (Get $get, mixed $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($owner, $get, $record): void {
                    if ($owner === null || blank($value)) {
                        return;
                    }

                    try {
                        $fields = $owner->fields()->get()->keyBy('name')->all();
                        $self = (string) ($get('name') ?: ($record instanceof CustomField ? $record->name : ''));
                        $compiled = app(FormulaAnalyzer::class)->compile((string) $value, $fields, $self, $owner->name);
                        FormulaAnalyzer::assertNoCycle($fields, $self, $compiled['ast'], $owner->name);
                        // Ergebnis Datum braucht eine Formel mit Datum, Ganz- und Dezimalzahl eine mit Zahl (B-167).
                        self::assertResultChoice($compiled['type'], (string) ($get('options.result') ?: 'decimal'));
                    } catch (BusinessRuleException $e) {
                        $fail($e->getMessage());
                    }
                })
                // Beim Anlegen einer Tabelle ist $record nach dem Speichern die Tabelle, nicht das Feld.
                ->helperText(fn (Get $get, mixed $record): string => self::formulaHelp($owner, (string) $get('options.formula'), (string) ($get('name') ?: ($record instanceof CustomField ? $record->name : '')), (string) ($get('options.result') ?: 'decimal')))
                ->columnSpanFull()
                ->visible($isComputed),
            // Klickbare Felder (technische Namen), Zusammenfassungen über Kind-Tabellen, Rechenzeichen und Funktionen.
            View::make('filament.components.formula-picker')
                ->viewData(fn (Get $get, mixed $record): array => self::formulaPicker($owner, $get, (string) ($get('name') ?: ($record instanceof CustomField ? $record->name : ''))))
                ->columnSpanFull()
                ->visible($isComputed),
            View::make('filament.components.formula-help')
                ->viewData(['summary' => __('tables.formula.help_toggle'), 'text' => __('tables.formula.help')])
                ->columnSpanFull()
                ->visible($isComputed),
            // Funktionen aus Plugins erst nach den eingebauten und dem Hilfetext – nicht mit ihnen zu verwechseln.
            View::make('filament.components.formula-picker')
                ->viewData(fn (): array => ['groups' => self::pluginFunctionGroups($owner), 'buttons' => [], 'empty' => ''])
                ->columnSpanFull()
                ->visible(fn (Get $get): bool => $isComputed($get) && self::pluginFunctionGroups($owner) !== []),
        ];
    }

    /**
     * Daten für die Formel-Bausteine: Zahlenfelder dieser Tabelle (beim Anlegen: die Felder weiter oben im Formular),
     * Felder zum Vergleichen in if() (Text, Auswahl, Datum, Ja/Nein; bei Auswahl nennt der Tooltip die gespeicherten
     * Werte), je Verknüpfung die Felder des Haupt-Datensatzes als „verknüpfung.feld“ (B-166) und je Kind-Tabelle deren
     * Felder als „tabelle.feld“ plus count(tabelle).
     *
     * @return array<string, mixed>
     */
    private static function formulaPicker(?CustomTable $owner, Get $get, string $self, bool $condition = false): array
    {
        $item = static fn (string $name, string $label, ?string $insert = null, ?string $title = null): array => array_filter([
            'label' => $label === '' || $label === $name ? $name : $label.' ('.$name.')',
            'insert' => $insert ?? $name,
            'title' => $title,
        ], static fn (?string $v): bool => $v !== null);
        // Zum Rechnen Zahlen; Text, Auswahl, Datum und Ja/Nein für Vergleiche (if, contains …).
        // „Vergeben, wenn“ (N3): keine berechneten Felder, weil die Bedingung vor den Formeln geprüft wird.
        $usable = static fn (CustomField $f): bool => in_array($f->valueType(), [FieldType::Integer, FieldType::Decimal, ...self::COMPARABLE], true)
            && ! ($condition && $f->type === FieldType::Computed);
        // Tooltip: Datentyp, bei Auswahlfeldern die gespeicherten Werte (Vergleiche brauchen sie, nicht die Bezeichnung).
        $title = static fn (CustomField $f, string $insert): string => $insert.' – '.self::typeTitle($f->type, $f->type === FieldType::Computed ? $f->valueType() : null,
            $f->type === FieldType::Select ? collect((array) ($f->optionsArray()['options'] ?? []))->map(static fn (mixed $o): string => is_array($o) ? (string) ($o['value'] ?? '') : (string) $o)->all() : []);

        if ($owner !== null) {
            $own = $owner->fields()->get()
                ->filter(fn (CustomField $f): bool => $f->is_active && $f->name !== $self && $usable($f))
                ->map(fn (CustomField $f): array => $item($f->name, (string) $f->label, null, $title($f, $f->name)))
                ->values()
                ->all();
        } else {
            // Neue Tabelle: nur Felder, die im Formular weiter oben stehen.
            $own = [];

            foreach ((array) $get('../../fields') as $sibling) {
                $name = (string) ($sibling['name'] ?? '');

                if ($name === '' || $name === $self) {
                    break;
                }

                $type = FieldType::tryFrom((string) ($sibling['type'] ?? ''));
                $usableType = $type === FieldType::Computed || in_array($type, [FieldType::Integer, FieldType::Decimal, ...self::COMPARABLE], true);

                if ($type !== null && $usableType) {
                    $values = $type === FieldType::Select ? array_map(static fn (mixed $o): string => (string) ($o['value'] ?? ''), (array) ($sibling['options']['options'] ?? [])) : [];
                    $own[] = $item($name, Translations::pick($sibling['label'] ?? null, $name), null, $name.' – '.self::typeTitle($type, null, $values));
                }
            }
        }

        $groups = [['label' => __('tables.formula.picker_fields'), 'items' => $own]];

        // Felder des Haupt-Datensatzes (B-166) nur in berechneten Feldern, nicht in Bedingungen.
        foreach ($owner === null || $condition ? [] : $owner->fields()->get() as $relation) {
            if (! $relation->is_active || $relation->type !== FieldType::Relation) {
                continue;
            }

            $master = CustomTable::query()->with('fields')->where('name', (string) ($relation->optionsArray()['table'] ?? ''))->first();

            if ($master === null || $master->isExternal()) {
                continue;
            }

            $foreign = AppInterfaces::foreign($master, $owner->app_id);
            $fields = $master->fields
                ->filter(fn (CustomField $f): bool => $f->is_active && $usable($f) && $f->type !== FieldType::Relation
                    && (! $foreign || AppInterfaces::fieldShared($master, $f->name))
                    && ! ($master->name === $owner->name && $f->type === FieldType::Computed))
                ->map(fn (CustomField $f): array => $item($relation->name.'.'.$f->name, (string) $f->label, $relation->name.'.'.$f->name, $title($f, $relation->name.'.'.$f->name)))
                ->values()
                ->all();

            if ($fields !== []) {
                $groups[] = ['label' => __('tables.formula.picker_master', ['relation' => (string) $relation->label, 'name' => $relation->name, 'table' => (string) $master->label]), 'items' => $fields];
            }
        }

        // Summen über Kind-Tabellen nur in berechneten Feldern, nicht in Bedingungen.
        foreach ($owner === null || $condition ? [] : FormulaAnalyzer::children($owner->name) as $childName => $child) {
            $fields = $child['table']->fields
                ->filter(fn (CustomField $f): bool => $f->is_active && $usable($f))
                ->map(fn (CustomField $f): array => $item($childName.'.'.$f->name, (string) $f->label === '' ? '' : $f->label, $childName.'.'.$f->name, $title($f, $childName.'.'.$f->name)))
                ->values()
                ->all();

            $groups[] = [
                'label' => __('tables.formula.picker_child', ['table' => (string) $child['table']->label, 'name' => $childName]),
                'items' => [['label' => 'count('.$childName.')', 'insert' => 'count('.$childName.')'], ...$fields],
            ];
        }

        return [
            'groups' => $groups,
            'buttonsLabel' => __('tables.formula.picker_functions'),
            // Tooltip je Knopf: Syntax und Beispiel (tables.formula.tips).
            'buttons' => [
                ...array_map(fn (string $s): array => ['label' => $s, 'insert' => $s === ',' ? ', ' : ' '.$s.' ', 'title' => __('tables.formula.tips.'.self::TIP_KEYS[$s])], ['+', '-', '*', '/', '(', ')', ',', '=', '<>', '<', '>', 'and', 'or']),
                ...array_map(fn (string $f): array => ['label' => $f, 'insert' => $f.'(', 'title' => __('tables.formula.tips.'.$f)], $condition
                    ? ['round', 'roundup', 'rounddown', 'abs', 'min', 'max', 'coalesce', 'if', 'contains', 'startswith', 'endswith', 'days_between', 'add_days']
                    : ['round', 'roundup', 'rounddown', 'abs', 'min', 'max', 'coalesce', 'if', 'contains', 'startswith', 'endswith', 'days_between', 'add_days', 'sum', 'avg', 'count']),
            ],
            'empty' => __('tables.formula.picker_empty'),
        ];
    }

    /**
     * Formelfunktionen aus Plugins mit ihrer Beschreibung als Tooltip – nur von Plugins der App der Tabelle bzw. ohne
     * eigene App (B-107).
     *
     * @return list<array{label: string, items: list<array{label: string, insert: string, title: string}>}>
     */
    private static function pluginFunctionGroups(?CustomTable $owner): array
    {
        $pluginFunctions = app(PluginRegistry::class)->formulaFunctions($owner?->app_id);

        if ($pluginFunctions === []) {
            return [];
        }

        return [[
            'label' => __('tables.formula.picker_plugins'),
            'items' => array_values(array_map(static fn (FormulaFunction $f): array => [
                'label' => $f->name.'()',
                'insert' => $f->name.'(',
                'title' => ($f->description !== '' ? $f->description : $f->name)
                    .' – '.__('plugins.origin.tooltip', ['plugin' => (string) app(PluginRegistry::class)->formulaFunctionPlugin($f->name)?->label()]),
            ], $pluginFunctions)),
        ]];
    }

    /**
     * Tooltip eines Feldknopfs: Datentyp (berechnet mit Ergebnis), bei Auswahlfeldern die gespeicherten Werte.
     *
     * @param  list<string>  $values
     */
    private static function typeTitle(FieldType $type, ?FieldType $result, array $values): string
    {
        $label = $type->label().($result !== null ? ' ('.$result->label().')' : '');

        return $values === [] ? $label : $label.' – '.__('tables.formula.picker_values', ['values' => implode(', ', array_map(static fn (string $v): string => "'".$v."'", $values))]);
    }

    /** Name des Felds im Formular (beim Anlegen einer Tabelle ist $record die Tabelle, nicht das Feld). */
    private static function selfName(Get $get, mixed $record): string
    {
        return (string) ($get('name') ?: ($record instanceof CustomField ? $record->name : ''));
    }

    /** Ergebnis der Prüfung unter „Vergeben, wenn“ (N3): Erklärung, Fehler oder die Felder, von denen sie abhängt. */
    private static function conditionHelp(?CustomTable $owner, string $condition, string $self): string
    {
        if ($owner === null) {
            return __('tables.fields.suggest_scope_later');
        }

        if (trim($condition) === '') {
            return __('numbering.form.assign_when_help');
        }

        try {
            $options = NumberCondition::compile($condition, $owner->fields()->get()->keyBy('name')->all(), $self, $owner->name);

            return __('numbering.form.assign_when_ok', ['fields' => implode(', ', NumberCondition::fields($options)) ?: '—']);
        } catch (BusinessRuleException $e) {
            return $e->getMessage();
        }
    }

    /**
     * Ergebnisart, die zur Formel passt, wenn die gewählte nicht passt: ein Datum braucht *Datum* bzw. *Datum und
     * Uhrzeit*, eine Zahl *Dezimalzahl*. Null, wenn sie passt oder die Formel (noch) nicht gültig ist.
     */
    private static function fittingResult(?CustomTable $owner, string $formula, string $self, string $chosen): ?string
    {
        if ($owner === null || trim($formula) === '') {
            return null;
        }

        try {
            $type = app(FormulaAnalyzer::class)->compile($formula, $owner->fields()->get()->keyBy('name')->all(), $self, $owner->name)['type'];
        } catch (BusinessRuleException) {
            return null;
        }

        $target = FormulaAnalyzer::targetOf(FieldType::Computed->valueType(['result' => $chosen]));

        return match (true) {
            $type === $target || ($target === FormulaAnalyzer::DATETIME && $type === FormulaAnalyzer::DATE) => null,
            $type === FormulaAnalyzer::NUMBER => 'decimal',
            default => $type,
        };
    }

    /**
     * Passt die Formel zur gewählten Ergebnisart? Die Meldung nennt die passende Wahl.
     *
     * @throws BusinessRuleException
     */
    private static function assertResultChoice(string $type, string $chosen): void
    {
        $target = (string) FormulaAnalyzer::targetOf(FieldType::Computed->valueType(['result' => $chosen]));

        if ($type === $target || ($target === FormulaAnalyzer::DATETIME && $type === FormulaAnalyzer::DATE)) {
            return;
        }

        $label = static fn (string $result): string => FieldType::Computed->valueType(['result' => $result])->label();

        throw new BusinessRuleException(__('tables.formula.errors.result_choice', [
            'actual' => __('tables.formula.types.'.$type),
            'chosen' => $label($chosen),
            'suggested' => $type === FormulaAnalyzer::NUMBER ? $label('decimal').' / '.$label('integer') : $label($type),
        ]), 'tables.formula.result');
    }

    /** Ergebnis der Prüfung unter dem Formelfeld: Fehler oder die Felder, von denen das Ergebnis abhängt. */
    private static function formulaHelp(?CustomTable $owner, string $formula, string $self, string $result = 'decimal'): string
    {
        if ($owner === null) {
            return __('tables.formula.check_later');
        }

        if (trim($formula) === '') {
            return __('tables.formula.example');
        }

        try {
            $fields = $owner->fields()->get()->keyBy('name')->all();
            $compiled = app(FormulaAnalyzer::class)->compile($formula, $fields, $self, $owner->name);
            FormulaAnalyzer::assertNoCycle($fields, $self, $compiled['ast'], $owner->name);
            // „In Ordnung“ nur, wenn auch die Ergebnisart passt (B-167).
            self::assertResultChoice($compiled['type'], $result);

            // Felder des Datensatzes und der zusammengefassten Kind-Tabellen, z. B. „positionen.menge“.
            $fields = [...$compiled['fields']];

            foreach (FormulaAnalyzer::masters($compiled['ast']) as $master) {
                $fields[] = $master['relation'].'.'.$master['field'];
            }

            foreach (FormulaAnalyzer::aggregates($compiled['ast']) as $aggregate) {
                $fields = [...$fields, ...($aggregate['fields'] === [] ? [$aggregate['table']] : array_map(static fn (string $f): string => $aggregate['table'].'.'.$f, $aggregate['fields']))];
            }

            return __('tables.formula.depends_on', ['fields' => $fields === [] ? '—' : implode(', ', array_unique($fields))]);
        } catch (BusinessRuleException) {
            // Den Fehler zeigt die Prüfung des Felds rot darunter; hier nicht ein zweites Mal.
            return __('tables.formula.example');
        }
    }

    /**
     * Nummernkreis (B-135): Muster mit Bausteinen, Neubeginn, Bezugsdatum, Geschäftsjahr, Startwert und die Vorschau
     * der nächsten Nummer. Geprüft wird im FieldDefinitionNormalizer (NumberPattern).
     */
    private static function numbering(?CustomTable $owner): Fieldset
    {
        $pattern = 'options.'.NumberPattern::PATTERN;
        $reset = 'options.'.NumberPattern::RESET;
        // Bezugsdatum: Pflichtfelder vom Typ Datum bzw. Datum/Zeit der Tabelle (erst nach dem Anlegen wählbar).
        $dates = $owner === null ? [] : $owner->fields()->get()
            ->filter(fn (CustomField $f): bool => in_array($f->type, [FieldType::Date, FieldType::DateTime], true) && $f->is_required && $f->is_active)
            ->mapWithKeys(fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();
        // Gruppe (N4): aktive Pflichtfelder vom Typ Auswahl der Tabelle.
        $selects = $owner === null ? collect() : $owner->fields()->get()
            ->filter(fn (CustomField $f): bool => $f->type === FieldType::Select && $f->is_required && $f->is_active)
            ->keyBy('name');
        $codes = 'options.'.NumberPattern::GROUP_CODES;

        return Fieldset::make(__('tables.fields.type_settings'))
            ->columnSpanFull()
            ->inlineLabel()
            ->columns(2)
            ->visible(fn (Get $get): bool => $get('type') === FieldType::Number->value)
            ->schema([
                TextInput::make($pattern)
                    ->label(__('numbering.fields.pattern'))
                    ->default('R-{YYYY}-{0000}')
                    ->required(fn (Get $get): bool => $get('type') === FieldType::Number->value)
                    ->maxLength(100)
                    ->live(onBlur: true)
                    ->helperText(__('numbering.form.pattern_help'))
                    // Umstellen mit Werten (N2): doppelte Werte sperren das Speichern (DynamicSchemaService prüft zusätzlich).
                    ->rule(static fn (Get $get, mixed $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $analysis = self::conversionAnalysis($get, $record);

                        if ($analysis !== null && $analysis->hasDuplicates()) {
                            $fail(__('numbering.errors.duplicates', ['name' => $record->name, 'list' => implode(', ', $analysis->duplicates)]));
                        }
                    }),
                // Baustein einfügen: hängt den Platzhalter an das Muster an und leert sich wieder.
                Select::make('number_block')
                    ->label(__('numbering.form.insert'))
                    ->placeholder(__('numbering.form.insert_placeholder'))
                    ->options(self::numberBlocks())
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(static function (Get $get, Set $set, ?string $state) use ($pattern): void {
                        if (filled($state)) {
                            $set($pattern, (string) $get($pattern).$state);
                            $set('number_block', null);
                        }
                    }),
                Select::make($reset)
                    ->label(__('numbering.fields.reset'))
                    ->options(collect(NumberPattern::RESETS)->mapWithKeys(static fn (string $r): array => [$r => __("numbering.resets.{$r}")])->all())
                    ->default('yearly')
                    ->selectablePlaceholder(false)
                    ->live(),
                Select::make('options.'.NumberPattern::FISCAL_START)
                    ->label(__('numbering.fields.fiscal_start'))
                    ->options(collect(range(1, 12))->mapWithKeys(static fn (int $m): array => [$m => __("numbering.months.{$m}")])->all())
                    ->default(1)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->visible(fn (Get $get): bool => $get($reset) === 'yearly'),
                Select::make('options.'.NumberPattern::DATE_FIELD)
                    ->label(__('numbering.fields.date_field'))
                    ->placeholder(__('numbering.form.date_created'))
                    ->helperText($owner === null ? __('tables.fields.suggest_scope_later') : __('numbering.form.date_field_help'))
                    ->options($dates)
                    ->disabled($owner === null),
                // Gruppe (N4): eigener Zähler je Kurzzeichen; beim Wählen werden die Kurzzeichen mit den Werten vorbelegt
                // (ungültige leer, die müssen eingetragen werden).
                Select::make('options.'.NumberPattern::GROUP_FIELD)
                    ->label(__('numbering.fields.group_field'))
                    ->placeholder(__('numbering.form.group_none'))
                    ->helperText($owner === null ? __('tables.fields.suggest_scope_later') : __('numbering.form.group_field_help'))
                    ->options($selects->map(fn (CustomField $f): string => $f->label.' ('.$f->name.')')->all())
                    ->disabled($owner === null)
                    ->live()
                    ->afterStateUpdated(static function (Set $set, Get $get, ?string $state) use ($selects, $codes): void {
                        $select = $state === null ? null : $selects->get($state);
                        $current = (array) $get($codes);

                        $set($codes, $select === null ? [] : collect(FieldDefinitionNormalizer::choiceValues($select))
                            ->mapWithKeys(static fn (string $v): array => [$v => (string) ($current[$v] ?? (NumberPattern::validCode($v) ? $v : ''))])->all());
                    }),
                KeyValue::make($codes)->inlineLabel(false)
                    ->label(__('numbering.fields.group_codes'))
                    ->keyLabel(__('numbering.form.group_choice'))
                    ->valueLabel(__('numbering.form.group_code'))
                    ->helperText(__('numbering.form.group_codes_help', ['max' => NumberPattern::MAX_CODE]))
                    ->editableKeys(false)
                    ->addable(false)
                    ->live(onBlur: true)
                    ->visible(static fn (Get $get): bool => filled($get('options.'.NumberPattern::GROUP_FIELD))),
                TextInput::make('options.'.NumberPattern::START)
                    ->label(__('numbering.fields.start'))
                    ->helperText(__('numbering.form.start_help'))
                    ->integer()->minValue(1)->default(1)
                    ->live(onBlur: true),
                // „Vergeben, wenn“ (N3): Bedingung in der Formelsprache, mit denselben Hilfen wie die Formel eines
                // berechneten Felds (Prüfung beim Tippen, Bausteine, Hilfe); dieselbe Prüfung wie im Normalizer.
                Textarea::make('options.'.NumberCondition::OPTION)->inlineLabel(false)
                    ->label(__('numbering.fields.assign_when'))
                    ->rows(2)
                    ->disabled($owner === null)
                    ->maxLength(500)
                    ->live(debounce: 600)
                    ->afterStateUpdated(static function (Textarea $component): void {
                        $component->getLivewire()->resetErrorBag($component->getStatePath());
                        $component->getLivewire()->validateOnly($component->getStatePath());
                    })
                    ->extraInputAttributes(['data-formula-input' => true, 'spellcheck' => 'false', 'style' => 'font-family: ui-monospace, monospace'])
                    ->rule(static fn (Get $get, mixed $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $owner, $record): void {
                        if ($owner === null || trim((string) $value) === '') {
                            return;
                        }

                        try {
                            NumberCondition::compile((string) $value, $owner->fields()->get()->keyBy('name')->all(), self::selfName($get, $record), $owner->name);
                        } catch (BusinessRuleException $e) {
                            $fail($e->getMessage());
                        }
                    })
                    ->helperText(static fn (Get $get, mixed $record): string => self::conditionHelp($owner, (string) $get('options.'.NumberCondition::OPTION), self::selfName($get, $record)))
                    ->columnSpanFull(),
                // Klickbare Felder (ohne berechnete) und Zeichen bzw. Funktionen, die eine Bedingung braucht.
                View::make('filament.components.formula-picker')
                    ->viewData(static fn (Get $get, mixed $record): array => self::formulaPicker($owner, $get, self::selfName($get, $record), condition: true))
                    ->visible($owner !== null)
                    ->columnSpanFull(),
                View::make('filament.components.formula-help')
                    ->viewData(['summary' => __('numbering.form.assign_when_help_toggle'), 'text' => __('numbering.form.assign_when_help_text')])
                    ->visible($owner !== null)
                    ->columnSpanFull(),
                View::make('filament.components.formula-picker')
                    ->viewData(fn (): array => ['groups' => self::pluginFunctionGroups($owner), 'buttons' => [], 'empty' => ''])
                    ->visible($owner !== null && self::pluginFunctionGroups($owner) !== [])
                    ->columnSpanFull(),
                Text::make(static fn (Get $get, mixed $record): string => self::nextNumberPreview($get, $record))
                    ->columnSpanFull(),
                // Umstellen eines Felds mit Werten (N2): was mit den vorhandenen Werten geschieht.
                Text::make(static fn (Get $get, mixed $record): string => __('numbering.conversion.preview', ['summary' => self::conversionAnalysis($get, $record)?->summary() ?? '']))
                    ->visible(static fn (Get $get, mixed $record): bool => self::conversionAnalysis($get, $record) !== null)
                    ->columnSpanFull(),
                Toggle::make('number_backfill')->inlineLabel(false)
                    ->label(__('numbering.conversion.backfill'))
                    ->helperText(__('numbering.conversion.backfill_help'))
                    ->visible(static fn (Get $get, mixed $record): bool => (self::conversionAnalysis($get, $record)->empty ?? 0) > 0)
                    ->columnSpanFull(),
                // Bestehender Nummernkreis: Zählerstände je Zeitraum und „Zählerstand setzen“.
                Text::make(static fn (mixed $record): Htmlable => self::counterOverview($record))
                    ->visible(static fn (Get $get, mixed $record): bool => self::isNumberField($record) && $get('type') === FieldType::Number->value)
                    ->columnSpanFull(),
                Actions::make([self::setCounterAction()])
                    ->visible(static fn (Get $get, mixed $record): bool => self::isNumberField($record) && $get('type') === FieldType::Number->value)
                    ->columnSpanFull(),
            ]);
    }

    private static function isNumberField(mixed $record): bool
    {
        return $record instanceof CustomField && $record->exists && $record->type === FieldType::Number;
    }

    /**
     * Analyse der vorhandenen Werte, wenn ein bestehendes Feld mit Werten auf „Nummernkreis“ gestellt wird; sonst null
     * (neues Feld, schon Nummernkreis, leere Spalte, Typ ohne Umstellen oder ungültiges Muster).
     */
    private static function conversionAnalysis(Get $get, mixed $record): ?NumberAnalysis
    {
        if (! $record instanceof CustomField || ! $record->exists || $record->type === FieldType::Number
            || $get('type') !== FieldType::Number->value || ! in_array($record->type, NumberConversion::sources(), true)) {
            return null;
        }

        try {
            $pattern = self::formPattern($get, fiscal: false);
        } catch (BusinessRuleException) {
            return null;
        }

        // Je Request einmal: Vorschau, Schalter und Prüfung des Musters fragen dieselbe Analyse.
        $key = 'saft.number_conversion.'.$record->id.'|'.$pattern->pattern.'|'.$pattern->reset.'|'.implode(',', $pattern->groups ?? []);
        $analysis = request()->attributes->get($key);

        if (! $analysis instanceof NumberAnalysis) {
            $analysis = app(NumberConversion::class)->analyze($record->customTable, $record->name, $pattern, $record->type);
            request()->attributes->set($key, $analysis);
        }

        return $analysis->values + $analysis->empty === 0 ? null : $analysis;
    }

    /** Zählerstände je Zeitraum mit der höchsten vorhandenen Nummer. */
    private static function counterOverview(mixed $record): Htmlable
    {
        if (! self::isNumberField($record)) {
            return new HtmlString('');
        }

        $rows = app(NumberCounter::class)->overview($record);
        $lines = [e(__('numbering.counter.section')).':'];

        foreach ($rows as $key => $row) {
            ['group' => $group, 'period' => $period] = NumberAnalysis::split((string) $key);
            $period = $period === NumberPattern::NO_PERIOD ? __('numbering.counter.no_period') : $period;
            $lines[] = e(__('numbering.counter.row', [
                'period' => $group === NumberSequences::NO_GROUP ? $period : $group.' · '.$period,
                'counter' => $row['counter'] ?? '–',
                'highest' => $row['highest'] ?? '–',
            ]));
        }

        if ($rows === []) {
            $lines[] = e(__('numbering.counter.none'));
        }

        return new HtmlString(implode('<br>', $lines));
    }

    /** „Zählerstand setzen“: erhöhen jederzeit, senken nur ohne Konflikt und mit Bestätigung (NumberCounter). */
    private static function setCounterAction(): Action
    {
        $reset = static fn (CustomField $record): string => (string) ($record->optionsArray()[NumberPattern::RESET] ?? 'never');
        $current = static fn (CustomField $record, Get $get): ?int => app(NumberSequences::class)->current((int) $record->id, trim((string) $get('period')), (string) $get('group'));
        $groups = static fn (CustomField $record): ?array => NumberPattern::fromOptions($record->optionsArray())->groups;

        return Action::make('setNumberCounter')
            ->label(__('numbering.counter.set'))
            ->icon('heroicon-o-adjustments-horizontal')
            ->color('gray')
            ->authorize(static fn (CustomField $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->modalHeading(__('numbering.counter.set'))
            ->fillForm(static function (CustomField $record): array {
                $pattern = NumberPattern::fromOptions($record->optionsArray());
                $period = $pattern->period(now())['key'];
                $group = $pattern->groups === null ? NumberSequences::NO_GROUP : (string) (collect($pattern->groups)->sort()->first() ?? '');

                return ['period' => $period, 'group' => $group, 'value' => app(NumberSequences::class)->current((int) $record->id, $period, $group) ?? $pattern->start - 1];
            })
            ->schema([
                Select::make('group')
                    ->label(__('numbering.fields.group_field'))
                    ->options(static fn (CustomField $record): array => collect($groups($record) ?? [])->sort()->mapWithKeys(static fn (string $c): array => [$c => $c])->all())
                    ->visible(static fn (CustomField $record): bool => $groups($record) !== null)
                    ->selectablePlaceholder(false)
                    ->required(static fn (CustomField $record): bool => $groups($record) !== null)
                    ->live(),
                TextInput::make('period')
                    ->label(__('numbering.counter.period'))
                    ->helperText(static fn (CustomField $record): ?string => match ($reset($record)) {
                        'yearly' => __('numbering.counter.period_help_yearly'),
                        'monthly' => __('numbering.counter.period_help_monthly'),
                        default => null,
                    })
                    ->disabled(static fn (CustomField $record): bool => $reset($record) === 'never')
                    ->dehydrated()
                    ->required()
                    ->live(onBlur: true),
                TextInput::make('value')
                    ->label(__('numbering.counter.value'))
                    ->helperText(__('numbering.counter.value_help'))
                    ->integer()->minValue(0)->required()
                    ->live(onBlur: true),
                Checkbox::make('confirmed')->inlineLabel(false)
                    ->label(__('numbering.counter.confirm'))
                    ->visible(static fn (CustomField $record, Get $get): bool => ($now = $current($record, $get)) !== null && (int) $get('value') < $now),
            ])
            ->action(static function (CustomField $record, array $data, Action $action): void {
                try {
                    app(NumberCounter::class)->set($record, (string) $data['period'], (int) $data['value'], (bool) ($data['confirmed'] ?? false), group: (string) ($data['group'] ?? NumberSequences::NO_GROUP));
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title(__('numbering.counter.saved'))->send();
            });
    }

    /** @return array<string, string> Platzhalter => Beschriftung */
    private static function numberBlocks(): array
    {
        return [
            '{YYYY}' => '{YYYY} – '.__('numbering.blocks.year4'),
            '{YY}' => '{YY} – '.__('numbering.blocks.year2'),
            '{MM}' => '{MM} – '.__('numbering.blocks.month'),
            '{0000}' => '{0000} – '.__('numbering.blocks.counter'),
            '{#}' => '{#} – '.__('numbering.blocks.counter_plain'),
            '{GROUP}' => '{GROUP} – '.__('numbering.blocks.group'),
        ];
    }

    /**
     * Muster aus dem Formularzustand, mit den Kurzzeichen der Gruppe (N4), wenn ein Gruppenfeld gewählt ist.
     *
     * @throws BusinessRuleException
     */
    private static function formPattern(Get $get, bool $fiscal = true): NumberPattern
    {
        $reset = (string) ($get('options.'.NumberPattern::RESET) ?: 'yearly');

        return NumberPattern::make(
            (string) $get('options.'.NumberPattern::PATTERN),
            $reset,
            $fiscal && $reset === 'yearly' ? max(1, (int) $get('options.'.NumberPattern::FISCAL_START)) : 1,
            max(1, (int) ($get('options.'.NumberPattern::START) ?: 1)),
            NumberPattern::groupsFromOptions([
                NumberPattern::GROUP_FIELD => $get('options.'.NumberPattern::GROUP_FIELD),
                NumberPattern::GROUP_CODES => array_filter(array_map(static fn (mixed $c): string => trim((string) $c), (array) $get('options.'.NumberPattern::GROUP_CODES)), static fn (string $c): bool => $c !== ''),
            ]),
        );
    }

    /**
     * „Nächste Nummer: R-2026-0043“, mit Gruppe je Kurzzeichen („V-2026-004 (Einnahme) · E-2026-007 (Ausgabe)“), bzw.
     * die Meldung, warum das Muster nicht geht.
     */
    private static function nextNumberPreview(Get $get, mixed $record): string
    {
        try {
            $pattern = self::formPattern($get);
        } catch (BusinessRuleException $e) {
            return $e->getMessage();
        }

        $period = $pattern->period(now());
        $saved = $record instanceof CustomField && $record->exists && $record->type === FieldType::Number;
        $analysis = null;

        // Muster im Formular geändert (noch nicht gespeichert): Beim Speichern heben vorhandene Nummern, die zum neuen
        // Muster passen, den Zähler an (DynamicSchemaService) – die Vorschau rechnet schon damit.
        if ($saved && NumberPattern::fromOptions($record->optionsArray())->differs($pattern)) {
            $key = 'saft.number_preview.'.$record->id.'|'.$pattern->pattern.'|'.$pattern->reset.'|'.$pattern->fiscalStart.'|'.implode(',', $pattern->groups ?? []);
            $analysis = request()->attributes->get($key);

            if (! $analysis instanceof NumberAnalysis) {
                $analysis = app(NumberConversion::class)->analyze($record->customTable, $record->name, $pattern, FieldType::Number);
                request()->attributes->set($key, $analysis);
            }
        }

        $next = static function (string $group) use ($pattern, $period, $saved, $record, $analysis): string {
            $last = $saved ? app(NumberSequences::class)->current((int) $record->id, $period['key'], $group) : null;
            $last = max($last ?? 0, $analysis?->highest[NumberAnalysis::key($period['key'], $group)] ?? 0) ?: null;

            return $pattern->format(($last ?? $pattern->start - 1) + 1, $period['year'], $period['month'], $group);
        };

        if (! $pattern->grouped()) {
            return __('numbering.form.next', ['number' => $next(NumberSequences::NO_GROUP)]);
        }

        // Je Kurzzeichen einmal, mit den Wahlen, die es tragen.
        $byCode = [];

        foreach ((array) $get('options.'.NumberPattern::GROUP_CODES) as $value => $code) {
            if (($code = trim((string) $code)) !== '') {
                $byCode[$code][] = (string) $value;
            }
        }

        return __('numbering.form.next', ['number' => implode(' · ', array_map(
            static fn (int|string $code, array $values): string => $next((string) $code).' ('.implode(', ', $values).')',
            array_keys($byCode),
            $byCode,
        ))]);
    }

    /**
     * Vorgabe beim Anlegen: fortlaufend (höchster Wert + 1, nur Ganzzahl), optional je Verknüpfung,
     * oder Übernahme aus dem Master-Datensatz (Verknüpfung → Feld).
     */
    private static function suggestion(?CustomTable $owner): Fieldset
    {
        $relations = $owner === null ? [] : $owner->fields()->get()
            ->filter(fn (CustomField $f): bool => $f->type === FieldType::Relation)
            ->mapWithKeys(fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();

        return Fieldset::make(__('tables.fields.suggestion'))
            ->columnSpanFull()
            ->inlineLabel()
            ->columns(2)
            ->visible(fn (Get $get): bool => FieldType::tryFrom((string) $get('type')) !== null && ! in_array($get('type'), [FieldType::Relation->value, FieldType::Computed->value, FieldType::Number->value], true))
            ->schema([
                Select::make('options.'.CopySource::OPTION)
                    ->label(__('tables.fields.copy_from'))
                    ->helperText($owner === null ? __('tables.fields.suggest_scope_later') : __('tables.fields.copy_from_help'))
                    ->placeholder(__('tables.fields.copy_from_none'))
                    ->options(fn (Get $get): array => $owner === null || ($type = FieldType::tryFrom((string) $get('type'))) === null
                        ? []
                        : CopySource::options($owner, $type))
                    ->disabled(fn (Get $get): bool => $owner === null || (bool) $get('options.'.SequenceSuggester::OPTION) || (bool) $get('options.'.NowDefault::OPTION) || (bool) $get('options.'.MeDefault::OPTION))
                    ->live()
                    ->columnSpanFull(),
                Toggle::make('options.'.CustomField::GROUP_DIGITS)->inlineLabel(false)
                    ->label(__('tables.fields.group_digits'))
                    ->helperText(__('tables.fields.group_digits_help'))
                    ->default(true)
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::Integer->value),
                Toggle::make('options.'.SequenceSuggester::OPTION)->inlineLabel(false)
                    ->label(__('tables.fields.suggest_next'))
                    ->helperText(__('tables.fields.suggest_next_help'))
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::Integer->value)
                    ->disabled(fn (Get $get): bool => filled($get('options.'.CopySource::OPTION)))
                    ->live(),
                Toggle::make('options.'.NowDefault::OPTION)->inlineLabel(false)
                    ->label(fn (Get $get): string => $get('type') === FieldType::Date->value ? __('tables.fields.prefill_today') : __('tables.fields.prefill_now'))
                    ->helperText(__('tables.fields.prefill_now_help'))
                    ->visible(fn (Get $get): bool => in_array($get('type'), [FieldType::Date->value, FieldType::DateTime->value], true))
                    ->disabled(fn (Get $get): bool => filled($get('options.'.CopySource::OPTION)))
                    ->live(),
                // Benutzer-Felder (B-020 Z1a): beim Anlegen die anlegende Person; setzt der Schreibweg auch bei Import,
                // Kopieren und Plugins, sofern das Feld leer ist.
                Toggle::make('options.'.MeDefault::OPTION)->inlineLabel(false)
                    ->label(__('tables.fields.prefill_me'))
                    ->helperText(__('tables.fields.prefill_me_help'))
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::User->value)
                    ->disabled(fn (Get $get): bool => filled($get('options.'.CopySource::OPTION)))
                    ->live(),
                Select::make('options.'.SequenceSuggester::SCOPE)
                    ->label(__('tables.fields.suggest_scope'))
                    ->helperText($owner === null ? __('tables.fields.suggest_scope_later') : __('tables.fields.suggest_scope_help'))
                    ->placeholder(__('tables.fields.suggest_scope_none'))
                    ->options($relations)
                    ->disabled($owner === null)
                    ->visible(fn (Get $get): bool => $get('type') === FieldType::Integer->value && (bool) $get('options.'.SequenceSuggester::OPTION)),
            ]);
    }

    private static function validation(?CustomTable $owner = null): Fieldset
    {
        $is = static fn (string ...$types): Closure => static fn (Get $get): bool => in_array($get('type'), $types, true);

        return Fieldset::make(__('tables.fields.validation'))
            ->columnSpanFull()
            ->inlineLabel()
            ->columns(2)
            ->visible($is('string', 'text', 'integer', 'decimal'))
            ->schema([
                TextInput::make('validation_rules.min_length')->label(__('tables.fields.min_length'))->integer()->minValue(0)->visible($is('string', 'text')),
                TextInput::make('validation_rules.max_length')->label(__('tables.fields.max_length'))->integer()->minValue(0)->visible($is('string', 'text')),
                TextInput::make('validation_rules.min')->label(__('tables.fields.min'))->numeric()->visible($is('integer', 'decimal')),
                TextInput::make('validation_rules.max')->label(__('tables.fields.max'))->numeric()->visible($is('integer', 'decimal')),
                Toggle::make('validation_rules.email')->inlineLabel(false)->label(__('tables.fields.email'))->visible($is('string')),
                Toggle::make('validation_rules.url')->inlineLabel(false)->label(__('tables.fields.url'))->visible($is('string')),
                Select::make('validation_rules.'.FieldRuleCheck::OPTION)
                    ->label(__('tables.fields.plugin_checks'))
                    ->multiple()
                    // Puzzle-Symbol und Plugin in Liste und gewählten Etiketten (Texte in pluginCheckOptions maskiert).
                    ->allowHtml()
                    ->options(static fn (Get $get): array => self::pluginCheckOptions((string) $get('type'), (array) $get('validation_rules.'.FieldRuleCheck::OPTION), $owner?->app_id))
                    ->helperText(static fn (Get $get): ?string => self::pluginCheckHint((string) $get('type'), (array) $get('validation_rules.'.FieldRuleCheck::OPTION)))
                    ->visible(static fn (Get $get): bool => self::pluginCheckOptions((string) $get('type'), (array) $get('validation_rules.'.FieldRuleCheck::OPTION), $owner?->app_id) !== [])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Prüfregeln der Plugins für den Feldtyp und – damit sie sichtbar bleiben – gewählte, die nicht verfügbar sind.
     *
     * @param  array<mixed>  $selected
     * @return array<string, string>
     */
    private static function pluginCheckOptions(string $type, array $selected, ?int $appId = null): array
    {
        $options = [];
        $all = app(PluginRegistry::class)->fieldRules($type);
        // Angeboten: Regeln von Plugins der App der Tabelle (B-107); schon gewählte anderer Apps bleiben sichtbar.
        $offered = app(PluginRegistry::class)->fieldRules($type, $appId);

        foreach ($all as $key => $rule) {
            if (! isset($offered[$key]) && ! in_array($key, array_map('strval', $selected), true)) {
                continue;
            }

            $plugin = app(PluginRegistry::class)->get((string) strstr($key, '.', true));
            $options[$key] = '<span class="saft-plugin-option" title="'.e(__('plugins.origin.tooltip', ['plugin' => $plugin->label()])).'">'
                .svg('heroicon-m-puzzle-piece', 'saft-plugin-origin-icon')->toHtml()
                .'<span>'.e($rule->label).'</span><span class="saft-plugin-option-source">'.e($plugin->label()).'</span></span>';
        }

        foreach (array_diff(array_map('strval', $selected), array_keys($options)) as $key) {
            $options[$key] = e(__('tables.fields.plugin_check_unavailable', ['rule' => $key]));
        }

        return $options;
    }

    /** @param  array<mixed>  $selected */
    private static function pluginCheckHint(string $type, array $selected): ?string
    {
        $rules = app(PluginRegistry::class)->fieldRules($type);
        $unavailable = array_diff(array_map('strval', $selected), array_keys($rules));

        if ($unavailable !== []) {
            return __('tables.fields.plugin_checks_missing', ['rules' => implode(', ', $unavailable)]);
        }

        // Was die gewählten Regeln verlangen (Beschreibung aus dem Plugin), sonst der allgemeine Hinweis.
        $described = array_filter(array_map(
            static fn (string $key): ?string => filled($rules[$key]->description ?? null) ? $rules[$key]->label.': '.$rules[$key]->description : null,
            array_map('strval', $selected),
        ));

        return $described === [] ? __('tables.fields.plugin_checks_help') : implode(' · ', $described);
    }

    /**
     * Ziele einer Verknüpfung: Tabellen des Table-Designers derselben App und freigegebene Tabellen anderer Apps
     * (B-107, Schnittstellen) mit dem Namen ihrer App.
     *
     * @return array<string, string>
     */
    private static function relationTargets(?int $appId): array
    {
        $own = CustomTable::labelOptions(designerOnly: true, appId: $appId);

        if ($appId === null) {
            return $own;
        }

        $shared = CustomTable::query()->designer()->where('is_shared', true)->whereNotNull('app_id')->where('app_id', '!=', $appId)->with('app')->get()
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label.' ('.$t->app?->name.')'])
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->all();

        return $own + $shared;
    }

    private static function foreignTarget(string $table, ?int $appId): bool
    {
        $target = $table === '' ? null : CustomTable::query()->where('name', $table)->first();

        return $target !== null && AppInterfaces::foreign($target, $appId);
    }
}
