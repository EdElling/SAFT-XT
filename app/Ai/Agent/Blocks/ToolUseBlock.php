<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/** Werkzeugaufruf des Modells: Kennung des Aufrufs, Name des Werkzeugs, Eingabe. */
final readonly class ToolUseBlock implements Block
{
    public const string TYPE = 'tool_use';

    /** @param  array<string, mixed>  $input */
    public function __construct(public string $id, public string $name, public array $input) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return ['type' => self::TYPE, 'id' => $this->id, 'name' => $this->name, 'input' => $this->input];
    }
}
