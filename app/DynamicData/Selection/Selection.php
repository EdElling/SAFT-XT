<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

use App\Models\CustomTable;

/**
 * Eine geprüfte Auswahl (ARCHITECTURE Nr. 52): Grundtabelle und Formel, geteilt an den obersten `and`-Gliedern in
 * Vorfilter (Bäume des RowFilterCompiler) und Nachfilter (Formelbäume für den Evaluator). Entsteht nur über den
 * SelectionAnalyzer; feste Teile (today(), now(), add_days() darauf) sind beim Prüfen ausgerechnet.
 */
final readonly class Selection
{
    /**
     * @param  list<array<string, mixed>>  $pre  Vorfilter: Bäume mit Feld-IDs
     * @param  list<array<string, mixed>>  $post  Nachfilter: geprüfte Formelbäume
     * @param  list<array{term: string, reason: string}>  $notes  je Nachfilter-Glied, warum es nicht übersetzbar ist
     * @param  int|null  $userId  Person für user() und die Zeilenrechte in Pfaden und exists()
     * @param  bool  $asPerson  im Namen einer Person: Zeilenrechte auch in Pfaden, keine Zusammenfassungen im Nachfilter
     */
    public function __construct(
        public CustomTable $table,
        public string $formula,
        public array $pre,
        public array $post,
        public array $notes,
        public ?int $userId,
        public bool $asPerson,
    ) {}

    public function class(): SelectionClass
    {
        return match (true) {
            $this->post === [] => SelectionClass::Translatable,
            $this->pre === [] => SelectionClass::PhpOnly,
            default => SelectionClass::Mixed,
        };
    }
}
