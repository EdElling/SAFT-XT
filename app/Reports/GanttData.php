<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Schema\FieldType;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Zeitstrahl (Gantt, B-244) aus dem Ergebnis einer Liste: PHP rechnet die Lage jedes Balkens (Anfang und Breite in % des
 * Ausschnitts), das Blade zeichnet nur. Die Zeilen folgen der Sortierung der Auswertung; angezeigt wird tageweise.
 *
 * - Ausschnitt: vom frühesten bis zum spätesten Datum (Beginn, Ende, Marke; bei offenen Balken auch heute), auf das
 *   Raster ausgedehnt; ein anderer Beginn lässt sich wählen.
 * - Lücken: ohne Beginn und Ende sowie Ende vor Beginn in die Liste unter dem Diagramm; nur Beginn = offener Balken bis
 *   heute (liegt der Beginn nach heute, bis zum Ende des Ausschnitts); nur Ende = Marke am Ende.
 * - Marke: Raute; endet der Balken danach, ist er überfällig.
 */
final class GanttData
{
    /** Farbe ohne Farbfeld bzw. für Zeilen ohne Wert im Farbfeld. */
    public const string DEFAULT_COLOR = '#4f46e5';

    public const string EMPTY_COLOR = '#64748b';

    public function __construct(private readonly ValueFormatter $formatter) {}

    /**
     * @param  string|null  $scale  Raster der Ansicht (sonst Vorgabe der Definition)
     * @param  string|null  $from  anderer Beginn des Ausschnitts (Y-m-d)
     * @param  (Closure(int|string): ?string)|null  $link  URL des Datensatzes zur ID der Grundtabelle
     * @return array{scale: string, from: string, to: string, auto_from: string, ticks: list<array{left: float, width: float, label: string}>, weekends: list<array{left: float, width: float}>, today: float|null, rows: list<array<string, mixed>>, undated: list<array<string, mixed>>, legend: list<array{value: string, label: string, color: string}>}|null
     */
    public function build(ReportResult $result, ?string $scale = null, ?string $from = null, ?Closure $link = null, ?CarbonImmutable $today = null): ?array
    {
        $gantt = $result->report->definition->gantt();

        if ($gantt === null || $gantt['start'] === null || $gantt['end'] === null) {
            return null;
        }

        $scale = in_array($scale, ReportDefinition::GANTT_SCALES, true) ? $scale : $gantt['scale'];
        $today = ($today ?? CarbonImmutable::today())->startOfDay();
        $colors = $this->colors($result, $gantt);
        $colorColumn = $gantt['color'] === null ? null : $result->fieldColumn($gantt['color']);
        $label = $this->labelOf($result);

        $items = [];
        $undated = [];

        foreach ($result->rows as $i => $row) {
            $start = self::date($row[$gantt['start']] ?? null);
            $end = self::date($row[$gantt['end']] ?? null);
            $marker = $gantt['marker'] === null ? null : self::date($row[$gantt['marker']] ?? null);
            $url = $link !== null && isset($result->recordIds[$i]) ? $link($result->recordIds[$i]) : null;

            if (($start === null && $end === null) || ($start !== null && $end !== null && $end->lt($start))) {
                $undated[] = ['row' => $row, 'url' => $url, 'label' => $label($row), 'check' => $start !== null];

                continue;
            }

            $colorValue = $gantt['color'] === null ? null : self::colorKey($row[$gantt['color']] ?? null);

            $items[] = [
                'row' => $row,
                'url' => $url,
                'label' => $label($row),
                'start' => $start,
                'end' => $end,
                'marker' => $marker,
                'color' => $gantt['color'] === null ? self::DEFAULT_COLOR : ($colors[$colorValue ?? ''] ?? self::EMPTY_COLOR),
                'color_label' => $colorColumn === null ? null : ($this->formatter->format($row[$gantt['color']] ?? null, $colorColumn) ?: __('reports.ui.empty_value')),
            ];
        }

        [$autoFrom, $autoTo] = $this->window($items, $today);
        $windowFrom = self::periodStart($from !== null && ($chosen = self::date($from)) !== null ? $chosen : $autoFrom, $scale);
        $windowTo = self::periodEnd($autoTo->gte($windowFrom) ? $autoTo : $windowFrom, $scale);
        $days = (int) $windowFrom->diffInDays($windowTo) + 1;
        $percent = static fn (CarbonImmutable $day): float => round(max(0, min($days, $windowFrom->diffInDays($day, false))) / $days * 100, 4);

        $rows = array_map(function (array $item) use ($percent, $windowFrom, $windowTo, $today): array {
            $open = $item['end'] === null && $item['start'] !== null;
            $start = $item['start'];
            $end = $open ? ($today->gte($start) ? $today : $windowTo) : $item['end'];
            $bar = null;

            if ($start !== null && $end->gte($windowFrom) && $start->lte($windowTo)) {
                $left = $percent($start);
                $bar = [
                    'left' => $left,
                    'width' => max(0.2, $percent($end->addDay()) - $left),
                    'open' => $open,
                    'clipped_start' => $start->lt($windowFrom),
                    'clipped_end' => $end->gt($windowTo),
                ];
            }

            $endMark = $start === null && $item['end'] !== null && $item['end']->between($windowFrom, $windowTo) ? $percent($item['end']) : null;
            $marker = $item['marker'] !== null && $item['marker']->between($windowFrom, $windowTo) ? $percent($item['marker']) : null;
            $overdue = $item['marker'] !== null && $start !== null && $end->gt($item['marker']);

            return [
                'row' => $item['row'],
                'url' => $item['url'],
                'label' => $item['label'],
                'color' => $item['color'],
                'color_label' => $item['color_label'],
                'bar' => $bar,
                'end_mark' => $endMark,
                'marker' => $marker,
                'overdue' => $overdue,
                'title' => $this->title($item, $open),
            ];
        }, $items);

        return [
            'scale' => $scale,
            'from' => $windowFrom->toDateString(),
            'to' => $windowTo->toDateString(),
            'auto_from' => self::periodStart($autoFrom, $scale)->toDateString(),
            'ticks' => $this->ticks($windowFrom, $windowTo, $scale, $percent),
            'weekends' => $scale === 'week' ? $this->weekends($windowFrom, $windowTo, $percent) : [],
            'today' => $today->between($windowFrom, $windowTo) ? $percent($today) : null,
            'rows' => $rows,
            'undated' => $undated,
            'legend' => $colorColumn === null ? [] : $this->legend($result, $gantt, $colors, $colorColumn),
        ];
    }

