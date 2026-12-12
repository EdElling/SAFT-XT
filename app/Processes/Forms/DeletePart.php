<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Datensatz löschen“ (`record.delete`) eines Laufs: ohne Angaben der Treffer, sonst Tabelle und Datensatz
 * (`record`, ein einfacher Wert wie `@rechnung`).
 */
final class DeletePart implements BlockPart
{
    public const string TYPE = 'delete';

    private const string COMMAND = 'record.delete';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === self::COMMAND;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        return PartValues::only($block, ['id', 'block', 'command', 'table', 'record']) && PartValues::texts($block, ['table', 'record'])
            ? ['record' => (string) ($block['record'] ?? ''), 'table' => (string) ($block['table'] ?? '')]
            : null;
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => self::COMMAND,
            'table' => PartValues::filled($state['table'] ?? null),
            'record' => PartValues::filled($state['record'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
