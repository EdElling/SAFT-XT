<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\RowAccess\RowFilterCompiler;
use App\DynamicData\RowAccess\RowFilterContext;
use App\Models\DynamicRecord;
use Illuminate\Database\Eloquent\Builder;

/**
 * Führt eine Auswahl aus (ARCHITECTURE Nr. 52): Vorfilter über den Query Builder, Nachfilter mit dem Evaluator auf der
 * vorgefilterten Menge. Eine Auswahl ohne Person (Selection::$asPerson = false, Läufe mit deklarierter Wirkung, Nr. 49)
 * liest die Grundtabelle ohne Zeilenrechte. Sonst liest sie im Namen der angemeldeten Person – die Grundtabelle über den Zeilen-Scope
 * (RowAccessScope), Pfade und exists() über den Filter je Alias im RowFilterCompiler, Felder des Haupt-Datensatzes im Nachfilter
 * wie die Sammeländerung (ein nicht sichtbarer gilt als leer). Ohne Person liest auch der Nachfilter die Haupt-Datensätze
 * ohne Zeilenrechte (B-259, Nr. 119).
 */
final class SelectionQuery
{
    public function __construct(private readonly RowFilterCompiler $compiler, private readonly Evaluator $evaluator) {}

    /**
     * Datensätze der Grundtabelle mit dem Vorfilter. Ohne Nachfilter (Klasse „ganz übersetzbar“) genau die Treffer.
     *
     * @return Builder<DynamicRecord>
     *
     * @throws FormulaException wenn ein Glied nicht mehr gültig ist (Feld entfernt oder geändert)
     */
    public function query(Selection $selection): Builder
    {
        $query = DynamicRecord::forTable($selection->table)->newQuery();

        // Ohne Person (gespeicherte Definition mit deklarierter Wirkung, Nr. 49): die ganze Grundtabelle; welche Tabellen
        // gelesen werden dürfen, hat der ProcessValidator gegen die Deklaration geprüft.
        return $this->constrain($selection->asPerson ? $query : $query->withoutRowAccess(), $selection);
    }

    /**
     * Vorfilter an eine vorhandene Abfrage derselben Tabelle hängen (Filter „Auswahl“ der Datenansicht).
     *
     * @template TBuilder of Builder<*>
     *
     * @param  TBuilder  $query
     * @return TBuilder
     *
     * @throws FormulaException
     */
    public function constrain(Builder $query, Selection $selection): Builder
    {
        $context = RowFilterContext::forSelection($selection->userId, $selection->asPerson);
        $alias = $query->getModel()->getTable();

        foreach ($selection->pre as $tree) {
            $condition = $this->compiler->prepare($selection->table, $tree, $context);
            $query->where(static fn ($q) => $condition($q, $alias));
        }

        return $query;
    }

    /**
     * Erfüllt der (vorgefilterte) Datensatz den Nachfilter? $masters sammelt gelesene Haupt-Datensätze über mehrere
     * Aufrufe.
     *
     * @param  array<string, array<string, DynamicRecord|null>>  $masters
     */
    public function matches(Selection $selection, DynamicRecord $record, array &$masters = []): bool
    {
        foreach ($selection->post as $ast) {
            $tables = array_column(FormulaAnalyzer::masters($ast), 'table', 'relation');
            $field = static function (string $name) use ($selection, $record, $tables, &$masters): mixed {
                if (! str_contains($name, '.')) {
                    return $record->getAttribute($name);
                }

                [$relation, $column] = explode('.', $name, 2);
                $key = $record->getAttribute($relation);
                $table = $tables[$relation] ?? null;

                if ($table === null || $key === null || $key === '') {
                    return null;
                }

                if (! isset($masters[$table]) || ! array_key_exists((string) $key, $masters[$table])) {
                    $masters[$table][(string) $key] = BulkFormula::masters([$relation => $table], [$record], $selection->asPerson)[$table][(string) $key] ?? null;
                }

                return ($masters[$table][(string) $key] ?? null)?->getAttribute($column);
            };

            if (! $this->evaluator->evaluateCondition($ast, $field, static fn (array $node): mixed => Recalculator::aggregate($node, $record->getKey()))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Anzahl der Treffer. Mit Nachfilter genau, solange der Vorfilter höchstens APP_DATA_BULK_MAX Datensätze liefert;
     * darüber (bei einer Grenze) „höchstens“ die Treffer des Vorfilters (genau zählt dann eine Arbeit, P1a.2).
     *
     * @throws FormulaException
     */
    public function count(Selection $selection): SelectionCount
    {
        $candidates = $this->query($selection)->count();

        if ($selection->post === []) {
            return SelectionCount::exactly($candidates);
        }

        $limit = (int) config('dynamic_data.bulk_max');

        // 0 = ohne Grenze, wie bei der Sammeländerung.
        if ($limit > 0 && $candidates > $limit) {
            return new SelectionCount(null, $candidates);
        }

        $count = 0;
        $masters = [];

        foreach ($this->query($selection)->cursor() as $record) {
            $count += $this->matches($selection, $record, $masters) ? 1 : 0;
        }

        return SelectionCount::exactly($count);
    }
}
