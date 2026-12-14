<?php

declare(strict_types=1);

namespace App\Commands\Reports;

use App\Commands\Card;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\ModelView;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\DynamicData\Export\ExportFormat;
use App\DynamicData\Schema\FieldType;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\Report;
use App\Reports\Export\ReportExporter;
use App\Reports\InvalidReportException;
use App\Reports\ReportColumn;
use App\Reports\ReportRunner;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `report.run` (B-142 P4.2, PROCESSES.md §5.2, ARCHITECTURE Nr. 92): eine gespeicherte Auswertung der App ausführen,
 * genannt über ihren stabilen Schlüssel (`uuid`). Ergebnis: Spalten mit ihrer Datenstufe, Zeilen (Verknüpfungen und
 * Personen als Namen wie auf der Ergebnisseite), Anzahl und, in einem Lauf oder Prozess, eine Datei wie der Export der
 * Ergebnisseite im Ordner der Instanz (Sammelstelle $context->collect). Karte „Auswertung“.
 *
 * Datenstufe je Spalte (`x-column-levels`, ModelView): Anzahl Stufe 1, Summe, Durchschnitt, Kleinst- und Grösstwert
 * Stufe 1 als Feldwert (bei Personendaten Stufe 3), Gruppenwert eines Auswahlfelds oder einer Datumsstufe Stufe 2,
 * alles andere Stufe 3. Personenbezogen ist das Ergebnis, wenn eine beteiligte Tabelle so gekennzeichnet ist (`reads`).
 *
 * Akteur Person: die Auswertung ist für sie sichtbar (eigen oder geteilt) und sie darf sie ausführen (Leserechte, mit
 * ihren Zeilenrechten). Akteur deklarierte Wirkung: Eintrag `report.run` mit dem Schlüssel; nur geteilte Auswertungen
 * der App, ohne Zeilenrechte (ReportRunner::runDeclared(), Nr. 49); die Freigabe prüft, dass die freigebende Person sie
 * ausführen darf (ProcessApproval). Liest nur, darum ohne Probelauf und ohne Rücknahme.
 */
