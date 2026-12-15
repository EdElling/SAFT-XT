<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use Filament\Schemas\Components\Component;

/**
 * Stelle mit freiem Ablauf (B-142 P5.3a, Nr. 99): ein Prozess. Zu den Bausteinen der Läufe kommen warten, Aufgabe für
 * Menschen, wiederholen, Unterprozess, Auswahl und „Je Treffer“ als Schritte. Was sichtbar ist, hängt von der Stelle
 * des Schritts ab ($at).
 */
interface FlowHost extends RunHost
{
    /** Zeitpunkt (`wait until`, Frist): Formel mit Ergebnis Datum oder Datum mit Zeit. */
    public function momentContext(mixed $livewire, ?Component $at = null): ?FormulaContext;

    /** Bedingung eines Wartepunkts auf einen Datensatz: nur seine eigenen Felder; $record leer ist der Datensatz der Stelle. */
    public function waitContext(mixed $livewire, ?string $record, ?Component $at = null): ?FormulaContext;

    /** Bedingung von `repeat` (`until`): sieht auch die Variablen der wiederholten Schritte. */
    public function untilContext(mixed $livewire, ?Component $at = null): ?FormulaContext;

    /** Bedingung des Auslösers „für einen Datensatz“ (wie bei Regeln). */
    public function triggerContext(mixed $livewire): ?FormulaContext;

    /** @return array<string, string> Mengen (`select`), über die „Je Treffer“ gehen kann: Name => Bezeichnung */
    public function sets(mixed $livewire, ?Component $at = null): array;

    /** @return array<string, string> Prozesse, die `call` starten kann: Schlüssel => Name */
    public function processes(mixed $livewire): array;

    /** @return array<string, string> Parameter des Prozesses $key: Name => Bezeichnung */
    public function calleeParams(mixed $livewire, ?string $key): array;
}
