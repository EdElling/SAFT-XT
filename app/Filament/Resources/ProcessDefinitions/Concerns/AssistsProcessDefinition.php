<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Concerns;

use App\Ai\FormAssistant\LoopFormAssistant;
use App\Ai\FormAssistant\ProcessFormAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Models\ProcessDefinition;
use Illuminate\Database\Eloquent\Model;

/**
 * Assistent im Andockfenster der Seiten eines Laufs (B-233, ARCHITECTURE Nr. 69): anlegen und bearbeiten, für alle und
 * persönlich. Fenster, Runden als Arbeit, Übernehmen und Rückgängig aus AssistsWithAgentLoop.
 */
trait AssistsProcessDefinition
{
    use AssistsWithAgentLoop;

    abstract protected function processRecord(): ?ProcessDefinition;

    abstract protected function processPersonal(): bool;

    /** Formular „Ablauf“ aus dem JSON füllen (SyncsRunDocument, B-261). */
    abstract public function runJsonChanged(): void;

    protected function assistantName(): string
    {
        return 'processes';
    }

    protected function loopAssistant(): LoopFormAssistant
    {
        return app(ProcessFormAssistant::class);
    }

    protected function loopRecord(): ?Model
    {
        return $this->processRecord();
    }

    protected function loopLang(): string
    {
        return 'processes.ui.form_assistant';
    }

    protected function loopContext(): array
    {
        return ['personal' => $this->processPersonal()];
    }

    /** Formular „Ablauf“ aus dem JSON (gesperrt, wenn es den Lauf nicht darstellen kann). */
    protected function loopDocumentChanged(): void
    {
        $this->runJsonChanged();
    }
}
