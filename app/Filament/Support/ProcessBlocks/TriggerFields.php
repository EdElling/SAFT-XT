<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Processes\Forms\TriggerForm;
use App\Processes\ProcessFormat;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Auslöser“ eines Prozesses (B-142 P5.3a, Nr. 99; TriggerForm): die Art und je Art ihre Angaben. Für einen
 * Datensatz: Tabelle, Ereignisse (ohne startet nur eine Regel), bei „geändert“ die Felder, dazu die Bedingung wie bei
 * Regeln. Eine neue Art ist ein weiterer Fall hier (WORKFLOWS.md §9 Nr. 1).
 */
final class TriggerFields
{
    public static function make(FlowHost $host, string $statePath = 'trigger'): Group
    {
        $record = static fn (Get $get): bool => $get('on') === ProcessFormat::ON_RECORD;
        $starts = static fn (Get $get): bool => $get('on') === ProcessFormat::ON_RECORD && array_filter((array) $get('events')) !== [];

        return Group::make()->statePath($statePath)->schema([
            Select::make('on')
                ->label($host->text('trigger_on'))
                ->options(collect(TriggerForm::KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => $host->text('trigger_kinds.'.$kind)])->all())
                ->default(TriggerForm::MANUAL)
                ->selectablePlaceholder(false)
                ->live()
                ->afterStateUpdated($host->sync()),
            Text::make($host->text('trigger_manual_help'))->color('gray')->visible(static fn (Get $get): bool => $get('on') !== ProcessFormat::ON_RECORD),
            Select::make('table')
                ->label($host->text('table'))
                ->helperText($host->text('trigger_table_help'))
                ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                ->searchable()
                ->visible($record)
                ->live()
                ->afterStateUpdated($host->sync()),
            // Start von Hand am Datensatz mit dem Dialog der Parameter (B-272 W1).
            Toggle::make('manual')
                ->label($host->text('trigger_manual_start'))
                ->helperText($host->text('trigger_manual_start_help'))
                ->visible($record)
                ->live()
                ->afterStateUpdated($host->sync()),
            CheckboxList::make('events')
                ->label($host->text('trigger_events'))
                ->helperText($host->text('trigger_events_help'))
                ->options(collect(ProcessFormat::TRIGGER_EVENTS)->mapWithKeys(static fn (string $event): array => [$event => $host->text('trigger_event_options.'.$event)])->all())
                ->columns(2)
                ->visible($record)
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('fields')
                ->label($host->text('trigger_fields'))
                ->helperText($host->text('trigger_fields_help'))
                ->multiple()
                ->options(static fn (Get $get, mixed $livewire): array => BlockTables::fieldOptions(BlockTables::appTable($host->appId($livewire), $get('table'))))
                ->visible(static fn (Get $get): bool => $get('on') === ProcessFormat::ON_RECORD && in_array('updated', (array) $get('events'), true))
                ->live()
                ->afterStateUpdated($host->sync()),
            FormulaEditor::make('when')
                ->label($host->text('trigger_when'))
                ->helperText($host->text('trigger_when_help'))
                ->rows(2)
                ->visible($starts)
                ->context(static fn (mixed $livewire): ?FormulaContext => $host->triggerContext($livewire))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
        ]);
    }
}
