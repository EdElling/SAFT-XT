<?php

declare(strict_types=1);

namespace App\Ai\Agent\Blocks;

/**
 * Dokument (PDF oder Text) als Base64. Teil des Vertrags von Anfang an (Nr. 57), genutzt erst ab Datenstufe 3 (Nr. 55).
 */
final readonly class DocumentBlock implements Block
{
    public const string TYPE = 'document';

    public function __construct(public string $mediaType, public string $data, public ?string $title = null) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function toArray(): array
    {
        return ['type' => self::TYPE, 'media_type' => $this->mediaType, 'data' => $this->data, 'title' => $this->title];
    }
}
