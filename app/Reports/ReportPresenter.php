<?php

declare(strict_types=1);

namespace App\Reports;

use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Models\Report;
use App\Models\User;
use Closure;

/**
 * Bereitet eine Auswertung für die Ansicht auf: Ergebnis oder verständliche Gründe, warum sie
 * nicht läuft (nie eine Fehlerseite), dazu die Diagrammdaten bzw. den Zeitstrahl.
 */
final class ReportPresenter
{
    public function __construct(
        private readonly ReportRunner $runner,
        private readonly ValueFormatter $formatter,
        private readonly ChartData $charts,
        private readonly GanttData $gantts,
    ) {}

    /**
     * @param  string|null  $ganttScale  Raster des Zeitstrahls, wie in der Ansicht gewählt
     * @param  string|null  $ganttFrom  anderer Beginn des Zeitstrahls (Y-m-d)
     * @return array{result: ?ReportResult, problems: list<string>, visual: string, formatter: ValueFormatter, chart: ?array, gantt: ?array, links: array<int, string>}
     */
    public function present(Report|ReportDefinition $report, ?User $user, ?int $limit = null, ?string $ganttScale = null, ?string $ganttFrom = null): array
    {
        $definition = $report instanceof Report ? $report->definitionObject() : $report;
        $visual = (string) ($definition->visual['type'] ?? 'table');
        $result = null;
        $problems = [];

        try {
            $result = $this->runner->run($definition, $user, $limit);
        } catch (InvalidReportException $e) {
            $problems = $e->errors;
        } catch (BusinessRuleException $e) {
            $problems = [$e->getMessage()];
        }

        $chart = $result !== null && $result->rows !== [] && in_array($visual, ['bar', 'line', 'pie'], true)
            ? $this->charts->build($result, $visual)
            : null;
        $link = $result === null ? null : self::recordLink($result);
        $gantt = $result !== null && $visual === 'gantt' ? $this->gantts->build($result, $ganttScale, $ganttFrom, $link) : null;
        $links = [];

        foreach ($link === null ? [] : $result->recordIds as $i => $id) {
            $links[$i] = $link($id);
        }

        return ['result' => $result, 'problems' => $problems, 'visual' => $visual, 'formatter' => $this->formatter, 'chart' => $chart, 'gantt' => $gantt, 'links' => $links];
    }

    /**
     * Link einer Zeile einer Liste auf ihren Datensatz der Grundtabelle (B-244). Die Person darf die Grundtabelle lesen –
     * sonst liefe die Auswertung nicht; angebundene Tabellen (Datenstand) haben keine ID und damit keinen Link.
     *
     * @return (Closure(int|string): string)|null
     */
    private static function recordLink(ReportResult $result): ?Closure
    {
        if ($result->report->definition->isGrouped() || $result->report->snapshot($result->report->base) !== null) {
            return null;
        }

        $table = (string) $result->report->base->name;

        return static fn (int|string $id): string => DynamicDataPage::urlFor($table, $id);
    }
}
