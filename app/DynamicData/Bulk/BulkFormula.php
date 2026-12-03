<?php

declare(strict_types=1);

namespace App\DynamicData\Bulk;

use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Formula\Recalculator;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Carbon\CarbonImmutable;

/**
 * Art „Formel“ einer Sammeländerung (BULK_EDIT.md §12 Fragen 5–8): eine Formel der Formelsprache je Datensatz. Das
 * eigene Feld ist erlaubt und meint den bisherigen Wert; berechnete Felder und Summen über Kind-Datensätze lesen den
 * gespeicherten Stand. Ausgewertet wird streng (Kontext „Sammeländerung“, FORMULA_SPEC.md Abschnitt 1): eine Division
 * durch 0 ist ein Fehler, ein leeres Ergebnis lässt den Datensatz unverändert.
 */
final class BulkFormula
{
    /**
     * Formel prüfen und in einen Baum übersetzen. Mit $target muss das Ergebnis zum Feld passen (Zahl für Zahl- und
     * Ja/Nein-Felder, Datum für Datumsfelder, FORMULA_SPEC Abschnitt 4).
     *
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    public static function compile(CustomTable $table, string $formula, ?string $today = null, ?string $now = null, ?CustomField $target = null): array
    {
        if (trim($formula) === '') {
            throw FormulaException::general(__('data.bulk.errors.formula_empty'));
        }

        // Kein „eigenes Feld“: In einer Sammeländerung ist es der bisherige Wert, kein Kreis. today() ist erlaubt, weil
        // das Ergebnis einmal geschrieben wird, und wird hier als festes Datum eingesetzt (FORMULA_SPEC Abschnitt 14).
        $compiled = app(FormulaAnalyzer::class)->compile($formula, $table->fields->keyBy('name')->all(), '', $table->name, allowToday: true);

        // Felder des Haupt-Datensatzes kommen in der Sammeländerung mit B-166 E2.
        if (FormulaAnalyzer::masters($compiled['ast']) !== []) {
            throw FormulaException::general(__('tables.formula.errors.master_not_here'));
        }

        if ($target !== null) {
            FormulaAnalyzer::assertResult($compiled['type'], (string) FormulaAnalyzer::targetOf($target->type));
        }

        $today ??= CarbonImmutable::today()->toDateString();
        $now ??= self::moment(null);

        return Printer::map($compiled['ast'], static fn (array $node): array => match ($node['call'] ?? null) {
            'today' => ['str' => $today, 'type' => FormulaAnalyzer::DATE],
            'now' => ['str' => (string) Evaluator::value($now), 'type' => FormulaAnalyzer::DATETIME],
            default => $node,
        });
    }

    /**
     * Zeitpunkt für now(): der übergebene 'JJJJ-MM-TT HH:MM:SS' (Start der Sammeländerung) oder jetzt, in der Zeitzone der
     * Anwendung.
     */
    public static function moment(mixed $value): string
    {
        if (is_string($value) && preg_match('/^(\d{4}-\d{2}-\d{2}) \d{2}:\d{2}:\d{2}$/', $value, $m) === 1 && FormulaAnalyzer::isDate($m[1])) {
            return $value;
        }

        return CarbonImmutable::now()->format('Y-m-d H:i:s');
    }

    /**
     * Ergebnis für den Datensatz, ungerundet; null = leer.
     *
     * @param  array<string, mixed>  $ast
     *
     * @throws FormulaException bei Division durch 0
     */
    public static function evaluate(array $ast, DynamicRecord $record): ?string
    {
        return app(Evaluator::class)->evaluateStrict(
            $ast,
            static fn (string $field): mixed => $record->getAttribute($field),
            static fn (array $node): mixed => Recalculator::aggregate($node, $record->getKey()),
        );
    }
}
