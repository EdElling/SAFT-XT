<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/** Bild als Base64. Teil des Vertrags von Anfang an (Nr. 57), genutzt erst ab Datenstufe 3 (Nr. 55). */
final readonly class ImageBlock implements Block
{
    public const string TYPE = 'image';

    public function __construct(public string $mediaType, public string $data) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return ['type' => self::TYPE, 'media_type' => $this->mediaType, 'data' => $this->data];
    }
}
