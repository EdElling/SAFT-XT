<?php

declare(strict_types=1);

namespace App\DynamicData\Bulk;

use App\DynamicData\DataAccess;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Formula\Recalculator;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Art „Formel“ einer Sammeländerung (BULK_EDIT.md §12 Fragen 5–8): eine Formel der Formelsprache je Datensatz. Das
 * eigene Feld ist erlaubt und meint den bisherigen Wert; berechnete Felder und Summen über Kind-Datensätze lesen den
 * gespeicherten Stand. Ausgewertet wird streng (Kontext „Sammeländerung“, FORMULA_SPEC.md Abschnitt 1): eine Division
 * durch 0 ist ein Fehler, ein leeres Ergebnis lässt den Datensatz unverändert.
 *
 * Felder des Haupt-Datensatzes (verknüpfung.feld, B-166 E2, FORMULA_SPEC Abschnitt 15) liest die Sammeländerung im
 * Namen der Person: nur aus Tabellen, die sie sehen darf, und mit ihrem Zeilenrecht – ein nicht sichtbarer
 * Haupt-Datensatz gilt als leer. Ein Feld der eigenen Tabelle, das dieselbe Sammeländerung ändert, ist über eine
 * Verknüpfung nicht erlaubt: Sein Wert hinge von der Reihenfolge ab (BULK_EDIT.md §12 Frage 7).
 */
final class BulkFormula
{
    /**
     * Formel prüfen und in einen Baum übersetzen. Mit $target muss das Ergebnis zum Feld passen (Zahl für Zahl- und
     * Ja/Nein-Felder, Datum für Datumsfelder, FORMULA_SPEC Abschnitt 4). $changing nennt die Felder, die die
     * Sammeländerung ändert (ohne Angabe das Zielfeld).
     *
     * @param  list<string>|null  $changing
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    public static function compile(CustomTable $table, string $formula, ?string $today = null, ?string $now = null, ?CustomField $target = null, ?array $changing = null): array
    {
        if (trim($formula) === '') {
            throw FormulaException::general(__('data.bulk.errors.formula_empty'));
        }

        // Kein „eigenes Feld“: In einer Sammeländerung ist es der bisherige Wert, kein Kreis. today() ist erlaubt, weil
        // das Ergebnis einmal geschrieben wird, und wird hier als festes Datum eingesetzt (FORMULA_SPEC Abschnitt 14).
        $compiled = app(FormulaAnalyzer::class)->compile($formula, $table->fields->keyBy('name')->all(), '', $table->name, allowToday: true);
        self::checkMasters($table, $compiled['ast'], $changing ?? ($target === null ? [] : [$target->name]));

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
     * Ergebnis für den Datensatz, ungerundet; null = leer. $masters sind die Haupt-Datensätze je Tabelle und Schlüssel
     * (masters()); fehlt einer, wird er einzeln gelesen.
     *
     * @param  array<string, mixed>  $ast
     * @param  array<string, array<string, DynamicRecord|null>>  $masters
     *
     * @throws FormulaException bei Division durch 0
     */
    public static function evaluate(array $ast, DynamicRecord $record, array &$masters = []): ?string
    {
        $tables = array_column(FormulaAnalyzer::masters($ast), 'table', 'relation');

        return app(Evaluator::class)->evaluateStrict(
            $ast,
            static function (string $name) use ($record, $tables, &$masters): mixed {
                if (! str_contains($name, '.')) {
                    return $record->getAttribute($name);
                }

                [$relation, $field] = explode('.', $name, 2);
                $key = $record->getAttribute($relation);
                $table = $tables[$relation] ?? null;

                if ($table === null || $key === null || $key === '') {
                    return null;
                }

                if (! isset($masters[$table]) || ! array_key_exists((string) $key, $masters[$table])) {
                    $masters[$table][(string) $key] = self::masters([$relation => $table], [$record])[$table][(string) $key] ?? null;
                }

                return ($masters[$table][(string) $key] ?? null)?->getAttribute($field);
            },
            static fn (array $node): mixed => Recalculator::aggregate($node, $record->getKey()),
        );
    }

    /**
     * Haupt-Datensätze der Datensätze, eine Abfrage je Verknüpfung: im Namen der Person (Zeilenrecht *sehen*), mit
     * Papierkorb wie bei berechneten Feldern. Nicht sichtbare oder fehlende stehen als null darin. Ohne $asPerson
     * (Nachfilter einer Auswahl mit deklarierter Wirkung, B-259) ohne Zeilenrechte.
     *
     * @param  array<string, string>  $relations  Verknüpfungsfeld => Tabelle des Haupt-Datensatzes
     * @param  iterable<DynamicRecord>  $records
     * @return array<string, array<string, DynamicRecord|null>> Tabelle => Schlüssel => Haupt-Datensatz
     */
    public static function masters(array $relations, iterable $records, bool $asPerson = true): array
    {
        $found = [];

        foreach ($relations as $relation => $table) {
            $keys = [];

            foreach ($records as $record) {
                $key = $record->getAttribute($relation);

                if ($key !== null && $key !== '') {
                    $keys[(string) $key] = $key;
                }
            }

            if ($keys === []) {
                continue;
            }

            try {
                $query = $asPerson
                    ? DynamicRecord::forTableName($table)->newQuery()
                    : DynamicRecord::forTableName($table)->newQuery()->withoutRowAccess();
            } catch (ModelNotFoundException) {
                continue;
            }

            $rows = $query->withTrashed()->whereIn($query->getModel()->getKeyName(), array_values($keys))->get()
                ->keyBy(static fn (DynamicRecord $r): string => (string) $r->getKey());

            foreach (array_keys($keys) as $key) {
                $found[$table][(string) $key] = $rows->get((string) $key);
            }
        }

        return $found;
    }

    /**
     * Felder des Haupt-Datensatzes: Die Person muss die Tabelle sehen dürfen; über eine Verknüpfung auf die eigene
     * Tabelle kein Feld, das diese Sammeländerung ändert.
     *
     * @param  array<string, mixed>  $ast
     * @param  list<string>  $changing
     *
     * @throws FormulaException
     */
    private static function checkMasters(CustomTable $table, array $ast, array $changing): void
    {
        foreach (FormulaAnalyzer::masters($ast) as $master) {
            $path = $master['relation'].'.'.$master['field'];

            if ($master['table'] === $table->name && in_array($master['field'], $changing, true)) {
                throw FormulaException::general(__('data.bulk.errors.master_changing', ['path' => $path]));
            }

            $source = $master['table'] === $table->name ? $table : CustomTable::query()->where('name', $master['table'])->first();

            if ($source === null || ! DataAccess::current($source, 'view')) {
                throw FormulaException::general(__('data.bulk.errors.master_hidden', ['path' => $path]));
            }
        }
    }
}
