<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/** Baustein `fail` (B-142 P5.3a; Block seit P3.1, Nr. 86): Abbruch mit einer Meldung je Sprache, mit Platzhaltern. */
final class FailPart implements BlockPart
{
    public const string TYPE = 'fail';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::FAIL;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'message']) || ! PartValues::translatable($block['message'] ?? '')) {
            return null;
        }

        return ['message' => PartValues::localized($block['message'] ?? '')];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return ['block' => ProcessFormat::FAIL, 'message' => PartValues::cleanTexts($state['message'] ?? [])];
    }
}
