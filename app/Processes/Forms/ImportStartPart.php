<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Daten importieren“ (`import.start`, B-142 P4.3, Nr. 93): eine Tabelle der App mit freigegebenem Import und
 * als Quelle die Datei im Dateifeld eines Datensatzes (wie „Datei anhängen“ mit einem Datensatz als Quelle), bei
 * mehreren Dateien die mit diesem Namen. Die Prüfregeln laufen immer; die angelegten Datensätze nimmt die Rücknahme
 * zurück.
 */
final class ImportStartPart implements BlockPart
{
    public const string TYPE = 'import';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::IMPORT_START;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $common = WorkPartValues::state($block);
        $from = $block['from'] ?? [];

        if ($common === null || ! PartValues::only($block, ProcessFormat::IMPORT_KEYS) || ! PartValues::texts($block, ['table'])
            || ! is_array($from) || ! PartValues::only($from, ProcessFormat::FILE_FROM_KEYS) || ! PartValues::texts($from, ProcessFormat::FILE_FROM_KEYS)) {
            return null;
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            'from_table' => (string) ($from['table'] ?? ''),
            'from_record' => (string) ($from['record'] ?? ''),
            'from_field' => (string) ($from['field'] ?? ''),
            'from_name' => (string) ($from['name'] ?? ''),
            ...$common,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return [
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::IMPORT_START,
            'table' => trim((string) ($state['table'] ?? '')),
            'from' => array_filter([
                'table' => trim((string) ($state['from_table'] ?? '')),
                'record' => trim((string) ($state['from_record'] ?? '')),
                'field' => PartValues::filled($state['from_field'] ?? null),
                'name' => PartValues::filled($state['from_name'] ?? null),
            ], static fn (mixed $v): bool => $v !== null),
            ...WorkPartValues::block($state),
        ];
    }
}
