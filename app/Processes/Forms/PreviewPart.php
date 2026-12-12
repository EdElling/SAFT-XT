<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `preview`: Vorschau einer Menge (`of`, im Zustand `of` ohne @) mit den Spalten `show`.
 */
final class PreviewPart implements BlockPart
{
    public const string TYPE = 'preview';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::PREVIEW;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'of', 'show']) || ! is_string($block['of'] ?? null) || ! str_starts_with($block['of'], '@')
            || ! PartValues::names($block['show'] ?? [])) {
            return null;
        }

        return ['of' => substr($block['of'], 1), 'show' => array_values($block['show'] ?? [])];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $show = array_values(array_filter((array) ($state['show'] ?? []), 'is_string'));

        return [
            'block' => ProcessFormat::PREVIEW,
            'of' => '@'.(string) ($state['of'] ?? ''),
            ...($show === [] ? [] : ['show' => $show]),
        ];
    }
}
