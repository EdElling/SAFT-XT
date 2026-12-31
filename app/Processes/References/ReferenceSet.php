<?php

declare(strict_types=1);

namespace App\Processes\References;

use App\Models\CustomTable;

/**
 * Was der Prüfer an Verweisen einer Definition gemeldet hat (ProcessReferences) und, beim Umbenennen eines Felds, die
 * Änderungen am Dokument (B-142 P5.2, ARCHITECTURE Nr. 98):
 *
 * - Formeln und Texte mit Platzhaltern: alter Text → neuer Text, an jeder Stelle des Dokuments mit diesem Text ausser
 *   den Schlüsseln der Struktur (STRUCTURE)
 * - Namen: am Pfad des Prüfers (`steps[2].values`, `trigger.fields[0]`) als Wert (auch `-feld` einer Sortierung) oder
 *   als Schlüssel eines Objekts (`values`, `set`)
 */
final class ReferenceSet
{
    /** Schlüssel, deren Werte keine Formeln oder Feldnamen sind (Block-Kennung, Variablen, Befehle). */
    public const array STRUCTURE = ['id', 'block', 'command', 'kind', 'as', 'format', 'key', 'process', 'on', 'type', 'report', 'menu', 'template', 'name', 'events', 'role'];

    /** @var array<string, ProcessReference> */
    private array $references = [];

    /** @var array<string, string> */
    private array $texts = [];

    /** @var list<array{path: string, from: string, to: string, key: bool}> */
    private array $names = [];

    /** @var list<array{path: string, block: array<string, mixed>, table: ?CustomTable}> */
    private array $people = [];

    /**
     * Ein Baustein mit fest gewählten Personen (`to.users`, B-292) und die Tabelle, gegen die sie geprüft werden.
     *
     * @param  array<string, mixed>  $block
     */
    public function people(string $path, array $block, ?CustomTable $table): void
    {
        $this->people[] = ['path' => $path, 'block' => $block, 'table' => $table];
    }

    /** @return list<array{path: string, block: array<string, mixed>, table: ?CustomTable}> */
    public function peopleBlocks(): array
    {
        return $this->people;
    }

    public function add(string $table, ?string $field = null): void
    {
        $this->references[$table.'.'.$field] = new ProcessReference($table, $field);

        if ($field !== null) {
            $this->references[$table.'.'] ??= new ProcessReference($table);
        }
    }

    public function text(string $from, string $to): void
    {
        if ($from !== $to) {
            $this->texts[$from] = $to;
        }
    }

    public function name(string $path, string $from, string $to, bool $key): void
    {
        $this->names[] = ['path' => $path, 'from' => $from, 'to' => $to, 'key' => $key];
    }

    /** @return list<ProcessReference> */
    public function all(): array
    {
        return array_values($this->references);
    }

    public function usesTable(string $table): bool
    {
        return isset($this->references[$table.'.']);
    }

    public function usesField(string $table, string $field): bool
    {
        return isset($this->references[$table.'.'.$field]);
    }

    /** @return list<string> Felder dieser Tabelle */
    public function fieldsOf(string $table): array
    {
        return array_values(array_filter(array_map(
            static fn (ProcessReference $r): ?string => $r->table === $table ? $r->field : null,
            $this->references,
        )));
    }

    public function changes(): bool
    {
        return $this->texts !== [] || $this->names !== [];
    }

    /**
     * Die Änderungen auf das Dokument anwenden.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function apply(array $document): array
    {
        foreach ($this->names as $name) {
            $document = self::at($document, self::segments($name['path']), $name);
        }

        return $this->texts === [] ? $document : $this->replaceTexts($document);
    }

    /**
     * @param  array<int|string, mixed>  $node
     * @return array<int|string, mixed>
     */
    private function replaceTexts(array $node): array
    {
        foreach ($node as $key => $value) {
            if (is_string($key) && in_array($key, self::STRUCTURE, true)) {
                continue;
            }

            if (is_string($value) && isset($this->texts[$value])) {
                $node[$key] = $this->texts[$value];
            } elseif (is_array($value)) {
                $node[$key] = $this->replaceTexts($value);
            }
        }

        return $node;
    }

    /**
     * @param  array<int|string, mixed>  $node
     * @param  list<int|string>  $segments
     * @param  array{path: string, from: string, to: string, key: bool}  $name
     * @return array<int|string, mixed>
     */
    private static function at(array $node, array $segments, array $name): array
    {
        if ($segments === []) {
            if ($name['key']) {
                return array_key_exists($name['from'], $node) && ! array_key_exists($name['to'], $node)
                    ? array_combine(array_map(static fn (int|string $k): int|string => $k === $name['from'] ? $name['to'] : $k, array_keys($node)), array_values($node))
                    : $node;
            }

            return $node;
        }

        $segment = array_shift($segments);

        if (! array_key_exists($segment, $node)) {
            return $node;
        }

        if ($segments === [] && ! $name['key'] && is_string($node[$segment])) {
            $node[$segment] = match ($node[$segment]) {
                $name['from'] => $name['to'],
                '-'.$name['from'] => '-'.$name['to'],
                default => $node[$segment],
            };

            return $node;
        }

        if (is_array($node[$segment])) {
            $node[$segment] = self::at($node[$segment], $segments, $name);
        }

        return $node;
    }

    /** @return list<int|string> `steps[2].values` → ['steps', 2, 'values'] */
    private static function segments(string $path): array
    {
        preg_match_all('/([^.\[\]]+)|\[(\d+)\]/', $path, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $m): int|string => isset($m[2]) && $m[2] !== '' ? (int) $m[2] : $m[1], $matches);
    }
}
