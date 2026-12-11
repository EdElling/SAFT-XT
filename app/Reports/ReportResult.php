<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\RelationDisplay;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\UserNames;
use App\ExternalData\TableConnectorService;
use App\Reports\Dialects\QueryDialect;

/**
 * Ergebnis einer Auswertung: Spalten und Zeilen mit einheitlichen PHP-Werten (Zahlen als
 * int/float, Ja/Nein als bool, sonst Text) – unabhängig davon, was die Datenbank liefert.
 */
final readonly class ReportResult
{
    /** Spalte der Datensatz-ID der Grundtabelle in der Abfrage einer Liste (Link, B-244); landet in recordIds, nicht in den Zeilen. */
    public const string RECORD_KEY = '__record';

    /**
     * @param  list<ReportColumn>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, int|string>  $recordIds  Zeile => ID des Datensatzes der Grundtabelle (nur Listen ohne Datenstand)
     */
    public function __construct(
        public ResolvedReport $report,
        public array $columns,
        public array $rows,
        public bool $truncated,
        public array $recordIds = [],
    ) {}

    /** @param  iterable<object|array<string, mixed>>  $records */
    public static function from(ResolvedReport $report, iterable $records, bool $truncated): self
    {
        $columns = self::columnsOf($report);
        $rows = [];
        $recordIds = [];
        $displays = [];
        // Felder nur für den Zeitstrahl (B-244): in den Zeilen, aber keine Spalten (Tabelle und Export bleiben gleich).
        $extras = $report->definition->isGrouped() ? [] : array_map(
            static fn (string $key): ReportColumn => new ReportColumn($key, $report->field($key)->label, ReportColumn::FIELD, $report->field($key)),
            array_values(array_filter(array_diff($report->definition->ganttKeys(), $report->definition->shownKeys()), static fn (string $key): bool => isset($report->fields[$key]))),
        );

        foreach ($records as $record) {
            $record = (array) $record;
            $row = [];

            foreach ($columns as $column) {
                // Werte der Kind-Datensätze (B-239): ein Text, schon formatiert.
                if ($column->aggregate === null && $column->field?->isChildList()) {
                    $row[$column->key] = self::listText($record[$column->key] ?? null, $column->field);

                    continue;
                }

                $row[$column->key] = self::normalize($record[$column->key] ?? null, $column);

                // Verknüpfungsfeld: Name aus den Anzeigefeldern; der Wert bleibt der Schlüssel (Gruppen, Kreuztabelle).
                if ($column->aggregate === null && $column->field?->display !== null && $row[$column->key] !== null) {
                    $displays[$column->key][(string) $row[$column->key]] = RelationDisplay::compose(
                        array_map(fn (string $alias): mixed => $record[$alias] ?? null, $column->field->displayKeys()),
                        $column->field->display['separator'],
                    ) ?? (string) $row[$column->key];
                }

                // Angelegt/geändert von (B-183): Name zur Benutzer-ID. Die Benutzer liegen auf der Hauptverbindung,
                // deshalb nach der Abfrage und nicht als Verknüpfung (einmal je Anfrage, UserNames).
                if ($column->aggregate === null && $column->field?->isPerson() && $row[$column->key] !== null) {
                    $displays[$column->key][(string) $row[$column->key]] ??= (string) app(UserNames::class)->name($row[$column->key]);
                }
            }

            foreach ($extras as $column) {
                $row[$column->key] = self::normalize($record[$column->key] ?? null, $column);
            }

            if (isset($record[self::RECORD_KEY])) {
                $recordIds[count($rows)] = $record[self::RECORD_KEY];
            }

            $rows[] = $row;
        }

        $columns = array_map(
            fn (ReportColumn $column): ReportColumn => $column->aggregate === null && ($column->field?->display !== null || $column->field?->isPerson())
                ? $column->withDisplay($displays[$column->key] ?? [])
                : $column,
            $columns,
        );

        // Listen werden nicht umsortiert (sortByPersonNames nur bei Gruppen), die Zuordnung Zeile => Datensatz bleibt gültig.
        return new self($report, $columns, $truncated ? $rows : self::sortByPersonNames($report, $rows, $displays), $truncated, $recordIds);
    }

    /**
     * Gruppen nach Person: Die Datenbank sortiert nach der Benutzer-ID; ein vollständiges Ergebnis wird hier nach dem
     * Namen geordnet. Je Sortierstufe mit einer Person werden die Zeilen, die in den Stufen davor übereinstimmen, stabil
     * nach dem Namen sortiert – die Reihenfolge der übrigen Stufen bleibt die der Datenbank.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, array<string, string>>  $names
     * @return list<array<string, mixed>>
     */
    private static function sortByPersonNames(ResolvedReport $report, array $rows, array $names): array
    {
        $definition = $report->definition;

        if (! $definition->isGrouped()) {
            return $rows;
        }

        $sort = $definition->sort !== []
            ? $definition->sort
            : array_map(static fn (string $key): array => ['key' => $key, 'dir' => 'asc'], [...$definition->groups, ...$definition->columns]);
        $before = [];

        foreach ($sort as $level) {
            $key = $level['key'];

            if (($report->fields[$key] ?? null)?->isPerson() && ! in_array($key, $before, true)) {
                $name = static fn (array $row): string => mb_strtolower($names[$key][(string) ($row[$key] ?? '')] ?? '');
                // Ohne Person (leerer Name) auf- wie absteigend am Ende, wie in der Datenbank (B-242, Nr. 73).
                $compare = static fn (array $a, array $b): int => ($name($a) === '') <=> ($name($b) === '')
                    ?: ($level['dir'] === 'desc' ? $name($b) <=> $name($a) : $name($a) <=> $name($b));
                $sorted = [];
                $run = [];

                foreach ($rows as $row) {
                    if ($run !== [] && array_intersect_key($row, array_flip($before)) != array_intersect_key($run[0], array_flip($before))) {
                        usort($run, $compare);
                        $sorted = [...$sorted, ...$run];
                        $run = [];
                    }

                    $run[] = $row;
                }

                usort($run, $compare);
                $rows = [...$sorted, ...$run];
            }

            $before[] = $key;
        }

        return $rows;
    }

    /**
     * Spalte zu einem Feld der Auswertung, auch wenn sie nicht angezeigt wird (Zeitstrahl, B-244).
     */
    public function fieldColumn(string $key): ?ReportColumn
    {
        return $this->column($key) ?? (isset($this->report->fields[$key])
            ? new ReportColumn($key, $this->report->field($key)->label, ReportColumn::FIELD, $this->report->field($key))
            : null);
    }

    public function column(string $key): ?ReportColumn
    {
        foreach ($this->columns as $column) {
            if ($column->key === $key) {
                return $column;
            }
        }

        return null;
    }

    /** Kreuztabelle, wenn die Auswertung ein Spaltenfeld hat. */
    public function crossTab(): ?CrossTab
    {
        return $this->report->definition->columns === [] ? null : CrossTab::from($this);
    }

    /**
     * Wertetyp einer Formel mit Ergebnis Datum (B-167); null bei einer Zahl.
     *
     * @param  array<string, mixed>  $expr
     */
    private static function computedType(ResolvedReport $report, array $expr): ?FieldType
    {
        return match (ReportExpression::type($expr, ReportQuery::dateTypes($report))) {
            FormulaAnalyzer::DATE => FieldType::Date,
            FormulaAnalyzer::DATETIME => FieldType::DateTime,
            default => null,
        };
    }

    /** @return list<ReportColumn> */
    private static function columnsOf(ResolvedReport $report): array
    {
        $definition = $report->definition;

        if (! $definition->isGrouped()) {
            return array_values(array_map(
                fn (string $key): ReportColumn => ($expression = $definition->expression($key)) !== null
                    ? new ReportColumn($key, self::expressionLabel($report, $expression['label'], $expression['expr']), ReportColumn::FIELD, scale: $expression['scale'], computed: true, computedType: self::computedType($report, $expression['expr']))
                    : new ReportColumn($key, $report->field($key)->label, ReportColumn::FIELD, $report->field($key)),
                $definition->shownKeys(),
            ));
        }

        $columns = array_map(
            fn (string $key): ReportColumn => new ReportColumn($key, $report->field($key)->label, ReportColumn::GROUP, $report->field($key)),
            [...$definition->groups, ...$definition->columns],
        );

        $labels = self::measureLabels($report);

        foreach ($definition->measures as $measure) {
            if (isset($measure['expr']) || $measure['agg'] === ReportDefinition::CALC) {
                $columns[] = new ReportColumn($measure['key'], $labels[$measure['key']], ReportColumn::MEASURE, aggregate: $measure['agg'], scale: (int) ($measure['scale'] ?? 2), computed: true,
                    computedType: isset($measure['expr']) ? self::computedType($report, (array) $measure['expr']) : null);

                continue;
            }

            $field = $measure['field'] === null ? null : $report->field($measure['field']);
            $columns[] = new ReportColumn($measure['key'], $labels[$measure['key']], ReportColumn::MEASURE, $field, $measure['agg']);
        }

        return array_values($columns);
    }

    /**
     * Bezeichnung jedes Werts: eigene oder „Summe Betrag“, „Summe [Menge] × [Preis]“; eine Kennzahl aus Werten zeigt
     * ihre Formel mit den Bezeichnungen der übrigen Werte, z. B. „[Budget] ÷ [Anzahl]“.
     *
     * @return array<string, string>
     */
    public static function measureLabels(ResolvedReport $report): array
    {
        $labels = [];

        foreach ([...$report->definition->groups, ...$report->definition->columns] as $key) {
            $labels[$key] = $report->field($key)->label;
        }

        foreach ($report->definition->measures as $measure) {
            if ($measure['agg'] === ReportDefinition::CALC) {
                continue;
            }

            $field = $measure['field'] === null ? null : $report->field($measure['field']);
            $labels[$measure['key']] = $measure['label'] ?? match (true) {
                isset($measure['expr']) => __('reports.measure_label', ['agg' => __('reports.aggregates.'.$measure['agg']), 'field' => self::expressionLabel($report, null, (array) $measure['expr'])]),
                $field === null => __('reports.aggregates.count'),
                default => __('reports.measure_label', ['agg' => __('reports.aggregates.'.$measure['agg']), 'field' => $field->label]),
            };
        }

        foreach ($report->definition->measures as $measure) {
            if ($measure['agg'] === ReportDefinition::CALC) {
                $labels[$measure['key']] = $measure['label'] ?? ReportExpression::text((array) $measure['calc'], fn (string $key): string => $labels[$key] ?? $key);
            }
        }

        return $labels;
    }

    /**
     * Bezeichnung einer Formel: eigene oder die Formel selbst mit den Feldnamen.
     *
     * @param  array<string, mixed>  $expr
     */
    public static function expressionLabel(ResolvedReport $report, ?string $label, array $expr): string
    {
        return $label ?? ReportExpression::text($expr, fn (string $key): string => $report->field($key)->label);
    }

    /**
     * Werte der Kind-Datensätze (B-239, Nr. 74) als Text einer Zelle: jeder Wert wie in einer Spalte formatiert, ohne
     * Wiederholung, in der Reihenfolge der Datenbank (aufsteigend), höchstens reports.list_values Werte, dann „… (+n)“.
     */
    private static function listText(mixed $raw, ResolvedField $field): ?string
    {
        if (! is_scalar($raw) || (string) $raw === '') {
            return null;
        }

        $single = new ReportColumn($field->key, $field->label, ReportColumn::FIELD, $field->withoutChild());
        $formatter = app(ValueFormatter::class);
        $values = [];

        foreach (explode(QueryDialect::LIST_SEPARATOR, (string) $raw) as $value) {
            $text = match (true) {
                $value === '' => null,
                $field->display !== null => RelationDisplay::compose(
                    array_map(static fn (string $part): ?string => $part === '' ? null : $part, explode(QueryDialect::PART_SEPARATOR, $value)),
                    $field->display['separator'],
                ),
                $field->isPerson() => is_numeric($value) ? (string) app(UserNames::class)->name((int) $value) : $value,
                // CAST eines Ja/Nein-Werts: PostgreSQL „true“/„false“, MySQL „1“/„0“.
                $field->type() === FieldType::Boolean => $formatter->format(in_array(strtolower($value), ['1', 't', 'true'], true), $single),
                default => $formatter->format(self::normalize($value, $single), $single),
            };

            if ($text !== null && $text !== '') {
                $values[$text] = true;
            }
        }

        if ($values === []) {
            return null;
        }

        $max = max(1, (int) config('reports.list_values', 20));
        $shown = array_slice(array_keys($values), 0, $max);
        $more = count($values) - count($shown);

        return implode(', ', array_map('strval', $shown)).($more > 0 ? ' '.__('reports.list_more', ['count' => $more]) : '');
    }

    private static function normalize(mixed $value, ReportColumn $column): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($column->type()) {
            FieldType::Integer => is_numeric($value) ? (int) $value : $value,
            FieldType::Relation => is_numeric($value) && TableConnectorService::baseType($column->field->field) === FieldType::Integer ? (int) $value : $value,
            FieldType::Decimal => is_numeric($value) ? (float) $value : $value,
            FieldType::Boolean => (bool) $value,
            default => is_scalar($value) ? (string) $value : $value,
        };
    }
}
