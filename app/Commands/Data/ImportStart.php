<?php

declare(strict_types=1);

namespace App\Commands\Data;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\Records\RecordWriteCommand;
use App\Commands\UndoMode;
use App\Commands\Work\StartsWork;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Import\RecordImporter;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\RecordFile;
use App\Processes\ProcessBudget;
use App\Processes\ProcessFormat;
use App\Work\Types\RecordImportWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * `import.start` (B-142 P4.3, PROCESSES.md §5.2, ARCHITECTURE Nr. 93): neue Datensätze aus einer Excel- oder CSV-Datei
 * in eine Tabelle der App, als Arbeit „Daten importieren“ (RecordImportWork) wie im Import-Dialog: nur neue Datensätze,
 * Spalten nach Bezeichnung oder Name, alles oder nichts.
 *
 * - **Quelle** ist genau eine Datei aus einem Dateifeld eines Datensatzes der App (`from`, wahlweise mit `name`); sie
 *   wird in den Ordner der Arbeit kopiert.
 * - **Regeln laufen immer**; den Schalter „Regeln nicht ausführen“ gibt es nur im Dialog.
 * - Geschrieben wird mit Herkunft „process“, der Kennung des Aufrufers und mit Protokoll, damit die Rücknahme die
 *   angelegten Datensätze über die Kennung findet (change_set: in den Papierkorb).
 * - **Grenze:** der Rest der Grenze „Datensätze“ der Instanz (`max_rows` der Arbeit); eine grössere Datei scheitert in
 *   der Prüfphase, bevor etwas angelegt ist.
 * - Rechte wie der Import-Dialog (Freigabe der Tabelle, Rechte „importieren“ und „anlegen“), dazu Lesen der Quelle; mit
 *   deklarierter Wirkung die Einträge `import.start` auf dem Ziel und `record.search` auf der Quelle, beide in der
 *   eigenen App.
 */
final class ImportStart extends RecordWriteCommand
{
    use StartsWork;

    public const string KEY = 'import.start';

    public function __construct(CustomTableLookup $lookup, RecordWriter $writer, RecordChecker $checker, private readonly WorkService $work)
    {
        parent::__construct($lookup, $writer, $checker);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.import.start.label');
    }

    public function describe(array $input): string
    {
        return __('commands.import.start.describe', [
            'table' => $this->table($input)->label,
            'source' => $this->table((array) $input['from'])->label,
        ]);
    }

    protected function action(): string
    {
        return 'create';
    }

    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['table', 'from'], 'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'Zieltabelle (technischer Name)'],
                'from' => [
                    'type' => 'object', 'required' => ['table', 'id', 'field'], 'additionalProperties' => false,
                    'description' => 'Excel- oder CSV-Datei aus dem Dateifeld eines Datensatzes',
                    'properties' => [
                        'table' => ['type' => 'string', 'minLength' => 1],
                        'id' => self::idSchema(),
                        'field' => ['type' => 'string', 'minLength' => 1],
                        'name' => ['type' => 'string', 'description' => 'nur die Datei mit diesem Namen; ohne Angabe die einzige des Felds'],
                    ],
                ],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return self::workOutput([
            'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Zieltabelle'],
        ]);
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $table = $this->table($input);
        $source = $this->table((array) $input['from']);

        if (! $table->import_enabled || $table->isExternal()) {
            throw new AuthorizationException(__('commands.errors.import_disabled', ['table' => $table->label]));
        }

        if ($context->effect === null) {
            if (! DataAccess::canImport($table)) {
                throw new AuthorizationException(__('commands.errors.import_forbidden', ['table' => $table->label]));
            }

            if (! DataAccess::current($source, 'view')) {
                throw new AuthorizationException(__('commands.errors.forbidden', ['table' => $source->label]));
            }

            return;
        }

        if (! $context->effect->covers(self::KEY, $table->name)) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => self::KEY, 'table' => $table->label]));
        }

        if (! $context->effect->covers(ProcessFormat::READ, $source->name)) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => ProcessFormat::READ, 'table' => $source->label]));
        }

        foreach ([$table, $source] as $one) {
            if ($one->app_id !== $context->appId || ! $one->is_active) {
                throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $one->label]));
            }
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $file = $this->sourceFile((array) $input['from'], $context);
        RecordImporter::format($file->name);

        if ($context->trial) {
            return new CommandResult(['table' => $table->name, ...self::started(null), 'count' => 0, 'file' => null]);
        }

        $extension = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
        $copy = RecordImportWork::SOURCE.'.'.$extension;
        $item = $this->work->open(RecordImportWork::KEY, [
            'table_id' => $table->id,
            'file' => $file->name,
            'source' => $copy,
            ...($context->run !== null ? ['run' => $context->run, 'declared' => $context->declared()] : []),
            ...(($remaining = $context->budget?->remaining(ProcessBudget::RECORDS)) !== null ? ['max_rows' => $remaining] : []),
        ], $context->user, $context->appId);

        $stream = Storage::disk($file->disk)->readStream($file->path);

        if (! is_resource($stream) || ! Storage::disk('local')->writeStream($item->directory().'/'.$copy, $stream)) {
            throw new RuntimeException('Datei des Imports nicht kopiert: '.$file->name);
        }

        fclose($stream);

        self::kickAfterCommit($item, $context);

        return new CommandResult(['table' => $table->name, ...self::started($item), 'count' => 0, 'file' => null]);
    }

    /**
     * Die eine Datei der Quelle: im Dateifeld des Datensatzes, mit `name` die so benannte, sonst die einzige.
     *
     * @param  array<string, mixed>  $from
     *
     * @throws BusinessRuleException mit Code commands.not_a_file_field, commands.file_not_found bzw. commands.import_file_ambiguous
     */
    private function sourceFile(array $from, CommandContext $context): RecordFile
    {
        $table = $this->table($from);
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === (string) $from['field'] && $f->is_active);

        if ($field === null || $field->type !== FieldType::File) {
            throw new BusinessRuleException(__('commands.errors.not_a_file_field', ['field' => (string) $from['field'], 'table' => $table->label]), 'commands.not_a_file_field');
        }

        $record = $this->record($table, $from['id'], $context);
        $name = isset($from['name']) ? (string) $from['name'] : null;
        $references = array_values(array_filter(RecordFiles::references($record->getAttribute($field->name)) ?? [], static fn (array $r): bool => $name === null || ($r['name'] ?? null) === $name));

        if ($references === []) {
            throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
        }

        if (count($references) > 1) {
            throw new BusinessRuleException(__('commands.errors.import_file_ambiguous', ['field' => $field->label]), 'commands.import_file_ambiguous');
        }

        return RecordFile::query()->whereKey((string) $references[0]['id'])->where('custom_table_id', $table->id)->first()
            ?? throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
    }
}
