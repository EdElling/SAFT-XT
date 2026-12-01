<?php

declare(strict_types=1);

namespace App\Reports\Dialects;

use App\DynamicData\Formula\FormulaAnalyzer;
use InvalidArgumentException;

/** Ein Datum, das als Literal in SQL steht, muss 'JJJJ-MM-TT' und gültig sein – sonst wäre es ein Einfallstor. */
final class DateLiteral
{
    public static function checked(string $date): string
    {
        if (! FormulaAnalyzer::isDate($date)) {
            throw new InvalidArgumentException("Kein Datum JJJJ-MM-TT: {$date}");
        }

        return $date;
    }

    /** Zeitpunkt 'JJJJ-MM-TT HH:MM:SS' mit gültigem Datum (now(), B-167). */
    public static function checkedMoment(string $moment): string
    {
        if (preg_match('/^(\d{4}-\d{2}-\d{2}) ([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $moment, $m) !== 1 || ! FormulaAnalyzer::isDate($m[1])) {
            throw new InvalidArgumentException("Kein Zeitpunkt JJJJ-MM-TT HH:MM:SS: {$moment}");
        }

        return $moment;
    }
}
