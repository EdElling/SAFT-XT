<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Auswertung anlegen“ (`report.create`, B-142 P4.4, Nr. 94) unter „Zuerst“: eine Kopie einer Auswertung der
 * App (`from`) mit Name, Beschreibung und Variable. Ob sie geteilt ist, folgt aus dem Lauf (für alle geteilt, persönlich
 * nie); ein ganzer Aufbau (`definition`) oder `shared` bleibt beim JSON.
 */
final class ReportCreatePart implements BlockPart
{
    public const string TYPE = 'report_create';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::REPORT_CREATE;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'from', 'name', 'description', 'as'])
            || ! PartValues::texts($block, ['from', 'name', 'description', 'as'])) {
            return null;
        }

        return [
            'from' => (string) ($block['from'] ?? ''),
            'name' => (string) ($block['name'] ?? ''),
            'description' => $block['description'] ?? null,
            'as' => $block['as'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::REPORT_CREATE,
            'from' => trim((string) ($state['from'] ?? '')),
            'name' => trim((string) ($state['name'] ?? '')),
            'description' => PartValues::filled($state['description'] ?? null),
            'as' => PartValues::filled($state['as'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
