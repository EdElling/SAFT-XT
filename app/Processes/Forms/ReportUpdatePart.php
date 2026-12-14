<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Auswertung ändern“ (`report.update`, B-142 P4.4, Nr. 94) unter „Zuerst“: Name und Beschreibung einer
 * Auswertung der App; leer bleibt der Wert, wie er ist. `shared` und ein ganzer Aufbau (`definition`) bleiben beim JSON.
 */
final class ReportUpdatePart implements BlockPart
{
    public const string TYPE = 'report_update';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::REPORT_UPDATE;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'report', 'name', 'description'])
            || ! PartValues::texts($block, ['report', 'name', 'description'])) {
            return null;
        }

        return [
            'report' => (string) ($block['report'] ?? ''),
            'name' => $block['name'] ?? null,
            'description' => $block['description'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::REPORT_UPDATE,
            'report' => trim((string) ($state['report'] ?? '')),
            'name' => PartValues::filled($state['name'] ?? null),
            'description' => PartValues::filled($state['description'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
