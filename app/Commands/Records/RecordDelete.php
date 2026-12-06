<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\DynamicData\Write\RecordVersion;
use App\DynamicData\Write\StaleRecordException;

/**
 * `record.delete`: einen Datensatz in den Papierkorb legen (angebundene Tabellen: endgültig, nur ad hoc). Rücknahme:
 * wiederherstellen (P1b). Ohne Karte – der Datensatz ist nicht mehr sichtbar.
 */
final class RecordDelete extends RecordWriteCommand
{
    public function key(): string
    {
        return 'record.delete';
    }

    public function label(): string
    {
        return __('commands.record.delete.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.delete.describe', ['table' => $this->table($input)->label]);
    }

    public function inputSchema(): array
    {
        return self::input(['id' => self::idSchema(), 'version' => self::versionSchema()], ['id']);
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
        return 'delete';
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $record = $this->record($table, $input['id'], $context);

        if (isset($input['version']) && RecordVersion::of($record) !== (string) $input['version']) {
            throw StaleRecordException::for($record);
        }

        self::charge($context);
        $this->writer->delete($record, $context->writeOptions());

        return new CommandResult(['table' => $table->name, 'id' => $record->getKey()]);
    }
}
