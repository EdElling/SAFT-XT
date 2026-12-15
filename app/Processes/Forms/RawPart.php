<?php

declare(strict_types=1);

namespace App\Processes\Forms;

/**
 * Gesperrter Schritt (B-142 P5.3a, ARCHITECTURE Nr. 99): ein Block, den kein Baustein der Stelle vollständig darstellt
 * (unbekannte Schlüssel, ein Befehl ohne Baustein, zu tief verschachtelt). Das Formular zeigt ihn nur lesend, er lässt
 * sich verschieben und löschen, und er geht im Wortlaut zurück ins Dokument. Kein BlockPart: Das Register (BlockParts)
 * setzt ihn ein, wenn kein Baustein passt.
 */
final class RawPart
{
    public const string TYPE = 'raw';

    /** @return array{id: string, type: string, raw: string} */
    public static function state(mixed $block): array
    {
        return [
            'id' => is_array($block) && is_string($block['id'] ?? null) ? $block['id'] : '',
            'type' => self::TYPE,
            'raw' => (string) json_encode($block, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /** @param  array<string, mixed>  $step */
    public static function holds(array $step): bool
    {
        return is_string($step['raw'] ?? null) && json_validate($step['raw']);
    }

    /** @param  array<string, mixed>  $step */
    public static function block(array $step): mixed
    {
        return json_decode((string) ($step['raw'] ?? 'null'), true);
    }
}
