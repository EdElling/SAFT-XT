<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;

/**
 * `record.get`: ein Datensatz per Schlüssel, wenn die Person ihn sieht; sonst `found: false` (nicht vorhanden und nicht
 * sichtbar sind gleich, ROW_ACCESS.md §6). Karte: Datensatz.
 */
final class RecordGet extends RecordCommand
{
    public function key(): string
    {
        return 'record.get';
    }

    public function label(): string
    {
        return __('commands.record.get.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.get.describe', ['table' => $this->table($input)->label]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table', 'id'],
            'additionalProperties' => false,
            'properties' => [
                'table' => self::tableAndWhere()['table'],
                'id' => ['type' => ['integer', 'string'], 'description' => 'Schlüssel des Datensatzes'],
                'fields' => ['type' => ['array', 'null'], 'items' => ['type' => 'string'], 'maxItems' => 100, 'default' => null, 'description' => 'Felder; null = alle aktiven'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['found', 'record'],
            'additionalProperties' => false,
            'properties' => [
                'found' => ['type' => 'boolean', 'x-data-level' => 1],
                'record' => ['type' => ['object', 'null'], 'x-data-level' => 3, 'description' => 'Schlüssel id und Feldwerte'],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Statistics;
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $fields = $this->fields($table, $input['fields'] === null ? null : array_map('strval', (array) $input['fields']));
        $record = $this->find($table, $input['id']);

        if ($record === null) {
            return new CommandResult(['found' => false, 'record' => null]);
        }

        return new CommandResult(
            ['found' => true, 'record' => $this->row($record, $fields)],
            Card::record(__('commands.cards.record', ['table' => $table->label]), $table->name, $record->getKey()),
        );
    }
}
