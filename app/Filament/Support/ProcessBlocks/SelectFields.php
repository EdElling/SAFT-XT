<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Auswahl“ (`select`, B-261, Nr. 84): Tabelle, Filter im Formeleditor (Kontext Auswahl, Nr. 52) und
 * Sortierung. Der Name der Menge bleibt, wie er im JSON steht.
 */
final class SelectFields
{
    public static function make(RunHost $host, string $statePath = 'select'): Group
    {
        $enabled = static fn (Get $get): bool => (bool) ($get('enabled') ?? true);

        return Group::make()->statePath($statePath)->schema([
            Hidden::make('id'),
            Hidden::make('as'),
            // Ohne Auswahl besteht der Lauf nur aus „Zuerst“ (B-142 P4.2, Nr. 92).
            Toggle::make('enabled')
                ->label($host->text('select_enabled'))
                ->helperText($host->text('select_enabled_help'))
                ->default(true)
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('table')
                ->visible($enabled)
                ->label($host->text('table'))
                ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                ->searchable()
                ->live()
                ->afterStateUpdated($host->sync()),
            FormulaEditor::make('where')
                ->visible($enabled)
                ->label($host->text('where'))
                ->helperText($host->text('where_help'))
                ->rows(2)
                ->context(static fn (mixed $livewire): ?FormulaContext => $host->selectionContext($livewire))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
            Repeater::make('order')
                ->visible($enabled)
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
                        ->options(static fn (mixed $livewire): array => BlockTables::fieldOptions($host->base($livewire)))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    Toggle::make('desc')
                        ->label($host->text('order_desc'))
                        ->inline(false)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                ]),
        ]);
    }
}
