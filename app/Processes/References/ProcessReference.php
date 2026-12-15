<?php

declare(strict_types=1);

namespace App\Processes\References;

/** Ein Verweis einer Definition auf eine Tabelle oder ein Feld (B-142 P5.2, ARCHITECTURE Nr. 98). */
final readonly class ProcessReference
{
    public function __construct(
        public string $table,
        public ?string $field = null,
    ) {}
}
