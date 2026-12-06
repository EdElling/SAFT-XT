<?php

declare(strict_types=1);

namespace App\Ai\Agent;

/** Werkzeug, wie das Modell es sieht: Name, Beschreibung, JSON-Schema der Eingabe. */
final readonly class ToolDefinition
{
    /** @param  array<string, mixed>  $inputSchema */
    public function __construct(public string $name, public string $description, public array $inputSchema) {}
}
