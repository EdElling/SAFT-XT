<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Models\ProcessDefinition;

/** Ergebnis des Einschaltens: die Kopie, ob sie freigegeben ist, und sonst der Grund aus der Freigabe. */
final readonly class PatternResult
{
    public function __construct(
        public ProcessDefinition $definition,
        public bool $approved,
        public ?string $problem,
    ) {}
}
