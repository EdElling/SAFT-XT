<?php

declare(strict_types=1);

namespace App\Commands\Files;

use App\Commands\Records\RecordWriteCommand;
use App\Commands\UndoMode;
use App\DynamicData\Schema\FieldType;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Gemeinsames von `file.attach` und `file.detach` (B-142 P4.2, PROCESSES.md §5.2, ARCHITECTURE Nr. 92): Ziel ist ein
 * Dateifeld eines Datensatzes; geschrieben wird als Änderung dieses Felds über den RecordWriter mit Herkunft und Kennung
 * des Aufrufers. Rücknahme über die Kennung (change_set): Angehängte Dateien gehen mit dem alten Feldwert weg, gelöste
 * hat RecordFiles::sync() geparkt und ordnet sie wieder zu.
 *
 * Rechte wie `record.update` (RecordWriteCommand): Person mit dem Recht, die Tabelle zu bearbeiten, und ihren
 * Zeilenrechten; deklarierte Wirkung mit dem Eintrag des Befehls auf der Tabelle, nur Tabellen der eigenen App.
 */
abstract class FileCommand extends RecordWriteCommand
{
    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    protected function action(): string
    {
        return 'update';
    }

    /**
     * Aktives Dateifeld der Tabelle.
     *
     * @throws BusinessRuleException mit Code commands.not_a_file_field
     */
    protected function fileField(CustomTable $table, string $name): CustomField
    {
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);

        if ($field === null || $field->type !== FieldType::File) {
            throw new BusinessRuleException(__('commands.errors.not_a_file_field', ['field' => $name, 'table' => $table->label]), 'commands.not_a_file_field');
        }

        return $field;
    }

    /** @return array<string, mixed> */
    protected static function targetSchema(): array
    {
        return [
            'id' => self::idSchema(),
            'field' => ['type' => 'string', 'minLength' => 1, 'description' => 'Dateifeld'],
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $more
     * @return array<string, mixed>
     */
    protected static function fileOutput(array $more): array
    {
        return self::output(['field' => ['type' => 'string', 'x-data-level' => 0], ...$more]);
    }
}
