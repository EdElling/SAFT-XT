<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFormat;

/**
 * Aktive, freigegebene Regeln je Grundtabelle (B-142 P2.1, RULES.md §7.3): einmal je Anfrage bzw. Arbeit gelesen,
 * sortiert nach Reihenfolge und Schlüssel. Gespeicherte oder gelöschte Definitionen leeren den Speicher
 * (ProcessDefinition::booted()). Ob eine Freigabe noch gilt, prüft problem() einmal je Version (ProcessApproval).
 * Als „scoped“ gebunden: Eine Warteschlange beginnt jede Arbeit mit leerem Speicher.
 *
 * Probelauf (B-142 P2.2): trying() setzt für eine Definition die Fassung aus dem Editor ein, auch ungeprüft freigegeben
 * und inaktiv, mit der Wirkung, die sie deklariert; nur innerhalb des zurückgerollten Probelaufs (RuleTrial).
 *
 * @phpstan-type Rule array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>, effect: DeclaredEffect, trial: bool}
 */
final class RuleRegistry
{
    /** @var array<int, list<Rule>> */
    private array $byTable = [];

    /** @var array<int, string|null> Version => Grund, warum die Freigabe nicht gilt */
    private array $problems = [];

    /** @var array{definition: ProcessDefinition, table: int, document: array<string, mixed>}|null */
    private ?array $trying = null;

    /**
     * Regeln einer Tabelle und Phase in ihrer Reihenfolge.
     *
     * @param  string  $phase  RuleFormat::BEFORE oder AFTER
     * @return list<Rule>
     */
    public function forTable(int $tableId, string $phase): array
    {
        return array_values(array_filter($this->all($tableId), static fn (array $rule): bool => ($rule['document']['phase'] ?? RuleFormat::BEFORE) === $phase));
    }

    /**
     * Knöpfe der Tabelle (B-142 P2.4, Nr. 82): aktive, freigegebene Regeln für alle mit dem Ereignis `manual`.
     *
     * @return list<Rule>
     */
    public function buttons(int $tableId): array
    {
        return array_values(array_filter($this->forTable($tableId, RuleFormat::AFTER), static fn (array $rule): bool => ! $rule['trial']
            && ! $rule['definition']->isPersonal() && in_array(RuleFormat::MANUAL, (array) ($rule['document']['trigger']['events'] ?? []), true)));
    }

    /** Hat die Tabelle Regeln (gleich welcher Phase)? */
    public function has(int $tableId): bool
    {
        return $this->all($tableId) !== [];
    }

    /**
     * Felder, die eine Regel vorher beim Anlegen mit `set` setzt (B-142 P2.3): Name => Name der ersten Regel. Ein solches
     * Pflichtfeld verlangen Formular und Prüfungen nicht vorab; RuleEngine::before() prüft es nach den Regeln.
     *
     * @return array<string, string>
     */
    public function setsOnCreate(int $tableId): array
    {
        $fields = [];

        foreach ($this->forTable($tableId, RuleFormat::BEFORE) as $rule) {
            if (! in_array(RuleFormat::CREATED, (array) ($rule['document']['trigger']['events'] ?? []), true)) {
                continue;
            }

            foreach ((array) ($rule['document']['steps'] ?? []) as $block) {
                if (is_array($block) && ($block['block'] ?? null) === RuleFormat::SET) {
                    foreach (array_keys((array) ($block['values'] ?? [])) as $name) {
                        $fields[(string) $name] ??= $rule['definition']->displayName();
                    }
                }
            }
        }

        return $fields;
    }

    /** Grund, warum die Freigabe einer Version nicht mehr gilt (Code), sonst null; einmal je Version geprüft. */
    public function problem(ProcessVersion $version): ?string
    {
        if (! $version->exists) {
            // Fassung eines Probelaufs: geprüft und mit den Rechten der Person zugelassen (RuleTrial).
            return null;
        }

        if (! array_key_exists($version->id, $this->problems)) {
            // Erst hier aufgelöst: ProcessApproval braucht den ProcessValidator, der über Belege den Writer kennt.
            $this->problems[$version->id] = app(ProcessApproval::class)->problem($version);
        }

        return $this->problems[$version->id];
    }

    /**
     * Probelauf: Fassung $document der Definition statt ihrer freigegebenen, für die Tabelle $tableId.
     *
     * @param  array<string, mixed>  $document
     */
    public function trying(ProcessDefinition $definition, int $tableId, array $document): void
    {
        $this->flush();
        $this->trying = ['definition' => $definition, 'table' => $tableId, 'document' => $document];
    }

    public function flush(): void
    {
        $this->byTable = [];
        $this->problems = [];
        $this->trying = null;
    }

    /** @return list<Rule> */
    private function all(int $tableId): array
    {
        if (isset($this->byTable[$tableId])) {
            return $this->byTable[$tableId];
        }

        $rules = [];
        $definitions = ProcessDefinition::query()->rules()->with('owner')
            ->where('custom_table_id', $tableId)
            ->where('is_active', true)
            ->whereNotNull('current_version')
            ->orderBy('sort_order')->orderBy('key')
            ->get();

        foreach ($definitions as $definition) {
            if ($this->trying !== null && $definition->id === $this->trying['definition']->id) {
                continue;
            }

            $version = $definition->currentVersion();

            if ($version !== null && ($version->document()['kind'] ?? null) === ProcessFormat::RULE) {
                $rules[] = ['definition' => $definition, 'version' => $version, 'document' => $version->document(), 'effect' => $version->approvedEffect(), 'trial' => false];
            }
        }

        if ($this->trying !== null && $this->trying['table'] === $tableId) {
            $definition = $this->trying['definition'];
            $document = $this->trying['document'];
            $version = new ProcessVersion(['version' => (int) $definition->latestVersion()?->version]);
            $rules[] = ['definition' => $definition, 'version' => $version, 'document' => $document, 'effect' => DeclaredEffect::fromArray((array) ($document['effect'] ?? [])), 'trial' => true];
            usort($rules, static fn (array $a, array $b): int => [(int) $a['definition']->sort_order, (string) $a['definition']->key] <=> [(int) $b['definition']->sort_order, (string) $b['definition']->key]);
        }

        return $this->byTable[$tableId] = $rules;
    }
}
