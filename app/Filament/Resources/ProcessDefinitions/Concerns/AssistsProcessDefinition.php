<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Concerns;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Ai\FormAssistant\ProcessFormAssistant;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Livewire\WorkProgress;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Work\WorkRunner;
use App\Work\WorkService;
use LogicException;

/**
 * Assistent im Andockfenster der Seiten eines Laufs (B-233, ARCHITECTURE Nr. 69): anlegen und bearbeiten, für alle und
 * persönlich. Fenster und Rückgängig wie bei den übrigen Formular-Assistenten (ChatsWithAssistant, Nr. 67); die Runde
 * ist aber Arbeit mit der Werkzeugschleife (ProcessFormAssistant), das Fenster fragt alle 2 s nach. „Übernehmen“ setzt
 * den Entwurf in den Editor; gespeichert wird wie immer über das Formular.
 */
trait AssistsProcessDefinition
{
    use ChatsWithAssistant;

    /** Seit dem letzten Laden übernommen bzw. rückgängig gemacht: Hinweis unter der Antwort (nicht im Verlauf des Modells). */
    public ?string $assistantNote = null;

    abstract protected function processRecord(): ?ProcessDefinition;

    abstract protected function processPersonal(): bool;

    protected function assistantName(): string
    {
        return 'processes';
    }

    protected function assistantSubject(): ?int
    {
        $record = $this->processRecord();

        return $record === null ? null : (int) $record->getKey();
    }

    protected function assistantAvailable(): bool
    {
        $user = auth()->user();
        $record = $this->processRecord();

        if (! $user instanceof User || ($record !== null && ! $user->can('update', $record))) {
            return false;
        }

        return $this->processAssistant()->availableFor($user, $this->processAppId());
    }

    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        throw new LogicException('Die Runde des Lauf-Assistenten ist Arbeit (askAssistant).');
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();

