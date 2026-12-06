<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;

/** `record.restore`: einen Datensatz aus dem Papierkorb holen. Rücknahme: wieder in den Papierkorb (P1b). Karte: Datensatz. */
final class RecordRestore extends RecordWriteCommand
{
    public function key(): string
    {
        return 'record.restore';
    }

    public function label(): string
    {
        return __('commands.record.restore.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.restore.describe', ['table' => $this->table($input)->label]);
    }

    public function inputSchema(): array
    {
        return self::input(['id' => self::idSchema()], ['id']);
    }

    public function outputSchema(): array
    {
        return self::output(['changed' => ['type' => 'boolean', 'x-data-level' => 1, 'description' => 'false, wenn er nicht im Papierkorb lag']]);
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
        $record = $this->record($table, $input['id'], $context, trashed: true);

        if (! $record->hasSoftDeleteColumn()) {
            throw new BusinessRuleException(__('commands.errors.no_trash', ['table' => $table->label]), 'commands.no_trash');
        }

        $changed = $record->getAttribute('deleted_at') !== null;

        if ($changed) {
            self::charge($context);
            $this->writer->restore($record, $context->writeOptions());
        }

        return new CommandResult(['table' => $table->name, 'id' => $record->getKey(), 'changed' => $changed], self::card($table, $record->getKey()));
    }
}
