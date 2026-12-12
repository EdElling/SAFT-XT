<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Models\CustomField;
use App\Models\CustomTable;
use Closure;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Die Stelle, an der Bausteine eines Formulars stehen (B-261, ARCHITECTURE Nr. 84): Regel („Wenn … und … dann“), Lauf
 * („Ablauf“) oder später der Blockeditor (P5). Die Bausteine kennen nur diese Schnittstelle: Texte, Tabellen, den
 * Datensatz, über dem Formeln rechnen, die Formelkontexte und den Weg, das JSON nachzuführen.
 */
interface BlockHost
{
    /** Text der Stelle zu einem Schlüssel, z. B. `values`. */
    public function text(string $key): string;

    /** @return Closure(mixed): void JSON aus dem Formular neu schreiben */
    public function sync(): Closure;

    public function appId(mixed $livewire): ?int;

    /** Tabelle des Datensatzes, über dem Formeln rechnen: Grundtabelle der Regel bzw. Tabelle der Treffer. */
    public function base(mixed $livewire): ?CustomTable;

    /** @return array<string, string> Tabellen, die ein Schritt wählen kann */
    public function tables(mixed $livewire): array;

    /** Tabelle, deren Felder die Werte eines Schritts setzen; $get steht in einer Zeile der Werte. */
    public function valueTarget(Get $get, mixed $livewire): ?CustomTable;

    public function valueContext(mixed $livewire, ?CustomField $target): ?FormulaContext;

    /** Kontext der Bedingung eines Schritts `if`. */
    public function conditionContext(mixed $livewire): ?FormulaContext;

    /** @return array<string, string> Datensätze, die „ändern“ und „löschen“ treffen können: Wert von `record` => Bezeichnung */
    public function recordTargets(mixed $livewire): array;

    /** Tabelle zu einem Wert von `record`; leer, wenn sie nicht ins Dokument gehört. */
    public function recordTable(mixed $livewire, ?string $record): string;

    /** Beschriftung der leeren Wahl von `record`, null ohne. */
    public function recordPlaceholder(): ?string;

    /** Hinweis am Empfänger „Person, die ausgelöst hat“. */
    public function starterHelp(): ?string;

    /** Nur an die auslösende Person (persönlicher Lauf, Nr. 51)? */
    public function starterOnly(mixed $livewire): bool;
}
