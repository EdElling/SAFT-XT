<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\DynamicRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Zeilenrechte als voreingestellter Filter (B-020 Z2b, ARCHITECTURE Nr. 37): Jede Eloquent-Abfrage auf DynamicRecord
 * liefert nur die Datensätze, die die Person sehen darf (RowAccess::forScope()). Ohne Person, für den Super-Admin
 * ohne „Ansicht als Rolle“, ohne Einschränkung und ohne Recht *sehen* auf die Tabelle (Z2b-i: das prüfen die
 * Einstiegsstellen) bleibt die Abfrage unverändert.
 *
 * Ausnahmen sind genau die Lesestellen mit scope „system“ in tests/Fixtures/read-sites.json; sie rufen
 * withoutRowAccess() auf (lokaler Scope an DynamicRecord, Architekturtest 4). withoutGlobalScopes() ohne Argument würde auch diesen Scope entfernen
 * und ist an DynamicRecord-Abfragen verboten (Architekturtest 7).
 */
final class RowAccessScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! $model instanceof DynamicRecord || ($table = $model->customTable()) === null) {
            return;
        }

        // Spalte für „keine“ (whereIn(…, []) wird zu 0 = 1): der Schlüssel bzw. bei angebundenen Tabellen ohne
        // Schlüssel die erste Spalte (TableDefinition::fromExternalTable), Z2b-a′.
        app(RowAccess::class)->forScope($table)->apply($builder, $model->getTable(), $model->getKeyName());
    }
}
