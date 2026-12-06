<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;

/** `record.create`: einen Datensatz anlegen. Rücknahme: in den Papierkorb (P1b). Karte: Datensatz. */
final class RecordCreate extends RecordWriteCommand
{
    public function key(): string
    {
        return 'record.create';
    }

    public function label(): string
    {
        return __('commands.record.create.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.create.describe', ['table' => $this->table($input)->label, 'fields' => implode(', ', array_keys((array) $input['values']))]);
    }

    public function inputSchema(): array
    {
        return self::input(['values' => self::valuesSchema()], ['values']);
    }

    public function outputSchema(): array
    {
        return self::output();
    }

    public function undo(): UndoMode
    {
        return UndoMode::Trash;
    }

    protected function action(): string
    {
        return 'create';
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $values = (array) $input['values'];
        $this->check($table, $values);
        self::charge($context);
        $record = $this->writer->create($table, $values, $context->writeOptions());

        return new CommandResult(['table' => $table->name, 'id' => $record->getKey()], self::card($table, $record->getKey()));
    }
}
