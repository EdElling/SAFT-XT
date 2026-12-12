<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\Rules\RuleFormat;

/** Baustein `set` einer Regel vorher: Felder dieses Datensatzes setzen (Nr. 78). */
final class SetPart implements BlockPart
{
    public const string TYPE = 'set';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === RuleFormat::SET;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        return PartValues::only($block, RuleFormat::SET_KEYS) && PartValues::values($block['values'] ?? [])
            ? ['values' => PartValues::valueRows($block['values'] ?? [])]
            : null;
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return ['block' => RuleFormat::SET, 'values' => PartValues::valueMap($state['values'] ?? [])];
    }
}
