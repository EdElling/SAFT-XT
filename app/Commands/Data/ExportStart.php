<?php

declare(strict_types=1);

namespace App\Commands\Data;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Records\RecordCommand;
use App\Commands\Work\StartsWork;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Export\ExportFormat;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionQuery;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Work\Types\ExportWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * `export.start` (B-142 P4.3, PROCESSES.md §5.2, ARCHITECTURE Nr. 93): die Datensätze einer Tabelle, die eine Bedingung
 * erfüllen, als Excel- oder CSV-Datei exportieren – als Arbeit „Exportieren“ (ExportWork) wie der Export der Liste. Der
 * Befehl startet nur; wartet eine Instanz auf das Ende, kopiert sie die Datei in ihren Ordner (ProcessFiles).
 *
 * - Bedingung in der Sprache der Auswahl (Nr. 52), nur als Abfrage ausdrückbar: Ein Nachfilter in PHP lässt sich nicht
 *   blockweise exportieren (commands.export_post_filter).
 * - Höchstens `dynamic_data.export_max_rows` Zeilen wie in der Datenansicht (commands.export_too_large).
 * - Akteur Person: Freigabe der Tabelle für den Export, Lese- und Exportrecht, mit ihren Zeilenrechten. Akteur
 *   deklarierte Wirkung: Eintrag `export.start` auf der Tabelle der eigenen App; gelesen wird dann ohne Zeilenrechte
 *   (scope system in read-sites.json), die freigebende Person braucht dieselben Rechte (ProcessApproval).
 */
final class ExportStart extends RecordCommand
{
    use StartsWork;

    public const string KEY = 'export.start';

    public function __construct(CustomTableLookup $lookup, SelectionAnalyzer $analyzer, SelectionQuery $selections, private readonly WorkService $work)
    {
        parent::__construct($lookup, $analyzer, $selections);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.export.start.label');
    }

    public function describe(array $input): string
    {
        return __('commands.export.start.describe', [
            'table' => $this->table($input)->label,
            'where' => self::whereText((string) ($input['where'] ?? '')),
            'format' => ExportFormat::from((string) ($input['format'] ?? 'xlsx'))->label(),
        ]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['table'], 'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'technischer Name der Tabelle'],
                'where' => ['type' => 'string', 'default' => '', 'description' => 'Bedingung im Kontext Auswahl (FORMULA_SPEC §16); leer = alle'],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'description' => 'Felder in dieser Reihenfolge; ohne Angabe alle aktiven'],
                'format' => ['type' => 'string', 'enum' => array_column(ExportFormat::cases(), 'value'), 'default' => ExportFormat::Xlsx->value],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return self::workOutput([
            'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Tabelle'],
        ]);
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $table = $this->table($input);

        if (! $table->export_enabled) {
            throw new AuthorizationException(__('commands.errors.export_disabled', ['table' => $table->label]));
        }

        if ($context->effect === null) {
            if (! DataAccess::canExport($table)) {
                throw new AuthorizationException(__('commands.errors.export_forbidden', ['table' => $table->label]));
            }

            return;
        }

        if (! $context->effect->covers(self::KEY, $table->name)) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => self::KEY, 'table' => $table->label]));
        }

        if ($table->app_id !== $context->appId || ! $table->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $table->label]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $format = ExportFormat::from((string) $input['format']);
        $names = isset($input['fields']) ? array_map('strval', (array) $input['fields']) : null;
        $fields = array_keys($this->fields($table, $names));
        $query = $this->exportQuery($table, (string) $input['where'], $context);
        $rows = (clone $query)->reorder()->count();
        $limit = (int) config('dynamic_data.export_max_rows');

        if ($limit > 0 && $rows > $limit) {
            throw new BusinessRuleException(__('commands.errors.export_too_large', ['rows' => $rows, 'limit' => $limit]), 'commands.export_too_large');
        }

        if ($context->trial) {
            return new CommandResult(['table' => $table->name, ...self::started(null), 'count' => $rows, 'file' => null]);
        }

        $item = $this->work->open(ExportWork::KEY, [
            'table_id' => $table->id,
            'fields' => $fields,
            'format' => $format->value,
            'title' => (string) $table->label,
            'query' => EloquentSerializeFacade::serialize($query),
            'rows' => $rows,
            'file' => $table->name.'_'.$context->moment->format('Y-m-d_Hi').'.'.$format->value,
            'filter' => [],
            'search' => '',
            'where' => (string) $input['where'],
            'row_access' => ! $context->declared(),
        ], $context->user, $context->appId);
        self::kickAfterCommit($item, $context);

        return new CommandResult(['table' => $table->name, ...self::started($item), 'count' => $rows, 'file' => null]);
    }

    /**
     * Abfrage der Datensätze: als Person mit ihren Zeilenrechten, mit deklarierter Wirkung ohne.
     *
     * @return Builder<DynamicRecord>
     *
     * @throws BusinessRuleException mit Code commands.invalid_selection bzw. commands.export_post_filter
     */
    private function exportQuery(CustomTable $table, string $where, CommandContext $context): Builder
    {
        if (trim($where) === '') {
            return $context->declared()
                ? DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()
                : DynamicRecord::forTable($table)->newQuery();
        }

        try {
            $selection = $this->analyzer->analyze($table, $where, ! $context->declared(), $context->moment);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'commands.invalid_selection', previous: $e);
        }

        if ($selection->post !== []) {
            throw new BusinessRuleException(__('commands.errors.export_post_filter'), 'commands.export_post_filter');
        }

        return $this->query($table, $selection);
    }
}
