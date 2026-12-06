<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\Exceptions\BusinessRuleException;

/** Formel nicht lesbar oder nicht zulässig; mit Stelle (Zeichen, ab 1) für die Meldung. */
final class FormulaException extends BusinessRuleException
{
    /** Code eines Fehlers, den auch die Auswertung in PHP nicht heilt (Dateifeld im Vergleich, B-226). */
    public const string FINAL = 'dynamic.formula.final';

    public static function at(int $position, string $message, string $code = 'dynamic.formula'): self
    {
        return new self(__('tables.formula.errors.at', ['position' => $position, 'message' => $message]), $code);
    }

    /** Division durch 0 in der strengen Auswertung (Sammeländerung). */
    public static function divisionByZero(): self
    {
        return new self(__('tables.formula.errors.division_by_zero'), 'dynamic.formula.division_by_zero');
    }

    public static function general(string $message): self
    {
        return new self($message, 'dynamic.formula');
    }
}
