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
}
