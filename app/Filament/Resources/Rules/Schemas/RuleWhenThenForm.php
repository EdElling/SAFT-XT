<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Schemas;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Validation\RecordChecker;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleFormat;
use App\Support\Translations;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Collection;

/**
 * Formular „Wenn … und … dann“ einer Regel (B-142 P2.3, RULES.md §10.1, ARCHITECTURE Nr. 80) als zweiter Weg neben dem
 * JSON: Wenn (Tabelle, Phase, Ereignisse, Felder), Und (Bedingung im Formeleditor, Vorlage „Feld wechselt auf Wert“),
 * Dann (Aktionen je Art mit eigenem Formular, bei create und update die Felder der Zieltabelle mit je einer Formel).
 * Jede Änderung schreibt das JSON neu (SyncsRuleDocument); gespeichert wird nur das JSON.
 */
final class RuleWhenThenForm
{
    private const int DEBOUNCE_MS = 600;

    public static function section(): Section
    {
        return Section::make(__('rules.ui.form.title'))
            ->description(__('rules.ui.form.description'))
            // Eingeklappt wie das JSON (B-258, Nutzerentscheid 11.12.2026): Assistent, Prüfung und Zusammenfassung vorn.
            ->collapsible()
            ->collapsed()
            ->extraAttributes(['data-rule-form-section' => true])
            ->schema([
                Callout::make(__('rules.ui.form.locked'))
                    ->warning()
                    ->visible(static fn (Get $get): bool => (bool) $get('rule_locked')),
                Group::make()
                    ->statePath('rule')
                    ->disabled(static fn (Get $get): bool => (bool) $get('../rule_locked'))
                    ->schema([
                        Text::make(__('rules.ui.form.when'))->weight('bold'),
                        Grid::make(2)->schema([
                            Select::make('table')
                                ->label(__('rules.ui.fields.table'))
                                ->options(static fn (mixed $livewire): array => self::appTables($livewire))
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(self::sync()),
                            ToggleButtons::make('phase')
                                ->label(__('rules.ui.form.phase'))
                                // Der Knopf läuft ohne Speichern, immer mit Befehlen (P2.4).
                                ->disabled(static fn (Get $get): bool => in_array(RuleFormat::MANUAL, (array) $get('events'), true))
                                ->options([RuleFormat::BEFORE => __('rules.ui.form.phases.before'), RuleFormat::AFTER => __('rules.ui.form.phases.after')])
                                ->helperText(__('rules.ui.form.phase_help'))
                                ->inline()
                                ->default(RuleFormat::BEFORE)
                                ->live()
                                // Aktionen gehören zu einer Phase: Sind schon welche da, erst nachfragen (SyncsRuleDocument).
                                ->afterStateUpdated(static function (?string $state, ?string $old, Get $get, Set $set, mixed $livewire): void {
                                    if (array_filter((array) $get('steps')) !== [] && is_object($livewire) && method_exists($livewire, 'mountAction')) {
                                        $set('phase', $old);
                                        $livewire->mountAction('changeRulePhase', ['phase' => $state]);

                                        return;
                                    }

                                    $set('steps', []);
                                    self::sync()($livewire);
                                }),
                            CheckboxList::make('events')
                                ->label(__('rules.ui.form.events'))
                                ->options(collect(RuleFormat::EVENTS)->mapWithKeys(static fn (string $e): array => [$e => __('rules.ui.form.event_options.'.$e)])->all())
                                ->helperText(__('rules.ui.form.manual_help'))
                                ->columns(4)
                                ->live()
                                ->afterStateUpdated(static function (?array $state, ?array $old, Get $get, Set $set, mixed $livewire): void {
                                    if (self::manualEvents(array_values((array) $state), array_values((array) $old), $get, $set, $livewire)) {
                                        self::sync()($livewire);
                                    }
                                }),
                            Select::make('fields')
                                ->label(__('rules.ui.form.fields'))
                                ->helperText(__('rules.ui.form.fields_help'))
                                ->multiple()
                                ->options(static fn (mixed $livewire): array => self::fieldOptions(self::base($livewire)))
                                ->visible(static fn (Get $get): bool => in_array(RuleFormat::UPDATED, (array) $get('events'), true))
                                ->live()
                                ->afterStateUpdated(self::sync()),
                        ]),
                        Text::make(__('rules.ui.form.and'))->weight('bold'),
                        FormulaEditor::make('when')
                            ->label(static fn (Get $get): string => __(in_array(RuleFormat::MANUAL, (array) $get('events'), true) ? 'rules.ui.form.precondition' : 'rules.ui.form.condition'))
                            ->placeholder("changed(status) and status = 'bestätigt'")
                            ->rows(2)
                            ->context(static fn (mixed $livewire): ?\App\DynamicData\Formula\FormulaContext => ($base = self::base($livewire)) === null ? null : RuleFormulaContexts::condition($base, self::events($livewire)))
                            ->hintAction(self::switchesToAction())
                            ->live(debounce: self::DEBOUNCE_MS)
                            ->afterStateUpdated(self::sync()),
                        Text::make(__('rules.ui.form.then'))->weight('bold'),
                        Repeater::make('steps')
                            ->hiddenLabel()
                            ->addActionLabel(__('rules.ui.form.add_step'))
                            ->itemLabel(static fn (array $state): string => isset($state['type']) ? __('rules.ui.form.types.'.$state['type']) : __('rules.ui.form.new_step'))
                            ->collapsible()
                            ->reorderable()
                            ->defaultItems(0)
                            ->live()
                            ->afterStateUpdated(self::sync())
                            ->schema([
                                Hidden::make('id'),
                                Select::make('type')
                                    ->label(__('rules.ui.form.type'))
                                    ->options(static fn (Get $get): array => collect(RuleDocumentForm::TYPES[$get('../../phase') === RuleFormat::AFTER ? RuleFormat::AFTER : RuleFormat::BEFORE])
                                        ->mapWithKeys(static fn (string $type): array => [$type => __('rules.ui.form.types.'.$type)])->all())
                                    ->helperText(static fn (Get $get): string => __($get('../../phase') === RuleFormat::AFTER ? 'rules.ui.form.more_before' : 'rules.ui.form.more_after'))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(self::sync()),
                                ...self::reject(),
                                ...self::create(),
                                ...self::update(),
                                ...self::children(),
                                ...self::notify(),
                                self::values(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Persönliche Regel (B-142 P2.4, Nr. 51): Wenn (Tabelle, die die Person sehen darf; angelegt bzw. geändert;
     * Felder), Und (Bedingung nur über Felder dieses Datensatzes), Dann fest „mich benachrichtigen“ mit Titel und Text.
     * Derselbe Zustand `rule` wie im vollen Formular, der eine Schritt steht unter `steps.b0`.
     */
    public static function personalSection(): Section
    {
        return Section::make(__('rules.ui.form.title'))
            ->description(__('rules.personal.form_description'))
            ->extraAttributes(['data-rule-personal-section' => true])
            ->schema([
                Callout::make(__('rules.ui.form.locked'))
                    ->warning()
                    ->visible(static fn (Get $get): bool => (bool) $get('rule_locked')),
                Group::make()
                    ->statePath('rule')
                    ->disabled(static fn (Get $get): bool => (bool) $get('../rule_locked'))
                    ->schema([
                        Text::make(__('rules.ui.form.when'))->weight('bold'),
                        Grid::make(2)->schema([
                            Select::make('table')
                                ->label(__('rules.ui.fields.table'))
                                ->options(static fn (mixed $livewire): array => self::visibleTables($livewire))
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(self::sync()),
                            CheckboxList::make('events')
                                ->label(__('rules.ui.form.events'))
                                ->options(collect(RuleFormat::PERSONAL_EVENTS)->mapWithKeys(static fn (string $e): array => [$e => __('rules.ui.form.event_options.'.$e)])->all())
                                ->columns(2)
                                ->live()
                                ->afterStateUpdated(self::sync()),
                            Select::make('fields')
                                ->label(__('rules.ui.form.fields'))
                                ->helperText(__('rules.ui.form.fields_help'))
                                ->multiple()
                                ->options(static fn (mixed $livewire): array => self::fieldOptions(self::base($livewire)))
                                ->visible(static fn (Get $get): bool => in_array(RuleFormat::UPDATED, (array) $get('events'), true))
                                ->live()
                                ->afterStateUpdated(self::sync()),
                        ]),
                        Text::make(__('rules.ui.form.and'))->weight('bold'),
                        FormulaEditor::make('when')
                            ->label(__('rules.ui.form.condition'))
                            ->placeholder("status = 'bestätigt'")
                            ->rows(2)
                            ->context(static fn (mixed $livewire): ?FormulaContext => ($base = self::base($livewire)) === null ? null : RuleFormulaContexts::condition($base, self::events($livewire), ownFieldsOnly: true))
                            ->hintAction(self::switchesToAction())
                            ->live(debounce: self::DEBOUNCE_MS)
                            ->afterStateUpdated(self::sync()),
                        Text::make(__('rules.personal.then'))->weight('bold'),
                        Callout::make(__('rules.personal.then_help'))->info(),
                        Group::make()->statePath('steps.b0')->schema([
                            Hidden::make('id'),
                            Hidden::make('type'),
                            Hidden::make('owner'),
                            TranslatableInputs::tabs([
                                ['name' => 'title', 'label' => __('rules.ui.form.notify_title'), 'maxLength' => 200, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated(self::sync())],
                                ['name' => 'text', 'label' => __('rules.ui.form.notify_text'), 'multiline' => true, 'maxLength' => 1000, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated(self::sync())],
                            ]),
                            Text::make(__('rules.personal.placeholders_help'))->color('gray'),
                        ]),
                    ]),
            ]);
    }

    /**
     * Der Knopf (`manual`, P2.4) steht allein: Wird er gewählt, entfallen die anderen Ereignisse und die Felder, der
     * Zeitpunkt wird „nach dem Speichern“ (mit Aktionen vorher fragt SAFT erst nach, dann den Knopf erneut wählen); wird
     * ein anderes Ereignis gewählt, entfällt der Knopf.
     *
     * @param  list<string>  $state
     * @param  list<string>  $old
     * @return bool JSON nachführen?
     */
    private static function manualEvents(array $state, array $old, Get $get, Set $set, mixed $livewire): bool
    {
        $manual = in_array(RuleFormat::MANUAL, $state, true);

        if ($manual && ! in_array(RuleFormat::MANUAL, $old, true)) {
            if ($get('phase') !== RuleFormat::AFTER && array_filter((array) $get('steps')) !== [] && is_object($livewire) && method_exists($livewire, 'mountAction')) {
                $set('events', $old);
                $livewire->mountAction('changeRulePhase', ['phase' => RuleFormat::AFTER]);

                return false;
            }

            $set('events', [RuleFormat::MANUAL]);
            $set('fields', []);
            $set('phase', RuleFormat::AFTER);

            return true;
        }

        if ($manual && count($state) > 1) {
            $set('events', array_values(array_diff($state, [RuleFormat::MANUAL])));
        }

        return true;
    }

    /** @return array<string, string> Tabellen der App, die die Person sehen darf (persönliche Regel) */
    private static function visibleTables(mixed $livewire): array
    {
        $appId = is_object($livewire) && method_exists($livewire, 'ruleAppId') ? $livewire->ruleAppId() : null;
        $user = auth()->user();

        return $appId === null || ! $user instanceof User ? [] : self::designerTables($appId)
            ->filter(static fn (CustomTable $t): bool => DataAccess::allows($user, $t, 'view'))
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();
    }

    /** @return Closure(mixed): void */
    private static function sync(): Closure
    {
        return static function (mixed $livewire): void {
            if (in_array(SyncsRuleDocument::class, class_uses_recursive($livewire), true)) {
                $livewire->ruleFormChanged();
            }
        };
    }

    private static function base(mixed $livewire): ?CustomTable
    {
        return is_object($livewire) && method_exists($livewire, 'ruleBaseTable') ? $livewire->ruleBaseTable() : null;
    }

    /** @return list<string> */
    private static function events(mixed $livewire): array
    {
        return is_object($livewire) && method_exists($livewire, 'ruleEvents') ? $livewire->ruleEvents() : [];
    }

    /** @return array<string, string> Tabellen des Table-Designers der App */
    private static function appTables(mixed $livewire): array
    {
        $appId = is_object($livewire) && method_exists($livewire, 'ruleAppId') ? $livewire->ruleAppId() : null;

        return $appId === null ? [] : self::designerTables($appId)->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();
    }

    /**
     * Tabellen des Table-Designers einer App, nach Bezeichnung (übersetzbar, darum in PHP sortiert).
     *
     * @return Collection<int, CustomTable>
     */
    private static function designerTables(int $appId): Collection
    {
        return CustomTable::query()->with('fields')->where('app_id', $appId)->get()
            ->reject(static fn (CustomTable $t): bool => $t->isExternal())
            ->sortBy(static fn (CustomTable $t): string => mb_strtolower((string) $t->label))
            ->values();
    }

    private static function table(?string $name): ?CustomTable
    {
        return $name === null || $name === '' ? null : app(CustomTableLookup::class)->byName($name)?->loadMissing('fields');
    }

    /**
     * @param  (Closure(CustomField): bool)|null  $filter
     * @return array<string, string>
     */
    private static function fieldOptions(?CustomTable $table, ?Closure $filter = null): array
    {
        return $table === null ? [] : $table->fields
            ->filter(static fn (CustomField $f): bool => $f->is_active && ($filter === null || $filter($f)))
            ->sortBy('sort_order')
            ->mapWithKeys(static fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();
    }

    /** Verknüpfungen von $from auf $to. */
    private static function relations(?CustomTable $from, ?CustomTable $to): array
    {
        return $to === null ? [] : self::fieldOptions($from, static fn (CustomField $f): bool => $f->valueType() === FieldType::Relation && ($f->optionsArray()['table'] ?? null) === $to->name);
    }

    /** Vorlage „Feld wechselt auf Wert“ (RULES.md §4.1): Feld und Wert aus der Werteliste wählen. */
    private static function switchesToAction(): Action
    {
        return Action::make('switches_to')
            ->label(__('rules.ui.form.template.label'))
            ->icon('heroicon-m-sparkles')
            ->modalHeading(__('rules.ui.form.template.heading'))
            ->modalDescription(static fn (Get $get): ?string => filled($get('when')) ? __('rules.ui.form.template.replaces') : null)
            ->modalSubmitActionLabel(__('rules.ui.form.template.submit'))
            ->visible(static fn (mixed $livewire): bool => self::base($livewire) !== null)
            ->schema(static fn (mixed $livewire): array => [
                Select::make('field')
                    ->label(__('rules.ui.form.template.field'))
                    ->options(self::fieldOptions(self::base($livewire), static fn (CustomField $f): bool => in_array($f->type, [FieldType::Select, FieldType::Boolean], true)))
                    ->required()
                    ->live(),
                Select::make('value')
                    ->label(__('rules.ui.form.template.value'))
                    ->options(static fn (Get $get): array => self::fieldValues(self::base($livewire)?->fields->firstWhere('name', $get('field'))))
                    ->required(),
            ])
            ->action(static function (array $data, Get $get, Set $set, mixed $livewire): void {
                $field = self::base($livewire)?->fields->firstWhere('name', $data['field'] ?? null);

                if (! $field instanceof CustomField) {
                    return;
                }

                $value = $field->type === FieldType::Boolean ? (string) $data['value'] === '1' : (string) $data['value'];
                $set('when', RuleDocumentForm::switchesTo($field->name, $value));
                $set('events', array_values(array_unique([...(array) $get('events'), RuleFormat::CREATED, RuleFormat::UPDATED])));
                $set('fields', [$field->name]);
                self::sync()($livewire);
            });
    }

    /**
     * Werte eines Auswahl- oder Ja/Nein-Felds; Schlüssel aus Ziffern werden in PHP zu Zahlen, darum vergleicht die
     * Aktion als Text.
     *
     * @return array<int|string, string>
     */
    private static function fieldValues(?CustomField $field): array
    {
        if ($field?->type === FieldType::Boolean) {
            return ['1' => (string) __('rules.ui.form.template.yes'), '0' => (string) __('rules.ui.form.template.no')];
        }

        $values = [];

        foreach ($field === null ? [] : (array) ($field->optionsArray()['options'] ?? []) as $option) {
            $value = is_array($option) ? (string) ($option['value'] ?? '') : (string) $option;
            $values[$value] = is_array($option) ? Translations::pick($option['label'] ?? null, $value) : $value;
        }

        return $values;
    }

    /** @return Closure(Get): bool */
    private static function is(string ...$types): Closure
    {
        return static fn (Get $get): bool => in_array($get('type'), $types, true);
    }

    /** @return list<mixed> */
    private static function reject(): array
    {
        return [
            Group::make([
                TranslatableInputs::make('message', __('rules.ui.form.message'), multiline: true, maxLength: 500, configure: static fn ($input) => $input->live(onBlur: true)->afterStateUpdated(self::sync())),
                Text::make(__('rules.ui.form.placeholders_help'))->color('gray'),
            ])->visible(self::is(RuleDocumentForm::REJECT)),
        ];
    }

    /** @return list<mixed> */
    private static function create(): array
    {
        return [
            Grid::make(2)->visible(self::is(RuleDocumentForm::CREATE))->schema([
                Select::make('table')
                    ->label(__('rules.ui.form.target_table'))
                    ->options(static fn (mixed $livewire): array => self::appTables($livewire))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(self::sync()),
                Select::make('unless_linked')
                    ->label(__('rules.ui.form.unless_linked'))
                    ->helperText(__('rules.ui.form.unless_linked_help'))
                    ->options(static fn (Get $get, mixed $livewire): array => self::relations(self::table($get('table')), self::base($livewire)))
                    ->placeholder(__('rules.ui.form.always'))
                    ->live()
                    ->afterStateUpdated(self::sync()),
            ]),
        ];
    }

    /** @return list<mixed> */
    private static function update(): array
    {
        return [
            Hidden::make('table')->visible(self::is(RuleDocumentForm::UPDATE)),
            Select::make('record')
                ->label(__('rules.ui.form.record'))
                ->helperText(__('rules.ui.form.record_help'))
                ->visible(self::is(RuleDocumentForm::UPDATE))
                ->options(static fn (mixed $livewire): array => self::fieldOptions(self::base($livewire), static fn (CustomField $f): bool => $f->valueType() === FieldType::Relation))
                ->live()
                ->afterStateUpdated(static function (?string $state, Set $set, mixed $livewire): void {
                    // Die Zieltabelle ist die Tabelle der Verknüpfung.
                    $set('table', (string) (self::base($livewire)?->fields->firstWhere('name', $state)?->optionsArray()['table'] ?? ''));
                    self::sync()($livewire);
                }),
        ];
    }

    /** @return list<mixed> */
    private static function children(): array
    {
        return [
            Grid::make(2)->visible(self::is(RuleDocumentForm::CHILDREN))->schema([
                Select::make('children')
                    ->label(__('rules.ui.form.children'))
                    ->options(static fn (mixed $livewire): array => self::childTables(self::base($livewire)))
                    ->live()
                    ->afterStateUpdated(self::sync()),
                Select::make('via')
                    ->label(__('rules.ui.form.via'))
                    ->helperText(__('rules.ui.form.via_help'))
                    ->options(static fn (Get $get, mixed $livewire): array => self::relations(self::table($get('children')), self::base($livewire)))
                    ->live()
                    ->afterStateUpdated(self::sync()),
                FormulaEditor::make('where')
                    ->label(__('rules.ui.form.where'))
                    ->rows(2)
                    ->columnSpanFull()
                    ->context(static fn (Get $get): ?\App\DynamicData\Formula\FormulaContext => ($children = self::table($get('children'))) === null ? null : RuleFormulaContexts::where($children))
                    ->live(debounce: self::DEBOUNCE_MS)
                    ->afterStateUpdated(self::sync()),
            ]),
        ];
    }

    /** @return array<string, string> Tabellen der App mit einer Verknüpfung auf die Grundtabelle */
    private static function childTables(?CustomTable $base): array
    {
        if ($base === null) {
            return [];
        }

        return self::designerTables((int) $base->app_id)
            ->filter(static fn (CustomTable $t): bool => self::relations($t, $base) !== [])
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])
            ->all();
    }

    /** @return list<mixed> */
    private static function notify(): array
    {
        return [
            Group::make([
                Grid::make(3)->schema([
                    Toggle::make('starter')->label(__('rules.ui.form.to_starter'))->helperText(static fn (): ?string => auth()->user()?->can('createPersonal', ProcessDefinition::class) ? __('rules.ui.form.to_starter_help') : null)->inline(false)->live()->afterStateUpdated(self::sync()),
                    Select::make('role')
                        ->label(__('rules.ui.form.to_role'))
                        ->options(static fn (mixed $livewire): array => self::roles($livewire))
                        ->live()
                        ->afterStateUpdated(self::sync()),
                    Select::make('user')
                        ->label(__('rules.ui.form.to_user'))
                        ->options(static fn (mixed $livewire): array => self::fieldOptions(self::base($livewire), static fn (CustomField $f): bool => $f->valueType() === FieldType::User))
                        ->live()
                        ->afterStateUpdated(self::sync()),
                ]),
                TranslatableInputs::tabs([
                    ['name' => 'title', 'label' => __('rules.ui.form.notify_title'), 'maxLength' => 200, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated(self::sync())],
                    ['name' => 'text', 'label' => __('rules.ui.form.notify_text'), 'multiline' => true, 'maxLength' => 1000, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated(self::sync())],
                ]),
                Text::make(__('rules.ui.form.placeholders_help'))->color('gray'),
            ])->visible(self::is(RuleDocumentForm::NOTIFY)),
        ];
    }

    /** @return array<string, string> */
    private static function roles(mixed $livewire): array
    {
        $appId = is_object($livewire) && method_exists($livewire, 'ruleAppId') ? $livewire->ruleAppId() : null;

        return $appId === null ? [] : Role::query()->where('app_id', $appId)->orderBy('name')->pluck('name', 'name')->all();
    }

    /** Felder mit je einer Formel: setzen (Grundtabelle), anlegen und ändern (Zieltabelle bzw. Kinder). */
    private static function values(): Repeater
    {
        return Repeater::make('values')
            ->label(__('rules.ui.form.values'))
            ->addActionLabel(__('rules.ui.form.add_value'))
            ->visible(self::is(RuleDocumentForm::SET, RuleDocumentForm::CREATE, RuleDocumentForm::UPDATE, RuleDocumentForm::CHILDREN))
            ->defaultItems(0)
            ->columns(2)
            ->live()
            ->afterStateUpdated(self::sync())
            ->schema([
                Select::make('field')
                    ->label(__('rules.ui.form.field'))
                    ->options(static fn (Get $get, mixed $livewire): array => self::writable(self::target($get, $livewire)))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(self::sync()),
                FormulaEditor::make('formula')
                    ->label(__('rules.ui.form.formula'))
                    ->rows(1)
                    ->context(static function (Get $get, mixed $livewire): ?FormulaContext {
                        $base = self::base($livewire);
                        $target = self::target($get, $livewire)?->fields->firstWhere('name', $get('field'));

                        return $base === null ? null : RuleFormulaContexts::value($base, self::events($livewire), $target instanceof CustomField ? $target : null);
                    })
                    ->live(debounce: self::DEBOUNCE_MS)
                    ->afterStateUpdated(self::sync()),
            ]);
    }

    /** Tabelle, deren Felder ein Wert setzt: die Grundtabelle bei `set`, sonst die Ziel- bzw. Kind-Tabelle des Schritts. */
    private static function target(Get $get, mixed $livewire): ?CustomTable
    {
        return match ($get('../../type')) {
            RuleDocumentForm::SET => self::base($livewire),
            RuleDocumentForm::CHILDREN => self::table($get('../../children')),
            default => self::table($get('../../table')),
        };
    }

    /** @return array<string, string> */
    private static function writable(?CustomTable $table): array
    {
        return $table === null ? [] : collect(app(RecordChecker::class)->fields($table))
            ->mapWithKeys(static fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();
    }
}
