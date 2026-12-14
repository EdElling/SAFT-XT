<?php

declare(strict_types=1);

namespace App\Commands\Files;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Files\FileKinds;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\RecordFile;
use App\Processes\ProcessFiles;
use App\Processes\ProcessFormat;
use App\Processes\TrialFiles;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `file.attach` (B-142 P4.2, PROCESSES.md §5.2, ARCHITECTURE Nr. 92): Dateien an das Dateifeld eines Datensatzes hängen.
 * Genau eine Quelle:
 *
 * - `from`: die Dateien eines Dateifelds eines anderen Datensatzes der App, wahlweise nur die mit `name`; sie werden
 *   kopiert (eine Kopie eines erzeugten Dokuments ist eine gewöhnliche Datei).
 * - `process_file`: das Ergebnis einer Auswertung aus dem Ordner der laufenden Instanz (`reports/…`), unter `name`.
 *
 * Angehängt wird bis `max_files` des Felds; mit `replace` ersetzen die neuen Dateien die vorhandenen, sonst ist ein
 * volles Feld ein Fehler (commands.file_field_full). Dateiarten (`kinds`) und Grösse (`max_mb`) prüft der Befehl nach
 * den Optionen des Felds.
 *
 * Rechte für die Quelle `from`: Person mit Leserecht auf die Quelltabelle und den Datensatz (Zeilenrechte); deklarierte
 * Wirkung mit Lesen (`record.search`) der Quelltabelle der eigenen App.
 */
final class FileAttach extends FileCommand
{
    public const string KEY = 'file.attach';

    public function __construct(CustomTableLookup $lookup, RecordWriter $writer, RecordChecker $checker, private readonly RecordFiles $files)
    {
        parent::__construct($lookup, $writer, $checker);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.file.attach.label');
    }

    public function describe(array $input): string
    {
        return __('commands.file.attach.describe', ['table' => $this->table($input)->label, 'field' => (string) $input['field']]);
    }

    public function inputSchema(): array
    {
        return self::input([
            ...self::targetSchema(),
            'from' => [
                'type' => 'object', 'required' => ['table', 'id', 'field'], 'additionalProperties' => false,
                'description' => 'Dateien aus dem Dateifeld eines anderen Datensatzes (werden kopiert)',
                'properties' => [
                    'table' => ['type' => 'string', 'minLength' => 1],
                    'id' => self::idSchema(),
                    'field' => ['type' => 'string', 'minLength' => 1],
                    'name' => ['type' => 'string', 'description' => 'nur die Datei mit diesem Namen'],
                ],
            ],
            'process_file' => ['type' => 'string', 'description' => 'Ergebnis einer Auswertung im Ordner der laufenden Instanz (reports/…)'],
            'name' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Dateiname für process_file'],
            'replace' => ['type' => 'boolean', 'default' => false, 'description' => 'vorhandene Dateien des Felds ersetzen'],
        ], ['id', 'field']);
    }

    public function outputSchema(): array
    {
        return self::fileOutput([
            'attached' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl angehängter Dateien'],
            'replaced' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl ersetzter Dateien'],
        ]);
    }

