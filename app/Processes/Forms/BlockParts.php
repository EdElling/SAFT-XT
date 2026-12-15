<?php

declare(strict_types=1);

namespace App\Processes\Forms;

/**
 * Register der Bausteine an einer Stelle (B-261, Nr. 84): Liste von Blöcken ↔ Liste von Schritten des Formulars. Der
 * erste Baustein, zu dem ein Block passt, bildet ihn ab; Blöcke in Blöcken (foreach, if, wait, human, repeat) gehen
 * wieder über ein Register, so trägt die Abbildung jede Tiefe. Welche Bausteine an einer Stelle gelten, bestimmt, wer
 * das Register baut (Regel je Zeitpunkt, Lauf je Treffer, Prozess).
 *
 * Seit B-142 P5.3a (Nr. 99) sperrt ein nicht darstellbarer Block nur seinen Schritt (withRaw()): Er wird ein Schritt
 * der Art RawPart::TYPE mit dem Block im Wortlaut und geht unverändert zurück ins Dokument. Tiefer als MAX_DEPTH
 * Ebenen zeigt das Formular nicht; ein Block mit Schritten darin ist dort ebenfalls ein gesperrter Schritt.
 */
final class BlockParts
{
    /** Ebenen von Schrittlisten, die das Formular zeigt. */
    public const int MAX_DEPTH = 5;

    /** @var list<BlockPart> */
    private array $parts;

    private bool $raw = false;

    private int $depth = 0;

    public function __construct(BlockPart ...$parts)
    {
        $this->parts = array_values($parts);
    }

    /** Nicht Darstellbares als gesperrter Schritt statt als Sperre fürs ganze Formular. */
    public function withRaw(): self
    {
        $parts = clone $this;
        $parts->raw = true;

        return $parts;
    }

    /**
     * Register für die Schritte in einem Block, eine Ebene tiefer: das eigene des Bausteins oder dieses. Null, wenn das
     * Formular so tief nicht zeigt.
     */
    public function inner(?self $own = null): ?self
    {
        $raw = $this->raw || ($own !== null && $own->raw);

        if ($raw && $this->depth + 1 >= self::MAX_DEPTH) {
            return null;
        }

        $parts = clone ($own ?? $this);
        $parts->raw = $raw;
        $parts->depth = $this->depth + 1;

        return $parts;
    }

    /** Register zum Schreiben der Schritte in einem Block. */
    public function writer(?self $own = null): self
    {
        $parts = clone ($own ?? $this);
        $parts->raw = $this->raw || ($own !== null && $own->raw);

        return $parts;
    }

    /** @return list<string> Arten in der Reihenfolge der Auswahl */
    public function types(): array
    {
        return array_map(static fn (BlockPart $part): string => $part->type(), $this->parts);
    }

    /**
     * Schritte des Formulars (Schlüssel b0, b1, …), je mit `id` und `type`; null, wenn ein Block nicht darstellbar ist
     * und das Register keine gesperrten Schritte kennt.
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

            if ($step === null && $this->raw) {
                $step = RawPart::state($block);
            }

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
            if (($step['type'] ?? null) === RawPart::TYPE) {
                if (RawPart::holds($step)) {
                    $blocks[] = RawPart::block($step);
                }

                continue;
            }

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
