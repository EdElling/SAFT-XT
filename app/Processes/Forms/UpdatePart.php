<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Datensatz ändern“ (`record.update`), geteilt von Regeln und Läufen: Tabelle, Datensatz (`record`) und
 * Werte. In Regeln stehen Tabelle und Datensatz immer (der Haupt-Datensatz über ein Verknüpfungsfeld); in Läufen
 * dürfen beide fehlen, dann ist es der Treffer (`$targetOptional`), und `record` ist ein einfacher Wert wie
 * `@rechnung`.
 */
final class UpdatePart implements BlockPart
{
    public const string TYPE = 'update';

    private const string COMMAND = 'record.update';

    public function __construct(private readonly bool $targetOptional = false) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === self::COMMAND;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'table', 'record', 'values'])
            || ! PartValues::texts($block, ['table', 'record']) || ! PartValues::values($block['values'] ?? [])) {
            return null;
        }

        return [
            'record' => (string) ($block['record'] ?? ''),
            'table' => (string) ($block['table'] ?? ''),
            'values' => PartValues::valueRows($block['values'] ?? []),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $table = trim((string) ($state['table'] ?? ''));
        $record = trim((string) ($state['record'] ?? ''));

        return [
            'block' => ProcessFormat::COMMAND,
            'command' => self::COMMAND,
            ...($this->targetOptional && $table === '' ? [] : ['table' => $table]),
            ...($this->targetOptional && $record === '' ? [] : ['record' => $record]),
            'values' => PartValues::valueMap($state['values'] ?? []),
        ];
    }
}
