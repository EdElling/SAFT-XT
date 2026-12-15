<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `wait` (B-142 P5.3a; Block seit P3.1 und P3.2, Nr. 86 und 87): warten für eine Dauer (`for`), bis zu einem
 * Zeitpunkt (`until`, Formel) oder bis ein Datensatz eine Bedingung erfüllt (`when`, mit `record`, Frist `timeout` und
 * den Schritten bei Fristablauf `on_timeout`). Zustand: `mode`, `amount`, `unit`, `until`, `when`, `record`, die Frist
 * nach Deadline unter `timeout` und `on_timeout`.
 */
final class WaitPart implements BlockPart
{
    public const string TYPE = 'wait';

    public const string WHEN = 'when';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::WAIT;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $modes = array_values(array_intersect(['for', 'until', self::WHEN], array_keys($block)));

        if (! PartValues::only($block, ProcessFormat::WAIT_KEYS) || count($modes) !== 1 || ! PartValues::texts($block, ['until', 'when', 'record'])) {
            return null;
        }

        $mode = $modes[0];

        if ($mode !== self::WHEN && array_intersect(['record', 'timeout', 'on_timeout'], array_keys($block)) !== []) {
            return null;
        }

        $for = Deadline::state('for', $mode === 'for' ? $block['for'] : null);
        $timeout = Deadline::state('timeout', $block['timeout'] ?? null);
        $onTimeout = isset($block['on_timeout']) ? $parts->inner()?->states($block['on_timeout']) : [];

        if ($for === null || $timeout === null || $onTimeout === null || ($mode === 'for' && $for['for_mode'] !== Deadline::DURATION)) {
            return null;
        }

        return [
            'mode' => $mode,
            'amount' => $for['for_amount'],
            'unit' => $for['for_unit'],
            'until' => (string) ($block['until'] ?? ''),
            'when' => (string) ($block['when'] ?? ''),
            'record' => (string) ($block['record'] ?? ''),
            ...$timeout,
            'on_timeout' => $onTimeout,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $mode = $state['mode'] ?? 'for';

        if ($mode === 'until') {
            return ['block' => ProcessFormat::WAIT, 'until' => trim((string) ($state['until'] ?? ''))];
        }

        if ($mode !== self::WHEN) {
            return ['block' => ProcessFormat::WAIT, 'for' => Deadline::duration($state['amount'] ?? null, $state['unit'] ?? null)];
        }

        $timeout = Deadline::value('timeout', $state);
        $onTimeout = $timeout === null ? [] : $parts->writer()->blocks($state['on_timeout'] ?? [], $ids);

        return array_filter([
            'block' => ProcessFormat::WAIT,
            'when' => trim((string) ($state['when'] ?? '')),
            'record' => PartValues::filled($state['record'] ?? null),
            'timeout' => $timeout,
            'on_timeout' => $onTimeout === [] ? null : $onTimeout,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
