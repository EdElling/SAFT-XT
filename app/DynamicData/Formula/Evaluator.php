<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\Plugins\PluginRegistry;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RoundingMode;
use Throwable;

/**
 * Rechnet einen Formelbaum exakt mit Dezimalarithmetik (bcmath). Leere Werte ergeben ein leeres
 * Ergebnis (außer mit coalesce), Division durch 0 ebenso. Datumswerte (B-167) sind Text 'JJJJ-MM-TT' bzw.
 * 'JJJJ-MM-TT HH:MM:SS' (Uhrzeit nur, wenn nicht 00:00:00) und vergleichen sich als Text chronologisch.
 */
final class Evaluator
{
    /** Nachkommastellen für Zwischenergebnisse; gerundet wird erst auf das Feld. */
    public const int SCALE = 12;

    /** Mehr Tage verschiebt add_days() nicht (gut 10 000 Jahre); darüber ist das Ergebnis leer, auch in SQL. */
    public const int MAX_DAYS = 3660000;

    /** Strenge Auswertung (Sammeländerung): Division durch 0 ist ein Fehler statt leer. */
    private bool $strict = false;

    /** Bedingung (Auswahl, Nr. 52): `=` und `<>` vergleichen Text ohne Gross-/Kleinschreibung, sonst genau. */
    private bool $caseless = false;

    /**
     * @param  array<string, mixed>  $node
     * @param  Closure(string): mixed  $field  Wert eines Felds desselben Datensatzes, bei „verknüpfung.feld“ eines Felds des
     *                                         Haupt-Datensatzes (B-166)
     * @param  (Closure(array<string, mixed>): mixed)|null  $aggregate  Summe & Co. über Kind-Datensätze
     */
    public function evaluate(array $node, Closure $field, ?Closure $aggregate = null): ?string
    {
        return match (true) {
            isset($node['agg']) => $aggregate === null ? null : self::value($aggregate($node)),
            isset($node['num']) => (string) $node['num'],
            // Text hat nur in Vergleichen einen Wert, ausser als Datum 'JJJJ-MM-TT' (vom FormulaAnalyzer vermerkt).
            isset($node['str']) => isset($node['type']) ? (string) $node['str'] : null,
            isset($node['field']) => self::value($field((string) $node['field'])),
            isset($node['master']) => self::value($field(self::reference($node))),
            isset($node['neg']) => ($v = $this->evaluate($node['neg'], $field, $aggregate)) === null ? null : bcsub('0', $v, self::SCALE),
            isset($node['op']) => $this->operation($node, $field, $aggregate),
            isset($node['call']) => $this->call($node, $field, $aggregate),
            default => null,
        };
    }

    /**
     * Wie evaluate(), aber eine Division durch 0 wirft eine FormulaException statt leer zu ergeben (Kontext
     * „Sammeländerung“, FORMULA_SPEC.md Abschnitt 1). Summen über Kind-Datensätze rechnen wie gewohnt.
     *
     * @param  array<string, mixed>  $node
     * @param  Closure(string): mixed  $field
     * @param  (Closure(array<string, mixed>): mixed)|null  $aggregate
     *
     * @throws FormulaException
     */
    public function evaluateStrict(array $node, Closure $field, ?Closure $aggregate = null): ?string
    {
        $previous = $this->strict;
        $this->strict = true;

        try {
            return $this->evaluate($node, $field, $aggregate);
        } finally {
            $this->strict = $previous;
        }
    }

    /**
     * Bedingung im Kontext Auswahl (ARCHITECTURE Nr. 52, FORMULA_SPEC Abschnitt 16): wahr, wenn das Ergebnis nicht leer
     * und nicht 0 ist. `=` und `<>` vergleichen Text ohne Unterscheidung von Gross- und Kleinschreibung, sonst genau –
     * wie QueryDialect::whereTextEquals() im Vorfilter.
     *
     * @param  array<string, mixed>  $node
     * @param  Closure(string): mixed  $field
     * @param  (Closure(array<string, mixed>): mixed)|null  $aggregate
     */
    public function evaluateCondition(array $node, Closure $field, ?Closure $aggregate = null): bool
    {
        $previous = $this->caseless;
        $this->caseless = true;

        try {
            return self::truthy($this->evaluate($node, $field, $aggregate));
        } finally {
            $this->caseless = $previous;
        }
    }

