<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;

/**
 * `record.update`: Felder eines Datensatzes ändern, optional mit der gelesenen Version (optimistische Sperre, Nr. 13).
 * Rücknahme über die Kennung und das Änderungsprotokoll (P1b). Karte: Datensatz.
 */
final class RecordUpdate extends RecordWriteCommand
{
    public function key(): string
    {
        return 'record.update';
    }

    public function label(): string
    {
        return __('commands.record.update.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.update.describe', ['table' => $this->table($input)->label, 'fields' => implode(', ', array_keys((array) $input['values']))]);
    }

    public function inputSchema(): array
    {
        return self::input(['id' => self::idSchema(), 'values' => self::valuesSchema(), 'version' => self::versionSchema()], ['id', 'values']);
    }

    public function outputSchema(): array
    {
        return self::output(['changed' => ['type' => 'boolean', 'x-data-level' => 1, 'description' => 'false, wenn alle Werte schon so waren']]);
    }

    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    protected function action(): string
    {
        return 'update';
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $record = $this->record($table, $input['id'], $context);
        $values = (array) $input['values'];
        $this->check($table, $values, $record);
        $record->fill($values);
        $changed = $record->isDirty();

        if ($changed) {
            self::charge($context);
            $options = $context->writeOptions();
            $this->writer->save($record, isset($input['version']) ? $options->expecting((string) $input['version']) : $options);
        }

        return new CommandResult(['table' => $table->name, 'id' => $record->getKey(), 'changed' => $changed], self::card($table, $record->getKey()));
    }
}