    /**
     * Farbe je Wert des Farbfelds: gewählte Farbe, sonst die nächste freie aus der Palette in der Reihenfolge der Werte
     * (bei einem Auswahlfeld in der Reihenfolge der Optionen).
     *
     * @param  array{color: string|null, colors: array<string, string>}  $gantt
     * @return array<string, string>
     */
    private function colors(ReportResult $result, array $gantt): array
    {
        if ($gantt['color'] === null) {
            return [];
        }

        $colors = $gantt['colors'];
        $used = array_values($colors);
        $free = array_values(array_diff(ChartData::PALETTE, $used));
        $next = 0;

        foreach (self::values($result, $gantt['color']) as $value) {
            if (! isset($colors[$value])) {
                $colors[$value] = $free[$next % max(1, count($free))] ?? ChartData::color($next);
                $next++;
            }
        }

        return $colors;
    }

    /**
     * Vorkommende Werte des Farbfelds (ohne leere), Auswahlfelder in der Reihenfolge ihrer Optionen.
     *
     * @return list<string>
     */
    public static function values(ReportResult $result, string $key): array
    {
        $present = [];

        foreach ($result->rows as $row) {
            $value = self::colorKey($row[$key] ?? null);

            if ($value !== null) {
                $present[$value] = true;
            }
        }

        $options = array_map(
            static fn (array $o): string => (string) $o['value'],
            array_filter((array) ($result->fieldColumn($key)?->field?->field->optionsArray()['options'] ?? []), static fn (mixed $o): bool => is_array($o) && isset($o['value'])),
        );
        $ordered = array_values(array_filter($options, static fn (string $v): bool => isset($present[$v])));
        $rest = array_diff(array_keys($present), $ordered);
        sort($rest);

        return [...$ordered, ...array_map('strval', $rest)];
    }

    /** Wert des Farbfelds als Schlüssel der Farbzuordnung (ja/nein als 1/0). */
    public static function colorKey(mixed $value): ?string
    {
        return match (true) {
            $value === null || $value === '' => null,
            is_bool($value) => $value ? '1' : '0',
            is_float($value) && floor($value) === $value => (string) (int) $value,
            default => (string) $value,
        };
    }

    /**
     * @param  array{color: string|null}  $gantt
     * @param  array<string, string>  $colors
     * @return list<array{value: string, label: string, color: string}>
     */
    private function legend(ReportResult $result, array $gantt, array $colors, ReportColumn $column): array
    {
        $legend = [];

        foreach (self::values($result, (string) $gantt['color']) as $value) {
            $raw = $column->type() === FieldType::Boolean ? $value === '1' : $value;
            $legend[] = ['value' => $value, 'label' => $this->formatter->format($raw, $column), 'color' => $colors[$value]];
        }

        return $legend;
    }

