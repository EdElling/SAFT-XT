<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\DynamicRecord;
use App\Plugins\PluginListenerScope;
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
 *
 * Liest ein Plugin-Listener (PluginListenerScope) eine Tabelle, die für die Person eingeschränkt ist, steht einmal je
 * Plugin und Tabelle ein Hinweis im Systemprotokoll (Z2c-i): gefiltert ist die sichere Voreinstellung, aber Fachlogik,
 * die alle Datensätze braucht, liest über die Plugin-API mit withoutAuthorization().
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

        $rule = app(RowAccess::class)->forScope($table);

        if ($rule->isAll()) {
            return;
        }

        // Ein Plugin-Listener liest gefiltert: Hinweis im Systemprotokoll, einmal je Plugin und Tabelle (Z2c-i).
        app(PluginListenerScope::class)->noticeFiltered($table->name);

        // Spalte für „keine“ (whereIn(…, []) wird zu 0 = 1): der Schlüssel bzw. bei angebundenen Tabellen ohne
        // Schlüssel die erste Spalte (TableDefinition::fromExternalTable), Z2b-a′.
        $rule->apply($builder, self::qualifier($builder, $model), $model->getKeyName());
    }

    /**
     * Tabellenname bzw. Alias in der Abfrage: Unterabfragen auf dieselbe Tabelle (Verknüpfung auf sich selbst) lesen
     * mit from('tabelle as alias').
     *
     * @param  Builder<covariant Model>  $builder
     */
    private static function qualifier(Builder $builder, Model $model): string
    {
        $from = $builder->getQuery()->from;

        if (is_string($from) && preg_match('/\s+as\s+([^\s]+)$/i', $from, $match) === 1) {
            return $match[1];
        }

        return $model->getTable();
    }
}
