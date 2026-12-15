<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Concerns;

use App\Filament\Resources\Processes\Schemas\ProcessForm;
use App\Filament\Support\ProcessBlocks\SyncsDocumentForm;
use App\Models\ProcessDefinition;
use App\Processes\Forms\ProcessDocumentForm;

/**
 * Formular „Ablauf“ und JSON eines Prozesses im Gleichschritt (B-142 P5.3a, Nr. 99; wie SyncsRunDocument, Nr. 84):
 * Zustand `flow`, Sperre `flow_locked`. Die Wirkung leitet der Prüfer ab.
 *
 * @property array<string, mixed>|null $data
 */
trait SyncsProcessDocument
{
    use SyncsDocumentForm;

    abstract protected function processFormRecord(): ?ProcessDefinition;

    /** Das Formular hat sich geändert: JSON neu schreiben. */
    public function processFormChanged(): void
    {
        $this->writeDocumentFromForm('flow', 'flow_locked', ProcessDocumentForm::document(...), ProcessForm::template(), $this->processFormAppId(), true);
    }

    /** Das JSON hat sich geändert: Formular neu füllen, wenn es das Dokument darstellen kann. */
    public function processJsonChanged(): void
    {
        $this->fillFormFromDocument('flow', 'flow_locked', ProcessDocumentForm::state(...));
    }

    /** @return array<string, mixed> */
    public function processFlowState(): array
    {
        return is_array($this->data['flow'] ?? null) ? $this->data['flow'] : [];
    }

    public function processFlowDocument(): mixed
    {
        return $this->data['document'] ?? null;
    }

    public function processFormAppId(): ?int
    {
        $record = $this->processFormRecord();

        if ($record !== null) {
            return (int) $record->app_id;
        }

        return is_numeric($this->data['app_id'] ?? null) ? (int) $this->data['app_id'] : null;
    }
}
