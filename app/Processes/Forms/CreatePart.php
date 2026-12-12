<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Datensatz anlegen“ (`record.create`), geteilt von Regeln und Läufen: Tabelle und Werte. Je Stelle kommt
 * dazu: in Regeln `unless_linked` (nur wenn noch keiner verknüpft ist), in Läufen `as` (der angelegte Datensatz als
 * Variable `@name`).
 */
final class CreatePart implements BlockPart
{
    public const string TYPE = 'create';

    private const string COMMAND = 'record.create';

    public function __construct(private readonly bool $unlessLinked = false, private readonly bool $as = false) {}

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
        $extra = [...($this->unlessLinked ? ['unless_linked'] : []), ...($this->as ? ['as'] : [])];

        if (! PartValues::only($block, ['id', 'block', 'command', 'table', 'values', ...$extra])
            || ! PartValues::texts($block, ['table', ...$extra]) || ! PartValues::values($block['values'] ?? [])) {
            return null;
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            ...($this->unlessLinked ? ['unless_linked' => $block['unless_linked'] ?? null] : []),
            ...($this->as ? ['as' => $block['as'] ?? null] : []),
            'values' => PartValues::valueRows($block['values'] ?? []),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => self::COMMAND,
            'table' => (string) ($state['table'] ?? ''),
            'as' => $this->as ? PartValues::filled($state['as'] ?? null) : null,
            'unless_linked' => $this->unlessLinked ? PartValues::filled($state['unless_linked'] ?? null) : null,
            'values' => PartValues::valueMap($state['values'] ?? []),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
