<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\Rules\RuleFormat;

/** Baustein `reject` einer Regel vorher: Speichern mit Meldung verhindern (Nr. 78). */
final class RejectPart implements BlockPart
{
    public const string TYPE = 'reject';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === RuleFormat::REJECT;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        return PartValues::only($block, RuleFormat::REJECT_KEYS) && PartValues::translatable($block['message'] ?? '')
            ? ['message' => PartValues::localized($block['message'] ?? '')]
            : null;
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return ['block' => RuleFormat::REJECT, 'message' => PartValues::cleanTexts($state['message'] ?? [])];
    }
}
