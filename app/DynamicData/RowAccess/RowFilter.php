<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\ExternalData\Snapshots\SnapshotService;
use App\Models\CustomTable;
use Illuminate\Database\Query\Builder;

/**
 * Zeilenrechte für Lesestellen mit dem Query Builder (B-020 Z2c, ARCHITECTURE Nr. 37): das Gegenstück zu
 * RowAccessScope für Abfragen am Model vorbei (Auswertungen, Nr. 31). Je Tabelle bzw. Alias aufgerufen – bei der Basis
 * im `WHERE`, bei Joins in der `ON`-Bedingung (ein nicht sichtbarer Master ergibt leere Spalten, die Zeile bleibt).
 *
 * Dieselbe Regel wie der Scope (RowAccess::forScope(), Z2b-i): ohne Person, für den Super-Admin, ohne Einschränkung und
 * ohne Recht *sehen* auf die Tabelle ungefiltert. Jede Datei, die das aufruft, steht im Teil „query_builder“ von
 * tests/Fixtures/read-sites.json mit scope „person“ (Architekturtest 8).
 */
final class RowFilter
{
    /**
     * @param  string  $alias  Tabellenname bzw. Alias der Tabelle in der Abfrage
     * @param  SnapshotSources|null  $sources  angebundene Tabellen werden aus ihren Datenständen gelesen (Z2c-c)
     */
    public static function apply(Builder $query, CustomTable $table, string $alias, ?SnapshotSources $sources = null): void
    {
        $snapshot = $sources !== null && $table->isExternal();
        $rule = app(RowAccess::class)->forScope($table, $snapshot ? $sources : null);

        // Spalte für „keine“ (whereIn(…, []) wird zu 0 = 1): im Datenstand die Zeilennummer, sonst der Schlüssel bzw. die
        // erste Schlüsselspalte (Z2b-a′).
        $key = $snapshot ? SnapshotService::ROW_COLUMN : ($table->keyColumn() ?? $table->keyColumns()[0] ?? 'id');

        $rule->apply($query, $alias, $key);
    }
}
