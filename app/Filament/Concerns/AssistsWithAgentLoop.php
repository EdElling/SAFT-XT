<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Ai\FormAssistant\LoopFormAssistant;
use App\Exceptions\BusinessRuleException;
use App\Livewire\WorkProgress;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\User;
use App\Work\WorkRunner;
use App\Work\WorkService;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Formular-Assistent mit Werkzeugschleife im Andockfenster (Läufe B-233, Nr. 69; Regeln B-258, Nr. 81): Fenster und
 * Rückgängig wie bei den übrigen Formular-Assistenten (ChatsWithAssistant, Nr. 67), die Runde ist aber Arbeit
 * (LoopFormAssistant), das Fenster fragt alle 2 s nach. „Übernehmen“ setzt den Entwurf in den Editor; gespeichert wird
 * wie immer über das Formular. Die Seite liefert Assistent, Gegenstand, Sprachschlüssel, Frage und das Füllen.
 */
trait AssistsWithAgentLoop
{
    use ChatsWithAssistant;

    /** Seit dem letzten Laden übernommen bzw. rückgängig gemacht: Hinweis unter der Antwort (nicht im Verlauf des Modells). */
    public ?string $assistantNote = null;

    abstract protected function loopAssistant(): LoopFormAssistant;

    /** Gespeicherter Gegenstand; null beim Anlegen. */
    abstract protected function loopRecord(): ?Model;

    /** Sprachschlüssel der Texte, z. B. `processes.ui.form_assistant`. */
    abstract protected function loopLang(): string;

    /**
     * Frage an den Assistenten der Seite mit dem Stand des Editors.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    abstract protected function askLoop(User $user, ?AssistantSession $session, int $appId, string $prompt): AssistantSession;

    /**
     * „Übernehmen“ ins Formular.
     *
     * @param  array{document: array<string, mixed>, name: array<string, string>, description: array<string, string>}  $applied
     */
    abstract protected function fillApplied(array $applied): void;

    protected function assistantSubject(): ?int
    {
        $record = $this->loopRecord();

        return $record === null ? null : (int) $record->getKey();
    }

    protected function assistantAvailable(): bool
    {
        $user = auth()->user();
        $record = $this->loopRecord();

        if (! $user instanceof User || ($record !== null && ! $user->can('update', $record))) {
            return false;
        }

        return $this->loopAssistant()->availableFor($user, $this->loopAppId());
    }

    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        throw new LogicException('Die Runde dieses Assistenten ist Arbeit (askAssistant).');
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();
        $lang = $this->loopLang();

        return [
            'title' => __($lang.'.title'),
            'intro' => __($this->loopRecord() === null ? $lang.'.intro_create' : $lang.'.intro_edit'),
            'placeholder' => __($lang.'.placeholder'),
            'placeholder_followup' => __($lang.'.placeholder_followup'),
            'privacy' => __($lang.'.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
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

        $this->assistantSessionId = $this->loopAssistant()->latest($user, $this->assistantSubject())?->id;
        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    public function askAssistant(): void
    {
        $this->sendLoopQuestion($this->assistantPrompt);
    }

    public function confirmAssistant(): void
    {
        if ($this->assistantAwaitsAnswer) {
            $this->sendLoopQuestion('');
        }
    }

    /** Alle 2 s, solange die Runde läuft: die Arbeit ein Zeitbudget lang treiben (wie Assistent · Daten). */
    public function pollAssistant(WorkRunner $runner): void
    {
        $session = $this->loopSession();
        $item = $session === null ? null : $this->loopAssistant()->openWork($session);

        if ($item !== null && $item->user_id === auth()->id() && ! WorkService::queueDriver()) {
            $runner->advance($item, WorkProgress::budget(), interactive: true);
        }

        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    public function applyAssistant(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $session = $this->loopSession();
        $snapshot = $this->assistantSnapshot();
        $applied = $session === null ? null : $this->loopAssistant()->apply($session);

        if ($applied === null) {
            return;
        }

        $this->fillApplied($applied);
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
        if (($session = $this->loopSession()) !== null) {
            $this->loopAssistant()->attach($session, $subject);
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
        $session = $available ? $this->loopSession() : null;
        $assistant = $this->loopAssistant();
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
            $entries[] = ['role' => 'assistant', 'kind' => 'answer', 'text' => __($this->assistantNote === 'applied' ? $this->loopLang().'.applied' : 'assistant.chat.undone'), 'meta' => ['applied' => $this->assistantNote === 'applied']];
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
            'working_text' => __($this->loopLang().'.working'),
            'submit' => match (true) {
                $this->assistantAwaitsAnswer => __('assistant.chat.answer'),
                $entries === [] => __('assistant.submit'),
                default => __('assistant.submit_followup'),
            },
            'open' => $this->assistantSubject() === null,
        ];
    }

    private function sendLoopQuestion(string $prompt): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $this->assistantError = null;
        $prompt = trim($prompt);

        if ($prompt === '' && $this->assistantAwaitsAnswer) {
            $prompt = $this->assistantEmptyAnswer();
        }

        $appId = $this->loopAppId();

        if ($appId === null) {
            $this->assistantError = __($this->loopLang().'.app_missing');

            return;
        }

        try {
            $session = $this->askLoop($user, $this->loopSession(), $appId, $prompt);
        } catch (BusinessRuleException $e) {
            $this->assistantError = $e->getMessage();

            return;
        }

        $this->assistantSessionId = $session->id;
        $this->assistantPrompt = '';
        $this->assistantAwaitsAnswer = false;
        $this->assistantNote = null;
    }

    protected function loopAppId(): ?int
    {
        $record = $this->loopRecord();

        if ($record !== null) {
            return (int) $record->getAttribute('app_id');
        }

        $appId = $this->form->getRawState()['app_id'] ?? null;

        return is_numeric($appId) ? (int) $appId : null;
    }

    private function loopSession(): ?AssistantSession
    {
        $user = auth()->user();

        return $user instanceof User ? $this->loopAssistant()->find($user, $this->assistantSessionId) : null;
    }

    private function lastKind(): ?string
    {
        $session = $this->loopSession();

        // Nach einer Rückfrage folgen die Ergebnisse der Werkzeuge als Nachricht der Person: die des Assistenten zählt.
        return $session?->messages()->reorder()->where('role', 'assistant')->latest('id')->value('kind');
    }
}
