<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Baustein „welcher Datensatz“ für ändern und löschen, geteilt von Regeln und Läufen (B-261, Nr. 84): `record` wählt
 * den Datensatz (Regel: der Haupt-Datensatz über eine Verknüpfung; Lauf: der Treffer, ein Haupt-Datensatz oder ein
 * Datensatz eines früheren Schritts), die Tabelle dazu trägt der Baustein selbst ein. Ein Wert, den die Stelle nicht
 * anbietet (aus dem JSON), bleibt wählbar.
 */
final class TargetFields
{
    /**
     * @param  Closure(Get): bool  $visible
     * @return list<Component>
     */
    public static function make(BlockHost $host, Closure $visible): array
    {
        return [
            Hidden::make('table')->visible($visible),
            Select::make('record')
                ->label($host->text('record'))
                ->helperText($host->text('record_help'))
                ->placeholder($host->recordPlaceholder())
                ->visible($visible)
                ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                    $options = $host->recordTargets($livewire, $component);

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->live()
                ->afterStateUpdated(static function (?string $state, Set $set, mixed $livewire, Component $component) use ($host): void {
                    $set('table', $host->recordTable($livewire, $state, $component));
                    $host->sync()($livewire);
                }),
        ];
    }
}
