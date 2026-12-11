<?php

declare(strict_types=1);

namespace App\Reports\Dialects;

use App\DynamicData\Formula\Evaluator;
use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class PostgresQueryDialect implements QueryDialect
{
    public function dateBucket(string $column, string $bucket): Expression
    {
        return DB::raw(match ($bucket) {
            'day' => "to_char({$column}, 'YYYY-MM-DD')",
            'week' => "to_char(date_trunc('week', {$column}), 'YYYY-MM-DD')",
            'quarter' => "to_char({$column}, 'YYYY-\"Q\"Q')",
            'year' => "to_char({$column}, 'YYYY')",
            default => "to_char({$column}, 'YYYY-MM')",
        });
    }

    public function orderByEmptyLast(Builder $query, string $column, string $dir, ?string $expression = null): void
    {
        $query->orderByRaw($query->getGrammar()->wrap($column).($dir === 'desc' ? ' desc' : ' asc').' nulls last');
    }

    public function listAggregate(string $value, string $order): Expression
    {
        return DB::raw("string_agg(NULLIF(CAST({$value} AS text), ''), '".self::LIST_SEPARATOR."' ORDER BY {$order})");
    }

    public function listParts(array $columns): string
    {
        return '('.implode(" || '".self::PART_SEPARATOR."' || ", array_map(static fn (string $c): string => "COALESCE(CAST({$c} AS text), '')", $columns)).')';
    }

    public function whereLike(Builder $query, string $column, string $pattern): void
    {
        $query->where($column, 'ilike', $pattern);
    }

    public function whereTextEquals(Builder $query, string $column, string $operator, string $value): void
    {
        // Vergleich von text ist in PostgreSQL ohnehin genau (deterministische Kollation); lower() auf beiden Seiten.
        // cast(): lower() hat seit PostgreSQL 14 mehrere Überladungen, ein Parameter ohne Typ wäre mehrdeutig.
        $query->whereRaw('lower('.$query->getGrammar()->wrap($column).') '.($operator === '<>' ? '<>' : '=').' lower(cast(? as text))', [$value]);
    }

    public function withTimeout(Connection $connection, int $seconds, Closure $work): mixed
    {
        // SET LOCAL gilt nur bis zum Ende der Transaktion.
        return $connection->transaction(function () use ($connection, $seconds, $work): mixed {
            $connection->statement('SET LOCAL statement_timeout = '.max(1, $seconds) * 1000);

            return $work();
        });
    }

    public function isTimeout(QueryException $e): bool
    {
        return $e->getCode() === '57014';
    }

    public function decimal(string $sql): string
    {
        return 'CAST('.$sql.' AS numeric)';
    }

    public function truncate(string $sql, int $digits): string
    {
        return 'TRUNC('.$sql.', '.$digits.')';
    }

    public function dateLiteral(string $date): string
    {
        return "CAST('".DateLiteral::checked($date)."' AS date)";
    }

    public function dateTimeLiteral(string $moment): string
    {
        return "CAST('".DateLiteral::checkedMoment($moment)."' AS timestamp)";
    }

    public function addDays(string $date, string $days, bool $withTime): string
    {
        // ROUND(numeric) rundet ab 5 weg von 0 wie bcround; date + integer bleibt date, timestamp + interval timestamp.
        $rounded = 'ROUND('.$days.', 0)';
        $shifted = $withTime
            ? '('.$date.' + CAST('.$rounded.' AS integer) * INTERVAL \'1 day\')'
            : '('.$date.' + CAST('.$rounded.' AS integer))';

        return '(CASE WHEN ABS('.$rounded.') > '.Evaluator::MAX_DAYS.' THEN NULL ELSE '.$shifted.' END)';
    }

    public function daysBetween(string $from, string $to): string
    {
        // Differenz zweier date ist eine ganze Zahl von Tagen; bei timestamp fällt die Uhrzeit weg.
        return '(CAST('.$to.' AS date) - CAST('.$from.' AS date))';
    }
}
