<?php

declare(strict_types=1);

namespace App\Commands\Files;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\DynamicData\Files\RecordFiles;
use App\Models\RecordFile;

/**
 * `file.detach` (B-142 P4.2, PROCESSES.md §5.2, ARCHITECTURE Nr. 92): Dateien aus dem Dateifeld eines Datensatzes lösen,
 * alle oder die mit `name`. Erzeugte Dokumente (Belege, B-124) löst der Befehl nie; er überspringt sie und zählt sie in
 * `kept`. In einem Lauf oder Prozess löscht SAFT die gelösten Dateien nicht, sondern parkt sie unter der Kennung
 * (RecordFiles::sync()); die Rücknahme bringt sie zurück.
 */
final class FileDetach extends FileCommand
{
    public const string KEY = 'file.detach';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.file.detach.label');
    }

    public function describe(array $input): string
    {
        return __('commands.file.detach.describe', ['table' => $this->table($input)->label, 'field' => (string) $input['field']]);
    }

    public function inputSchema(): array
    {
        return self::input([
            ...self::targetSchema(),
            'name' => ['type' => 'string', 'description' => 'nur die Datei mit diesem Namen; ohne Angabe alle'],
        ], ['id', 'field']);
    }

    public function outputSchema(): array
    {
        return self::fileOutput([
            'detached' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl gelöster Dateien'],
            'kept' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'erzeugte Dokumente, die bleiben'],
        ]);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $field = $this->fileField($table, (string) $input['field']);
        $record = $this->record($table, $input['id'], $context);
        $references = RecordFiles::references($record->getAttribute($field->name)) ?? [];
        $name = isset($input['name']) ? (string) $input['name'] : null;
        $documents = RecordFile::query()->whereIn('id', array_column($references, 'id'))
            ->where(static fn ($q) => $q->whereNotNull('document_template_id')->orWhereNotNull('sha256'))
            ->pluck('id')->all();
        $remaining = [];
        $detached = 0;
        $kept = 0;

        foreach ($references as $reference) {
            $matches = $name === null || ($reference['name'] ?? null) === $name;

            if ($matches && ! in_array($reference['id'], $documents, true)) {
                $detached++;

                continue;
            }

            $kept += $matches ? 1 : 0;
            $remaining[] = $reference;
        }

        if ($detached > 0) {
            $record->setAttribute($field->name, $remaining === [] ? null : $remaining);
            self::charge($context);
            $this->writer->save($record, $context->writeOptions());
        }

        return new CommandResult([
            'table' => $table->name,
            'id' => $record->getKey(),
            'field' => $field->name,
            'detached' => $detached,
            'kept' => $kept,
        ], self::card($table, $record->getKey()));
    }
}
