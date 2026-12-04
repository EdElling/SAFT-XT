<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

/**
 * Stelle, an der eine Formel eingegeben wird (FORMULA_SPEC.md Abschnitt 1). Welche Funktionen der Formeleditor dort
 * anbietet, folgt aus den Listen des FormulaAnalyzer, die FormulaSpecTest mit der Funktionsmatrix (Abschnitt 2)
 * vergleicht – eine neue Funktion erscheint so nur dort, wo sie erlaubt ist.
 */
enum FormulaContextKind: string
{
    /** Berechnetes Feld des Table-Designers. */
    case Field = 'field';

    /** Art „Formel“ der Sammeländerung: wie Feld, dazu today() und now(). */
    case BulkChange = 'bulk_change';

    /** „Vergeben, wenn“ eines Nummernkreises: wie Feld, ohne Aggregate und berechnete Felder. */
    case Condition = 'condition';

    /** Rechenzeichen und Vergleiche, die als Knopf angeboten werden (in allen Kontexten dieser Aufzählung gleich). */
    public const array OPERATORS = ['+', '-', '*', '/', '(', ')', ',', '=', '<>', '<', '<=', '>', '>=', 'and', 'or'];

    /**
     * Funktionen in der Reihenfolge der Anzeige: Rechnen, Bedingung und Text, Datum, Zusammenfassungen.
     *
     * @return list<string>
     */
    public function functions(): array
    {
        $base = [
            ...array_keys(FormulaAnalyzer::FUNCTIONS),
            'if',
            ...FormulaAnalyzer::TEXT_FUNCTIONS,
            ...array_values(array_diff(array_keys(FormulaAnalyzer::DATE_FUNCTIONS), FormulaAnalyzer::CLOCK_FUNCTIONS)),
        ];
        // min und max gibt es als Funktion und als Aggregat: einmal genügt.
        $aggregates = array_values(array_diff(FormulaAnalyzer::AGGREGATES, $base));

        return match ($this) {
            self::Field => [...$base, ...$aggregates],
            self::BulkChange => [...$base, ...FormulaAnalyzer::CLOCK_FUNCTIONS, ...$aggregates],
            self::Condition => $base,
        };
    }

    /** Felder des Haupt-Datensatzes (verknüpfung.feld, Abschnitt 15). */
    public function offersMasters(): bool
    {
        return $this !== self::Condition;
    }

    /** Zusammenfassungen über Kind-Tabellen und berechnete Felder (eine Bedingung läuft vor den Formeln). */
    public function offersComputed(): bool
    {
        return $this !== self::Condition;
    }
}
