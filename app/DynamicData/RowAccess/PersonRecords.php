<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;

/**
 * Der eigene Datensatz einer Person in einer Personen-Tabelle für `me()` (B-020 Z4, ARCHITECTURE Nr. 77): die
 * Datensätze, deren Benutzer-Feld auf sie zeigt, ohne Papierkorb. Geliefert werden die Werte eines Felds bzw. ohne Feld
 * die Schlüssel, ohne Leeres und ohne Doppel; mehrere Datensätze gelten mit Oder. Gelesen wird ohne Zeilenrechte
 * (`system` in read-sites.json): Es ist SAFTs eigene Regel, nicht die Sicht der Person auf die Personen-Tabelle.
 * Je Person und Bezug einmal; RowAccess hält das Ergebnis je Schlüssel der Person.
 */
final class PersonRecords
{
    /**
     * @return list<bool|int|string>
     */
    public function values(int $userId, CustomTable $table, CustomField $userField, ?CustomField $field): array
    {
        $model = DynamicRecord::forTable($table);
        $column = $field === null ? (string) $table->keyColumn() : $field->name;
        $values = $model->newQuery()->withoutRowAccess()->where($model->qualifyColumn($userField->name), $userId)->pluck($model->qualifyColumn($column))->all();

        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $value): mixed => is_scalar($value) ? $value : null, $values),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        ), SORT_REGULAR));
    }
}
