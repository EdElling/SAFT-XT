<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Processes\ProcessValidator;
use Closure;

/**
 * Formular und JSON einer Definition `saft-process/1` im Gleichschritt (B-142 P2.3 für Regeln, B-261 für Läufe; Nr. 80
 * und 84): Eine Änderung im Formular schreibt das JSON neu, mit der Wirkung, die der Prüfer daraus ableitet; ein
 * gültiges JSON füllt das Formular neu. Kann das Formular ein Dokument nicht darstellen, ist es gesperrt, und es gilt
 * nur das JSON. Gespeichert wird nur das JSON (`document`); der Zustand des Formulars geht nie in die Definition.
 *
 * @property array<string, mixed>|null $data
 */
trait SyncsDocumentForm
{
    /**
     * @param  string  $state  Schlüssel des Formularzustands in `data`
     * @param  string  $locked  Schlüssel der Sperre in `data`
     * @param  Closure(array<string, mixed>, array<string, mixed>): array<string, mixed>  $document  Zustand und bisheriges Dokument → Dokument
     * @param  string  $template  JSON, wenn das bisherige ungültig ist
     * @param  bool  $derive  Wirkung vom Prüfer ableiten (nicht bei persönlichen Definitionen)
     */
    protected function writeDocumentFromForm(string $state, string $locked, Closure $document, string $template, ?int $appId, bool $derive): void
    {
        if (($this->data[$locked] ?? false) === true || ! is_array($this->data[$state] ?? null)) {
            return;
        }

        $base = ProcessDefinitionForm::decode($this->data['document'] ?? null)['document']
            ?? (array) ProcessDefinitionForm::decode($template)['document'];
        $written = $document($this->data[$state], $base);

        if ($derive && $appId !== null) {
            // Die Wirkung leitet der Prüfer ab; mit Fehlern im Rest bleibt sie, was sich schon ableiten lässt.
            $written['effect'] = app(ProcessValidator::class)->validate($written, $appId)->derivedEffect()->toDocument();
        }

        $this->data['document'] = ProcessDefinitionForm::encode($written);
    }

    /**
     * @param  Closure(array<string, mixed>): (array<string, mixed>|null)  $toState  Dokument → Zustand, null wenn nicht darstellbar
     */
    protected function fillFormFromDocument(string $state, string $locked, Closure $toState): void
    {
        $document = ProcessDefinitionForm::decode($this->data['document'] ?? null)['document'];

        if ($document === null) {
            // Ungültiges JSON: Das Formular bleibt, wie es ist, bis das JSON wieder gilt.
            return;
        }

        $filled = $toState($document);
        $this->data[$locked] = $filled === null;

        if ($filled !== null) {
            $this->data[$state] = $filled;
        }
    }
}
