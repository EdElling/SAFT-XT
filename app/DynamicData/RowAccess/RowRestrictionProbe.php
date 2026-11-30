<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\Formula\FormulaException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;

/**
 * Zähler zur Probe im Rollenformular (B-020 Z2d-b, ROW_ACCESS.md §8): „Für Anna Muster wären 12 von 340 Kursen
 * sichtbar.“ Zählt für eine **gegebene** Person mit der gerade eingegebenen Einschränkung, ohne die Anmeldung zu
 * wechseln (RowAccess::ruleForPerson()). Beide Abfragen lesen ohne den Scope der angemeldeten Person
 * (withoutRowAccess(), scope „system“ in read-sites.json): Die Gesamtzahl ist die der Tabelle, die sichtbare Zahl die
 * der gewählten Person – der Filter der Person am Bildschirm wäre an beiden Stellen falsch.
 */
final class RowRestrictionProbe
{
    public function __construct(private readonly RowAccess $access) {}

    /**
     * @param  array<string, mixed>  $tree  Baum der Einschränkung *sehen*
     * @return array{visible: int, total: int}
     *
     * @throws FormulaException wenn der Baum nicht gültig ist
     */
    public function count(User $person, CustomTable $table, array $tree): array
    {
        $rule = $this->access->ruleForPerson($person, $table, $tree);

        $total = DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->count();

        $model = DynamicRecord::forTable($table);
        $query = $model->newQuery()->withoutRowAccess();
        $rule->apply($query, $model->getTable(), $model->getKeyName());

        return ['visible' => $query->count(), 'total' => $total];
    }
}
