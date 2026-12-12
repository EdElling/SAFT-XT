<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Prozess starten“ (`process.start`) einer Regel nachher (B-142 P3.2, ARCHITECTURE Nr. 87): der Prozess
 * (Schlüssel) und Werte für seine Parameter, je eine Formel über dem auslösenden Datensatz. Der Datensatz selbst geht
 * ohne Angabe mit; der Prozess kennt ihn als `@record`.
 */
final class StartPart implements BlockPart
{
    public const string TYPE = 'start';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::START;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'process', 'params']) || ! PartValues::texts($block, ['process']) || ! PartValues::values($block['params'] ?? [])) {
            return null;
        }

        return ['process' => (string) ($block['process'] ?? ''), 'params' => PartValues::valueRows($block['params'] ?? [])];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $params = PartValues::valueMap($state['params'] ?? []);

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::START,
            'process' => (string) ($state['process'] ?? ''),
            'params' => $params === [] ? null : $params,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
