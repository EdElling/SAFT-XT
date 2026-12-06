<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/**
 * Block einer Nachricht im anbieterneutralen Nachrichtenmodell (ARCHITECTURE Nr. 57). Der Satz ist geschlossen:
 * Text, Werkzeugaufruf, Werkzeugergebnis, Dokument und Bild; jede Umsetzung von AgentClient bildet ihn auf ihren Anbieter
 * ab. Gespeichert wird er als Array (assistant_messages.blocks).
 */
interface Block
{
    public function type(): string;

    /** @return array<string, mixed> */
    public function toArray(): array;
}
