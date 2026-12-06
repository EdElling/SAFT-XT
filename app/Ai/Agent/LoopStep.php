<?php

declare(strict_types=1);

namespace App\Ai\Agent;

/**
 * Ergebnis eines Schritts der Schleife: weiter (mit Zähler und Verbrauch der Runde) oder fertig mit der Art der letzten
 * Nachricht (Antwort, Rückfrage, Fehler) und einer Meldung für die Arbeit.
 *
 * @phpstan-type LoopState array{calls: int, tools: int, in: int, out: int, cache: int}
 */
final readonly class LoopStep
{
    /** @param  array{calls: int, tools: int, in: int, out: int, cache: int}  $state */
    public function __construct(public bool $finished, public array $state, public ?string $kind = null, public string $message = '') {}

    /** @return array{calls: int, tools: int, in: int, out: int, cache: int} */
    public static function initial(): array
    {
        return ['calls' => 0, 'tools' => 0, 'in' => 0, 'out' => 0, 'cache' => 0];
    }
}
