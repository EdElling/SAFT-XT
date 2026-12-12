<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Kind-Datensätze ändern“ einer Regel (`record.update` mit `children`, Nr. 79): Kind-Tabelle, Verknüpfung
 * (`via`), Bedingung (`where`) und Werte. Steht im Register vor UpdatePart.
 */
final class ChildrenPart implements BlockPart
{
    public const string TYPE = 'children';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === 'record.update' && isset($block['children']);
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'children', 'via', 'where', 'values'])
            || ! PartValues::texts($block, ['children', 'via', 'where']) || ! PartValues::values($block['values'] ?? [])) {
            return null;
        }

        return [
            'children' => (string) $block['children'],
            'via' => $block['via'] ?? null,
            'where' => (string) ($block['where'] ?? ''),
            'values' => PartValues::valueRows($block['values'] ?? []),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => 'record.update',
            'children' => (string) ($state['children'] ?? ''),
            'via' => PartValues::filled($state['via'] ?? null),
            'where' => PartValues::filled($state['where'] ?? null),
            'values' => PartValues::valueMap($state['values'] ?? []),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
