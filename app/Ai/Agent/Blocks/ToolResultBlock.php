<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/**
 * Ergebnis eines Werkzeugaufrufs in der Modell-Sicht (Nr. 53): Text bzw. JSON, mit Fehlerkennzeichen. $name nennt das
 * Werkzeug für Anzeige und Protokoll; an den Anbieter geht er nicht.
 */
final readonly class ToolResultBlock implements Block
{
    public const string TYPE = 'tool_result';

    public function __construct(public string $toolUseId, public string $content, public bool $isError = false, public string $name = '') {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return ['type' => self::TYPE, 'tool_use_id' => $this->toolUseId, 'name' => $this->name, 'content' => $this->content, 'is_error' => $this->isError];
    }
}