final readonly class ReportRun implements Command
{
    public const string KEY = 'report.run';

    public const array FORMATS = ['xlsx', 'csv', 'none'];

    public function __construct(private ReportRunner $runner, private ReportExporter $exporter) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.report.run.label');
    }

    public function describe(array $input): string
    {
        $report = Report::query()->keyed($input['report'])->first();

        return __('commands.report.run.describe', ['report' => $report->name ?? (string) $input['report']]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'minLength' => 1, 'description' => 'Stabiler Schlüssel (uuid) einer Auswertung der App'],
                'format' => ['type' => 'string', 'enum' => self::FORMATS, 'default' => 'xlsx', 'description' => 'Datei in einem Lauf oder Prozess; none = keine'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'description' => 'höchstens so viele Zeilen (nie mehr als reports.max_rows)'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report', 'title', 'table', 'reads', 'columns', 'rows', 'count', 'truncated', 'file'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'Schlüssel der Auswertung'],
                'title' => ['type' => 'string', 'x-data-level' => 0],
                'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Grundtabelle'],
                'reads' => ['type' => 'array', 'x-data-level' => 0, 'description' => 'alle Tabellen der Auswertung', 'items' => ['type' => 'string', 'x-data-level' => 0]],
                'columns' => [
                    'type' => 'array', 'x-data-level' => 0,
                    'items' => [
                        'type' => 'object', 'x-data-level' => 0, 'required' => ['key', 'label', 'level', 'count', 'field_value'], 'additionalProperties' => false,
                        'properties' => [
                            'key' => ['type' => 'string', 'x-data-level' => 0],
                            'label' => ['type' => 'string', 'x-data-level' => 0],
                            'level' => ['type' => 'integer', 'x-data-level' => 0, 'description' => 'Datenstufe der Werte dieser Spalte'],
                            'count' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'Anzahl von Datensätzen'],
                            'field_value' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'Wert eines Felds (Summe, Durchschnitt …)'],
                        ],
                    ],
                ],
                'rows' => [
                    'type' => 'array', 'x-data-level' => 1, ModelView::COLUMN_LEVELS => 'columns', 'description' => 'Zeilen; Zellen nach der Stufe ihrer Spalte',
                    'items' => [
                        'type' => 'object', 'x-data-level' => 1,
                        'additionalProperties' => ['type' => ['string', 'integer', 'number', 'boolean', 'null'], 'x-data-level' => 3],
                    ],
                ],
                'count' => ['type' => 'integer', 'x-data-level' => 1, ModelView::COUNT => true, 'description' => 'Anzahl der Zeilen'],
                'truncated' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'mehr Zeilen, als geliefert'],
                'file' => ['type' => ['string', 'null'], 'x-data-level' => 0, 'description' => 'Name der Datei im Ordner der Instanz'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::Read;
    }

    public function trial(): TrialMode
    {
        return TrialMode::None;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $report = $this->report($input, $context);

        if ($context->effect !== null) {
            if (! $context->effect->covers(self::KEY, $report->uuid)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => self::KEY, 'table' => $report->name]));
            }

            if (! $report->is_shared) {
                throw new BusinessRuleException(__('commands.errors.unknown_report', ['report' => $report->name]), 'commands.unknown_report');
            }

            return;
        }

        $user = $context->user;

        if ($user === null || ! Report::query()->visibleTo($user)->whereKey($report->id)->exists() || ! $this->runner->canRun($report, $user)) {
            throw new AuthorizationException(__('commands.errors.report_forbidden', ['report' => $report->name]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $report = $this->report($input, $context);
        $limit = isset($input['limit']) ? (int) $input['limit'] : null;

        try {
            $result = $context->declared()
                ? $this->runner->runDeclared($report, $context->user, $limit)
                : $this->runner->run($report, $context->user, $limit);
        } catch (InvalidReportException $e) {
            throw new BusinessRuleException(implode(' ', $e->errors), 'commands.report_invalid');
        }

        $columns = array_map(self::column(...), $result->columns);
        $rows = array_map(static fn (array $row): array => self::row($row, $result->columns), $result->rows);
        $file = null;
        $format = (string) ($input['format'] ?? 'xlsx');

        if ($format !== 'none' && $context->collect !== null) {
            $file = self::fileName($report->name, $format);
            $path = $this->exporter->write($result, ExportFormat::from($format), $report->name);

            try {
                ($context->collect)($file, (string) file_get_contents($path));
            } finally {
                @unlink($path);
            }
        }

        $base = $result->report->base;

        return new CommandResult([
            'report' => $report->uuid,
            'title' => $report->name,
            'table' => $base->name,
            'reads' => array_values(array_unique(array_map(static fn (CustomTable $table): string => $table->name, array_values($result->report->tables)))),
            'columns' => $columns,
            'rows' => $rows,
            'count' => count($rows),
            'truncated' => $result->truncated,
            'file' => $file,
        ], Card::report(__('commands.cards.report', ['report' => $report->name]), $report->uuid));
    }

    /** Dateiname aus dem Titel, ohne Zeichen, die in Dateinamen stören. */
    public static function fileName(string $title, string $format): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', ' ', $title));

        return mb_substr($name !== '' ? $name : 'Auswertung', 0, 120).'.'.$format;
    }

    /**
     * Datenstufe einer Spalte (Nr. 53, 62).
     *
     * @return array{key: string, label: string, level: int, count: bool, field_value: bool}
     */
    public static function column(ReportColumn $column): array
    {
        $count = in_array($column->aggregate, ['count', 'count_distinct'], true);
        $measure = $column->aggregate !== null && ! $count;
        $choice = $column->aggregate === null && $column->role === ReportColumn::GROUP
            && ($column->field?->bucket !== null || $column->field?->type() === FieldType::Select);

        return [
            'key' => $column->key,
            'label' => $column->label,
            'level' => match (true) {
                $count, $measure => DataLevel::Statistics->value,
                $choice => DataLevel::ChoiceValues->value,
                default => DataLevel::Records->value,
            },
            'count' => $count,
            'field_value' => $measure,
        ];
    }

    /**
     * Zeile mit Namen statt Schlüsseln bei Verknüpfungen und Personen (wie die Ergebnisseite).
     *
     * @param  array<string, mixed>  $row
     * @param  list<ReportColumn>  $columns
     * @return array<string, mixed>
     */
    private static function row(array $row, array $columns): array
    {
        $cells = [];

        foreach ($columns as $column) {
            $value = $row[$column->key] ?? null;

            if ($column->aggregate === null && $column->display !== null && $value !== null) {
                $value = $column->display[(string) $value] ?? $value;
            }

            $cells[$column->key] = is_scalar($value) || $value === null ? $value : (string) json_encode($value);
        }

        return $cells;
    }

    /**
     * Auswertung der App per Schlüssel.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException mit Code commands.unknown_report
     */
    private function report(array $input, CommandContext $context): Report
    {
        $report = Report::query()->keyed($input['report'])->where('app_id', $context->appId)->first();

        return $report ?? throw new BusinessRuleException(__('commands.errors.unknown_report', ['report' => (string) $input['report']]), 'commands.unknown_report');
    }
}
