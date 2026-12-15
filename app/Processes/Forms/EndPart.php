<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/** Baustein `end` (B-142 P5.3a; Block seit P3.1, Nr. 86): vorzeitiges Ende, die Instanz endet „erledigt“. Ohne Angaben. */
final class EndPart implements BlockPart
{
    public const string TYPE = 'end';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::END;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        return PartValues::only($block, ['id', 'block']) ? [] : null;
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return ['block' => ProcessFormat::END];
    }
}
