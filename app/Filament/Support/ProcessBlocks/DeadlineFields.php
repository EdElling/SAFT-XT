<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Processes\Forms\Deadline;
use App\Processes\ProcessFormat;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Dauer bzw. Frist im Formular (B-142 P5.3a, Deadline): Anzahl und Einheit oder ein Zeitpunkt als Formel.
 */
final class DeadlineFields
{
    /** Anzahl und Einheit unter `<prefix>amount` und `<prefix>unit`. */
    public static function duration(FlowHost $host, string $prefix, Closure $visible): Grid
    {
        return Grid::make(2)->visible($visible)->schema([
            TextInput::make($prefix.'amount')
                ->label($host->text('amount'))
                ->integer()
                ->minValue(1)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            Select::make($prefix.'unit')
                ->label($host->text('unit'))
                ->options(collect(array_keys(ProcessFormat::WAIT_UNITS))->mapWithKeys(static fn (string $unit): array => [$unit => $host->text('units.'.$unit)])->all())
                ->default('days')
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated($host->sync()),
        ]);
    }

    /**
     * Frist `timeout`: keine, eine Dauer oder ein Zeitpunkt.
     *
     * @return list<Component>
     */
    public static function timeout(FlowHost $host, string $help): array
    {
        return [
            Select::make('timeout_mode')
                ->label($host->text('timeout'))
                ->helperText($host->text($help))
                ->placeholder($host->text('timeout_modes.none'))
                ->options([Deadline::DURATION => $host->text('timeout_modes.for'), Deadline::MOMENT => $host->text('timeout_modes.until')])
                ->live()
                ->afterStateUpdated($host->sync()),
            self::duration($host, 'timeout_', static fn (Get $get): bool => $get('timeout_mode') === Deadline::DURATION),
            FormulaEditor::make('timeout_until')
                ->label($host->text('timeout_until'))
                ->rows(1)
                ->visible(static fn (Get $get): bool => $get('timeout_mode') === Deadline::MOMENT)
                ->context(static fn (mixed $livewire, Component $component): ?FormulaContext => $host->momentContext($livewire, $component))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
        ];
    }

    /** Ist eine Frist gesetzt? */
    public static function has(Get $get): bool
    {
        return filled($get('timeout_mode'));
    }
}
