<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\RowAccess\RowFilter;
use App\DynamicData\RowAccess\SnapshotSources;
use App\DynamicData\Schema\FieldType;
use App\ExternalData\Snapshots\SnapshotService;
use App\Models\CustomTable;
use App\Reports\Dialects\QueryDialect;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Baut aus einer aufgelösten Auswertung die Abfrage – ausschließlich mit dem Query Builder
 * und gebundenen Werten; nur Datums-Stufen und „enthält“ kommen aus dem Dialekt.
 *
 * Verknüpfte Tabellen werden per LEFT JOIN zur übergeordneten Tabelle angehängt, gelöschte
 * Datensätze zählen nie mit (auch nicht als übergeordneter Datensatz). Angebundene Tabellen
 * kommen aus ihrem Datenstand (Kopie mit _snapshot), verknüpft über ihren Schlüssel.
 *
 * Zeilenrechte (B-020 Z2c, ARCHITECTURE Nr. 37): jede beteiligte Tabelle mit der Einschränkung der Person
 * (RowFilter), bei der Basis im WHERE, bei Joins in der ON-Bedingung – ein nicht sichtbarer Master ergibt leere
 * Spalten, die Zeile bleibt; Summen, Gruppen und Kreuztabellen rechnen damit nur über Sichtbares. Ausgenommen sind
 * Tabellen anderer Apps hinter einer Schnittstelle (bis Z5 ungefiltert, ROW_ACCESS.md Frage 3) und Joins, die nur die
 * Bezeichnung eines Verknüpfungsfelds holen (wie in der Liste angezeigt, Frage 1). Datenstände: Z2c-c.
 *
 * Werte der Kind-Datensätze (B-239, Nr. 74): je Spalte eine korrelierte Unterabfrage auf die Kind-Tabelle (nicht gelöscht,
 * Zeilenrechte der Person) mit ihren eigenen Verknüpfungen, zu einem Text zusammengefasst im Dialekt – kein Join der
 * Hauptabfrage, darum keine Vervielfachung, auch nicht bei mehreren Kind-Tabellen.
 */
final class ReportQuery
{
    /**
     * SQL-Ausdruck hinter jedem Alias der Ausgabe, für „ist leer“ beim Sortieren auf MySQL und MariaDB (B-242).
     *
     * @var array<string, string>
     */
    private array $selected = [];

    public function __construct(private readonly DynamicDataNamespace $namespace) {}

    /** Zeilenrechte anwenden; aus nur für eine Auswertung mit deklarierter Wirkung (B-142 P4.2, Nr. 49, 92). */
    private bool $rowAccess = true;

