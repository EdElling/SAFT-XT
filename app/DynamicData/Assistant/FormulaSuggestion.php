<?php

declare(strict_types=1);

namespace App\DynamicData\Assistant;

/** Ergebnis einer Anfrage an die KI-Hilfe des Formeleditors (B-267). */
final readonly class FormulaSuggestion
{
    /** Eine geprüfte Formel mit einem Satz in Worten. */
    public const string FORMULA = 'formula';

    /** Erklärung einer vorhandenen Formel. */
    public const string EXPLANATION = 'explanation';

    public const string QUESTION = 'question';

    public const string ERROR = 'error';

    public function __construct(
        public string $status,
        public string $text,
        public ?string $formula = null,
    ) {}
}
