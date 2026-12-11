<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Models\ProcessDefinition;
use App\Processes\ProcessFormat;

/**
 * Regelgraph (B-142 P2.2, RULES.md §7.2): Kann sich eine Regel nachher über andere Regeln selbst wieder auslösen? Knoten
 * sind Tabellen, Kanten die Regeln nachher der App von ihrer Grundtabelle zu jeder Tabelle, in die sie schreiben. Der
 * Prüfer zeigt einen Kreis als Warnung, verboten ist er nicht (Ketten haben eine Höchsttiefe, dieselbe Regel läuft je
 * Datensatz einmal).
 */
final class RuleGraph
{
    /**
     * Namen der Regeln eines Kreises durch diese Regel, sonst [].
     *
     * @param  array<string, mixed>  $document  Regel nachher (geprüft)
     * @return list<string>
     */
    public function cycle(array $document, int $appId, string $name): array
    {
        $base = (string) ($document['trigger']['table'] ?? '');
        $edges = [];

        foreach ($this->others($appId, (string) ($document['key'] ?? '')) as [$otherName, $other]) {
            foreach (self::writes($other) as $target) {
                $edges[(string) ($other['trigger']['table'] ?? '')][] = [$target, $otherName];
            }
        }

        // Breitensuche von den Tabellen, in die diese Regel schreibt, zurück zu ihrer Grundtabelle.
        $queue = array_map(static fn (string $table): array => [$table, [$name]], self::writes($document));
        $visited = [];

        while ($queue !== []) {
            [$table, $path] = array_shift($queue);

            if ($table === $base) {
                return $path;
            }

            if (isset($visited[$table])) {
                continue;
            }

            $visited[$table] = true;

            foreach ($edges[$table] ?? [] as [$next, $rule]) {
                $queue[] = [$next, [...$path, $rule]];
            }
        }

        return [];
    }

    /**
     * Tabellen, in die eine Regel nachher schreibt.
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    public static function writes(array $document): array
    {
        if (($document['phase'] ?? null) !== RuleFormat::AFTER) {
            return [];
        }

        $tables = [];

        foreach ((array) ($document['steps'] ?? []) as $block) {
            if (! is_array($block) || ($block['block'] ?? null) !== RuleFormat::COMMAND) {
                continue;
            }

            $table = match ($block['command'] ?? null) {
                RuleFormat::CREATE => $block['table'] ?? null,
                RuleFormat::UPDATE => $block['children'] ?? $block['table'] ?? null,
                default => null,
            };

            if (is_string($table) && $table !== '') {
                $tables[] = $table;
            }
        }

        return array_values(array_unique($tables));
    }

    /**
     * Aktive, freigegebene Regeln nachher der App ausser der mit dem Schlüssel $key.
     *
     * @return list<array{0: string, 1: array<string, mixed>}>
     */
    private function others(int $appId, string $key): array
    {
        $found = [];

        foreach (ProcessDefinition::query()->rules()->where('app_id', $appId)->where('is_active', true)->whereNotNull('current_version')->where('key', '<>', $key)->get() as $definition) {
            $document = $definition->currentVersion()?->document() ?? [];

            if (($document['kind'] ?? null) === ProcessFormat::RULE && ($document['phase'] ?? null) === RuleFormat::AFTER) {
                $found[] = [$definition->displayName(), $document];
            }
        }

        return $found;
    }
}
