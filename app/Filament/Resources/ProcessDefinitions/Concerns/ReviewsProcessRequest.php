<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Concerns;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\LoopFormAssistant;
use App\Ai\FormAssistant\ProcessReviewAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Prüf-Assistent im Andockfenster der Ansicht-Seite eines persönlichen Laufs mit Antrag „für alle“ (B-051 P6b.2b,
 * ARCHITECTURE Nr. 101). Fenster und Runden als Arbeit aus AssistsWithAgentLoop; hier gibt es aber kein Formular, keinen
 * Entwurf und kein „Übernehmen“: Der Assistent erklärt die beantragte Version, SAFT stellt seine Zeilen darunter, und
 * „Als Begründung verwenden“ öffnet den Dialog „Antrag ablehnen“ mit dem Vorschlag. Entschieden wird mit den Knöpfen
 * der Seite.
 */
trait ReviewsProcessRequest
{
    use AssistsWithAgentLoop {
        assistantView as private loopAssistantView;
    }

    abstract protected function reviewRecord(): ?ProcessDefinition;

    protected function assistantName(): string
    {
        return 'process_review';
    }

    protected function loopAssistant(): LoopFormAssistant
    {
        return $this->reviewAssistant();
    }

    protected function loopRecord(): ?Model
    {
        return $this->reviewRecord();
    }

    protected function loopLang(): string
    {
        return 'processes.ui.review_assistant';
    }

    protected function loopDocumentChanged(): void {}

    /** Kein Formular: nichts, was „Rückgängig“ wiederherstellen könnte. */
    protected function assistantSnapshot(): array
    {
        return [];
    }

    /** Solange der Antrag offen ist; danach nur noch, um das Gespräch zu lesen. */
    protected function assistantAvailable(): bool
    {
        $user = auth()->user();
        $record = $this->reviewRecord();

        if (! $user instanceof User || $record === null || ! $this->reviewAssistant()->allowed($user, $record)) {
            return false;
        }

        return $record->hasOpenRequest() || $this->reviewAssistant()->latestFor($user, $record) !== null;
    }

    protected function askLoop(User $user, ?AssistantSession $session, int $appId, string $prompt): AssistantSession
    {
        $record = $this->reviewRecord();
        abort_if($record === null, 404);

        return $this->reviewAssistant()->review($user, $session, $record, $prompt);
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();

        return [
            'title' => __('processes.ui.review_assistant.title'),
            'intro' => __('processes.ui.review_assistant.intro'),
            'placeholder' => __('processes.ui.review_assistant.placeholder'),
            'placeholder_followup' => __('processes.ui.review_assistant.placeholder_followup'),
            'privacy' => __('processes.ui.review_assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
    }

    protected function loadAssistant(): void
    {
        $user = auth()->user();
        $record = $this->reviewRecord();

        if (! $user instanceof User || $record === null || ! $this->assistantAvailable()) {
            return;
        }

        $this->assistantSessionId = $this->reviewAssistant()->latestFor($user, $record)?->id;
        $this->assistantAwaitsAnswer = $this->reviewLastKind() === AssistantMessage::QUESTION;
    }

    /** Knopf „Antrag erklären“ im leeren Fenster: die erste Frage, erst auf diesen Klick geht etwas an das Modell. */
    public function explainRequest(): void
    {
        if ($this->assistantSessionId === null) {
            $this->assistantPrompt = __('processes.ui.review_assistant.starter_prompt');
            $this->askAssistant();
        }
    }

    /** Knopf „Als Begründung verwenden“: Dialog „Antrag ablehnen“ mit dem Vorschlag; die Person ändert und bestätigt. */
    public function useAssistantReply(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $this->assistantAvailable(), 403);
        $reply = $this->reviewAssistant()->reply($this->reviewAssistant()->find($user, $this->assistantSessionId));

        if ($reply !== null && ($this->reviewRecord()?->hasOpenRequest() ?? false)) {
            $this->mountAction('request_decline', ['reply' => $reply]);
        }
    }

    /**
     * Daten für resources/views/filament/assistant/dock.blade.php: der Verlauf, unter der letzten Antwort die Zeilen von
     * SAFT zur beantragten Version und, wenn der Assistent eine Begründung vorgeschlagen hat, der Knopf dazu.
     *
     * @return array<string, mixed>
     */
    public function assistantView(): array
    {
        $view = $this->loopAssistantView();
        $record = $this->reviewRecord();

        if (! $view['available'] || $record === null) {
            return $view;
        }

        $user = auth()->user();
        $open = $record->hasOpenRequest();
        $answer = array_key_last(array_filter($view['entries'], static fn (array $entry): bool => $entry['role'] === 'assistant' && $entry['kind'] === AssistantMessage::ANSWER));

        if ($answer !== null && ! $view['working']) {
            $view['entries'][$answer]['meta']['lines'] = $this->reviewAssistant()->requestLines($record);
            $session = $user instanceof User ? $this->reviewAssistant()->find($user, $this->assistantSessionId) : null;

            if ($open && $this->reviewAssistant()->reply($session) !== null) {
                $view['reply'] = $answer;
            }
        }

        return [
            ...$view,
            'starter' => $open && $view['entries'] === [] ? __('processes.ui.review_assistant.starter') : null,
            'closed' => $open ? null : __('processes.ui.review_assistant.closed'),
        ];
    }

    private function reviewAssistant(): ProcessReviewAssistant
    {
        return app(ProcessReviewAssistant::class);
    }

    private function reviewLastKind(): ?string
    {
        $user = auth()->user();
        $session = $user instanceof User ? $this->reviewAssistant()->find($user, $this->assistantSessionId) : null;

        return $session?->messages()->reorder()->where('role', 'assistant')->latest('id')->value('kind');
    }
}