        return [
            'title' => __('processes.ui.form_assistant.title'),
            'intro' => __($this->processRecord() === null ? 'processes.ui.form_assistant.intro_create' : 'processes.ui.form_assistant.intro_edit'),
            'placeholder' => __('processes.ui.form_assistant.placeholder'),
            'placeholder_followup' => __('processes.ui.form_assistant.placeholder_followup'),
            'privacy' => __('processes.ui.form_assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
    }

    /** @return array<string, mixed> */
    protected function assistantSnapshot(): array
    {
        $state = $this->form->getRawState();

        return ['document' => $state['document'] ?? null, 'name' => $state['name'] ?? null, 'description' => $state['description'] ?? null];
    }

    /** @param  array<string, mixed>  $snapshot */
    protected function restoreAssistantSnapshot(array $snapshot): void
    {
        $this->form->fill([...$this->form->getRawState(), ...$snapshot]);
    }

    protected function loadAssistant(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $this->assistantAvailable()) {
            return;
        }

        $this->assistantSessionId = $this->processAssistant()->latest($user, $this->assistantSubject())?->id;
        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    public function askAssistant(): void
    {
        $this->sendProcessQuestion($this->assistantPrompt);
    }

    public function confirmAssistant(): void
    {
        if ($this->assistantAwaitsAnswer) {
            $this->sendProcessQuestion('');
        }
    }

    /** Alle 2 s, solange die Runde läuft: die Arbeit ein Zeitbudget lang treiben (wie Assistent · Daten). */
    public function pollAssistant(WorkRunner $runner): void
    {
        $session = $this->processSession();
        $item = $session === null ? null : $this->processAssistant()->openWork($session);

        if ($item !== null && $item->user_id === auth()->id() && ! WorkService::queueDriver()) {
            $runner->advance($item, WorkProgress::budget(), interactive: true);
        }

        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    public function applyAssistant(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $session = $this->processSession();
        $snapshot = $this->assistantSnapshot();
        $applied = $session === null ? null : $this->processAssistant()->apply($session);

        if ($applied === null) {
            return;
        }

        $state = $this->form->getRawState();
        $fill = ['document' => ProcessDefinitionForm::encode($applied['document'])];

        // Beim Anlegen setzt der Assistent Name und Beschreibung, wenn sie noch leer sind; beim Bearbeiten bleiben sie.
        foreach (['name', 'description'] as $field) {
            if ($this->processRecord() === null && $applied[$field] !== [] && array_filter((array) ($state[$field] ?? []), 'filled') === []) {
                $fill[$field] = [...(array) ($state[$field] ?? []), ...$applied[$field]];
            }
        }

        $this->form->fill([...$state, ...$fill]);
        $this->assistantUndo = $snapshot;
        $this->assistantNote = 'applied';
        $this->dispatch('saft-assistant-applied');
    }

    public function undoAssistant(): void
    {
        if ($this->assistantUndo === null) {
            return;
        }

        $this->restoreAssistantSnapshot($this->assistantUndo);
        $this->assistantUndo = null;
        $this->assistantNote = 'undone';
    }

    protected function afterAssistantReset(): void
    {
        $this->assistantNote = null;
    }

    protected function attachAssistantSession(int $subject): void
    {
        if (($session = $this->processSession()) !== null) {
            $this->processAssistant()->attach($session, $subject);
        }
    }

    /**
     * Daten für resources/views/filament/assistant/dock.blade.php.
     *
     * @return array<string, mixed>
     */
    public function assistantView(): array
    {
        $user = auth()->user();
        $available = $user instanceof User && $this->assistantAvailable();
        $session = $available ? $this->processSession() : null;
        $assistant = $this->processAssistant();
        $entries = $assistant->entries($session);
        $working = $session !== null && $assistant->openWork($session) !== null;
        $pending = null;

        if (! $working && $session !== null && $assistant->pending($session)) {
            $pending = array_key_last(array_filter($entries, static fn (array $entry): bool => $entry['role'] === 'assistant' && $entry['kind'] === AssistantMessage::ANSWER));

            if ($pending !== null) {
                $entries[$pending]['meta']['lines'] = $assistant->lines($session);
            }
        }

        if (! $working && $this->assistantNote !== null && $entries !== []) {
            $entries[] = ['role' => 'assistant', 'kind' => 'answer', 'text' => __($this->assistantNote === 'applied' ? 'processes.ui.form_assistant.applied' : 'assistant.chat.undone'), 'meta' => ['applied' => $this->assistantNote === 'applied']];
        }

        return [
            'available' => $available,
            'name' => $this->assistantName(),
            'entries' => $entries,
            'awaits' => $this->assistantAwaitsAnswer && ! $working,
            'undo' => $this->assistantUndo !== null,
            'pending' => $pending,
            'error' => $this->assistantError,
            'texts' => $available ? $this->assistantTexts() : [],
            'working' => $working,
            'working_text' => __('processes.ui.form_assistant.working'),
            'submit' => match (true) {
                $this->assistantAwaitsAnswer => __('assistant.chat.answer'),
                $entries === [] => __('assistant.submit'),
                default => __('assistant.submit_followup'),
            },
            'open' => $this->assistantSubject() === null,
        ];
    }

    private function sendProcessQuestion(string $prompt): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $this->assistantError = null;
        $prompt = trim($prompt);

        if ($prompt === '' && $this->assistantAwaitsAnswer) {
            $prompt = __('assistant.chat.confirm_text');
        }

        $appId = $this->processAppId();

        if ($appId === null) {
            $this->assistantError = __('processes.ui.form_assistant.app_missing');

            return;
        }

        $state = $this->form->getRawState();

        try {
            $session = $this->processAssistant()->ask(
                $user,
                $this->processSession(),
                $appId,
                $this->processPersonal(),
                $this->assistantSubject(),
                $prompt,
                ProcessDefinitionForm::decode($state['document'] ?? null)['document'],
                array_filter((array) ($state['name'] ?? []), 'is_string'),
            );
        } catch (BusinessRuleException $e) {
            $this->assistantError = $e->getMessage();

            return;
        }

        $this->assistantSessionId = $session->id;
        $this->assistantPrompt = '';
        $this->assistantAwaitsAnswer = false;
        $this->assistantNote = null;
    }

    private function processAppId(): ?int
    {
        $record = $this->processRecord();

        if ($record !== null) {
            return (int) $record->app_id;
        }

        $appId = $this->form->getRawState()['app_id'] ?? null;

        return is_numeric($appId) ? (int) $appId : null;
    }

    private function processSession(): ?AssistantSession
    {
        $user = auth()->user();

        return $user instanceof User ? $this->processAssistant()->find($user, $this->assistantSessionId) : null;
    }

    private function lastKind(): ?string
    {
        $session = $this->processSession();

        // Nach einer Rückfrage folgen die Ergebnisse der Werkzeuge als Nachricht der Person: die des Assistenten zählt.
        return $session?->messages()->reorder()->where('role', 'assistant')->latest('id')->value('kind');
    }

    private function processAssistant(): ProcessFormAssistant
    {
        return app(ProcessFormAssistant::class);
    }
}
