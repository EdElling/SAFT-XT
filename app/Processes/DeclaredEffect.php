<?php

declare(strict_types=1);

namespace App\Processes;

/**
 * Deklarierte Wirkung einer gespeicherten Definition (ARCHITECTURE Nr. 49, PROCESSES.md §5.4, §6.1): Liste aus Befehl
 * und Tabelle, z. B. record.update auf musikschule_rechnungen. Lesen der Auswahl steht als record.search darin. Zur
 * Laufzeit prüft jeder Befehl gegen diese Liste, nicht gegen die Person, die startet.
 */
final readonly class DeclaredEffect
{
    /** @param  list<array{command: string, table: string|null}>  $entries */
    private function __construct(public array $entries) {}

    /** @param  iterable<mixed>  $entries  aus JSON: [{command, table?}] */
    public static function fromArray(iterable $entries): self
    {
        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['command'] ?? null)) {
                continue;
            }

            $table = isset($entry['table']) && is_string($entry['table']) && $entry['table'] !== '' ? $entry['table'] : null;
            $normalized[$entry['command'].'|'.$table] = ['command' => $entry['command'], 'table' => $table];
        }

        ksort($normalized);

        return new self(array_values($normalized));
    }

    public function covers(string $command, ?string $table): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry['command'] === $command && $entry['table'] === $table) {
                return true;
            }
        }

        return false;
    }

    /** Einträge, die $other nicht deckt. */
    public function missingIn(self $other): self
    {
        return new self(array_values(array_filter($this->entries, static fn (array $e): bool => ! $other->covers($e['command'], $e['table']))));
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    public function equals(self $other): bool
    {
        return $this->entries === $other->entries;
    }

    /** @return list<string> Tabellen der Einträge */
    public function tables(): array
    {
        return array_values(array_unique(array_filter(array_column($this->entries, 'table'))));
    }

    /** @return list<array{command: string, table: string|null}> */
    public function toArray(): array
    {
        return $this->entries;
    }
}
