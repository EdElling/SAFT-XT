<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Concerns;

use App\Ai\FormAssistant\FlowFormAssistant;
use App\Ai\FormAssistant\LoopFormAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Filament\Resources\Processes\Schemas\ProcessForm;
use App\Models\ProcessDefinition;
use Illuminate\Database\Eloquent\Model;

/**
 * Assistent im Andockfenster der Seiten eines Prozesses (B-051 P6b.2a, ARCHITECTURE Nr. 100): anlegen und bearbeiten.
 * Fenster, Runden als Arbeit, Übernehmen und Rückgängig aus AssistsWithAgentLoop. „Übernehmen“ setzt den Prozess ins
 * JSON; der Blockeditor folgt daraus (SyncsProcessDocument, Nr. 99).
 */
trait AssistsProcess
{
    use AssistsWithAgentLoop;

    abstract protected function processFormRecord(): ?ProcessDefinition;

    /** Formular „Ablauf“ aus dem JSON füllen (SyncsProcessDocument). */
    abstract public function processJsonChanged(): void;

    protected function assistantName(): string
    {
        return 'flows';
    }

    protected function loopAssistant(): LoopFormAssistant
    {
        return app(FlowFormAssistant::class);
    }

    protected function loopRecord(): ?Model
    {
        return $this->processFormRecord();
    }

    protected function loopLang(): string
    {
        return 'processes.ui.flow_form_assistant';
    }

    protected function loopSnapshotKeys(): array
    {
        return ['document', 'flow', 'flow_locked', 'name', 'description'];
    }

    /** Die unveränderte Vorlage eines neuen Prozesses ist für den Assistenten ein leerer Prozess (ohne ihren Platzhalter). */
    protected function loopEditorDocument(): ?array
    {
        $raw = $this->form->getRawState()['document'] ?? null;
        $document = $this->decodeLoopDocument($raw);

        return $document !== null && $raw === ProcessForm::template() ? [...$document, 'steps' => []] : $document;
    }

    protected function loopDocumentChanged(): void
    {
        $this->processJsonChanged();
    }
}
