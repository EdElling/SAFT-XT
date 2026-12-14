<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Gemeinsame Felder der Bausteine, die eine Arbeit starten (B-142 P4.3, Nr. 93): `wait`, `as` und `on_error`. Im
 * Formular ist „Auf das Ende warten“ für neue Schritte eingeschaltet: Erst danach gibt es die Datei eines Exports für
 * eine E-Mail oder ein Dateifeld.
 */
final class WorkPartValues
{
    /**
     * @param  array<string, mixed>  $block
     * @return array{wait: bool, as: string|null, on_error: string}|null
     */
    public static function state(array $block): ?array
    {
        if (! is_bool($block['wait'] ?? false) || ! PartValues::texts($block, ['as', 'on_error'])
            || (isset($block['on_error']) && ! in_array($block['on_error'], ProcessFormat::WORK_ON_ERROR, true))) {
            return null;
        }

        return [
            'wait' => (bool) ($block['wait'] ?? false),
            'as' => $block['as'] ?? null,
            'on_error' => (string) ($block['on_error'] ?? ProcessFormat::WORK_ON_ERROR[0]),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public static function block(array $state): array
    {
        $onError = (string) ($state['on_error'] ?? ProcessFormat::WORK_ON_ERROR[0]);

        return array_filter([
            'wait' => ($state['wait'] ?? false) ? true : null,
            'as' => PartValues::filled($state['as'] ?? null),
            'on_error' => $onError === ProcessFormat::WORK_ON_ERROR[0] ? null : $onError,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
