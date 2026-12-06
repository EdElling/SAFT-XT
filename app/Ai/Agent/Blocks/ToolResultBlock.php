<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/**
 * Ergebnis eines Werkzeugaufrufs in der Modell-Sicht (Nr. 53): Text bzw. JSON, mit Fehlerkennzeichen. $name nennt das
 * Werkzeug für Anzeige und Protokoll, $meta hält Protokoll und Karte (Dauer in ms, Karte mit Kennung und der genauen
 * Zahl für die Person, V11); beides geht nicht an den Anbieter.
 */
final readonly class ToolResultBlock implements Block
{
    public const string TYPE = 'tool_result';

    /** @param  array{ms?: int, card?: array<string, mixed>}  $meta */
    public function __construct(public string $toolUseId, public string $content, public bool $isError = false, public string $name = '', public array $meta = []) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return array_filter(
            ['type' => self::TYPE, 'tool_use_id' => $this->toolUseId, 'name' => $this->name, 'content' => $this->content, 'is_error' => $this->isError, 'meta' => $this->meta],
            static fn (mixed $v, string $k): bool => $k !== 'meta' || $v !== [],
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
