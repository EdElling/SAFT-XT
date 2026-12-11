<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Ai\FormAssistant\FormAssistantSessions;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\User;
use Filament\Actions\Action;

/**
 * Formular-Assistent als Chat im Andockfenster neben dem Editor (B-211, ARCHITECTURE Nr. 67): Verlauf, Eingabe,
 * Rückfrage bestätigen („Ja, so machen“ oder leeres Feld) bzw. eine ihrer Antworten wählen (B-252), Rückgängig, „Neues Gespräch“. Das Gespräch ist eine
 * Sitzung im Modus Gestalten und übersteht das Neuladen, sobald der Gegenstand gespeichert ist. Die Seite liefert die
 * Runde (Anfrage an ihren Assistenten, Vorschlag in den Editor) und den Stand für „Rückgängig“.
 */
trait ChatsWithAssistant
{
    public string $assistantPrompt = '';

    /** @var list<array{role: string, content: string}> Verlauf für das Modell */
    public array $assistantHistory = [];

    public ?int $assistantSessionId = null;

    /** Die letzte Nachricht ist eine Rückfrage: leeres Feld oder „Ja, so machen“ stimmt zu. */
    public bool $assistantAwaitsAnswer = false;

    public ?string $assistantError = null;

    /** @var array<string, mixed>|null Stand vor dem letzten übernommenen Vorschlag */
    public ?array $assistantUndo = null;

    /** Name des Assistenten im Kontext der Sitzung: reports, tables, tables_edit, templates. */
    abstract protected function assistantName(): string;

    /** Gespeicherter Gegenstand (Auswertung, Tabelle, Vorlage); null beim Anlegen. */
    abstract protected function assistantSubject(): ?int;

    abstract protected function assistantAvailable(): bool;

    /**
     * Anfrage an den Assistenten der Seite; ein gültiger Vorschlag geht gleich in den Editor.
     *
     * @param  list<array{role: string, content: string}>  $history
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    abstract protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn;

    /** @return array{title: string, intro: string, placeholder: string, placeholder_followup: string, privacy: string, remaining: int} */
    abstract protected function assistantTexts(): array;

    /** @return array<string, mixed>|null Stand für „Rückgängig“; null = nicht möglich */
    protected function assistantSnapshot(): ?array
    {
        return null;
    }

    /** @param  array<string, mixed>  $snapshot */
    protected function restoreAssistantSnapshot(array $snapshot): void {}

    /**
     * „Übernehmen“ eines wartenden Vorschlags (Tabelle anpassen): ausführen und die Zeilen des Ergebnisses liefern.
     *
     * @param  array<string, mixed>  $pending
     * @return list<string>
     */
    protected function applyAssistantPending(array $pending): array
    {
        return [];
    }

    /** Nach „Neues Gespräch“, etwa um einen vom Assistenten gesetzten Namen zu leeren. */
    protected function afterAssistantReset(): void {}

    /** Knopf „Assistent“ in der Kopfzeile der Seite: öffnet und schliesst das Andockfenster. */
    protected function assistantToggleAction(): Action
    {
        return Action::make('assistant')
            ->label(__('assistant.chat.toggle'))
            ->icon('heroicon-o-sparkles')
            ->color('gray')
            ->visible(fn (): bool => $this->assistantAvailable())
            ->alpineClickHandler("\$dispatch('saft-assistant-toggle')");
    }

    /** Beim Öffnen der Seite: das letzte Gespräch zum gespeicherten Gegenstand laden. */
    protected function loadAssistant(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $this->assistantAvailable()) {
            return;
        }

