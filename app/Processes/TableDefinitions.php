<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use Illuminate\Database\Eloquent\Collection;

/**
 * Aktive Definitionen mit freigegebener Version je Grundtabelle, Regeln und Prozesse in **einer** Abfrage je Tabelle
 * und Anfrage (Abfragebudget der Datenseite, B-150, B-272 W1): RuleRegistry (Regeln, Knöpfe) und ProcessTriggers
 * (Prozesse beim Speichern und von Hand am Datensatz) lesen hier. Sortiert nach Reihenfolge und Schlüssel. Als „scoped“
 * gebunden; gespeicherte oder gelöschte Definitionen leeren den Speicher (ProcessDefinition::booted()).
 */
final class TableDefinitions
{
    /** @var array<int, Collection<int, ProcessDefinition>> */
    private array $byTable = [];

    /** @return Collection<int, ProcessDefinition> */
    public function forTable(int $tableId): Collection
    {
        return $this->byTable[$tableId] ??= ProcessDefinition::query()->with('owner')
            ->whereIn('kind', [ProcessFormat::RULE, ProcessFormat::PROCESS])
            ->where('custom_table_id', $tableId)
            ->where('is_active', true)
            ->whereNotNull('current_version')
            ->orderBy('sort_order')->orderBy('key')
            ->get();
    }

    public function flush(): void
    {
        $this->byTable = [];
    }
}
