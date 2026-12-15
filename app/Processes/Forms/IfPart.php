<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `if`: Bedingung als Formel, Zweige „dann“ und „sonst“. Die Blöcke der Zweige bildet das Register der Stelle
 * ab (eine Bedingung in einer Bedingung ist dann möglich), oder ein eigenes ($branches), wenn in den Zweigen andere
 * Bausteine gelten (im Formular der Läufe unter „Zuerst“: nichts, worauf der Lauf wartet).
 */
final class IfPart implements BlockPart
{
    public const string TYPE = 'if';

    public function __construct(private readonly ?BlockParts $branches = null) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::IF;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'condition', 'then', 'else']) || ! PartValues::texts($block, ['condition'])) {
            return null;
        }

        $inner = $parts->inner($this->branches);
        $then = $inner?->states($block['then'] ?? []);
        $else = $inner?->states($block['else'] ?? []);

        return $then === null || $else === null ? null : ['condition' => (string) ($block['condition'] ?? ''), 'then' => $then, 'else' => $else];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $then = $parts->writer($this->branches)->blocks($state['then'] ?? [], $ids);
        $else = $parts->writer($this->branches)->blocks($state['else'] ?? [], $ids);

        return [
            'block' => ProcessFormat::IF,
            'condition' => trim((string) ($state['condition'] ?? '')),
            'then' => $then,
            ...($else === [] ? [] : ['else' => $else]),
        ];
    }
}
