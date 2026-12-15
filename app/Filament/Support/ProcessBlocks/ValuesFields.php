<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Models\CustomField;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Felder mit je einer Formel“ (`values`) für setzen, anlegen und ändern, geteilt von Regeln und Läufen
 * (B-261, Nr. 84). Die Zieltabelle und den Formelkontext nennt die Stelle.
 */
final class ValuesFields
{
    public const int DEBOUNCE_MS = 600;

    /** @param  Closure(Get): bool  $visible */
    public static function make(BlockHost $host, Closure $visible): Repeater
    {
        return Repeater::make('values')
            ->label($host->text('values'))
            ->addActionLabel($host->text('add_value'))
            ->visible($visible)
            ->defaultItems(0)
            ->columns(2)
            ->live()
            ->afterStateUpdated($host->sync())
            ->schema([
                Select::make('field')
                    ->label($host->text('field'))
                    ->options(static fn (Get $get, mixed $livewire, Component $component): array => BlockTables::writable($host->valueTarget($get, $livewire, $component)))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated($host->sync()),
                FormulaEditor::make('formula')
                    ->label($host->text('formula'))
                    ->rows(1)
                    ->context(static function (Get $get, mixed $livewire, Component $component) use ($host): ?FormulaContext {
                        $target = $host->valueTarget($get, $livewire, $component)?->fields->firstWhere('name', $get('field'));

                        return $host->valueContext($livewire, $target instanceof CustomField ? $target : null, $component);
                    })
                    ->live(debounce: self::DEBOUNCE_MS)
                    ->afterStateUpdated($host->sync()),
            ]);
    }
}
