<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFormat;

/**
 * Aktive, freigegebene Regeln je Grundtabelle (B-142 P2.1, RULES.md §7.3): einmal je Anfrage bzw. Arbeit gelesen,
 * sortiert nach Reihenfolge und Schlüssel. Gespeicherte oder gelöschte Definitionen leeren den Speicher
 * (ProcessDefinition::booted()). Ob eine Freigabe noch gilt, prüft problem() einmal je Version (ProcessApproval).
 * Als „scoped“ gebunden: Eine Warteschlange beginnt jede Arbeit mit leerem Speicher.
 */
final class RuleRegistry
{
    /** @var array<int, list<array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>}>> */
    private array $byTable = [];

    /** @var array<int, string|null> Version => Grund, warum die Freigabe nicht gilt */
    private array $problems = [];

    /**
     * Regeln einer Tabelle in ihrer Reihenfolge.
     *
     * @return list<array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>}>
     */
    public function forTable(int $tableId): array
    {
        if (isset($this->byTable[$tableId])) {
            return $this->byTable[$tableId];
        }

        $rules = [];
        $definitions = ProcessDefinition::query()->rules()
            ->where('custom_table_id', $tableId)
            ->where('is_active', true)
            ->whereNotNull('current_version')
            ->orderBy('sort_order')->orderBy('key')
            ->get();

        foreach ($definitions as $definition) {
            $version = $definition->currentVersion();

            if ($version !== null && ($version->document()['kind'] ?? null) === ProcessFormat::RULE) {
                $rules[] = ['definition' => $definition, 'version' => $version, 'document' => $version->document()];
            }
        }

        return $this->byTable[$tableId] = $rules;
    }

    /** Grund, warum die Freigabe einer Version nicht mehr gilt (Code), sonst null; einmal je Version geprüft. */
    public function problem(ProcessVersion $version): ?string
    {
        if (! array_key_exists($version->id, $this->problems)) {
            // Erst hier aufgelöst: ProcessApproval braucht den ProcessValidator, der über Belege den Writer kennt.
            $this->problems[$version->id] = app(ProcessApproval::class)->problem($version);
        }

        return $this->problems[$version->id];
    }

    public function flush(): void
    {
        $this->byTable = [];
        $this->problems = [];
    }
}