    public function authorize(array $input, CommandContext $context): void
    {
        parent::authorize($input, $context);

        if (! isset($input['from'])) {
            return;
        }

        $source = $this->table((array) $input['from']);

        if ($context->effect === null) {
            if (! DataAccess::current($source, 'view')) {
                throw new AuthorizationException(__('commands.errors.forbidden', ['table' => $source->label]));
            }

            return;
        }

        if (! $context->effect->covers(ProcessFormat::READ, $source->name)) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => ProcessFormat::READ, 'table' => $source->label]));
        }

        if ($source->app_id !== $context->appId || ! $source->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $source->label]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $field = $this->fileField($table, (string) $input['field']);
        $record = $this->record($table, $input['id'], $context);
        $sources = $this->sources($input, $context);
        $options = $field->optionsArray();
        $mimes = FileKinds::mimes((array) ($options['kinds'] ?? [FileKinds::ANY]));
        $maxBytes = max(1, (int) ($options['max_mb'] ?? 10)) * 1024 * 1024;
        $maxFiles = max(1, (int) ($options['max_files'] ?? 1));

        foreach ($sources as $source) {
            if ($mimes !== [] && ! in_array($source['mime'], $mimes, true)) {
                throw new BusinessRuleException(__('commands.errors.file_kind', ['name' => $source['name'], 'field' => $field->label]), 'commands.file_kind');
            }

            if ($source['size'] > $maxBytes) {
                throw new BusinessRuleException(__('commands.errors.file_too_large', ['name' => $source['name'], 'max' => (int) ($options['max_mb'] ?? 10)]), 'commands.file_too_large');
            }
        }

        $existing = RecordFiles::references($record->getAttribute($field->name)) ?? [];
        $replace = (bool) ($input['replace'] ?? false);
        $kept = $replace ? [] : $existing;

        if (count($kept) + count($sources) > $maxFiles) {
            throw new BusinessRuleException(__('commands.errors.file_field_full', ['field' => $field->label, 'max' => $maxFiles]), 'commands.file_field_full');
        }

        $added = array_map(static function (array $source) use ($table, $field, $context): array {
            $file = ($source['store'])($table, $field);

            // Im Probelauf rollt die Zeile zurück, die Datei auf der Platte nicht (B-051 P6a.2b).
            if ($context->trial) {
                TrialFiles::remember((string) $file->disk, (string) $file->path);
            }

            return $file->toReference();
        }, $sources);
        $record->setAttribute($field->name, [...$kept, ...$added]);
        self::charge($context);
        $this->writer->save($record, $context->writeOptions());

        return new CommandResult([
            'table' => $table->name,
            'id' => $record->getKey(),
            'field' => $field->name,
            'attached' => count($added),
            'replaced' => $replace ? count($existing) : 0,
        ], self::card($table, $record->getKey()));
    }

    /**
     * Dateien der Quelle mit Name, Art und Grösse und dem Weg, sie im Ziel abzulegen.
     *
     * @param  array<string, mixed>  $input
     * @return list<array{name: string, mime: string, size: int, store: \Closure(CustomTable, CustomField): RecordFile}>
     *
     * @throws BusinessRuleException mit Code commands.file_source bzw. commands.file_not_found
     */
    private function sources(array $input, CommandContext $context): array
    {
        $hasFrom = isset($input['from']);
        $hasFile = isset($input['process_file']);

        if ($hasFrom === $hasFile) {
            throw new BusinessRuleException(__('commands.errors.file_source'), 'commands.file_source');
        }

        if ($hasFile) {
            $path = ProcessFiles::inFolder($context->folder, (string) $input['process_file'])
                ?? throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
            $disk = ProcessFiles::disk();
            $name = trim((string) ($input['name'] ?? '')) !== '' ? (string) $input['name'] : basename($path);
            $mime = str_ends_with($path, '.csv') ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

            return [[
                'name' => $name,
                'mime' => $mime,
                'size' => (int) $disk->size($path),
                'store' => fn (CustomTable $table, CustomField $field): RecordFile => $this->files->storeFrom($table, $field, $disk, $path, $name, $mime),
            ]];
        }

        $from = (array) $input['from'];
        $table = $this->table($from);
        $field = $this->fileField($table, (string) $from['field']);
        $record = $this->record($table, $from['id'], $context);
        $references = RecordFiles::references($record->getAttribute($field->name)) ?? [];
        $name = isset($from['name']) ? (string) $from['name'] : null;
        $ids = array_column(array_filter($references, static fn (array $r): bool => $name === null || ($r['name'] ?? null) === $name), 'id');
        $files = RecordFile::query()->whereIn('id', $ids)->where('custom_table_id', $table->id)->where('field', $field->name)->get()->keyBy('id');
        $found = array_values(array_filter(array_map(static fn (string $id): ?RecordFile => $files->get($id), $ids)));

        if ($found === []) {
            throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
        }

        return array_map(fn (RecordFile $file): array => [
            'name' => $file->name,
            'mime' => $file->mime,
            'size' => (int) $file->size,
            'store' => fn (CustomTable $target, CustomField $targetField): RecordFile => $this->files->copyTo($file, $target, $targetField),
        ], $found);
    }
}
