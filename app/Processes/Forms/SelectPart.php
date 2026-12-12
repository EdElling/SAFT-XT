<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein `select`: Menge über eine Tabelle und einen Filter (Kontext Auswahl, Nr. 52), sortiert, als Variable `@as`.
 * Sortierung im Formular als Zeilen aus Feld und Richtung (`-feld` ist absteigend).
 */
final class SelectPart implements BlockPart
{
    public const string TYPE = 'select';

    public const string DEFAULT_AS = 'treffer';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::SELECT;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'table', 'as', 'where', 'order']) || ! PartValues::texts($block, ['table', 'as', 'where'])
            || ! PartValues::names($block['order'] ?? [])) {
            return null;
        }

        $order = [];

        foreach ($block['order'] ?? [] as $i => $field) {
            $order['o'.$i] = ['field' => ltrim($field, '-'), 'desc' => str_starts_with($field, '-')];
        }

        return [
            'table' => (string) ($block['table'] ?? ''),
            'as' => (string) ($block['as'] ?? ''),
            'where' => (string) ($block['where'] ?? ''),
            'order' => $order,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $order = [];

        foreach (is_array($state['order'] ?? null) ? $state['order'] : [] as $row) {
            if (is_array($row) && filled($row['field'] ?? null)) {
                $order[] = (($row['desc'] ?? false) ? '-' : '').$row['field'];
            }
        }

        return array_filter([
            'block' => ProcessFormat::SELECT,
            'table' => (string) ($state['table'] ?? ''),
            'as' => self::variable($state),
            'where' => PartValues::filled($state['where'] ?? null),
            'order' => $order === [] ? null : $order,
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * Name der Menge; leer wird „treffer“.
     *
     * @param  array<string, mixed>  $state
     */
    public static function variable(array $state): string
    {
        return PartValues::filled($state['as'] ?? null) ?? self::DEFAULT_AS;
    }
}
