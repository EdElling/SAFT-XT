<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use Closure;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Datensatz anlegen“, geteilt von Regeln und Läufen (B-261, Nr. 84): die Zieltabelle, daneben die Angaben
 * der Stelle (Regel: nur wenn noch keiner verknüpft ist; Lauf: als Variable). Die Werte stehen in ValuesFields.
 */
final class CreateFields
{
    /**
     * @param  Closure(Get): bool  $visible
     * @param  list<Component>  $extra
     */
    public static function make(BlockHost $host, Closure $visible, array $extra = []): Grid
    {
        return Grid::make(2)->visible($visible)->schema([
            Select::make('table')
                ->label($host->text('target_table'))
                ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                ->searchable()
                ->live()
                ->afterStateUpdated($host->sync()),
            ...$extra,
        ]);
    }
}