        $session = $this->assistantSessions()->latest($user, $this->assistantName(), $this->assistantSubject());
        $this->assistantSessionId = $session?->id;
        $this->assistantHistory = array_values((array) ($this->assistantSessions()->draft($session)['history'] ?? []));
        $entries = $this->assistantSessions()->entries($session);
        $this->assistantAwaitsAnswer = ($entries[array_key_last($entries) ?? -1]['kind'] ?? null) === FormAssistantTurn::QUESTION;
    }

    public function askAssistant(): void
    {
        $this->sendToAssistant($this->assistantPrompt);
    }

    /** Knopf „Ja, so machen“ unter einer Rückfrage. */
    public function confirmAssistant(): void
    {
        if ($this->assistantAwaitsAnswer) {
            $this->sendToAssistant('');
        }
    }

    /** Knopf einer Antwort unter der Rückfrage (B-252): der Text geht als Antwort an das Modell. */
    public function answerAssistant(string $option): void
    {
        if ($this->assistantAwaitsAnswer) {
            $this->assistantPrompt = mb_substr($option, 0, 2000);
            $this->askAssistant();
        }
    }

    /**
     * Antworten der offenen Rückfrage (B-252); leer, wenn keine Rückfrage offen ist oder sie keine Auswahl hat.
     *
     * @return list<string>
     */
    protected function assistantOpenOptions(): array
    {
        if (! $this->assistantAwaitsAnswer) {
            return [];
        }

        $entries = (array) ($this->assistantView()['entries'] ?? []);
        $last = (array) ($entries[array_key_last($entries) ?? -1] ?? []);

        return ($last['kind'] ?? null) === FormAssistantTurn::QUESTION ? array_values(array_map('strval', (array) ($last['meta']['options'] ?? []))) : [];
    }

    /** Leeres Feld nach einer Rückfrage: der Vorschlag (erste Antwort) oder „Ja, so machen.“. */
    protected function assistantEmptyAnswer(): string
    {
        return $this->assistantOpenOptions()[0] ?? __('assistant.chat.confirm_text');
    }

    private function sendToAssistant(string $prompt): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $this->assistantError = null;
        $prompt = trim($prompt);

        // Nach einer Rückfrage ist ein leeres Feld Zustimmung bzw. der Vorschlag, nicht „Bitte zuerst beschreiben“
        // (B-211 Punkt 3, B-252).
        if ($prompt === '' && $this->assistantAwaitsAnswer) {
            $prompt = $this->assistantEmptyAnswer();
        }

        $snapshot = $this->assistantSnapshot();

        try {
            $turn = $this->assistantTurn($user, $prompt, $this->assistantHistory);
        } catch (BusinessRuleException $e) {
            $this->assistantError = $e->getMessage();

            return;
        }

        $sessions = $this->assistantSessions();
        $session = $sessions->append($user, $this->assistantSession($user), $this->assistantName(), $this->assistantSubject(), 'user', $prompt);
        $kind = match ($turn->status) {
            FormAssistantTurn::QUESTION => FormAssistantTurn::QUESTION,
            FormAssistantTurn::ERROR => FormAssistantTurn::ERROR,
            default => 'answer',
        };
        $sessions->append($user, $session, $this->assistantName(), $this->assistantSubject(), 'assistant', $turn->text, $kind, array_filter([
            'lines' => $turn->lines,
            'applied' => $turn->applied,
            'pending' => $turn->pending !== null,
            'options' => $turn->options,
        ]));

        // Eine Rückfrage oder ein Fehler ersetzt einen früheren Vorschlag nicht: Er bleibt übernehmbar.
        $draft = [
            ...$sessions->draft($session),
            ...($turn->history !== null ? ['history' => $turn->history] : []),
            ...($turn->pending !== null ? ['pending' => $turn->pending] : []),
        ];

        if ($turn->history !== null) {
            $this->assistantHistory = $turn->history;
        }

        if ($draft !== $sessions->draft($session)) {
            $sessions->saveDraft($session, $draft);
        }

        $this->assistantSessionId = $session->id;
        $this->assistantPrompt = '';
        // Eine Fehlermeldung beantwortet keine Rückfrage: sie bleibt offen.
        $this->assistantAwaitsAnswer = $turn->status === FormAssistantTurn::QUESTION
            || ($turn->status === FormAssistantTurn::ERROR && $this->assistantAwaitsAnswer);

        if ($turn->applied) {
            $this->assistantUndo = $snapshot;
            // Auf schmalen Bildschirmen schliesst sich das Fenster, damit das Ergebnis im Editor zu sehen ist.
            $this->dispatch('saft-assistant-applied');
        }
    }

    /** Knopf „Übernehmen“ am wartenden Vorschlag. */
    public function applyAssistant(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $session = $this->assistantSession($user);
        $draft = $this->assistantSessions()->draft($session);

        if ($session === null || ! is_array($draft['pending'] ?? null)) {
            return;
        }

        $pending = $draft['pending'];
        unset($draft['pending']);
        $this->assistantSessions()->saveDraft($session, $draft);
        $lines = $this->applyAssistantPending($pending);
        $this->assistantSessions()->append($user, $session, $this->assistantName(), $this->assistantSubject(), 'assistant', __('assistant.chat.applied_pending'), 'answer', array_filter(['lines' => $lines, 'applied' => true]));
        $this->afterAssistantApplied();
    }

    /** Nach „Übernehmen“, etwa um die Seite mit dem neuen Stand neu zu laden. */
    protected function afterAssistantApplied(): void {}

    public function undoAssistant(): void
    {
        $user = auth()->user();

        if ($this->assistantUndo === null || ! $user instanceof User) {
            return;
        }

        $this->restoreAssistantSnapshot($this->assistantUndo);
        $this->assistantUndo = null;

        if (($session = $this->assistantSession($user)) !== null) {
            $this->assistantSessions()->append($user, $session, $this->assistantName(), $this->assistantSubject(), 'assistant', __('assistant.chat.undone'), 'answer', ['undone' => true]);
        }
    }

    public function resetAssistant(): void
    {
        $this->assistantSessionId = null;
        $this->assistantHistory = [];
        $this->assistantPrompt = '';
        $this->assistantError = null;
        $this->assistantUndo = null;
        $this->assistantAwaitsAnswer = false;
        $this->afterAssistantReset();
    }

    /** Nach dem ersten Speichern eines neuen Gegenstands: das Gespräch gehört nun zu ihm. */
    protected function attachAssistantSession(int $subject): void
    {
        $user = auth()->user();

        if ($user instanceof User && ($session = $this->assistantSession($user)) !== null) {
            $this->assistantSessions()->attach($session, $subject);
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
        $session = $available ? $this->assistantSession($user) : null;
        $entries = $this->assistantSessions()->entries($session);
        $texts = $available ? $this->assistantTexts() : [];
        // „Übernehmen“ steht am letzten Vorschlag, solange er noch wartet.
        $pending = null;

        if (is_array($this->assistantSessions()->draft($session)['pending'] ?? null)) {
            foreach ($entries as $i => $entry) {
                if ($entry['meta']['pending'] ?? false) {
                    $pending = $i;
                }
            }
        }

        return [
            'available' => $available,
            'name' => $this->assistantName(),
            'entries' => $entries,
            'awaits' => $this->assistantAwaitsAnswer,
            'undo' => $this->assistantUndo !== null,
            'pending' => $pending,
            'error' => $this->assistantError,
            'texts' => $texts,
            'submit' => match (true) {
                $this->assistantAwaitsAnswer => __('assistant.chat.answer'),
                $entries === [] => __('assistant.submit'),
                default => __('assistant.submit_followup'),
            },
            'open' => $this->assistantSubject() === null,
        ];
    }

    private function assistantSession(User $user): ?AssistantSession
    {
        return $this->assistantSessions()->find($user, $this->assistantName(), $this->assistantSessionId);
    }

    private function assistantSessions(): FormAssistantSessions
    {
        return app(FormAssistantSessions::class);
    }
}
