<?php

declare(strict_types=1);

namespace App\Processes\Rules;

/**
 * Spur eines Probelaufs (B-142 P2.2, RULES.md §10.1): Was Regeln taten, als Zeilen in Worten mit Tiefe der Kette, ohne
 * Werte von Datensätzen. Nur während RuleTrial eingeschaltet; sonst kostet sie nichts. Als „scoped“ gebunden.
 */
final class RuleTrace
{
    private bool $on = false;

    /** @var list<array{depth: int, text: string, tone: string}> */
    private array $lines = [];

    public function start(): void
    {
        $this->on = true;
        $this->lines = [];
    }

    /** @return list<array{depth: int, text: string, tone: string}> */
    public function stop(): array
    {
        $this->on = false;
        [$lines, $this->lines] = [$this->lines, []];

        return $lines;
    }

    public function active(): bool
    {
        return $this->on;
    }

    /** Stelle vor den Zeilen, die ein Befehl gleich auslöst (Folgeregeln), für add(). */
    public function mark(): int
    {
        return count($this->lines);
    }

    /**
     * @param  'info'|'success'|'warning'|'danger'  $tone
     * @param  int|null  $at  Stelle aus mark(): Die Zeile eines Befehls steht vor denen seiner Folgeregeln
     */
    public function add(int $depth, string $text, string $tone = 'info', ?int $at = null): void
    {
        if ($this->on) {
            array_splice($this->lines, $at ?? count($this->lines), 0, [['depth' => $depth, 'text' => $text, 'tone' => $tone]]);
        }
    }
}
