<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\Commands\Reports\ReportRun;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Auswertung ausführen“ (`report.run`, B-142 P4.2, Nr. 92): eine Auswertung der App, das Format der Datei und
 * der Name, unter dem Anzahl und Datei für spätere Schritte bereitstehen. Ein Wert, den die Stelle nicht anbietet (aus
 * dem JSON), bleibt wählbar.
 */
final class ReportFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function make(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Grid::make(3)->schema([
                Select::make('report')
                    ->label($host->text('report'))
                    ->helperText($host->text('report_help'))
                    ->options(static function (?string $state, mixed $livewire) use ($host): array {
                        $options = $host->reports($livewire);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                    })
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated($host->sync())
                    ->columnSpan(2),
                Select::make('format')
                    ->label($host->text('report_format'))
                    ->options(collect(ReportRun::FORMATS)->mapWithKeys(static fn (string $f): array => [$f => $host->text('report_formats.'.$f)])->all())
                    ->default('xlsx')
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated($host->sync()),
            ]),
            TextInput::make('as')
                ->label($host->text('report_as'))
                ->helperText($host->text('report_as_help'))
                ->maxLength(64)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            Text::make($host->text('report_levels'))->color('gray'),
        ])->visible($visible);
    }
}
