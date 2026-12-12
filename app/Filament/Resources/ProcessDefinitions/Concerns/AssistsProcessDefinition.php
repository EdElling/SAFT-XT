<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Concerns;

use App\Ai\FormAssistant\LoopFormAssistant;
use App\Ai\FormAssistant\ProcessFormAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Assistent im Andockfenster der Seiten eines Laufs (B-233, ARCHITECTURE Nr. 69): anlegen und bearbeiten, für alle und
 * persönlich. Fenster, Runden als Arbeit und Rückgängig aus AssistsWithAgentLoop; hier der Lauf im Editor und das
 * Füllen beim „Übernehmen“.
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

    /** @return array<string, mixed> */
    protected function assistantSnapshot(): array
    {
        $state = $this->form->getRawState();

        return ['document' => $state['document'] ?? null, 'name' => $state['name'] ?? null, 'description' => $state['description'] ?? null];
    }

    protected function askLoop(User $user, ?AssistantSession $session, int $appId, string $prompt): AssistantSession
    {
        $state = $this->form->getRawState();

        return app(ProcessFormAssistant::class)->ask(
            $user,
            $session,
            $appId,
            $this->processPersonal(),
            $this->assistantSubject(),
            $prompt,
            ProcessDefinitionForm::decode($state['document'] ?? null)['document'],
            array_filter((array) ($state['name'] ?? []), 'is_string'),
        );
    }

    protected function fillApplied(array $applied): void
    {
        $state = $this->form->getRawState();
        $fill = ['document' => ProcessDefinitionForm::encode($applied['document'])];

        // Beim Anlegen setzt der Assistent Name und Beschreibung, wenn sie noch leer sind; beim Bearbeiten bleiben sie.
        foreach (['name', 'description'] as $field) {
            if ($this->processRecord() === null && $applied[$field] !== [] && array_filter((array) ($state[$field] ?? []), 'filled') === []) {
                $fill[$field] = [...(array) ($state[$field] ?? []), ...$applied[$field]];
            }
        }

        $this->form->fill([...$state, ...$fill]);

        // Formular „Ablauf“ aus dem JSON (B-261; gesperrt, wenn es den Lauf nicht darstellen kann).
        $this->runJsonChanged();
    }
}
