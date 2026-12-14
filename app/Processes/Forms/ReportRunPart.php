<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Commands\Reports\ReportRun;
use App\Processes\ProcessFormat;

/**
 * Baustein „Auswertung ausführen“ (`report.run`, B-142 P4.2, Nr. 92): eine geteilte Auswertung der App, das Format der
 * Datei (xlsx, csv oder keine) und der Name der Variable, unter dem Anzahl und Datei bereitstehen (`@name.count`,
 * `@name.file`); `mail` und `file.attach` hängen die Datei über diesen Namen an.
 */
final class ReportRunPart implements BlockPart
{
    public const string TYPE = 'report';

    public const string DEFAULT_FORMAT = 'xlsx';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::REPORT_RUN;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::REPORT_KEYS) || ! PartValues::texts($block, ['report', 'format', 'as'])
            || (isset($block['format']) && ! in_array($block['format'], ReportRun::FORMATS, true))) {
            return null;
        }

        return [
            'report' => (string) ($block['report'] ?? ''),
            'format' => (string) ($block['format'] ?? self::DEFAULT_FORMAT),
            'as' => $block['as'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $format = (string) ($state['format'] ?? self::DEFAULT_FORMAT);

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::REPORT_RUN,
            'report' => trim((string) ($state['report'] ?? '')),
            'format' => $format === self::DEFAULT_FORMAT ? null : $format,
            'as' => PartValues::filled($state['as'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
