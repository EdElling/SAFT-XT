<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Models\CustomTable;
use Filament\Schemas\Components\Component;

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

    /**
     * @return array<string, string> Variablen mit einer Datei: aus `report.run` (B-142 P4.2) und aus einem abgewarteten
     *                               `export.start` (B-142 P4.3); Name => Bezeichnung
     */
    public function reportVariables(mixed $livewire, ?Component $at = null): array;

    /** @return array<string, string> Auswertungen, die „Zuerst“ anlegt (`report.create` mit Variable, B-142 P4.4): `@name` => Bezeichnung */
    public function createdReports(mixed $livewire): array;

    /** @return array<string, string> Dokumentvorlagen für „Dokument erzeugen“: Name => Name (B-142 P5.3a) */
    public function templates(mixed $livewire): array;

    /** Bedingung im Kontext „Auswahl“ auf einer anderen Tabelle als der Auswahl (`export.start`, B-142 P4.3). */
    public function tableSelectionContext(mixed $livewire, ?CustomTable $table, ?Component $at = null): ?FormulaContext;
}
