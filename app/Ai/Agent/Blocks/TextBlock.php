<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

final readonly class TextBlock implements Block
{
    public const string TYPE = 'text';

    public function __construct(public string $text) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return ['type' => self::TYPE, 'text' => $this->text];
    }
}
