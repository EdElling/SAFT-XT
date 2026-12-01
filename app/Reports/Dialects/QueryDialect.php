<?php

declare(strict_types=1);

namespace App\Reports\Dialects;

use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Die einzigen datenbankspezifischen Ausdrücke der Report-Engine (wie die DDL-Dialekte des
 * Table-Designers). Alles andere baut der Query Builder.
 */
interface QueryDialect
{
    /**
     * Datum als sortierbarer Text der Stufe: day JJJJ-MM-TT, week JJJJ-MM-TT (Montag),
     * month JJJJ-MM, quarter JJJJ-Qn, year JJJJ.
     *
     * @param  string  $column  bereits maskierter Spaltenausdruck
     */
    public function dateBucket(string $column, string $bucket): Expression;

    /**
     * Wert als Dezimalzahl für Formeln (exakt, auch Ganzzahl-Division wie 7 / 2 = 3,5; ROUND kaufmännisch).
     */
    public function decimal(string $sql): string;

    /**
     * Festes Datum für Formeln (today(), Stichtag), nie CURRENT_DATE: Die Sitzungszeitzone der Datenbank kann von der
     * Anwendung abweichen (FORMULA_SPEC Abschnitt 14, ARCHITECTURE Nr. 42).
     *
     * @param  string  $date  geprüft 'JJJJ-MM-TT'
     */
    public function dateLiteral(string $date): string;

    /** Kalendertage von $from bis $to als ganze Zahl, nur das Datum zählt (days_between); NULL, sobald eine Seite NULL ist. */
    public function daysBetween(string $from, string $to): string;

    /** Enthält bzw. beginnt mit, ohne Unterscheidung von Groß- und Kleinschreibung. */
    public function whereLike(Builder $query, string $column, string $pattern): void;

    /**
     * Text gleich bzw. ungleich, ohne Unterscheidung von Gross- und Kleinschreibung, sonst genau: Akzente und
     * Leerzeichen am Ende zählen, unabhängig von der Kollation der Spalte (Zeilenrechte, B-020 Z3c, Nr. 41). Ein leerer
     * Wert der Spalte (NULL) erfüllt keinen der beiden Vergleiche.
     *
     * @param  string  $column  Spalte, noch nicht maskiert
     * @param  '='|'<>'  $operator
     */
    public function whereTextEquals(Builder $query, string $column, string $operator, string $value): void;

    /**
     * Führt die Abfrage mit einem Zeitlimit aus.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function withTimeout(Connection $connection, int $seconds, Closure $work): mixed;

    /** Abbruch durch das Zeitlimit. */
    public function isTimeout(QueryException $e): bool;
}
