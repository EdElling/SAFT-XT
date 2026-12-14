<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Datei anhängen“ (`file.attach`, B-142 P4.2, Nr. 92): Ziel wie „Datensatz ändern“ (in Läufen ohne Angabe der
 * Treffer), ein Dateifeld und genau eine Quelle: die Datei einer Auswertung (`source: report`, Variable `@name`) oder
 * die Dateien eines Dateifelds eines anderen Datensatzes (`source: from`, wahlweise nur Dateien mit diesem Namen).
 * `replace` ersetzt die Dateien im Feld, sonst kommen sie dazu.
 */
final class FileAttachPart implements BlockPart
{
    public const string TYPE = 'attach';

    public const string SOURCE_REPORT = 'report';

    public const string SOURCE_FROM = 'from';

    public function __construct(private readonly bool $targetOptional = true) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::FILE_ATTACH;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $from = $block['from'] ?? [];

        if (! PartValues::only($block, ProcessFormat::FILE_ATTACH_KEYS) || ! PartValues::texts($block, ['table', 'record', 'field', 'report'])
            || ! is_bool($block['replace'] ?? false) || ! is_array($from) || ! PartValues::only($from, ProcessFormat::FILE_FROM_KEYS)
            || ! PartValues::texts($from, ProcessFormat::FILE_FROM_KEYS)) {
            return null;
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            'record' => (string) ($block['record'] ?? ''),
            'field' => (string) ($block['field'] ?? ''),
            'source' => isset($block['from']) ? self::SOURCE_FROM : self::SOURCE_REPORT,
            'report' => (string) ($block['report'] ?? ''),
            'from_table' => (string) ($from['table'] ?? ''),
            'from_record' => (string) ($from['record'] ?? ''),
            'from_field' => (string) ($from['field'] ?? ''),
            'from_name' => (string) ($from['name'] ?? ''),
            'replace' => (bool) ($block['replace'] ?? false),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $table = trim((string) ($state['table'] ?? ''));
        $record = trim((string) ($state['record'] ?? ''));
        $source = ($state['source'] ?? self::SOURCE_REPORT) === self::SOURCE_FROM
            ? ['from' => array_filter([
                'table' => trim((string) ($state['from_table'] ?? '')),
                'record' => trim((string) ($state['from_record'] ?? '')),
                'field' => PartValues::filled($state['from_field'] ?? null),
                'name' => PartValues::filled($state['from_name'] ?? null),
            ], static fn (mixed $v): bool => $v !== null)]
            : ['report' => trim((string) ($state['report'] ?? ''))];

        return [
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::FILE_ATTACH,
            ...($this->targetOptional && $table === '' ? [] : ['table' => $table]),
            ...($this->targetOptional && $record === '' ? [] : ['record' => $record]),
            'field' => trim((string) ($state['field'] ?? '')),
            ...$source,
            ...(($state['replace'] ?? false) ? ['replace' => true] : []),
        ];
    }
}
