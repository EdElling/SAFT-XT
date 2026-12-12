<?php

declare(strict_types=1);

namespace App\Processes\Forms;

/**
 * Baustein einer Blockart von `saft-process/1` (B-261, ARCHITECTURE Nr. 84): bildet einen Block des Dokuments auf den
 * Zustand eines Formulars ab und zurück. Das Dokument bleibt die einzige Wahrheit; ein Baustein, der einen Block nicht
 * vollständig darstellen kann (unbekannte Schlüssel, Werte falschen Typs), meldet null, und das Formular sperrt sich.
 *
 * Regeln, Läufe und der Blockeditor (P5) setzen dieselben Bausteine über ein Register (BlockParts) zusammen.
 */
interface BlockPart
{
    /** Art des Schritts im Formular, z. B. `create`. */
    public function type(): string;

    /**
     * Ist das ein Block dieses Bausteins?
     *
     * @param  array<string, mixed>  $block
     */
    public function matches(array $block): bool;

    /**
     * Zustand des Formulars ohne `id` und `type`; null, wenn der Baustein den Block nicht vollständig darstellen kann.
     *
     * @param  array<string, mixed>  $block
     * @param  BlockParts  $parts  Register für die Blöcke darin (foreach, if)
     * @return array<string, mixed>|null
     */
    public function state(array $block, BlockParts $parts): ?array;

    /**
     * Block des Dokuments ohne `id`.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function block(array $state, BlockParts $parts, BlockIds $ids): array;
}
