<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Reports\Dialects\QueryDialectResolver;

/**
 * Hinweis „kein Treffer“ im Rollenformular (B-020 Z3c, ROW_ACCESS.md §4.2): Für jeden Textvergleich `feld = 'wert'`
 * einer Einschränkung prüft eine Abfrage, ob ein Datensatz der Tabelle des Felds (bei Pfaden die Tabelle am Ende des
 * Pfads, z. B. „Kursarten“) den Wert hat – so fallen Tippfehler und umbenannte Bezeichnungen auf. Nur ein Hinweis, kein
 * Fehler: Bei der Installation einer App gibt es noch keine Daten. Gelesen wird ohne Scope (`system` in
 * read-sites.json): Es geht um den Wert, nicht um die Sicht der Person am Bildschirm.
 */
final class RowFilterTextCheck
{
    public function __construct(private readonly QueryDialectResolver $dialects) {}

    /**
     * @param  array<string, mixed>  $tree
     * @return list<array{table: string, field: string, value: string}> Vergleiche ohne Treffer
     */
    public function unmatched(array $tree): array
    {
        $comparisons = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$comparisons): void {
            if (($node['op'] ?? null) === '=' && isset($node['left']['field_id'], $node['right']['str'])) {
                $comparisons[] = [(int) $node['left']['field_id'], (string) $node['right']['str']];
            }
        });

        if ($comparisons === []) {
            return [];
        }

        $fields = CustomField::query()->whereKey(array_column($comparisons, 0))->with('customTable')->get()->keyBy('id');
        $missing = [];

        foreach ($comparisons as [$fieldId, $value]) {
            $field = $fields[$fieldId] ?? null;
            $table = $field?->customTable;

            if (! $field instanceof CustomField || ! $table instanceof CustomTable || RowFilterTypes::kind($field) !== RowFilterTypes::TEXT) {
                continue;
            }

            $model = DynamicRecord::forTable($table);
            $query = $model->newQuery()->withoutRowAccess();
            $this->dialects->for($model->getConnection())->whereTextEquals($query->getQuery(), $model->qualifyColumn($field->name), '=', $value);

            if (! $query->exists()) {
                $missing[] = ['table' => (string) $table->label, 'field' => (string) $field->label, 'value' => $value];
            }
        }

        return $missing;
    }
}
