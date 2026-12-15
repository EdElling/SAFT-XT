<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `repeat` (B-142 P5.3a; Block seit P3.4a, Nr. 89): Schritte wiederholen, bis die Bedingung `until` gilt,
 * höchstens `max` Mal, danach die Schritte `on_max`.
 */
final class RepeatPart implements BlockPart
{
    public const string TYPE = 'repeat';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::REPEAT;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::REPEAT_KEYS) || ! PartValues::texts($block, ['until']) || (isset($block['max']) && ! is_int($block['max']))) {
            return null;
        }

        $inner = $parts->inner();
        $steps = $inner?->states($block['steps'] ?? []);
        $onMax = $inner?->states($block['on_max'] ?? []);

        return $steps === null || $onMax === null ? null : [
            'steps' => $steps,
            'until' => (string) ($block['until'] ?? ''),
            'max' => $block['max'] ?? null,
            'on_max' => $onMax,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $steps = $parts->writer()->blocks($state['steps'] ?? [], $ids);
        $onMax = $parts->writer()->blocks($state['on_max'] ?? [], $ids);

        return array_filter([
            'block' => ProcessFormat::REPEAT,
            'steps' => $steps,
            'until' => trim((string) ($state['until'] ?? '')),
            'max' => is_numeric($state['max'] ?? null) ? (int) $state['max'] : null,
            'on_max' => $onMax === [] ? null : $onMax,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
