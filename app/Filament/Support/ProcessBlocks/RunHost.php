<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;

/**
 * Stelle mit einer Menge (B-261, Nr. 84): zu den Bausteinen der Befehle kommen Parameter, Auswahl und Vorschau; `base()`
 * ist die Tabelle der Auswahl.
 */
interface RunHost extends BlockHost
{
    /** Filter der Auswahl (Kontext Auswahl mit Parametern). */
    public function selectionContext(mixed $livewire): ?FormulaContext;

    /** Vorgabe eines Parameters (Formel ohne Felder). */
    public function defaultContext(mixed $livewire, string $name, string $type): ?FormulaContext;

    /** @return array<string, string> Auswertungen, die `report.run` ausführen kann: uuid => Name (B-142 P4.2) */
    public function reports(mixed $livewire): array;

    /** @return array<string, string> Variablen aus `report.run`: Name => Bezeichnung (B-142 P4.2) */
    public function reportVariables(mixed $livewire): array;
}