    /** Ergebnis auf die Nachkommastellen des Felds runden (kaufmännisch, ab 5 weg von 0). */
    public static function round(?string $value, int $scale): ?string
    {
        return $value === null ? null : bcround($value, $scale, RoundingMode::HalfAwayFromZero);
    }

    /**
     * Wert eines Felds oder einer Zusammenfassung: ein Datum als Text 'JJJJ-MM-TT[ HH:MM:SS]', sonst als Dezimalzahl.
     */
    public static function value(mixed $value): ?string
    {
        return match (true) {
            $value instanceof DateTimeInterface => self::dateText($value),
            is_string($value) && preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}:\d{2}))?/', $value, $m) === 1 && FormulaAnalyzer::isDate($m[1]) => ($m[2] ?? '00:00:00') === '00:00:00' ? $m[1] : $m[1].' '.$m[2],
            default => self::decimal($value),
        };
    }

    /** Datumswert als Text: die Uhrzeit nur, wenn sie nicht 00:00:00 ist. */
    public static function dateText(DateTimeInterface $value): string
    {
        return $value->format($value->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i:s');
    }

    /** Ist der Wert ein Datum (Text 'JJJJ-MM-TT…') statt einer Zahl? */
    public static function isDateValue(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1;
    }

    /** Wert als Dezimalzahl-Text für bcmath; null bei leer oder nicht numerisch. */
    public static function decimal(mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === '' => null,
            is_int($value) => (string) $value,
            is_bool($value) => $value ? '1' : '0',
            is_float($value) => rtrim(rtrim(number_format($value, self::SCALE, '.', ''), '0'), '.') ?: '0',
            is_string($value) && preg_match('/^-?\d+(\.\d+)?$/', trim($value)) === 1 => trim($value),
            is_numeric($value) => self::decimal((float) $value),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function operation(array $node, Closure $field, ?Closure $aggregate): ?string
    {
        if (in_array($node['op'], Parser::COMPARISONS, true)) {
            return $this->compare($node, $field, $aggregate);
        }

        if ($node['op'] === 'and' || $node['op'] === 'or') {
            $left = self::truthy($this->evaluate($node['left'], $field, $aggregate));

            // Wie gewohnt kurz geschlossen: Die rechte Seite zählt nur, wenn die linke nicht schon entscheidet.
            $result = $node['op'] === 'and'
                ? $left && self::truthy($this->evaluate($node['right'], $field, $aggregate))
                : $left || self::truthy($this->evaluate($node['right'], $field, $aggregate));

            return $result ? '1' : '0';
        }

        $left = $this->evaluate($node['left'], $field, $aggregate);
        $right = $this->evaluate($node['right'], $field, $aggregate);

        if ($left === null || $right === null) {
            return null;
        }

        return match ($node['op']) {
            '+' => bcadd($left, $right, self::SCALE),
            '-' => bcsub($left, $right, self::SCALE),
            '*' => bcmul($left, $right, self::SCALE),
            '/' => bccomp($right, '0', self::SCALE) !== 0 ? bcdiv($left, $right, self::SCALE) : ($this->strict ? throw FormulaException::divisionByZero() : null),
            default => null,
        };
    }

    /**
     * Vergleich: 1 (erfüllt) oder 0. Zahlen exakt; sonst als Text, z. B. der gespeicherte Wert eines Auswahlfelds.
     * Ist eine Seite leer, ist der Vergleich nicht erfüllt – auch bei „<>“.
     *
     * @param  array<string, mixed>  $node
     */
    private function compare(array $node, Closure $field, ?Closure $aggregate): string
    {
        $left = $this->operand($node['left'], $field, $aggregate);
        $right = $this->operand($node['right'], $field, $aggregate);

        if ($left === null || $right === null) {
            return '0';
        }

        $left = (string) $left;
        $right = (string) $right;
        $numbers = self::decimal($left) !== null && self::decimal($right) !== null;

        if ($this->caseless && ! $numbers && in_array($node['op'], ['=', '<>'], true)) {
            [$left, $right] = [mb_strtolower($left, 'UTF-8'), mb_strtolower($right, 'UTF-8')];
        }
        $order = $numbers ? bccomp($left, $right, self::SCALE) : strcmp($left, $right) <=> 0;

        $result = match ($node['op']) {
            '=' => $order === 0,
            '<>' => $order !== 0,
            '<' => $order < 0,
            '<=' => $order <= 0,
            '>' => $order > 0,
            '>=' => $order >= 0,
            default => false,
        };

        return $result ? '1' : '0';
    }

    /**
     * Seite eines Vergleichs: Text, der Wert eines Felds (auch Text, Auswahl, Datum) oder ein gerechneter Wert.
     *
     * @param  array<string, mixed>  $node
     */
    private function operand(array $node, Closure $field, ?Closure $aggregate): ?string
    {
        // Leerer Text ist leer (Abschnitt 5): Ein Vergleich damit ist nie erfüllt, auch `<>`. So steht ein fester Teil eines
        // Laufs ohne Wert da (param(x), @name.feld, param(x).feld, B-234).
        if (isset($node['str'])) {
            return (string) $node['str'] === '' ? null : (string) $node['str'];
        }

        // Eine Zusammenfassung trägt auch „field“ (das Feld der Kind-Tabelle), ist aber kein Feld dieses Datensatzes.
        if (! isset($node['master']) && (! isset($node['field']) || isset($node['agg']))) {
            return $this->evaluate($node, $field, $aggregate);
        }

        $value = $field(self::reference($node));

        return match (true) {
            $value === null, $value === '' => null,
            $value instanceof DateTimeInterface => self::dateText($value),
            $value instanceof BackedEnum => (string) $value->value,
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => self::decimal($value) ?? (string) $value,
            default => null,
        };
    }

    /**
     * Name, unter dem $field den Wert liefert: das Feld oder „verknüpfung.feld“ (Haupt-Datensatz, B-166).
     *
     * @param  array<string, mixed>  $node
     */
    private static function reference(array $node): string
    {
        return isset($node['master']) ? $node['master'].'.'.$node['master_field'] : (string) $node['field'];
    }

    /** Bedingung erfüllt: ein Wert ungleich 0 (Vergleiche liefern 1 oder 0, Ja/Nein-Felder ebenso). */
    private static function truthy(?string $value): bool
    {
        return $value !== null && self::decimal($value) !== null && bccomp($value, '0', self::SCALE) !== 0;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function call(array $node, Closure $field, ?Closure $aggregate): ?string
    {
        $args = $node['args'];

        // contains/startswith/endswith(text, teil): ohne Gross-/Kleinschreibung; ist eine Seite leer, nicht erfüllt.
        if (in_array($node['call'], FormulaAnalyzer::TEXT_FUNCTIONS, true)) {
            $text = $this->operand($args[0], $field, $aggregate);
            $part = $this->operand($args[1], $field, $aggregate);

            if ($text === null || $part === null) {
                return '0';
            }

            [$text, $part] = [mb_strtolower($text), mb_strtolower($part)];

            return match ($node['call']) {
                'contains' => str_contains($text, $part),
                'startswith' => str_starts_with($text, $part),
                default => str_ends_with($text, $part),
            } ? '1' : '0';
        }

        // today() und now(): Datum bzw. Zeitpunkt in der Zeitzone der Anwendung, nie aus der Datenbank (Nr. 42).
        if ($node['call'] === 'today') {
            return CarbonImmutable::today()->toDateString();
        }

        if ($node['call'] === 'now') {
            return self::dateText(CarbonImmutable::now()->startOfSecond());
        }

        // add_days(datum, n): n Kalendertage, n kaufmännisch auf ganze Tage gerundet; eine Uhrzeit bleibt.
        if ($node['call'] === 'add_days') {
            return self::addDays($this->evaluate($args[0], $field, $aggregate), $this->evaluate($args[1], $field, $aggregate));
        }

        // days_between(a, b): Kalendertage von a bis b, nur das Datum zählt; leer, sobald eine Seite kein Datum ist.
        if ($node['call'] === 'days_between') {
            $from = self::day($this->operand($args[0], $field, $aggregate));
            $to = self::day($this->operand($args[1], $field, $aggregate));

            return $from === null || $to === null ? null : $from->diff($to)->format('%r%a');
        }

        // if(bedingung, dann[, sonst]): nur der gewählte Zweig wird gerechnet; ohne „sonst“ ist das Ergebnis leer.
        if ($node['call'] === 'if') {
            if (self::truthy($this->evaluate($args[0], $field, $aggregate))) {
                return $this->evaluate($args[1], $field, $aggregate);
            }

            return isset($args[2]) ? $this->evaluate($args[2], $field, $aggregate) : null;
        }

        if ($node['call'] === 'coalesce') {
            foreach ($args as $arg) {
                if (($value = $this->evaluate($arg, $field, $aggregate)) !== null) {
                    return $value;
                }
            }

            return null;
        }

        $values = array_map(fn (array $arg): ?string => $this->evaluate($arg, $field, $aggregate), $args);

        if (in_array(null, $values, true)) {
            return null;
        }

        return match ($node['call']) {
            'round' => bcround($values[0], (int) ($values[1] ?? 0), RoundingMode::HalfAwayFromZero),
            'roundup' => bcround($values[0], (int) ($values[1] ?? 0), RoundingMode::AwayFromZero),
            'rounddown' => bcround($values[0], (int) ($values[1] ?? 0), RoundingMode::TowardsZero),
            'abs' => ltrim($values[0], '-'),
            'min' => array_reduce(array_slice($values, 1), static fn (string $carry, string $v): string => self::order($v, $carry) < 0 ? $v : $carry, $values[0]),
            'max' => array_reduce(array_slice($values, 1), static fn (string $carry, string $v): string => self::order($v, $carry) > 0 ? $v : $carry, $values[0]),
            default => $this->plugin((string) $node['call'], $values),
        };
    }

    /** Reihenfolge zweier Werte: Zahlen exakt, Datumswerte als Text (chronologisch). */
    public static function order(string $a, string $b): int
    {
        return self::decimal($a) !== null && self::decimal($b) !== null ? bccomp($a, $b, self::SCALE) : strcmp($a, $b) <=> 0;
    }

    /**
     * Datum plus n Tage; leer, sobald eine Seite leer ist, n zu gross ist oder das Ergebnis vor 1000 bzw. nach 9999
     * läge (FORMULA_SPEC Abschnitt 14).
     */
    public static function addDays(?string $date, ?string $days): ?string
    {
        $days = self::decimal($days);

        if ($date === null || $days === null || ! FormulaAnalyzer::isDate(substr($date, 0, 10))) {
            return null;
        }

        $days = bcround($days, 0, RoundingMode::HalfAwayFromZero);

        if (bccomp(ltrim($days, '-'), (string) self::MAX_DAYS) > 0) {
            return null;
        }

        $time = strlen($date) > 10 ? substr($date, 11, 8) : '00:00:00';
        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr($date, 0, 10).' '.$time, new DateTimeZone('UTC'));

        if ($start === false) {
            return null;
        }

        $result = $start->modify(((int) $days >= 0 ? '+' : '').(int) $days.' days');
        $year = (int) $result->format('Y');

        return $year < 1000 || $year > 9999 ? null : self::dateText($result);
    }

    /** Datum eines Werts 'JJJJ-MM-TT[ HH:MM:SS]' (Uhrzeit fällt weg); null, wenn es keins ist. */
    private static function day(?string $value): ?DateTimeImmutable
    {
        $date = substr((string) $value, 0, 10);

        if (! FormulaAnalyzer::isDate($date)) {
            return null;
        }

        return DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC')) ?: null;
    }

    /**
     * Formelfunktion eines Plugins; fehlt das Plugin oder ruht es, ist das Ergebnis leer.
     *
     * @param  list<string>  $values
     */
    private function plugin(string $name, array $values): ?string
    {
        $function = app(PluginRegistry::class)->formulaFunctions()[$name] ?? null;

        if ($function === null) {
            return null;
        }

        // Ein Fehler im Plugin soll das Speichern nicht verhindern: Ergebnis leer, Fehler ins Log.
        try {
            return self::decimal(($function->evaluate)($values));
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
