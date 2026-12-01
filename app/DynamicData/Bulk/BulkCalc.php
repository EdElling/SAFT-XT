<?php

declare(strict_types=1);

namespace App\DynamicData\Bulk;

use App\DynamicData\Formula\Evaluator;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use RoundingMode;

/**
 * Art „rechnen“ einer Sammeländerung (BULK_EDIT.md §4, §12): Zahl + − × ÷ und „um %“ mit Runden (kaufmännisch, auf
 * oder ab, B-168) auf die Stellen des Felds, auf Stellen oder ein Vielfaches, exakt mit bcmath wie die Formelsprache; Datum ± Tage oder Monate ohne Überlauf am
 * Monatsende. Ein leerer Wert bleibt leer (der Datensatz wird übersprungen).
 */
final class BulkCalc
{
    public const array NUMBER_OPERATORS = ['add', 'sub', 'mul', 'div', 'percent'];

    public const array DATE_OPERATORS = ['add_days', 'sub_days', 'add_months', 'sub_months'];

    public const string ROUND_DIGITS = 'digits';

    public const string ROUND_MULTIPLE = 'multiple';

    /** Rundungsart (B-168): kaufmännisch, aufrunden (von 0 weg), abrunden (zu 0 hin) wie round/roundup/rounddown. */
    public const string ROUND_HALF = 'half';

    public const string ROUND_UP = 'up';

    public const string ROUND_DOWN = 'down';

    public const array ROUND_DIRECTIONS = [self::ROUND_HALF, self::ROUND_UP, self::ROUND_DOWN];

    /** Höchstens so viele Tage bzw. Monate auf einmal. */
    public const int MAX_DATE_OPERAND = 99999;

    private const int SCALE = 12;

    /** Zahl-Eingabe als Dezimalzahl-Text (Komma oder Punkt), null bei ungültig. */
    public static function number(mixed $value): ?string
    {
        return is_scalar($value) ? Evaluator::decimal(str_replace([',', "'", ' '], ['.', '', ''], trim((string) $value))) : null;
    }

    /**
     * Neue Zahl; null, wenn der bisherige Wert leer ist. $scale = Nachkommastellen des Felds (Ganzzahl 0).
     *
     * @param  string|null  $roundMode  ROUND_DIGITS, ROUND_MULTIPLE oder null (nur auf das Feld)
     * @param  string  $direction  ROUND_HALF, ROUND_UP oder ROUND_DOWN
     */
    public static function calculate(mixed $current, string $operator, string $operand, int $scale, ?string $roundMode = null, ?string $roundValue = null, string $direction = self::ROUND_HALF): ?string
    {
        $base = Evaluator::decimal($current);

        if ($base === null) {
            return null;
        }

        $result = match ($operator) {
            'add' => bcadd($base, $operand, self::SCALE),
            'sub' => bcsub($base, $operand, self::SCALE),
            'mul' => bcmul($base, $operand, self::SCALE),
            'div' => bcdiv($base, $operand, self::SCALE),
            'percent' => bcmul($base, bcadd('1', bcdiv($operand, '100', self::SCALE), self::SCALE), self::SCALE),
            default => throw new InvalidArgumentException("Unbekannte Rechenart: {$operator}"),
        };

        if ($roundMode === self::ROUND_DIGITS && $roundValue !== null) {
            $result = self::roundTo($result, min((int) $roundValue, $scale), $direction);
        } elseif ($roundMode === self::ROUND_MULTIPLE && $roundValue !== null) {
            $result = self::roundToMultiple($result, $roundValue, $direction);
        } else {
            $result = self::roundTo($result, $scale, $direction);
        }

        return (string) Evaluator::round($result, $scale);
    }

    /** Auf $digits Nachkommastellen in der Rundungsart runden. */
    public static function roundTo(string $value, int $digits, string $direction): string
    {
        return bcround($value, $digits, match ($direction) {
            self::ROUND_UP => RoundingMode::AwayFromZero,
            self::ROUND_DOWN => RoundingMode::TowardsZero,
            default => RoundingMode::HalfAwayFromZero,
        });
    }

    /**
     * Auf ein Vielfaches runden. Kaufmännisch wie bisher als round(x / v) × v; auf- und abrunden exakt über den Rest
     * (bcmod, Vorzeichen von x), damit bei grossem v keine Stelle der Division verloren geht.
     */
    public static function roundToMultiple(string $value, string $multiple, string $direction): string
    {
        if ($direction !== self::ROUND_UP && $direction !== self::ROUND_DOWN) {
            return bcmul(bcround(bcdiv($value, $multiple, self::SCALE), 0, RoundingMode::HalfAwayFromZero), $multiple, self::SCALE);
        }

        $rest = bcmod($value, $multiple, self::SCALE);
        $down = bcsub($value, $rest, self::SCALE);

        if ($direction === self::ROUND_DOWN || bccomp($rest, '0', self::SCALE) === 0) {
            return $down;
        }

        return bccomp($value, '0', self::SCALE) < 0 ? bcsub($down, $multiple, self::SCALE) : bcadd($down, $multiple, self::SCALE);
    }

    /** Neues Datum (Uhrzeit bleibt); null, wenn der bisherige Wert leer ist. 31.01. + 1 Monat = 28./29.02. */
    public static function shift(mixed $current, string $operator, int $amount, bool $withTime): ?string
    {
        if ($current === null || $current === '') {
            return null;
        }

        $date = $current instanceof DateTimeInterface ? CarbonImmutable::instance($current) : CarbonImmutable::parse((string) $current);

        $date = match ($operator) {
            'add_days' => $date->addDays($amount),
            'sub_days' => $date->subDays($amount),
            'add_months' => $date->addMonthsNoOverflow($amount),
            'sub_months' => $date->subMonthsNoOverflow($amount),
            default => throw new InvalidArgumentException("Unbekannte Rechenart: {$operator}"),
        };

        return $date->format($withTime ? 'Y-m-d H:i:s' : 'Y-m-d');
    }

    /** Passt das Vielfache in die Nachkommastellen des Felds (0,05 bei 2 Stellen ja, 0,005 nein) und ist es > 0? */
    public static function validMultiple(string $multiple, int $scale): bool
    {
        return bccomp($multiple, '0', self::SCALE) > 0 && bccomp((string) Evaluator::round($multiple, $scale), $multiple, self::SCALE) === 0;
    }
}
