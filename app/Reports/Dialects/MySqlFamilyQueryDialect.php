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

/** MySQL und MariaDB: gleiche Datumsfunktionen, unterschiedliches Zeitlimit. */
final class MySqlFamilyQueryDialect implements QueryDialect
{
    /** Höchstlänge einer Liste aus Kind-Datensätzen in Byte während einer Auswertung (B-239). */
    private const int LIST_MAX_BYTES = 1048576;

    public function dateBucket(string $column, string $bucket): Expression
    {
        return DB::raw(match ($bucket) {
            'day' => "DATE_FORMAT({$column}, '%Y-%m-%d')",
            'week' => "DATE_FORMAT(DATE_SUB({$column}, INTERVAL WEEKDAY({$column}) DAY), '%Y-%m-%d')",
            'quarter' => "CONCAT(YEAR({$column}), '-Q', QUARTER({$column}))",
            'year' => "DATE_FORMAT({$column}, '%Y')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        });
    }

    public function orderByEmptyLast(Builder $query, string $column, string $dir, ?string $expression = null): void
    {
        // Kein NULLS LAST: MySQL und MariaDB stellen NULL aufsteigend zuerst; „ist leer“ (0/1) davor sortiert sie ans Ende.
        // Im Ausdruck der SQL-Ausdruck statt des Alias (mehrdeutig bzw. Zusammenfassung), sortiert wird nach dem Alias.
        $query->orderByRaw('('.($expression ?? $query->getGrammar()->wrap($column)).') is null')->orderBy($column, $dir === 'desc' ? 'desc' : 'asc');
    }

    public function listAggregate(string $value, string $order): Expression
    {
        return DB::raw("GROUP_CONCAT(NULLIF(CAST({$value} AS CHAR), '') ORDER BY {$order} SEPARATOR '".self::LIST_SEPARATOR."')");
    }

    public function listParts(array $columns): string
    {
        return 'CONCAT('.implode(", '".self::PART_SEPARATOR."', ", array_map(static fn (string $c): string => "COALESCE(CAST({$c} AS CHAR), '')", $columns)).')';
    }

    public function whereLike(Builder $query, string $column, string $pattern): void
    {
        // Die Standard-Kollation (utf8mb4_*_ci) unterscheidet Groß- und Kleinschreibung nicht.
        $query->where($column, 'like', $pattern);
    }

    public function whereTextEquals(Builder $query, string $column, string $operator, string $value): void
    {
        // Die Kollationen *_ci ignorieren auch Akzente, PAD SPACE Leerzeichen am Ende: nach LOWER() als Bytes vergleichen.
        // CONVERT … USING utf8mb4 vorher, damit angebundene Tabellen mit anderem Zeichensatz dieselben Bytes liefern.
        $side = static fn (string $sql): string => 'CAST(LOWER(CONVERT('.$sql.' USING utf8mb4)) AS BINARY)';
        $query->whereRaw($side($query->getGrammar()->wrap($column)).' '.($operator === '<>' ? '<>' : '=').' '.$side('?'), [$value]);
    }

    public function withTimeout(Connection $connection, int $seconds, Closure $work): mixed
    {
        $mariaDb = $connection->getDriverName() === 'mariadb';
        $variable = $mariaDb ? 'max_statement_time' : 'max_execution_time';
        $previous = $connection->selectOne("SELECT @@SESSION.{$variable} AS v, @@SESSION.group_concat_max_len AS l");
        $connection->statement("SET SESSION {$variable} = ".($mariaDb ? max(1, $seconds) : max(1, $seconds) * 1000));
        // Listen aus Kind-Datensätzen (B-239): GROUP_CONCAT kürzt sonst stillschweigend nach 1024 Byte.
        $connection->statement('SET SESSION group_concat_max_len = '.self::LIST_MAX_BYTES);

        try {
            return $work();
        } finally {
            $connection->statement("SET SESSION {$variable} = ".(is_numeric($previous->v ?? null) ? $previous->v : 0));
            $connection->statement('SET SESSION group_concat_max_len = '.(is_numeric($previous->l ?? null) ? (int) $previous->l : 1024));
        }
    }

    public function isTimeout(QueryException $e): bool
    {
        // MySQL 3024 (max_execution_time), MariaDB 1969 (max_statement_time).
        return in_array((int) ($e->errorInfo[1] ?? 0), [3024, 1969], true);
    }

    public function decimal(string $sql): string
    {
        return 'CAST('.$sql.' AS DECIMAL(65, 10))';
    }

    public function truncate(string $sql, int $digits): string
    {
        return 'TRUNCATE('.$sql.', '.$digits.')';
    }

    public function dateLiteral(string $date): string
    {
        return "CAST('".DateLiteral::checked($date)."' AS DATE)";
    }

    public function dateTimeLiteral(string $moment): string
    {
        return "CAST('".DateLiteral::checkedMoment($moment)."' AS DATETIME)";
    }

    public function addDays(string $date, string $days, bool $withTime): string
    {
        // ROUND(DECIMAL) rundet ab 5 weg von 0 wie bcround; DATE_ADD behält den Typ (DATE bzw. DATETIME).
        $rounded = 'ROUND('.$days.', 0)';

        return '(CASE WHEN ABS('.$rounded.') > '.Evaluator::MAX_DAYS.' THEN NULL ELSE DATE_ADD('.$date.', INTERVAL CAST('.$rounded.' AS SIGNED) DAY) END)';
    }

    public function daysBetween(string $from, string $to): string
    {
        // DATEDIFF zählt nur das Datum, auch bei DATETIME.
        return 'DATEDIFF('.$to.', '.$from.')';
    }
}
