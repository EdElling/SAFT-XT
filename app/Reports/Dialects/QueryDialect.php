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
    /** Trennt die Werte einer Liste aus Kind-Datensätzen (B-239) im Ergebnis der Datenbank: Steuerzeichen, nie in Daten getippt. */
    public const string LIST_SEPARATOR = "\x1F";

    /** Trennt die Anzeigefelder eines Verknüpfungsfelds innerhalb eines Listenwerts (B-239). */
    public const string PART_SEPARATOR = "\x1E";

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
     * Dezimalzahl auf $digits Nachkommastellen abschneiden, zu 0 hin (roundup/rounddown, B-168); NULL bleibt NULL.
     */
    public function truncate(string $sql, int $digits): string;

    /**
     * Festes Datum für Formeln (today(), Stichtag), nie CURRENT_DATE: Die Sitzungszeitzone der Datenbank kann von der
     * Anwendung abweichen (FORMULA_SPEC Abschnitt 14, ARCHITECTURE Nr. 42).
     *
     * @param  string  $date  geprüft 'JJJJ-MM-TT'
     */
    public function dateLiteral(string $date): string;

    /**
     * Fester Zeitpunkt für now() (B-167), nie NOW(): wie dateLiteral() aus PHP in der Zeitzone der Anwendung.
     *
     * @param  string  $moment  geprüft 'JJJJ-MM-TT HH:MM:SS'
     */
    public function dateTimeLiteral(string $moment): string;

    /** Kalendertage von $from bis $to als ganze Zahl, nur das Datum zählt (days_between); NULL, sobald eine Seite NULL ist. */
    public function daysBetween(string $from, string $to): string;

    /**
     * $date plus $days Kalendertage (add_days, B-167): $days kaufmännisch auf ganze Tage gerundet, eine Uhrzeit bleibt;
     * Ergebnis vom Typ von $date (Datum bzw. Zeitpunkt). NULL, sobald eine Seite NULL ist oder |$days| über
     * Evaluator::MAX_DAYS liegt.
     *
     * @param  bool  $withTime  $date ist ein Zeitpunkt (Datum und Uhrzeit)
     */
    public function addDays(string $date, string $days, bool $withTime): string;

    /**
     * Sortierung mit leeren Werten (NULL) immer am Ende, auf- wie absteigend, auf allen Datenbanken gleich (B-242, Nr. 73).
     * $column darf ein Alias der Ausgabe sein (PostgreSQL erlaubt ihn in ORDER BY nur allein, nicht in einem Ausdruck).
     *
     * MySQL und MariaDB brauchen für „ist leer“ einen Ausdruck: dort steht $expression (der SQL-Ausdruck hinter dem Alias),
     * weil ein Alias in einem Ausdruck mehrdeutig sein kann (Spalte gleichen Namens in einem Join) bzw. auf eine
     * Zusammenfassung nicht verweisen darf (MariaDB).
     *
     * @param  string  $column  Spalte oder Alias, noch nicht maskiert
     * @param  'asc'|'desc'  $dir
     * @param  string|null  $expression  SQL-Ausdruck hinter dem Alias, schon maskiert; null: $column selbst
     */
    public function orderByEmptyLast(Builder $query, string $column, string $dir, ?string $expression = null): void;

    /**
     * Werte der Kind-Datensätze als ein Text (B-239, Nr. 74): $value als Text, getrennt durch LIST_SEPARATOR, sortiert nach
     * $order; leere Werte (NULL, '') fallen weg, ohne Werte NULL. Wiederholungen entfernt erst PHP (DISTINCT verlangte in
     * PostgreSQL dieselbe Sortierung wie den Wert, Zahlen sortierten dann als Text).
     *
     * @param  string  $value  bereits maskierter Ausdruck
     * @param  string  $order  bereits maskierter Ausdruck
     */
    public function listAggregate(string $value, string $order): Expression;

    /**
     * Anzeigefelder eines Verknüpfungsfelds als ein Text, getrennt durch PART_SEPARATOR, leere Felder als '' (die Stelle
     * bleibt erhalten); zusammengesetzt wird in PHP (RelationDisplay::compose).
     *
     * @param  list<string>  $columns  bereits maskierte Spalten
     */
    public function listParts(array $columns): string;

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
