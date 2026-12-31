<?php

declare(strict_types=1);

namespace App\Processes;

/**
 * Stand eines Editors für „Einmal ausführen“ (B-275, ARCHITECTURE Nr. 117): Was erst eine gespeicherte Definition braucht,
 * fällt weg, damit der Prüfer im Vorschlagsmodus den Rest beurteilt. Die Wirkung (die Ausführung handelt als die Person),
 * der Zeitplan, die Vorschau (die Freigabe zeigt die Treffer) und die Grenzen (SAFT schlägt sie aus dem Probelauf vor).
 * Alles andere bleibt, wie es ist: Was einmalig nicht geht, meldet der Prüfer, statt dass es still verschwindet.
 */
final readonly class OneOffDocument
{
    /** Wegfallende Teile, die der Dialog nennt; die Wirkung fehlt hier, weil sie nur die Freigabe für alle betrifft. */
    public const string SCHEDULE = 'schedule';

    public const string PREVIEW = 'preview';

    public const string LIMITS = 'limits';

    /**
     * @param  array<string, mixed>  $document
     * @param  list<string>  $dropped  was wegfiel und der Dialog nennt (SCHEDULE, PREVIEW, LIMITS)
     */
    private function __construct(public array $document, public array $dropped) {}

    /**
     * @param  array<string, mixed>  $document  Dokument aus dem Editor, auch ungespeichert
     * @param  array<string, string>  $name  Name je Sprache aus dem Formular; leer lässt ihn weg
     * @param  array<string, string>  $description
     */
    public static function from(array $document, array $name = [], array $description = []): self
    {
        $dropped = [];

        foreach ([self::SCHEDULE, self::LIMITS] as $key) {
            if (($document[$key] ?? []) !== []) {
                $dropped[] = $key;
            }
        }

        unset($document['schedule'], $document['limits'], $document['effect']);

        if (is_array($document['steps'] ?? null) && array_is_list($document['steps'])) {
            $steps = array_values(array_filter($document['steps'], static fn (mixed $step): bool => ! is_array($step) || ($step['block'] ?? null) !== ProcessFormat::PREVIEW));

            if (count($steps) !== count($document['steps'])) {
                $dropped[] = self::PREVIEW;
                $document['steps'] = $steps;
            }
        }

        // Name und Beschreibung stehen bei einer Definition in ihren Spalten; die Instanz trägt sie selbst (je Sprache).
        foreach (['name' => $name, 'description' => $description] as $key => $texts) {
            if ($texts !== []) {
                $document[$key] = $texts;
            }
        }

        return new self($document, $dropped);
    }
}
