<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\DynamicData\Export\ExportFormat;
use App\Processes\ProcessFormat;

/**
 * Baustein „Daten exportieren“ (`export.start`, B-142 P4.3, Nr. 93): eine Tabelle der App mit freigegebenem Export,
 * wahlweise eine Bedingung im Kontext „Auswahl“, die Felder (ohne Angabe alle aktiven) und das Format. Mit „Auf das Ende
 * warten“ steht die Datei danach unter `@name.file` für eine E-Mail oder ein Dateifeld bereit.
 */
final class ExportStartPart implements BlockPart
{
    public const string TYPE = 'export';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::EXPORT_START;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $common = WorkPartValues::state($block);
        $fields = $block['fields'] ?? [];

        if ($common === null || ! PartValues::only($block, ProcessFormat::EXPORT_KEYS) || ! PartValues::texts($block, ['table', 'where', 'format'])
            || ! PartValues::names($fields) || (isset($block['format']) && ExportFormat::tryFrom((string) $block['format']) === null)) {
            return null;
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            'where' => (string) ($block['where'] ?? ''),
            'fields' => array_values((array) $fields),
            'format' => (string) ($block['format'] ?? ExportFormat::Xlsx->value),
            ...$common,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $format = (string) ($state['format'] ?? ExportFormat::Xlsx->value);
        $fields = array_values(array_filter((array) ($state['fields'] ?? []), static fn (mixed $f): bool => is_string($f) && $f !== ''));

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::EXPORT_START,
            'table' => trim((string) ($state['table'] ?? '')),
            'where' => PartValues::filled($state['where'] ?? null),
            'fields' => $fields === [] ? null : $fields,
            'format' => $format === ExportFormat::Xlsx->value ? null : $format,
            ...WorkPartValues::block($state),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
