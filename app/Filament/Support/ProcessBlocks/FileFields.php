<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\Forms\FileAttachPart;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Bausteine „Datei anhängen“ und „Datei entfernen“ (`file.attach`, `file.detach`, B-142 P4.2, Nr. 92): den Datensatz
 * wählt TargetFields wie bei „Datensatz ändern“, hier folgen das Dateifeld und beim Anhängen die Quelle: die Datei einer Auswertung oder die
 * Dateien im Dateifeld eines anderen Datensatzes. Beim Entfernen optional ein Dateiname, sonst alle hochgeladenen
 * Dateien des Felds; erzeugte Belege bleiben.
 */
final class FileFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function attach(RunHost $host, Closure $visible): Group
    {
        $fromVisible = static fn (Get $get): bool => $get('source') === FileAttachPart::SOURCE_FROM;

        return Group::make([
            self::field($host, 'field', 'table'),
            Radio::make('source')
                ->label($host->text('file_source'))
                ->options([
                    FileAttachPart::SOURCE_REPORT => $host->text('file_sources.report'),
                    FileAttachPart::SOURCE_FROM => $host->text('file_sources.from'),
                ])
                ->default(FileAttachPart::SOURCE_REPORT)
                ->inline()
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('report')
                ->label($host->text('file_report'))
                ->helperText(static fn (mixed $livewire, Component $component): ?string => $host->reportVariables($livewire, $component) === [] ? $host->text('file_report_none') : null)
                ->options(static fn (mixed $livewire, Component $component): array => self::reportOptions($host, $livewire, $component))
                ->visible(static fn (Get $get): bool => ! $fromVisible($get))
                ->live()
                ->afterStateUpdated($host->sync()),
            Grid::make(2)->visible($fromVisible)->schema([
                Hidden::make('from_table'),
                Select::make('from_record')
                    ->label($host->text('file_from_record'))
                    ->placeholder($host->recordPlaceholder())
                    ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                        $options = $host->recordTargets($livewire, $component);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                    })
                    ->live()
                    ->afterStateUpdated(static function (?string $state, Set $set, mixed $livewire, Component $component) use ($host): void {
                        $set('from_table', $host->recordTable($livewire, $state, $component));
                        $host->sync()($livewire);
                    }),
                self::field($host, 'from_field', 'from_table'),
                TextInput::make('from_name')
                    ->label($host->text('file_name'))
                    ->helperText($host->text('file_from_name_help'))
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            Toggle::make('replace')
                ->label($host->text('file_replace'))
                ->helperText($host->text('file_replace_help'))
                ->live()
                ->afterStateUpdated($host->sync()),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function detach(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            self::field($host, 'field', 'table'),
            TextInput::make('name')
                ->label($host->text('file_name'))
                ->helperText($host->text('file_detach_name_help'))
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
        ])->visible($visible);
    }

    /** @return array<string, string> */
    private static function reportOptions(RunHost $host, mixed $livewire, ?Component $at = null): array
    {
        return collect($host->reportVariables($livewire, $at))->mapWithKeys(static fn (string $label, string $name): array => ['@'.$name => $label])->all();
    }

    /** Dateifeld der Tabelle in $tableKey; leer ist es die Tabelle der Treffer. Auch für die Quelle eines Imports. */
    public static function field(RunHost $host, string $name, string $tableKey): Select
    {
        return Select::make($name)
            ->label($host->text('file_field'))
            ->placeholder(static fn (Get $get, mixed $livewire, Component $component): ?string => self::fields($host, $get, $tableKey, $livewire, $component) === [] ? $host->text('file_field_none') : null)
            ->options(static fn (Get $get, mixed $livewire, Component $component): array => self::fields($host, $get, $tableKey, $livewire, $component))
            ->required()
            ->live()
            ->afterStateUpdated($host->sync());
    }

    /** @return array<string, string> */
    private static function fields(RunHost $host, Get $get, string $tableKey, mixed $livewire, ?Component $at = null): array
    {
        $table = BlockTables::table($get($tableKey));
        $table = $table instanceof CustomTable ? $table : $host->base($livewire, $at);

        return BlockTables::fieldOptions($table, static fn (CustomField $f): bool => $f->type === FieldType::File);
    }
}