    /**
     * @param  int|null  $userId  die Person, die die Auswertung ausführt (Filter „bin ich“)
     * @param  bool  $rowAccess  false: ohne Zeilenrechte (`report.run` eines Laufs für alle, ReportRunner::runDeclared())
     */
    public function build(ResolvedReport $report, QueryDialect $dialect, ?int $userId = null, bool $rowAccess = true): Builder
    {
        $this->selected = [];
        $this->rowAccess = $rowAccess;
        $connection = $this->namespace->connection();
        $sources = new SnapshotSources($report->snapshots);
        $query = $connection->table($this->source($report, $report->base).' as t0');
        $this->current($query, $report, $report->base, 't0', $sources);

        foreach ($report->joins as $join) {
            $query->leftJoin($this->source($report, $join['table']).' as '.$join['alias'], function (JoinClause $on) use ($join, $report, $sources): void {
                $on->on($join['alias'].'.'.$join['key'], '=', $join['parent'].'.'.$join['relation']->name);
                $this->current($on, $report, $join['table'], $join['alias'], ($join['display'] ?? false) ? null : $sources);
            });
        }

        $definition = $report->definition;

        if ($definition->isGrouped()) {
            $this->grouped($query, $report, $dialect);
        } else {
            foreach ($definition->shownKeys() as $key) {
                // Berechnete Listenspalte: Formel je Datensatz.
                if (($expression = $definition->expression($key)) !== null) {
                    $query->addSelect(DB::raw(($this->selected[$key] = $this->formula($query, $report, $expression['expr'], $dialect)).' as '.$this->wrap($query, $key)));

                    continue;
                }

                if ($report->field($key)->isChildList()) {
                    $query->selectSub($this->childList($report, $report->field($key), $dialect, $sources), $key);

                    continue;
                }

                $query->addSelect($this->select($query, $this->expression($query, $report->field($key), $dialect), $key));
                $this->selectDisplay($query, $report->field($key), false);
            }

            // Zeitstrahl (B-244): Beginn, Ende, Marke und Farbe auch, wenn sie keine angezeigten Spalten sind.
            foreach (array_diff($definition->ganttKeys(), $definition->shownKeys()) as $key) {
                if (isset($report->fields[$key])) {
                    $query->addSelect($this->select($query, $this->expression($query, $report->field($key), $dialect), $key));
                }
            }

            // Datensatz der Grundtabelle für den Link einer Zeile bzw. eines Balkens (B-244); angebundene Tabellen ohne Link.
            if ($report->snapshot($report->base) === null) {
                $query->addSelect('t0.id as '.ReportResult::RECORD_KEY);
            }
        }

        foreach ($definition->filters as $filter) {
            // Berechnete Listenspalte (B-184): auf den Wert, wie er angezeigt wird (gerundet auf ihre Stellen); mit Ergebnis
            // Datum (B-167) wie ein Datumsfeld.
            if (! $definition->isGrouped() && ($expression = $definition->expression($filter['field'])) !== null) {
                $type = ReportExpression::type($expression['expr'], self::dateTypes($report));
                $sql = $this->formula($query, $report, $expression['expr'], $dialect);

                if ($type === FormulaAnalyzer::NUMBER) {
                    $this->expressionFilter($query, 'ROUND('.$sql.', '.(int) $expression['scale'].')', $filter['op'], $filter['value']);
                } else {
                    $this->expressionFilter($query, $sql, $filter['op'], $filter['value'], $type === FormulaAnalyzer::DATETIME);
                }

                continue;
            }

            $this->filter($query, $report->field($filter['field']), $filter['op'], $filter['value'], $dialect, $userId);
        }

        foreach ($definition->sort as $sort) {
            $this->orderBy($query, $report, $sort['key'], $sort['dir'], $dialect);
        }

        if ($definition->sort === []) {
            $definition->isGrouped()
                ? array_map(fn (string $key) => $this->orderBy($query, $report, $key, 'asc', $dialect), [...$definition->groups, ...$definition->columns])
                : $query->orderBy($report->snapshot($report->base) === null ? 't0.id' : 't0.'.SnapshotService::ROW_COLUMN);
        }

        return $query;
    }

    private function source(ResolvedReport $report, CustomTable $table): string
    {
        return $report->snapshot($table) === null
            ? $this->namespace->qualify($table->name)
            : $this->namespace->qualify(SnapshotService::tableName($table));
    }

    /**
     * Nur gültige Zeilen: nicht gelöscht bzw. aus dem verwendeten Datenstand, und für die Person sichtbar.
     *
     * @param  SnapshotSources|null  $sources  null: ohne Zeilenrechte (reine Bezeichnung eines Verknüpfungsfelds)
     */
    private function current(Builder $query, ResolvedReport $report, CustomTable $table, string $alias, ?SnapshotSources $sources): void
    {
        $snapshot = $report->snapshot($table);
        $snapshot === null
            ? $query->whereNull($alias.'.deleted_at')
            : $query->where($alias.'.'.SnapshotService::SNAPSHOT_COLUMN, $snapshot->id);

        if ($this->rowAccess && $sources !== null && ! in_array((int) $table->id, $report->interfaces, true)) {
            RowFilter::apply($query, $table, $alias, $sources);
        }
    }

