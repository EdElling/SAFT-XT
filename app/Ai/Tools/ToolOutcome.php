<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Commands\Card;

/**
 * Ergebnis eines Werkzeugs: was das Modell sieht (Text oder JSON-fähige Daten), ob die Runde damit endet (Rückfrage an
 * die Person) und für die Person eine Karte mit der genauen Zahl (Nr. 53, 61), die nicht an das Modell geht.
 */
final readonly class ToolOutcome
{
    /** @param  string|array<mixed>  $content */
    public function __construct(
        public string|array $content,
        public bool $endsTurn = false,
        public ?Card $card = null,
        public ?int $number = null,
        public bool $exact = true,
    ) {}

    public function text(): string
    {
        return is_string($this->content) ? $this->content : (string) json_encode($this->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
