<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\Reports\Dialects\QueryDialect;
use Carbon\CarbonImmutable;

/**
 * Formel in einer Auswertung (berechneter Wert oder berechnete Listenspalte): derselbe Formelbaum wie bei den
 * berechneten Feldern (Parser), aber die Felder sind Schlüssel der Auswertung (mit Pfad über Verknüpfungen).
 *
 * Erlaubt: Zahlen, Felder, + − * /, Vorzeichen, round(x, Stellen), roundup, rounddown, abs, min, max, coalesce, days_between(a; b),
 * add_days(datum; n), today(), now() und 'JJJJ-MM-TT' (FORMULA_SPEC Abschnitt 14); Ergebnis Zahl oder Datum (B-167,
 * min/max/coalesce über Werte eines Typs). Keine Zusammenfassungen
 * und keine Pfade innerhalb der Formel. In der Abfrage wird der geprüfte Baum zu Standard-SQL; leere Werte und
 * Division durch 0 ergeben leer – wie bei den berechneten Feldern.
 */
final class ReportExpression
{
    public const int MAX_NODES = 100;

    public const int MAX_SCALE = 10;

    /** Stellen im Ausdruck (B-167): nur Zahl, Zahl oder Datum, nur Datum. */
    public const string AS_NUMBER = 'number';

    public const string AS_VALUE = 'value';

    private const string AS_DATE = 'date';

    /**
     * Gründe, warum ein Ausdruck nicht passt (leer = gültig).
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): (bool|null)  $numeric  Feldschlüssel → Zahlenfeld? (null = unbekannt)
     * @param  callable(string): string  $label  Feldschlüssel → Bezeichnung für Meldungen
     * @param  (callable(string): (string|null))|null  $date  Feldschlüssel → 'date', 'datetime' oder null (kein Datumsfeld); null = keine Datumsfelder, z. B. Kennzahl aus Werten
     * @param  string  $as  Ergebnis: nur Zahl (AS_NUMBER) oder Zahl bzw. Datum (AS_VALUE)
     * @return list<string>
     */
    public static function problems(array $node, callable $numeric, callable $label, ?callable $date = null, string $as = self::AS_VALUE): array
    {
        $errors = [];
        $count = 0;
        self::walk($node, $numeric, $label, $errors, $count, $date ?? static fn (string $key): ?string => null, $as);

        if ($count > self::MAX_NODES) {
            $errors[] = __('reports.errors.expression_too_long', ['max' => self::MAX_NODES]);
        }

        return array_values(array_unique($errors));
    }

