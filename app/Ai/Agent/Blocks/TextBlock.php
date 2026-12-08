<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/**
 * Text einer Nachricht. $meta hält, was nur SAFT braucht, etwa die Wahl auf einer Auswahlkarte (Tabelle und Schlüssel,
 * Nr. 53); es geht nie an den Anbieter, der nur `text` bekommt.
 */
final readonly class TextBlock implements Block
{
    public const string TYPE = 'text';

    /** @param  array<string, mixed>  $meta */
    public function __construct(public string $text, public array $meta = []) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return $this->meta === [] ? ['type' => self::TYPE, 'text' => $this->text] : ['type' => self::TYPE, 'text' => $this->text, 'meta' => $this->meta];
    }
}
