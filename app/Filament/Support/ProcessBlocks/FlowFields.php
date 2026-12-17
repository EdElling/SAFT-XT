<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Support\TranslatableInputs;
use App\Processes\Forms\WaitPart;
use App\Processes\ProcessFormat;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Felder der Bausteine eines Prozesses (B-142 P5.3a, Nr. 99; Blöcke seit P3, Nr. 86 bis 89): warten, Aufgabe für
 * Menschen, wiederholen, Unterprozess, abbrechen, beenden, dazu Auswahl und „Je Treffer“ als Schritte. Listen von
 * Schritten darin baut StepFields mit der Stelle ($place).
 */
final class FlowFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function wait(FlowHost $host, Closure $visible, StepPlace $place, int $depth): Group
    {
        $mode = static fn (string $mode): Closure => static fn (Get $get): bool => ($get('mode') ?? 'for') === $mode;
        $when = $mode(WaitPart::WHEN);

        return Group::make([
            Select::make('mode')
                ->label($host->text('wait_mode'))
                ->options(['for' => $host->text('wait_modes.for'), 'until' => $host->text('wait_modes.until'), WaitPart::WHEN => $host->text('wait_modes.when')])
                ->default('for')
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated($host->sync()),
            DeadlineFields::duration($host, '', $mode('for')),
            FormulaEditor::make('until')
                ->label($host->text('wait_until'))
                ->helperText($host->text('wait_until_help'))
                ->rows(1)
                ->visible($mode('until'))
                ->context(static fn (mixed $livewire, Component $component): ?FormulaContext => $host->momentContext($livewire, $component))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
            Group::make([
                self::record($host, 'wait_record', 'wait_record_help'),
                FormulaEditor::make('when')
                    ->label($host->text('wait_when'))
                    ->helperText($host->text('wait_when_help'))
                    ->rows(2)
                    ->context(static fn (Get $get, mixed $livewire, Component $component): ?FormulaContext => $host->waitContext($livewire, $get('record'), $component))
                    ->live(debounce: ValuesFields::DEBOUNCE_MS)
                    ->afterStateUpdated($host->sync()),
                ...DeadlineFields::timeout($host, 'wait_timeout_help'),
                StepFields::repeater('on_timeout', $host, $place->branch(), $host->text('on_timeout'), $depth + 1)
                    ->visible(static fn (Get $get): bool => DeadlineFields::has($get)),
            ])->visible($when),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function human(FlowHost $host, Closure $visible, StepPlace $place, int $depth): Group
    {
        return Group::make([
            Select::make('kind')
                ->label($host->text('human_kind'))
                ->options(collect(ProcessFormat::HUMAN_KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => $host->text('human_kinds.'.$kind)])->all())
                ->default('approve')
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated($host->sync()),
            NotifyFields::make($host, static fn (): bool => true),
            self::record($host, 'task_record', 'task_record_help'),
            Group::make([
                Text::make($host->text('human_fields_help'))->color('gray'),
                ParamFields::make($host, 'inputs')->label($host->text('human_fields'))->hiddenLabel(false),
            ])->visible(static fn (Get $get): bool => $get('kind') === 'input'),
            ...DeadlineFields::timeout($host, 'human_timeout_help'),
            StepFields::repeater('on_timeout', $host, $place->branch(), $host->text('on_timeout'), $depth + 1)
                ->visible(static fn (Get $get): bool => DeadlineFields::has($get)),
            self::variable($host, 'human_as_help'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function repeat(FlowHost $host, Closure $visible, StepPlace $place, int $depth): Group
    {
        return Group::make([
            StepFields::repeater('steps', $host, $place->repeat(), $host->text('repeat_steps'), $depth + 1),
            FormulaEditor::make('until')
                ->label($host->text('repeat_until'))
                ->helperText($host->text('repeat_until_help'))
                ->rows(2)
                ->context(static fn (mixed $livewire, Component $component): ?FormulaContext => $host->untilContext($livewire, $component))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
            TextInput::make('max')
                ->label($host->text('repeat_max'))
                ->helperText($host->text('repeat_max_help'))
                ->placeholder((string) ProcessFormat::REPEAT_MAX)
                ->integer()
                ->minValue(1)
                ->maxValue(ProcessFormat::REPEAT_LIMIT)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            StepFields::repeater('on_max', $host, $place->repeat(), $host->text('on_max'), $depth + 1),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function call(FlowHost $host, Closure $visible): Group
    {
        return Group::make([
            Select::make('process')
                ->label($host->text('call_process'))
                ->helperText($host->text('call_process_help'))
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = $host->processes($livewire);

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->searchable()
                ->live()
                ->afterStateUpdated($host->sync()),
            self::record($host, 'call_record', 'call_record_help'),
            Repeater::make('call_params')
                ->label($host->text('call_params'))
                ->addActionLabel($host->text('add_call_param'))
                ->defaultItems(0)
                ->columns(2)
                ->live()
                ->afterStateUpdated($host->sync())
                ->schema([
                    Select::make('field')
                        ->label($host->text('call_param'))
                        ->options(static function (?string $state, Get $get, mixed $livewire) use ($host): array {
                            $options = $host->calleeParams($livewire, $get('../../process'));

                            return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                        })
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    TextInput::make('formula')
                        ->label($host->text('formula'))
                        ->helperText($host->text('call_param_help'))
                        ->maxLength(500)
                        ->live(onBlur: true)
                        ->afterStateUpdated($host->sync()),
                ]),
            Grid::make(3)->schema([
                Toggle::make('wait')
                    ->label($host->text('call_wait'))
                    ->helperText($host->text('call_wait_help'))
                    ->default(true)
                    ->inline(false)
                    ->live()
                    ->afterStateUpdated($host->sync()),
                self::variable($host, 'call_as_help'),
                Select::make('on_error')
                    ->label($host->text('call_on_error'))
                    ->placeholder($host->text('call_on_error_options.fail'))
                    ->options(collect(ProcessFormat::CALL_ON_ERROR)->mapWithKeys(static fn (string $o): array => [$o => $host->text('call_on_error_options.'.$o)])->all())
                    ->visible(static fn (Get $get): bool => (bool) ($get('wait') ?? true))
                    ->live()
                    ->afterStateUpdated($host->sync()),
            ]),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function fail(FlowHost $host, Closure $visible): Group
    {
        return Group::make([
            TranslatableInputs::make('message', $host->text('fail_message'), multiline: true, maxLength: 1000, configure: static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())),
            Text::make($host->text('fail_help'))->color('gray'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function end(FlowHost $host, Closure $visible): Text
    {
        return Text::make($host->text('end_help'))->color('gray')->visible($visible);
    }

    /**
     * „Auswahl“ als Schritt: Tabelle, Name der Menge, Filter und Sortierung.
     *
     * @param  Closure(Get): bool  $visible
     */
    public static function select(FlowHost $host, Closure $visible): Group
    {
        $table = static fn (Get $get, mixed $livewire): ?\App\Models\CustomTable => BlockTables::appTable($host->appId($livewire), $get('table'));

        return Group::make([
            Grid::make(2)->schema([
                Select::make('table')
                    ->label($host->text('table'))
                    ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated($host->sync()),
                TextInput::make('as')
                    ->label($host->text('select_as'))
                    ->helperText($host->text('select_as_help'))
                    ->placeholder('treffer')
                    ->maxLength(64)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            FormulaEditor::make('where')
                ->label($host->text('where'))
                ->helperText($host->text('where_help'))
                ->rows(2)
                ->context(static fn (Get $get, mixed $livewire, Component $component): ?FormulaContext => $host->tableSelectionContext($livewire, $table($get, $livewire), $component))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
            Repeater::make('order')
                ->label($host->text('order'))
                ->addActionLabel($host->text('add_order'))
                ->defaultItems(0)
                ->columns(2)
                ->reorderable()
                ->live()
                ->afterStateUpdated($host->sync())
                ->schema([
                    Select::make('field')
                        ->label($host->text('field'))
                        ->options(static fn (Get $get, mixed $livewire): array => BlockTables::fieldOptions(BlockTables::appTable($host->appId($livewire), $get('../../table'))))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    Toggle::make('desc')
                        ->label($host->text('order_desc'))
                        ->inline(false)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                ]),
            Text::make($host->text('select_help'))->color('gray'),
        ])->visible($visible);
    }

    /**
     * „Je Treffer“ als Schritt: die Menge der Auswahl direkt davor, die Schritte je Treffer, Fehlerverhalten.
     *
     * @param  Closure(Get): bool  $visible
     */
    public static function each(FlowHost $host, Closure $visible, StepPlace $place, int $depth): Group
    {
        return Group::make([
            Grid::make(3)->schema([
                Select::make('in')
                    ->label($host->text('each_in'))
                    ->helperText($host->text('each_in_help'))
                    ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                        $options = $host->sets($livewire, $component);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => '@'.$state] : $options;
                    })
                    ->live()
                    ->afterStateUpdated($host->sync()),
                Select::make('on_error')
                    ->label($host->text('on_error'))
                    ->placeholder($host->text('on_error_options.continue'))
                    ->options(collect(ProcessFormat::ON_ERROR)->mapWithKeys(static fn (string $o): array => [$o => $host->text('on_error_options.'.$o)])->all())
                    ->live()
                    ->afterStateUpdated($host->sync()),
                TextInput::make('as')
                    ->label($host->text('each_as'))
                    ->helperText($host->text('each_as_help'))
                    ->maxLength(64)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            StepFields::repeater('steps', $host, $place->each(), $host->text('each_steps'), $depth + 1),
        ])->visible($visible);
    }

    /**
     * Der Datensatz, um den es geht: der der Stelle, eine Variable oder ein Parameter „Datensatz“ (`call`, `human`,
     * `task.create`).
     */
    public static function record(BlockHost $host, string $label, string $help): Select
    {
        return Select::make('record')
            ->label($host->text($label))
            ->helperText($host->text($help))
            ->placeholder($host->recordPlaceholder())
            ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                // Nur ganze Datensätze: Variablen und Parameter, keine Verknüpfungsfelder.
                $options = array_filter($host->recordTargets($livewire, $component), static fn (string $key): bool => str_starts_with($key, '@') || str_starts_with($key, 'param('), ARRAY_FILTER_USE_KEY);

                return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
            })
            ->live()
            ->afterStateUpdated($host->sync());
    }

    private static function variable(FlowHost $host, string $help): TextInput
    {
        return TextInput::make('as')
            ->label($host->text('result_as'))
            ->helperText($host->text($help))
            ->maxLength(64)
            ->live(onBlur: true)
            ->afterStateUpdated($host->sync());
    }
}
