<?php

declare(strict_types=1);

namespace App\Commands;

/**
 * Ergebnis eines Befehls (ARCHITECTURE Nr. 53): **eine** vollständige Ausgabe nach dem Ausgabeschema und die
 * Beschreibung der Karte für die Person. Der Befehl filtert nie selbst; die Sichten (Modell, Protokoll) leitet SAFT
 * zentral ab (Projektor ab A1).
 */
final readonly class CommandResult
{
    /** @param  array<string, mixed>  $output */
    public function __construct(public array $output, public ?Card $card = null) {}
}
