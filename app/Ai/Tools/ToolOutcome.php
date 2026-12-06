<?php

declare(strict_types=1);

namespace App\Ai\Tools;

/**
 * Ergebnis eines Werkzeugs: was das Modell sieht (Text oder JSON-fähige Daten) und ob die Runde damit endet (Rückfrage
 * an die Person).
 */
final readonly class ToolOutcome
{
    /** @param  string|array<mixed>  $content */
    public function __construct(public string|array $content, public bool $endsTurn = false) {}

    public function text(): string
    {
        return is_string($this->content) ? $this->content : (string) json_encode($this->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
