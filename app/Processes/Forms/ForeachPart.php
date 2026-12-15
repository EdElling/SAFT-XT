<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `foreach`: Schritte je Treffer einer Menge (`in`, im Zustand ohne @), optional der Treffer als Variable
 * (`as`) und das Verhalten bei einem Fehler (`on_error`). Die Schritte bildet das Register $each ab, ohne eigenes das
 * Register der Stelle (Prozess, B-142 P5.3a).
 */
final class ForeachPart implements BlockPart
{
    public const string TYPE = 'foreach';

    public function __construct(private readonly ?BlockParts $each = null) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::FOREACH;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'in', 'as', 'on_error', 'do']) || ! is_string($block['in'] ?? null) || ! str_starts_with($block['in'], '@')
            || ! PartValues::texts($block, ['as', 'on_error'])) {
            return null;
        }

        $steps = $parts->inner($this->each)?->states($block['do'] ?? []);

        return $steps === null ? null : [
            'in' => substr($block['in'], 1),
            'as' => $block['as'] ?? null,
            'on_error' => $block['on_error'] ?? null,
            'steps' => $steps,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::FOREACH,
            'in' => '@'.(string) ($state['in'] ?? ''),
            'as' => PartValues::filled($state['as'] ?? null),
            'on_error' => PartValues::filled($state['on_error'] ?? null),
            'do' => $parts->writer($this->each)->blocks($state['steps'] ?? [], $ids),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