    /**
     * Unterabfrage der Werte aus Kind-Datensätzen eines Datensatzes der Grundtabelle (B-239): Kind-Tabelle über ihr
     * Verknüpfungsfeld auf t0, Verknüpfungen ab dort wie in der Hauptabfrage (LEFT JOIN, Papierkorb, Zeilenrechte; reine
     * Bezeichnungen ohne Zeilenrechte), ein Verknüpfungsfeld als Wert mit seinen Anzeigefeldern.
     */
    private function childList(ResolvedReport $report, ResolvedField $field, QueryDialect $dialect, SnapshotSources $sources): Builder
    {
        $child = $field->child;
        $sub = $this->namespace->connection()->table($this->source($report, $child->table).' as '.$child->alias);
        $this->current($sub, $report, $child->table, $child->alias, $sources);
        $sub->whereColumn($child->alias.'.'.$child->via->name, '=', 't0.'.($report->base->keyColumn() ?? 'id'));

        foreach ($child->joins as $join) {
            $sub->leftJoin($this->source($report, $join['table']).' as '.$join['alias'], function (JoinClause $on) use ($join, $report, $sources): void {
                $on->on($join['alias'].'.'.$join['key'], '=', $join['parent'].'.'.$join['relation']->name);
                $this->current($on, $report, $join['table'], $join['alias'], ($join['display'] ?? false) ? null : $sources);
            });
        }

        $value = $field->display === null
            ? $this->wrap($sub, $field->column())
            : $dialect->listParts(array_map(fn (string $column): string => $this->wrap($sub, $field->display['alias'].'.'.$column), $field->display['columns']));

        return $sub->select($dialect->listAggregate($value, $value));
    }

    private function grouped(Builder $query, ResolvedReport $report, QueryDialect $dialect): void
    {
        $definition = $report->definition;

        foreach ([...$definition->groups, ...$definition->columns] as $key) {
            $expression = $this->expression($query, $report->field($key), $dialect);
            $query->addSelect($this->select($query, $expression, $key))->groupBy($expression);
            // MySQL (only_full_group_by) erkennt einen Gruppierungsausdruck in „(…) is null“ nicht wieder; max() ist je Gruppe derselbe Wert.
            $this->selected[$key] = 'max('.$this->selected[$key].')';
            $this->selectDisplay($query, $report->field($key), true);
        }

        $sql = [];

        foreach ($definition->measures as $measure) {
            if ($measure['agg'] !== ReportDefinition::CALC) {
                $sql[$measure['key']] = $this->measureSql($query, $report, $measure, $dialect);
            }
        }

        foreach ($definition->measures as $measure) {
            // Kennzahl aus Werten: dieselben Zusammenfassungen noch einmal eingesetzt (Aliasse sind in SELECT nicht nutzbar),
            // gruppierte Felder als Spalte (sie stehen im GROUP BY).
            $expression = $measure['agg'] === ReportDefinition::CALC
                ? ReportExpression::sql((array) $measure['calc'], fn (string $key): string => isset($sql[$key]) ? '('.$sql[$key].')' : $this->wrap($query, $report->field($key)->column()), $dialect)
                : $sql[$measure['key']];
            $query->addSelect(DB::raw(($this->selected[$measure['key']] = $expression).' as '.$this->wrap($query, $measure['key'])));
        }
    }

    /** @param  array<string, mixed>  $measure */
    private function measureSql(Builder $query, ResolvedReport $report, array $measure, QueryDialect $dialect): string
    {
        if (isset($measure['expr'])) {
            return $measure['agg'].'('.$this->formula($query, $report, (array) $measure['expr'], $dialect).')';
        }

        $column = $measure['field'] === null ? null : $this->wrap($query, $report->field($measure['field'])->column());

        return match ($measure['agg']) {
            'count' => 'count('.($column ?? '*').')',
            'count_distinct' => "count(distinct {$column})",
            default => "{$measure['agg']}({$column})",
        };
    }

    /**
     * Geprüfte Formel als SQL (Spalten gekapselt, Zahlen geprüft, Division ohne Fehler bei 0).
     *
     * @param  array<string, mixed>  $expr
     */
    private function formula(Builder $query, ResolvedReport $report, array $expr, QueryDialect $dialect): string
    {
        return ReportExpression::sql($expr, fn (string $key): string => $this->wrap($query, $report->field($key)->column()), $dialect, self::dateTypes($report));
    }

    /**
     * Feldschlüssel → 'date', 'datetime' oder null: Datumsfelder einer Formel (B-167).
     *
     * @return Closure(string): (string|null)
     */
    public static function dateTypes(ResolvedReport $report): Closure
    {
        return static fn (string $key): ?string => isset($report->fields[$key]) ? $report->field($key)->formulaDateType() : null;
    }

