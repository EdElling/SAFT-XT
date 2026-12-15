<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `call` (B-142 P5.3a; Block seit P3.4a, Nr. 89): einen anderen Prozess der App über seinen Schlüssel starten,
 * mit Parametern als Formeln (Zeilen aus Name und Formel), dem Datensatz (`record`), Warten (Vorgabe ja), dem Ergebnis
 * als Variable (`as`) und dem Verhalten, wenn er scheitert (`on_error`).
 */
final class CallPart implements BlockPart
{
    public const string TYPE = 'call';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::CALL;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::CALL_KEYS) || ! PartValues::texts($block, ['process', 'record', 'as', 'on_error'])
            || ! PartValues::values($block['params'] ?? []) || ! is_bool($block['wait'] ?? true)) {
            return null;
        }

        return [
            'process' => (string) ($block['process'] ?? ''),
            'call_params' => PartValues::valueRows($block['params'] ?? []),
            'record' => (string) ($block['record'] ?? ''),
            'wait' => (bool) ($block['wait'] ?? true),
            'as' => $block['as'] ?? null,
            'on_error' => $block['on_error'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $wait = (bool) ($state['wait'] ?? true);
        $params = PartValues::valueMap($state['call_params'] ?? []);

        return array_filter([
            'block' => ProcessFormat::CALL,
            'process' => (string) ($state['process'] ?? ''),
            'params' => $params === [] ? null : $params,
            'record' => PartValues::filled($state['record'] ?? null),
            'wait' => $wait ? null : false,
            'as' => PartValues::filled($state['as'] ?? null),
            // Das Fehlerverhalten gilt nur, wenn der Aufrufer wartet.
            'on_error' => $wait ? PartValues::filled($state['on_error'] ?? null) : null,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
