<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Support\AppLocale;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Number;

/**
 * Bedeutung der Vergleiche auf Zahlen und Datumswerte (Operatoren aus DefinitionResolver), eine Stelle für die Filter der
 * Auswertungen (ReportQuery) und der Datenansicht (ComparisonFilter, B-208). Nur Query Builder mit gebundenen Werten.
 */
final class Comparison
{
    /** Grösste Anzahl Tage in „letzte/nächste N Tage“. */
    public const int MAX_DAYS = 3660;

    private const array SYMBOLS = ['eq' => '=', 'neq' => '<>', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='];

    /**
     * Zahl vergleichen. „ungleich“ schliesst leere Werte ein. Eine Ganzzahlspalte bekommt nur Ganzzahlen: PostgreSQL lehnt
     * Brüche und zu grosse Werte ab, darum wird die Bedingung vorher gleichwertig umgeformt.
     *
     * @param  bool  $integer  die Spalte ist eine Ganzzahl
     */
    public static function number(Builder $query, string|Expression $column, string $op, mixed $value, bool $integer = false): void
    {
        if ($op === 'between') {
            [$from, $to] = array_values((array) $value);
            self::number($query, $column, 'gte', $from, $integer);
            self::number($query, $column, 'lte', $to, $integer);

            return;
        }

        if ($op === 'in') {
            $values = array_map(static fn (mixed $v): int|float|string => self::exact($v), array_values((array) $value));
            $query->whereIn($column, $integer ? array_values(array_filter($values, is_int(...))) : $values);

            return;
        }

        $number = self::exact($value);

        if ($integer && ! is_int($number)) {
            self::besideIntegers($query, $column, $op, (float) $number);

            return;
        }

        if ($op === 'neq') {
            $query->where(static fn (Builder $q) => $q->where($column, '<>', $number)->orWhereNull($column));

            return;
        }

        $query->where($column, self::SYMBOLS[$op], $number);
    }

    /**
     * Zeitraum eines Datumsvergleichs als halboffener Bereich [von, bis) ganzer Tage, damit „gleich 01.03.“ bei Datum und
     * Uhrzeit den ganzen Tag trifft. Zeiträume relativ zu heute gelten bei jeder Ausführung neu; heute kommt aus PHP (Nr. 42).
     *
     * @return array{?CarbonImmutable, ?CarbonImmutable}
     */
    public static function period(string $op, mixed $value = null): array
    {
        $today = CarbonImmutable::today();
        $day = static fn (mixed $v): CarbonImmutable => CarbonImmutable::parse((string) $v)->startOfDay();
        // Wochen von Montag bis Sonntag (B-167).
        $week = $today->startOfWeek(CarbonInterface::MONDAY);

        return match ($op) {
            'eq' => [$day($value), $day($value)->addDay()],
            'gt' => [$day($value)->addDay(), null],
            'gte' => [$day($value), null],
            'lt' => [null, $day($value)],
            'lte' => [null, $day($value)->addDay()],
            'between' => [$day(array_values((array) $value)[0]), $day(array_values((array) $value)[1])->addDay()],
            'today' => [$today, $today->addDay()],
            // Bis bzw. ab heute (B-167): heute eingeschlossen.
            'until_today' => [null, $today->addDay()],
            'from_today' => [$today, null],
            'this_week' => [$week, $week->addWeek()],
            'last_week' => [$week->subWeek(), $week],
            'next_week' => [$week->addWeek(), $week->addWeeks(2)],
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
    }

    /**
     * Bedingung als Satzteil, z. B. „Menge grösser als „10““.
     *
     * @param  list<string>  $values  lesbare Werte (bei den Tagen die Anzahl)
     */
    public static function sentence(string $label, string $op, array $values): string
    {
        return match (true) {
            $op === 'between' => __('reports.describe.between', ['field' => $label, 'from' => $values[0] ?? '', 'to' => $values[1] ?? '']),
            in_array($op, DefinitionResolver::DAYS_OPERATORS, true) => __('reports.describe.'.$op, ['field' => $label, 'days' => $values[0] ?? '']),
            in_array($op, DefinitionResolver::NO_VALUE_OPERATORS, true) => __('reports.describe.state', ['field' => $label, 'op' => __('reports.operators.'.$op)]),
            default => __('reports.describe.compare', ['field' => $label, 'op' => __('reports.operators.'.$op), 'value' => $values[0] ?? '']),
        };
    }

    /** Zahl oder Datum wie in der Sprache geschrieben (Jahre und Nummern ohne Tausendertrennzeichen). */
    public static function text(CustomField $field, mixed $value): string
    {
        return match ($field->valueType()) {
            FieldType::Date, FieldType::DateTime => filled($value) ? CarbonImmutable::parse((string) $value)->isoFormat('L') : '',
            FieldType::Integer, FieldType::Decimal => ! is_numeric($value) ? (string) $value
                : (! $field->groupsDigits() ? (string) ($value + 0) : Number::format($value + 0, locale: AppLocale::numberLocale())),
            default => (string) $value,
        };
    }

    /** Wert ohne Verlust: Ganzzahl, wo er eine ist; sonst die Ziffern wie eingegeben. Keine Zahl zählt als 0. */
    private static function exact(mixed $value): int|float|string
    {
        if (! is_numeric($value)) {
            return 0;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer !== false) {
            return $integer;
        }

        $float = (float) $value;

        // (float) PHP_INT_MAX ist 2^63 und damit schon ausserhalb; ab 2^53 wäre eine Umwandlung ungenau.
        return floor($float) === $float && abs($float) < 2 ** 53 && (float) (int) $float === $float ? (int) $float : (is_string($value) ? trim($value) : $float);
    }

    /** Vergleich einer Ganzzahlspalte mit einem Bruch oder einem Wert ausserhalb ihres Bereichs. */
    private static function besideIntegers(Builder $query, string|Expression $column, string $op, float $number): void
    {
        $lower = in_array($op, ['gt', 'gte'], true);
        $tooLarge = $number >= (float) PHP_INT_MAX;
        $tooSmall = $number < (float) PHP_INT_MIN;

        match (true) {
            // Gleich ist kein Wert, ungleich sind alle (auch leere).
            $op === 'neq' => null,
            $op === 'eq', $lower && $tooLarge, ! $lower && $tooSmall => $query->whereIn($column, []),
            $tooLarge, $tooSmall => $query->whereNotNull($column),
            default => $query->where($column, $lower ? '>=' : '<=', (int) ($lower ? ceil($number) : floor($number))),
        };
    }
}
