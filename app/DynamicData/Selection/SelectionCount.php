<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

/**
 * Anzahl der Treffer einer Auswahl: genau, oder – wenn der Nachfilter mehr Datensätze prüfen müsste, als in einem
 * Request erlaubt sind (APP_DATA_BULK_MAX) – nur „höchstens“ (die Treffer des Vorfilters).
 */
final readonly class SelectionCount
{
    public function __construct(public ?int $exact, public int $atMost) {}

    public static function exactly(int $count): self
    {
        return new self($count, $count);
    }

    public function isExact(): bool
    {
        return $this->exact !== null;
    }
}