    /** Anzeigefelder eines Verknüpfungsfelds mitlesen (bei Gruppen mitgruppiert; sie hängen am Schlüssel). */
    private function selectDisplay(Builder $query, ResolvedField $field, bool $grouped): void
    {
        foreach ($field->displayKeys() as $i => $alias) {
            $column = $field->display['alias'].'.'.$field->display['columns'][$i];
            $query->addSelect($column.' as '.$alias);
            $this->selected[$alias] = $this->wrap($query, $column);

            if ($grouped) {
                $query->groupBy($column);
            }
        }
    }

    /**
     * Sortierung; Verknüpfungsfelder nach dem angezeigten Namen, bei Gleichstand nach dem Schlüssel. Leere Werte stehen
     * auf- wie absteigend am Ende (B-242, Nr. 73).
     */
    private function orderBy(Builder $query, ResolvedReport $report, string $key, string $dir, QueryDialect $dialect): void
    {
        $field = $report->fields[$key] ?? null;
        $dir = $dir === 'desc' ? 'desc' : 'asc';

        // Werte der Kind-Datensätze (B-239): nach dem zusammengefassten Text, die Anzeige steckt schon darin.
        foreach ($field?->isChildList() ? [] : ($field?->displayKeys() ?? []) as $alias) {
            $dialect->orderByEmptyLast($query, $alias, $dir, $this->selected[$alias] ?? null);
        }

        $dialect->orderByEmptyLast($query, $key, $dir, $this->selected[$key] ?? null);
    }

    private function expression(Builder $query, ResolvedField $field, QueryDialect $dialect): Expression|string
    {
        return $field->bucket !== null
            ? $dialect->dateBucket($this->wrap($query, $field->column()), $field->bucket)
            : $field->column();
    }

    private function select(Builder $query, Expression|string $expression, string $key): Expression|string
    {
        $this->selected[$key] = is_string($expression) ? $this->wrap($query, $expression) : (string) $expression->getValue($query->getGrammar());

        return is_string($expression)
            ? $expression.' as '.$key
            : DB::raw($expression->getValue($query->getGrammar()).' as '.$this->wrap($query, $key));
    }

    private function wrap(Builder $query, string $column): string
    {
        return $query->getGrammar()->wrap($column);
    }

    private function filter(Builder $query, ResolvedField $field, string $op, mixed $value, QueryDialect $dialect, ?int $userId = null): void
    {
        $column = $field->column();
        $kind = DefinitionResolver::kind($field);
        $dateTime = $field->type() === FieldType::DateTime;

        match ($op) {
            'is_empty' => $query->where(fn (Builder $q) => $kind === 'text' ? $q->whereNull($column)->orWhere($column, '') : $q->whereNull($column)),
            'not_empty' => $kind === 'text' ? $query->whereNotNull($column)->where($column, '<>', '') : $query->whereNotNull($column),
            // Ohne Person (Aufruf im Hintergrund) trifft „bin ich“ nichts.
            'is_me' => $userId === null ? $query->whereIn($column, []) : $query->where($column, $userId),
            'is_true' => $query->where($column, true),
            'is_false' => $query->where($column, false),
            'contains' => $dialect->whereLike($query, $column, '%'.$this->escapeLike((string) $value).'%'),
            'starts_with' => $dialect->whereLike($query, $column, $this->escapeLike((string) $value).'%'),
            'in' => $query->whereIn($column, array_values((array) $value)),
            'neq' => $query->where(fn (Builder $q) => $q->where($column, '<>', $this->value($kind, $value))->orWhereNull($column)),
            default => $kind === 'date'
                ? $this->dateFilter($query, $column, $op, $value, $dateTime)
                : $this->compare($query, $column, $op, $value, $kind),
        };
    }

