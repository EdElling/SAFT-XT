<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Auswertung löschen“ (`report.delete`, B-142 P4.4, Nr. 94) unter „Zuerst“: eine Auswertung der App. Der
 * Befehl lehnt ab, solange ein Menüeintrag oder ein anderer aktiver Lauf bzw. Prozess sie braucht.
 */
final class ReportDeletePart implements BlockPart
{
    public const string TYPE = 'report_delete';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::REPORT_DELETE;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::REPORT_DELETE_KEYS) || ! PartValues::texts($block, ['report'])) {
            return null;
        }

        return ['report' => (string) ($block['report'] ?? '')];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return [
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::REPORT_DELETE,
            'report' => trim((string) ($state['report'] ?? '')),
        ];
    }
}
