<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Schemas;

use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Filament\Support\ProcessBlocks\CreateFields;
use App\Filament\Support\ProcessBlocks\FormPart;
use App\Filament\Support\ProcessBlocks\MailFields;
use App\Filament\Support\ProcessBlocks\NotifyFields;
use App\Filament\Support\ProcessBlocks\StartFields;
use App\Filament\Support\ProcessBlocks\StepFields;
use App\Filament\Support\ProcessBlocks\TargetFields;
use App\Filament\Support\ProcessBlocks\ValuesFields;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\User;
use App\Processes\Forms\RawPart;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleFormat;
use App\Support\Translations;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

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
        $host = new RuleBlockHost;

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
                        // Wenn, Und, Dann als eingeklappte Teile mit Kurzangabe wie der „Ablauf“ der Läufe (Abnahme P4.1).
                        FormPart::make(__('rules.ui.form.when'), 'heroicon-o-bolt', static fn (Get $get, mixed $livewire): string => self::whenSummary($get, $livewire), [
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
                        ], ['data-rule-form-part' => 'when']),
                        FormPart::make(__('rules.ui.form.and'), 'heroicon-o-funnel', static fn (Get $get): string => filled($get('when')) ? Str::limit(trim((string) $get('when')), 80) : (string) __('rules.ui.form.summary.always'), [
                            FormulaEditor::make('when')
                                ->label(static fn (Get $get): string => __(in_array(RuleFormat::MANUAL, (array) $get('events'), true) ? 'rules.ui.form.precondition' : 'rules.ui.form.condition'))
                                ->placeholder("changed(status) and status = 'bestätigt'")
                                ->rows(2)
                                ->context(static fn (mixed $livewire): ?\App\DynamicData\Formula\FormulaContext => ($base = self::base($livewire)) === null ? null : RuleFormulaContexts::condition($base, self::events($livewire)))
                                ->hintAction(self::switchesToAction())
                                ->live(debounce: self::DEBOUNCE_MS)
                                ->afterStateUpdated(self::sync()),
                        ], ['data-rule-form-part' => 'and']),
                        FormPart::make(__('rules.ui.form.then'), 'heroicon-o-play', static fn (Get $get): string => trans_choice('rules.ui.form.summary.steps', count(array_filter((array) $get('steps'), 'is_array'))), [
                            Repeater::make('steps')
                                ->hiddenLabel()
                                ->addActionLabel(__('rules.ui.form.add_step'))
                                // Wie die Schritte der Läufe: die Art und das Wesentliche, anfangs eingeklappt.
                                ->itemLabel(static fn (array $state): string => StepFields::label($host, $state))
                                ->collapsed(static fn (?Schema $item): bool => filled($item?->getRawState()['type'] ?? null))
                                ->reorderable()
                                ->defaultItems(0)
                                ->live()
                                ->afterStateUpdated(self::sync())
                                ->schema([
                                    Hidden::make('id'),
                                    Select::make('type')
                                        ->label(__('rules.ui.form.type'))
                                        // Ein Block ohne Baustein ist ein gesperrter Schritt (B-142 P5.3a, Nr. 99).
                                        ->options(static fn (?string $state, Get $get): array => $state === RawPart::TYPE ? [RawPart::TYPE => __('rules.ui.form.types.raw')] : collect(RuleDocumentForm::TYPES[$get('../../phase') === RuleFormat::AFTER ? RuleFormat::AFTER : RuleFormat::BEFORE])
                                            ->mapWithKeys(static fn (string $type): array => [$type => __('rules.ui.form.types.'.$type)])->all())
                                        ->disabled(StepFields::is(RawPart::TYPE))
                                        // Gesperrt, aber im Zustand: Die Überschrift des Schritts liest die Art (ein gesperrtes Feld fiele sonst heraus).
                                        ->dehydrated()
                                        ->helperText(static fn (Get $get): string => __($get('../../phase') === RuleFormat::AFTER ? 'rules.ui.form.more_before' : 'rules.ui.form.more_after'))
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(self::sync()),
                                    StepFields::raw($host),
                                    ...self::reject(),
                                    // Anlegen, ändern und benachrichtigen sind die Bausteine, die auch die Läufe nutzen (B-261, Nr. 84).
                                    CreateFields::make($host, self::is(RuleDocumentForm::CREATE), [self::unlessLinked()]),
                                    ...TargetFields::make($host, self::is(RuleDocumentForm::UPDATE)),
                                    ...self::children(),
                                    NotifyFields::make($host, self::is(RuleDocumentForm::NOTIFY)),
                                    // Aufgabe an … (B-142 P3.3, Nr. 88): wie die Nachricht, dazu die Frist.
                                    NotifyFields::make($host, self::is(RuleDocumentForm::TASK), timeout: true),
                                    // E-Mail an … (B-142 P4.1, Nr. 91).
                                    MailFields::make($host, self::is(RuleDocumentForm::MAIL)),
                                    // Prozess starten (B-142 P3.2, Nr. 87): der Datensatz geht als @record mit.
                                    StartFields::make($host, self::is(RuleDocumentForm::START)),
                                    ValuesFields::make($host, self::is(RuleDocumentForm::SET, RuleDocumentForm::CREATE, RuleDocumentForm::UPDATE, RuleDocumentForm::CHILDREN)),
                                ]),
                        ], ['data-rule-form-part' => 'then']),
                    ]),
            ]);
    }

    /** Kurzangabe zu „Wenn“: Tabelle, Zeitpunkt, Ereignisse. */
    private static function whenSummary(Get $get, mixed $livewire): string
    {
        $table = self::base($livewire);

        if ($table === null) {
            return (string) __('rules.ui.form.summary.when_none');
        }

        $events = array_map(static fn (string $event): string => (string) __('rules.ui.form.event_options.'.$event), array_values(array_filter((array) $get('events'), 'is_string')));
        $phase = in_array($get('phase'), [RuleFormat::BEFORE, RuleFormat::AFTER], true) ? (string) __('rules.ui.form.phases.'.$get('phase')) : null;

        return implode(' · ', array_filter([(string) $table->label, implode(', ', $events), $phase], 'filled'));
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
        $appId = (new RuleBlockHost)->appId($livewire);
        $user = auth()->user();

        return $appId === null || ! $user instanceof User ? [] : BlockTables::designerTables($appId)
            ->filter(static fn (CustomTable $t): bool => DataAccess::allows($user, $t, 'view'))
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();
    }

    /** @return Closure(mixed): void */
    private static function sync(): Closure
    {
        return (new RuleBlockHost)->sync();
    }

    private static function base(mixed $livewire): ?CustomTable
    {
        return (new RuleBlockHost)->base($livewire);
    }

    /** @return list<string> */
    private static function events(mixed $livewire): array
    {
        return (new RuleBlockHost)->events($livewire);
    }

    /** @return array<string, string> Tabellen des Table-Designers der App */
    private static function appTables(mixed $livewire): array
    {
        return (new RuleBlockHost)->tables($livewire);
    }

    private static function table(?string $name): ?CustomTable
    {
        return BlockTables::table($name);
    }

    /**
     * @param  (Closure(CustomField): bool)|null  $filter
     * @return array<string, string>
     */
    private static function fieldOptions(?CustomTable $table, ?Closure $filter = null): array
    {
        return BlockTables::fieldOptions($table, $filter);
    }

    /** @return array<string, string> Verknüpfungen von $from auf $to */
    private static function relations(?CustomTable $from, ?CustomTable $to): array
    {
        return BlockTables::relations($from, $to);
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

    /** Angabe der Regel beim Anlegen: nur wenn noch kein Datensatz auf diesen verknüpft ist. */
    private static function unlessLinked(): Select
    {
        return Select::make('unless_linked')
            ->label(__('rules.ui.form.unless_linked'))
            ->helperText(__('rules.ui.form.unless_linked_help'))
            ->options(static fn (Get $get, mixed $livewire): array => self::relations(self::table($get('table')), self::base($livewire)))
            ->placeholder(__('rules.ui.form.always'))
            ->live()
            ->afterStateUpdated(self::sync());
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

        return BlockTables::designerTables((int) $base->app_id)
            ->filter(static fn (CustomTable $t): bool => self::relations($t, $base) !== [])
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])
            ->all();
    }
}
