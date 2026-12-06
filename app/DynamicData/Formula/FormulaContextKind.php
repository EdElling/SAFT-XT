<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Selection\SelectionAnalyzer;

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

    /** Berechneter Wert bzw. berechnete Spalte einer Auswertung: Felder als [Bezeichnung], Trennzeichen „;“. */
    case Report = 'report';

    /** Kennzahl aus Werten einer Auswertung: wie Report, ohne Datumsfunktionen (die Werte sind Zahlen). */
    case ReportCalc = 'report_calc';

    /** Bedingung eines Zeilenrechts (sehen bzw. ändern und löschen): Vergleiche, and/or, Funktionen des RowFilterAnalyzer. */
    case RowAccess = 'row_access';

    /**
     * Auswahl einer Menge (B-142 P1a.1, ARCHITECTURE Nr. 52): wie Feld mit today() und now(), dazu isblank(), exists()
     * und user() aus dem Zeilenrecht; ohne Zusammenfassungen, weil eine Person auswählt (B-210).
     */
    case Selection = 'selection';

    /** Rechenzeichen und Vergleiche der Kontexte, die in PHP rechnen. */
    public const array OPERATORS = ['+', '-', '*', '/', '(', ')', ',', '=', '<>', '<', '<=', '>', '>=', 'and', 'or'];

    /** Rechenzeichen der Auswertungen (Schreibweise wie in der Anzeige; * / - gelten gleich). */
    public const array REPORT_OPERATORS = ['+', '−', '×', '÷', '(', ')', ';'];

    /** Vergleiche und Klammern des Zeilenrechts (es rechnet nicht). */
    public const array ROW_ACCESS_OPERATORS = ['=', '<>', '<', '<=', '>', '>=', 'and', 'or', '(', ')'];

    /**
     * Rechenzeichen und Vergleiche, die der Formeleditor als Knopf anbietet.
     *
     * @return list<string>
     */
    public function operators(): array
    {
        return match ($this) {
            self::Report, self::ReportCalc => self::REPORT_OPERATORS,
            self::RowAccess => self::ROW_ACCESS_OPERATORS,
            default => self::OPERATORS,
        };
    }

    /** Wo die Erklärungen der Knöpfe stehen: Zeilenrecht eigene, alle übrigen die der Formeln. */
    public function tipPrefix(): string
    {
        return $this === self::RowAccess ? 'row_access.form.tips.' : 'tables.formula.tips.';
    }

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
            self::Report => [...array_keys(FormulaAnalyzer::FUNCTIONS), ...array_keys(FormulaAnalyzer::DATE_FUNCTIONS)],
            self::ReportCalc => array_keys(FormulaAnalyzer::FUNCTIONS),
            self::RowAccess => array_keys(RowFilterAnalyzer::FUNCTIONS),
            self::Selection => [...$base, ...FormulaAnalyzer::CLOCK_FUNCTIONS, ...SelectionAnalyzer::PREFILTER_ONLY],
        };
    }

    /** Funktionen ohne Angaben, die mit Klammern eingefügt werden. */
    public function takesNoArguments(string $function): bool
    {
        return in_array($function, FormulaAnalyzer::CLOCK_FUNCTIONS, true) || (in_array($this, [self::RowAccess, self::Selection], true) && $function === 'user');
    }

    /** Felder des Haupt-Datensatzes (verknüpfung.feld, Abschnitt 15); gilt für tableGroups(). */
    public function offersMasters(): bool
    {
        return in_array($this, [self::Field, self::BulkChange, self::Selection], true);
    }

    /** Zusammenfassungen über Kind-Tabellen und berechnete Felder (eine Bedingung läuft vor den Formeln). */
    public function offersComputed(): bool
    {
        return in_array($this, [self::Field, self::BulkChange], true);
    }

    /** Funktionen aus Plugins (B-107) gibt es nur, wo PHP rechnet (Abschnitt 2, Spalte Feld). */
    public function offersPlugins(): bool
    {
        return in_array($this, [self::Field, self::BulkChange, self::Condition, self::Selection], true);
    }
}
