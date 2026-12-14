<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Datei entfernen“ (`file.detach`, B-142 P4.2, Nr. 92): Ziel wie „Datensatz ändern“, ein Dateifeld und
 * wahlweise ein Dateiname; ohne Namen gehen alle hochgeladenen Dateien des Felds weg. Die Rücknahme hängt sie wieder an.
 */
final class FileDetachPart implements BlockPart
{
    public const string TYPE = 'detach';

    public function __construct(private readonly bool $targetOptional = true) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::FILE_DETACH;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::FILE_DETACH_KEYS) || ! PartValues::texts($block, ['table', 'record', 'field', 'name'])) {
            return null;
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            'record' => (string) ($block['record'] ?? ''),
            'field' => (string) ($block['field'] ?? ''),
            'name' => (string) ($block['name'] ?? ''),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $table = trim((string) ($state['table'] ?? ''));
        $record = trim((string) ($state['record'] ?? ''));

        return [
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::FILE_DETACH,
            ...($this->targetOptional && $table === '' ? [] : ['table' => $table]),
            ...($this->targetOptional && $record === '' ? [] : ['record' => $record]),
            'field' => trim((string) ($state['field'] ?? '')),
            ...(PartValues::filled($state['name'] ?? null) === null ? [] : ['name' => trim((string) $state['name'])]),
        ];
    }
}