    /**
     * Ergebnistyp eines (geprüften) Ausdrucks: number, date oder datetime (FormulaAnalyzer::NUMBER usw.).
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): (string|null)  $date  Feldschlüssel → 'date', 'datetime' oder null
     */
    public static function type(array $node, callable $date): string
    {
        $errors = [];
        $count = 0;

        return self::walk($node, static fn (string $key): bool => true, static fn (string $key): string => $key, $errors, $count, $date, self::AS_VALUE);
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<string> verwendete Feldschlüssel
     */
    public static function fieldKeys(array $node): array
    {
        $keys = [];
        $walk = function (array $n) use (&$walk, &$keys): void {
            if (isset($n['field'])) {
                $keys[] = (string) $n['field'];
            }

            foreach (['left', 'right', 'neg'] as $child) {
                if (isset($n[$child]) && is_array($n[$child])) {
                    $walk($n[$child]);
                }
            }

            foreach ((array) ($n['args'] ?? []) as $arg) {
                if (is_array($arg)) {
                    $walk($arg);
                }
            }
        };
        $walk($node);

        return array_values(array_unique($keys));
    }

    /**
     * Lesbarer Text: „[Menge] × [Artikel › Verkaufspreis]“.
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): string  $label
     */
    public static function text(array $node, callable $label): string
    {
        return match (true) {
            isset($node['op']) => self::wrap($node['left'], $label, $node['op'], false).' '.self::symbol((string) $node['op']).' '.self::wrap($node['right'], $label, $node['op'], true),
            isset($node['num']) => (string) $node['num'],
            isset($node['str']) => "'".str_replace("'", "''", (string) $node['str'])."'",
            isset($node['field']) => '['.$label((string) $node['field']).']',
            isset($node['neg']) => '−'.(isset($node['neg']['op']) ? '('.self::text($node['neg'], $label).')' : self::text($node['neg'], $label)),
            isset($node['call']) => $node['call'].'('.implode('; ', array_map(fn (array $a): string => self::text($a, $label), $node['args'])).')',
            default => '',
        };
    }

    /**
     * Text mit Klammernamen → Formelbaum mit Feldschlüsseln. Unbekannte Namen ergeben eine FormulaException.
     *
     * @param  array<string, string>  $keys  Bezeichnung (ohne Klammern) → Feldschlüssel
     * @return array<string, mixed>
     */
    public static function parse(string $text, array $keys): array
    {
        $placeholders = [];
        $normalized = preg_replace_callback('/\[([^\]]*)\]/u', function (array $m) use ($keys, &$placeholders): string {
            $name = trim($m[1]);

            if (! isset($keys[$name])) {
                throw new InvalidReportException([__('reports.errors.expression_unknown_field', ['label' => $name])]);
            }

            $placeholder = 'x'.count($placeholders);
            $placeholders[$placeholder] = $keys[$name];

            return $placeholder;
        }, str_replace(['×', '÷', '−', ';'], ['*', '/', '-', ','], $text)) ?? '';

        try {
            $tree = app(Parser::class)->parse($normalized);
        } catch (FormulaException $e) {
            // Die Position bezieht sich auf den umgeschriebenen Text (Platzhalter statt Klammernamen): weglassen.
            $prefix = preg_quote(__('tables.formula.errors.at', ['position' => 'QQPOSQQ', 'message' => 'QQMSGQQ']), '/');
            $pattern = '/^'.str_replace(['QQPOSQQ', 'QQMSGQQ'], ['\\d+', '(.*)'], $prefix).'$/us';

            throw new InvalidReportException([preg_match($pattern, $e->getMessage(), $m) === 1 ? $m[1] : $e->getMessage()]);
        }

        return self::rename($tree, fn (string $name): string => $placeholders[$name] ?? throw new InvalidReportException([__('reports.errors.expression_unknown_field', ['label' => $name])]));
    }

    /**
     * Standard-SQL für die Abfrage; Spalten werden über $column (gekapselt) eingesetzt, Zahlen sind geprüft.
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): string  $column  Feldschlüssel → gekapselte Spalte
     * @param  (callable(string): (string|null))|null  $date  Feldschlüssel → 'date', 'datetime' oder null (Zahl)
     */
    public static function sql(array $node, callable $column, QueryDialect $dialect, ?callable $date = null): string
    {
        $date ??= static fn (string $key): ?string => null;
        $sql = fn (array $n): string => self::sql($n, $column, $dialect, $date);

        // today() und now() setzt PHP als festes Literal ein, nie CURRENT_DATE oder NOW() (ARCHITECTURE Nr. 42).
        return match (true) {
            isset($node['num']) => self::number($node['num']),
            // Text steht nur als Datum 'JJJJ-MM-TT' in einer geprüften Formel (dateLiteral prüft es noch einmal).
            isset($node['str']) => $dialect->dateLiteral((string) $node['str']),
            isset($node['field']) => $date((string) $node['field']) !== null ? $column((string) $node['field']) : $dialect->decimal($column((string) $node['field'])),
            isset($node['neg']) => '(-'.$sql($node['neg']).')',
            isset($node['call']) && $node['call'] === 'today' => $dialect->dateLiteral(CarbonImmutable::today()->toDateString()),
            isset($node['call']) && $node['call'] === 'now' => $dialect->dateTimeLiteral(CarbonImmutable::now()->format('Y-m-d H:i:s')),
            isset($node['call']) && $node['call'] === 'days_between' => $dialect->decimal($dialect->daysBetween($sql((array) $node['args'][0]), $sql((array) $node['args'][1]))),
            isset($node['call']) && $node['call'] === 'add_days' => $dialect->addDays(
                $sql((array) $node['args'][0]),
                $sql((array) $node['args'][1]),
                self::type((array) $node['args'][0], $date) === FormulaAnalyzer::DATETIME,
            ),
            isset($node['call']) && in_array($node['call'], ['roundup', 'rounddown'], true) => self::roundTowards(
                $dialect,
                $sql((array) $node['args'][0]),
                isset($node['args'][1]['num']) ? (int) $node['args'][1]['num'] : 0,
                $node['call'] === 'roundup',
            ),
            isset($node['op']) && $node['op'] === '/' => '('.$sql($node['left']).' / NULLIF('.$sql($node['right']).', 0))',
            isset($node['op']) => '('.$sql($node['left']).' '.self::operator((string) $node['op']).' '.$sql($node['right']).')',
            isset($node['call']) => self::call((string) $node['call'], array_map($sql, $node['args']), $node['args']),
            default => throw new InvalidReportException([__('reports.errors.expression_invalid')]),
        };
    }

    /**
     * Feldnamen im Baum umsetzen (z. B. Feldreferenz des Editors ↔ Feldschlüssel der Definition).
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): string  $map
     * @return array<string, mixed>
     */
    public static function mapFields(array $node, callable $map): array
    {
        return self::rename($node, $map);
    }

    // --- intern ------------------------------------------------------------------------

    /**
     * Übersetzte Meldung; fehlt der Text (Gruppe statt Zeichenkette), der Schlüssel.
     *
     * @param  array<string, string>  $replace
     */
    private static function message(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }

    /**
     * Knoten prüfen; Ergebnis ist sein Typ (number, date, datetime). Steht er an einer Stelle, die einen anderen Typ
     * verlangt, kommt eine Meldung dazu. Nach einem Fehler zählt der Knoten als der verlangte Typ (keine Folgefehler).
     *
     * @param  array<string, mixed>  $node
     * @param  callable(string): (bool|null)  $numeric
     * @param  callable(string): string  $label
     * @param  list<string>  $errors
     * @param  callable(string): (string|null)  $date
     */
    private static function walk(array $node, callable $numeric, callable $label, array &$errors, int &$count, callable $date, string $as, string $function = 'days_between'): string
    {
        $count++;
        $type = self::walkNode($node, $numeric, $label, $errors, $count, $date, $as);

        if ($type === null) {
            return $as === self::AS_DATE ? FormulaAnalyzer::DATE : FormulaAnalyzer::NUMBER;
        }

        if ($as === self::AS_NUMBER && $type !== FormulaAnalyzer::NUMBER) {
            $errors[] = self::message('tables.formula.errors.date_not_number');
        }

        if ($as === self::AS_DATE && $type === FormulaAnalyzer::NUMBER) {
            $errors[] = self::message('tables.formula.errors.date_argument', ['function' => $function]);
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  callable(string): (bool|null)  $numeric
     * @param  callable(string): string  $label
     * @param  list<string>  $errors
     * @param  callable(string): (string|null)  $date
     */
    private static function walkNode(array $node, callable $numeric, callable $label, array &$errors, int &$count, callable $date, string $as): ?string
    {
        $walk = function (array $n, string $at, string $function = 'days_between') use ($numeric, $label, &$errors, &$count, $date): string {
            return self::walk($n, $numeric, $label, $errors, $count, $date, $at, $function);
        };
        $name = isset($node['call']) ? (string) $node['call'] : null;
        $args = array_values(array_filter((array) ($node['args'] ?? []), 'is_array'));

        // Pfade (tabelle.feld) und Zusammenfassungen über Kind-Datensätze: nicht in Auswertungen.
        if (isset($node['path']) || isset($node['agg'])) {
            $errors[] = self::message('reports.errors.expression_invalid');

            return null;
        }

        if (isset($node['num'])) {
            if (preg_match('/^\d+(\.\d+)?$/', (string) $node['num']) !== 1) {
                $errors[] = self::message('reports.errors.expression_invalid');

                return null;
            }

            return FormulaAnalyzer::NUMBER;
        }

        if (isset($node['str'])) {
            $text = (string) $node['str'];

            if ($as !== self::AS_NUMBER && FormulaAnalyzer::isDate($text)) {
                return FormulaAnalyzer::DATE;
            }

            $errors[] = $as === self::AS_DATE || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1
                ? self::message('tables.formula.errors.invalid_date', ['value' => $text])
                : self::message('reports.errors.expression_invalid');

            return null;
        }

        if (isset($node['field'])) {
            $key = (string) $node['field'];
            $kind = $numeric($key);
            $dateType = $date($key);

            if ($dateType !== null) {
                if ($as !== self::AS_NUMBER) {
                    return $dateType;
                }

                $errors[] = self::message('reports.errors.expression_not_number', ['label' => $label($key)]);

                return null;
            }

            if ($kind === null) {
                $errors[] = self::message('reports.errors.expression_unknown_field', ['label' => $key]);

                return null;
            }

            if ($as === self::AS_DATE) {
                $errors[] = self::message('tables.formula.errors.not_date', ['field' => $label($key)]);

                return null;
            }

            if ($kind === false) {
                $errors[] = self::message('reports.errors.expression_not_number', ['label' => $label($key)]);

                return null;
            }

            return FormulaAnalyzer::NUMBER;
        }

        if (isset($node['neg']) && is_array($node['neg'])) {
            $walk($node['neg'], self::AS_NUMBER);

            return FormulaAnalyzer::NUMBER;
        }

        if (isset($node['op']) && in_array($node['op'], ['+', '-', '*', '/'], true) && is_array($node['left'] ?? null) && is_array($node['right'] ?? null)) {
            $sides = in_array($node['op'], ['+', '-'], true) ? self::AS_VALUE : self::AS_NUMBER;
            $left = $walk($node['left'], $sides);
            $right = $walk($node['right'], $sides);

            // datum + 5: mit einem Datum rechnet add_days().
            if ($left !== FormulaAnalyzer::NUMBER || $right !== FormulaAnalyzer::NUMBER) {
                $errors[] = self::message('tables.formula.errors.date_arithmetic');

                return null;
            }

            return FormulaAnalyzer::NUMBER;
        }

        if ($name === null || ! is_array($node['args'] ?? null)) {
            $errors[] = self::message('reports.errors.expression_invalid');

            return null;
        }

        if (isset(FormulaAnalyzer::DATE_FUNCTIONS[$name])) {
            if (count($args) !== FormulaAnalyzer::DATE_FUNCTIONS[$name][0]) {
                $errors[] = self::message('reports.errors.expression_arguments', ['function' => $name]);

                return null;
            }

            return match ($name) {
                'today' => FormulaAnalyzer::DATE,
                'now' => FormulaAnalyzer::DATETIME,
                'add_days' => [$walk($args[0], self::AS_DATE, $name), $walk($args[1], self::AS_NUMBER)][0],
                default => [$walk($args[0], self::AS_DATE, $name), $walk($args[1], self::AS_DATE, $name), FormulaAnalyzer::NUMBER][2],
            };
        }

        [$min, $max] = FormulaAnalyzer::FUNCTIONS[$name] ?? [null, null];

        if ($min === null) {
            $errors[] = self::message('reports.errors.expression_function', ['function' => $name]);

            return null;
        }

        if (count($args) < $min || ($max !== null && count($args) > $max)) {
            $errors[] = self::message('reports.errors.expression_arguments', ['function' => $name]);
        }

        if (in_array($name, FormulaAnalyzer::ROUNDING_FUNCTIONS, true) && isset($args[1]) && ! (isset($args[1]['num']) && ctype_digit((string) $args[1]['num']) && (int) $args[1]['num'] <= self::MAX_SCALE)) {
            $errors[] = self::message('reports.errors.expression_round', ['function' => $name, 'max' => (string) self::MAX_SCALE]);
        }

        // min, max und coalesce nehmen Zahlen oder Datumswerte (alle gleich, FORMULA_SPEC Abschnitt 4).
        if (in_array($name, FormulaAnalyzer::UNIFORM_FUNCTIONS, true)) {
            $types = array_unique(array_map(fn (array $arg): string => $walk($arg, $as === self::AS_VALUE ? self::AS_VALUE : $as), $args));

            if (in_array(FormulaAnalyzer::NUMBER, $types, true) && count($types) > 1) {
                $errors[] = self::message('tables.formula.errors.mixed_types', ['function' => $name]);

                return null;
            }

            return match (true) {
                in_array(FormulaAnalyzer::DATETIME, $types, true) => FormulaAnalyzer::DATETIME,
                in_array(FormulaAnalyzer::DATE, $types, true) => FormulaAnalyzer::DATE,
                default => FormulaAnalyzer::NUMBER,
            };
        }

        foreach ($args as $arg) {
            $walk($arg, self::AS_NUMBER);
        }

        return FormulaAnalyzer::NUMBER;
    }

    /**
     * @param  list<string>  $args  SQL der Argumente
     * @param  list<array<string, mixed>>  $nodes
     */
    private static function call(string $name, array $args, array $nodes): string
    {
        $all = implode(', ', $args);
        // Leer, sobald ein Argument leer ist (wie die berechneten Felder); LEAST/GREATEST behandeln NULL je Datenbank anders.
        $anyNull = implode(' OR ', array_map(fn (string $a): string => $a.' IS NULL', $args));

        return match ($name) {
            'round' => 'ROUND('.$args[0].', '.(isset($nodes[1]['num']) ? (int) $nodes[1]['num'] : 0).')',
            'abs' => 'ABS('.$args[0].')',
            'coalesce' => 'COALESCE('.$all.')',
            'min' => '(CASE WHEN '.$anyNull.' THEN NULL ELSE LEAST('.$all.') END)',
            'max' => '(CASE WHEN '.$anyNull.' THEN NULL ELSE GREATEST('.$all.') END)',
            default => throw new InvalidReportException([__('reports.errors.expression_function', ['function' => $name])]),
        };
    }

    /**
     * roundup (von 0 weg) bzw. rounddown (zu 0 hin) ohne Division (FORMULA_SPEC Abschnitt 7): erst auf die 12
     * Zwischenstellen von PHP abschneiden, dann auf $digits; aufrunden schlägt eine Einheit der letzten Stelle mit dem
     * Vorzeichen dazu, wenn etwas abgeschnitten wurde. NULL bleibt NULL.
     */
    private static function roundTowards(QueryDialect $dialect, string $x, int $digits, bool $up): string
    {
        $exact = $dialect->truncate($x, Evaluator::SCALE);
        $cut = $dialect->truncate($exact, $digits);

        if (! $up) {
            return $cut;
        }

        $unit = $digits === 0 ? '1' : '0.'.str_repeat('0', $digits - 1).'1';

        return '('.$cut.' + (CASE WHEN '.$exact.' <> '.$cut.' THEN SIGN('.$exact.') * '.$unit.' ELSE 0 END))';
    }

    private static function number(mixed $value): string
    {
        $value = (string) $value;

        if (preg_match('/^\d+(\.\d+)?$/', $value) !== 1) {
            throw new InvalidReportException([__('reports.errors.expression_invalid')]);
        }

        return $value;
    }

    private static function operator(string $op): string
    {
        return in_array($op, ['+', '-', '*'], true) ? $op : throw new InvalidReportException([__('reports.errors.expression_invalid')]);
    }

    private static function symbol(string $op): string
    {
        return ['*' => '×', '/' => '÷', '-' => '−', '+' => '+'][$op] ?? $op;
    }

    /** @param  array<string, mixed>  $child */
    private static function wrap(array $child, callable $label, string $parentOp, bool $right): string
    {
        $precedence = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];
        $text = self::text($child, $label);

        if (! isset($child['op'])) {
            return $text;
        }

        $own = $precedence[$child['op']];
        $parent = $precedence[$parentOp];

        return $own < $parent || ($right && $own === $parent) ? '('.$text.')' : $text;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  callable(string): string  $rename
     * @return array<string, mixed>
     */
    private static function rename(array $node, callable $rename): array
    {
        if (isset($node['path']) || isset($node['agg'])) {
            throw new InvalidReportException([__('reports.errors.expression_invalid')]);
        }

        // Nur die Struktur speichern (Positionen braucht nur die Fehlermeldung des Parsers).
        unset($node['pos']);

        if (isset($node['field'])) {
            $node['field'] = $rename((string) $node['field']);
        }

        foreach (['left', 'right', 'neg'] as $child) {
            if (isset($node[$child])) {
                $node[$child] = self::rename($node[$child], $rename);
            }
        }

        if (isset($node['args'])) {
            $node['args'] = array_map(fn (array $a): array => self::rename($a, $rename), $node['args']);
        }

        return $node;
    }
}
