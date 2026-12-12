<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Concerns;

use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Support\ProcessBlocks\SyncsDocumentForm;
use App\Models\ProcessDefinition;
use App\Processes\Forms\RunDocumentForm;

/**
 * Formular „Ablauf“ und JSON eines Laufs im Gleichschritt (B-261, Nr. 84): Zustand `run`, Sperre `run_locked`. Ein Lauf
 * für alle bekommt die Wirkung vom Prüfer abgeleitet; ein persönlicher bleibt ohne Wirkung und behält seine Grenze.
 *
 * @property array<string, mixed>|null $data
 */
trait SyncsRunDocument
{
    use SyncsDocumentForm;

    abstract protected function processRecord(): ?ProcessDefinition;

    abstract protected function processPersonal(): bool;

    /** Das Formular hat sich geändert: JSON neu schreiben. */
    public function runFormChanged(): void
    {
        $this->writeDocumentFromForm('run', 'run_locked', RunDocumentForm::document(...), ProcessDefinitionForm::template($this->runPersonal()), $this->runAppId(), ! $this->runPersonal());
    }

    /** Das JSON hat sich geändert: Formular neu füllen, wenn es das Dokument darstellen kann. */
    public function runJsonChanged(): void
    {
        $this->fillFormFromDocument('run', 'run_locked', RunDocumentForm::state(...));
    }

    /** @return array<string, mixed> */
    public function runState(): array
    {
        return is_array($this->data['run'] ?? null) ? $this->data['run'] : [];
    }

    public function runPersonal(): bool
    {
        return $this->processPersonal();
    }

    public function runAppId(): ?int
    {
        $record = $this->processRecord();

        if ($record !== null) {
            return (int) $record->app_id;
        }

        return is_numeric($this->data['app_id'] ?? null) ? (int) $this->data['app_id'] : null;
    }
}