    /** @param  bool|null  $dateTime  Ergebnis Datum (B-167): false = Datum, true = Datum und Uhrzeit; null = Zahl */
    private function expressionFilter(Builder $query, string $sql, string $op, mixed $value, ?bool $dateTime = null): void
    {
        $expression = DB::raw($sql);
        $number = static fn (mixed $v): int|float => is_numeric($v) ? $v + 0 : 0;

        if ($dateTime !== null && ! in_array($op, ['is_empty', 'not_empty'], true)) {
            $this->dateFilter($query, $expression, $op, $value, $dateTime);

            return;
        }

        match ($op) {
            'is_empty' => $query->whereNull($expression),
            'not_empty' => $query->whereNotNull($expression),
            'between' => $query->whereBetween($expression, array_map($number, array_values((array) $value))),
            // Wie bei Zahlenfeldern: „ungleich“ schliesst leere Werte ein.
            'neq' => $query->where(fn (Builder $q) => $q->where($expression, '<>', $number($value))->orWhereNull($expression)),
            default => $query->where($expression, self::OPERATORS[$op], $number($value)),
        };
    }

    private function compare(Builder $query, string $column, string $op, mixed $value, string $kind): void
    {
        match ($op) {
            'between' => $query->whereBetween($column, array_map(fn (mixed $v): mixed => $this->value($kind, $v), array_values((array) $value))),
            default => $query->where($column, self::OPERATORS[$op], $this->value($kind, $value)),
        };
    }

    /**
     * Datumsfilter als halboffene Bereiche [von, bis), damit „gleich 01.03.“ bei Datum und Uhrzeit
     * den ganzen Tag trifft.
     */
    private function dateFilter(Builder $query, string|Expression $column, string $op, mixed $value, bool $dateTime): void
    {
        $today = CarbonImmutable::today();
        $day = fn (mixed $v): CarbonImmutable => CarbonImmutable::parse((string) $v)->startOfDay();

        [$from, $until] = match ($op) {
            'eq' => [$day($value), $day($value)->addDay()],
            'gt' => [$day($value)->addDay(), null],
            'gte' => [$day($value), null],
            'lt' => [null, $day($value)],
            'lte' => [null, $day($value)->addDay()],
            'between' => [$day(array_values((array) $value)[0]), $day(array_values((array) $value)[1])->addDay()],
            'today' => [$today, $today->addDay()],
            // Bis bzw. ab heute (B-167): bei jeder Ausführung neu, heute eingeschlossen.
            'until_today' => [null, $today->addDay()],
            'from_today' => [$today, null],
            // Wochen von Montag bis Sonntag (B-167).
            'this_week' => [$today->startOfWeek(CarbonInterface::MONDAY), $today->startOfWeek(CarbonInterface::MONDAY)->addWeek()],
            'last_week' => [$today->startOfWeek(CarbonInterface::MONDAY)->subWeek(), $today->startOfWeek(CarbonInterface::MONDAY)],
            'next_week' => [$today->startOfWeek(CarbonInterface::MONDAY)->addWeek(), $today->startOfWeek(CarbonInterface::MONDAY)->addWeeks(2)],
            'this_month' => [$today->startOfMonth(), $today->startOfMonth()->addMonth()],
            'next_month' => [$today->startOfMonth()->addMonth(), $today->startOfMonth()->addMonths(2)],
            'last_month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()],
            'this_year' => [$today->startOfYear(), $today->startOfYear()->addYear()],
            'last_year' => [$today->startOfYear()->subYear(), $today->startOfYear()],
            'next_year' => [$today->startOfYear()->addYear(), $today->startOfYear()->addYears(2)],
            'last_days' => [$today->subDays((int) $value - 1), $today->addDay()],
            // Gegenstück zu last_days: heute und die folgenden N − 1 Tage.
            'next_days' => [$today, $today->addDays((int) $value)],
            default => [null, null],
        };

        $format = $dateTime ? 'Y-m-d H:i:s' : 'Y-m-d';

        if ($from !== null) {
            $query->where($column, '>=', $from->format($format));
        }

        if ($until !== null) {
            $query->where($column, '<', $until->format($format));
        }
    }

    private const array OPERATORS = ['eq' => '=', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='];

    private function value(string $kind, mixed $value): mixed
    {
        return match ($kind) {
            'number', 'relation', 'person' => is_numeric($value) ? $value + 0 : $value,
            default => (string) $value,
        };
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
