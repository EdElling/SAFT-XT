<?php

declare(strict_types=1);

namespace App\Processes\Forms;

/**
 * Register der Bausteine an einer Stelle (B-261, Nr. 84): Liste von Blöcken ↔ Liste von Schritten des Formulars. Der
 * erste Baustein, zu dem ein Block passt, bildet ihn ab; Blöcke in Blöcken (foreach, if) gehen wieder über ein
 * Register, so trägt die Abbildung jede Tiefe. Welche Bausteine an einer Stelle gelten, bestimmt, wer das Register
 * baut (Regel je Zeitpunkt, Lauf je Treffer, später der Blockeditor).
 */
final class BlockParts
{
    /** @var list<BlockPart> */
    private array $parts;

    public function __construct(BlockPart ...$parts)
    {
        $this->parts = array_values($parts);
    }

    /** @return list<string> Arten in der Reihenfolge der Auswahl */
    public function types(): array
    {
        return array_map(static fn (BlockPart $part): string => $part->type(), $this->parts);
    }

    /**
     * Schritte des Formulars (Schlüssel b0, b1, …), je mit `id` und `type`; null, wenn ein Block nicht darstellbar ist.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function states(mixed $blocks): ?array
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            return null;
        }

        $steps = [];

        foreach ($blocks as $i => $block) {
            $step = is_array($block) ? $this->state($block) : null;

            if ($step === null) {
                return null;
            }

            $steps['b'.$i] = $step;
        }

        return $steps;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>|null
     */
    public function state(array $block): ?array
    {
        $id = $block['id'] ?? '';

        if (! is_string($id)) {
            return null;
        }

        foreach ($this->parts as $part) {
            if ($part->matches($block)) {
                $state = $part->state($block, $this);

                return $state === null ? null : ['id' => $id, 'type' => $part->type(), ...$state];
            }
        }

        return null;
    }

    /**
     * Blöcke des Dokuments; Schritte ohne bekannte Art entfallen.
     *
     * @return list<array<string, mixed>>
     */
    public function blocks(mixed $steps, BlockIds $ids): array
    {
        $blocks = [];

        foreach (is_array($steps) ? array_values(array_filter($steps, 'is_array')) : [] as $step) {
            $part = $this->part($step['type'] ?? null);

            if ($part !== null) {
                $blocks[] = ['id' => $ids->take($step['id'] ?? null, $part->type()), ...$part->block($step, $this, $ids)];
            }
        }

        return $blocks;
    }

    private function part(mixed $type): ?BlockPart
    {
        foreach ($this->parts as $part) {
            if ($part->type() === $type) {
                return $part;
            }
        }

        return null;
    }
}