    /**
     * Bezeichnung einer Zeile: die erste angezeigte Spalte, die kein Datum ist (sonst die erste).
     *
     * @return Closure(array<string, mixed>): string
     */
    private function labelOf(ReportResult $result): Closure
    {
        $columns = array_values(array_filter($result->columns, static fn (ReportColumn $c): bool => ! in_array($c->type(), [FieldType::Date, FieldType::DateTime], true)));
        $column = $columns[0] ?? ($result->columns[0] ?? null);

        return fn (array $row): string => $column === null ? '' : $this->formatter->format($row[$column->key] ?? null, $column);
    }

    /** @param  array<string, mixed>  $item */
    private function title(array $item, bool $open): string
    {
        $date = static fn (?CarbonImmutable $d): string => $d?->isoFormat('L') ?? '…';
        $text = $item['label'].': '.$date($item['start']).' – '.($open ? __('reports.gantt.open') : $date($item['end']));

        if ($item['marker'] !== null) {
            $text .= ' · '.__('reports.gantt.roles.marker').' '.$date($item['marker']);
        }

        return $item['color_label'] === null ? $text : $text.' · '.$item['color_label'];
    }

    /**
     * Frühestes und spätestes Datum der Balken und Marken; ohne Daten der laufende Monat.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function window(array $items, CarbonImmutable $today): array
    {
        $dates = [];

        foreach ($items as $item) {
            foreach (['start', 'end', 'marker'] as $role) {
                if ($item[$role] !== null) {
                    $dates[] = $item[$role];
                }
            }

            if ($item['end'] === null && $item['start'] !== null && $today->gte($item['start'])) {
                $dates[] = $today;
            }
        }

        if ($dates === []) {
            return [$today->startOfMonth(), $today->endOfMonth()->startOfDay()];
        }

        usort($dates, static fn (CarbonImmutable $a, CarbonImmutable $b): int => $a <=> $b);

        return [$dates[0], $dates[count($dates) - 1]];
    }

    public static function periodStart(CarbonImmutable $day, string $scale): CarbonImmutable
    {
        return match ($scale) {
            'week' => $day->startOfWeek(CarbonImmutable::MONDAY)->startOfDay(),
            'quarter' => $day->firstOfQuarter()->startOfDay(),
            default => $day->startOfMonth()->startOfDay(),
        };
    }

    public static function periodEnd(CarbonImmutable $day, string $scale): CarbonImmutable
    {
        return match ($scale) {
            'week' => $day->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay(),
            'quarter' => $day->lastOfQuarter()->startOfDay(),
            default => $day->endOfMonth()->startOfDay(),
        };
    }

    /**
     * Felder der Achse: je Woche, Monat oder Quartal Anfang, Breite und Beschriftung.
     *
     * @param  Closure(CarbonImmutable): float  $percent
     * @return list<array{left: float, width: float, label: string}>
     */
    private function ticks(CarbonImmutable $from, CarbonImmutable $to, string $scale, Closure $percent): array
    {
        $ticks = [];
        $locale = app()->getLocale();

        for ($day = $from; $day->lte($to); $day = self::periodEnd($day, $scale)->addDay()) {
            $next = self::periodEnd($day, $scale)->addDay();
            $label = match ($scale) {
                'week' => __('reports.gantt.week_tick', ['week' => $day->isoWeek(), 'date' => $day->locale($locale)->isoFormat('D. MMM')]),
                'quarter' => __('reports.gantt.quarter_tick', ['quarter' => $day->quarter, 'year' => $day->year]),
                default => $day->locale($locale)->isoFormat($day->month === 1 || $day->eq($from) ? 'MMM YYYY' : 'MMM'),
            };
            $ticks[] = ['left' => $percent($day), 'width' => round($percent($next) - $percent($day), 4), 'label' => $label];
        }

        return $ticks;
    }

    /**
     * Wochenenden (Samstag und Sonntag) im Wochenraster.
     *
     * @param  Closure(CarbonImmutable): float  $percent
     * @return list<array{left: float, width: float}>
     */
    private function weekends(CarbonImmutable $from, CarbonImmutable $to, Closure $percent): array
    {
        $weekends = [];

        for ($saturday = $from->next(CarbonImmutable::SATURDAY)->startOfDay(); $saturday->lte($to); $saturday = $saturday->addWeek()) {
            $weekends[] = ['left' => $percent($saturday), 'width' => round($percent($saturday->addDays(2)) - $percent($saturday), 4)];
        }

        return $weekends;
    }

    /** Datum (Datum/Zeit wird tageweise angezeigt) oder null. */
    public static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10)) ?: null;
    }
}
