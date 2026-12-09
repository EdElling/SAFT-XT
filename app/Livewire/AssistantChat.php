<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\DataAssistant;
use App\Ai\Tools\AskUserTool;
use App\Ai\Tools\ChooseRecordTool;
use App\Ai\Tools\ProposeProcessTool;
use App\Ai\Tools\RecordReference;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\ConfirmsConversationDelete;
use App\Filament\Concerns\PinsPageApp;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\User;
use App\Models\WorkItem;
use App\Tasks\Types\HelpConversationsPruneTask;
use App\Work\WorkRunner;
use App\Work\WorkService;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Livewire\Component;

/**
 * „Assistent · Daten“ im seitlichen Fenster hinter „?“ (Reiter neben der Hilfe, B-051 A1a, nimmt B-211 Punkt 3 auf):
 * Sitzungen der Person in der aktuellen App, Verlauf mit Schritten, Rückfrage mit Knöpfen, Eingabe. Solange eine Runde
 * läuft, fragt die Ansicht alle 2 s nach und treibt die Arbeit wie WorkProgress (startende Person, ohne Queue-Worker).
 *
 * Die App ist die der Seite (PinsPageApp, Befund B8).
 */
final class AssistantChat extends Component implements HasActions, HasSchemas
{
    use ConfirmsConversationDelete;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use PinsPageApp;

    public ?int $sessionId = null;

    public string $question = '';

    public ?string $error = null;

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function assistant(): DataAssistant
    {
        return app(DataAssistant::class);
    }

    private function session(): ?AssistantSession
    {
        return $this->sessionId === null ? null : $this->sessions()->find($this->sessionId);
    }

    /** @return Builder<AssistantSession> Sitzungen der Person im Modus Daten in der aktuellen App */
    private function sessions(): Builder
    {
        $user = $this->user();

        return AssistantSession::query()->ownedBy($user)->where('mode', AgentMode::Data->value)
            ->where('app_id', $this->appId);
    }

    public function ask(): void
    {
        $this->send($this->question);
    }

    /** „Ja, so machen“ bei einer Rückfrage ohne vorgegebene Antworten (B-211). */
    public function confirm(): void
    {
        if ($this->openQuestion() === []) {
            $this->send('');
        }
    }

    /** Vorgeschlagene Antwort auf eine Rückfrage (Knopf). */
    public function answer(string $option): void
    {
        $this->send($option);
    }

    /** Wahl auf einer Auswahlkarte (B-051 P6a.1b): das Modell bekommt einen Verweis, nie den Datensatz. */
    public function choose(string $card, string $key): void
    {
        $this->error = null;

        if (($changed = $this->appChanged()) !== null) {
            $this->error = $changed;

            return;
        }
        $session = $this->session();

        if ($session === null) {
            return;
        }

        try {
            $this->assistant()->choose($this->user(), $session, $card, ctype_digit($key) ? (int) $key : $key);
        } catch (BusinessRuleException $e) {
            $this->error = $e->getMessage();
        }
    }

    private function send(string $text): void
    {
        $this->error = null;

        if (($changed = $this->appChanged()) !== null) {
            $this->error = $changed;

            return;
        }

        // Leeres Feld nach einer Rückfrage ohne vorgegebene Antworten: Zustimmung (B-211). Mit Antworten wäre es mehrdeutig.
        if (trim($text) === '' && $this->openQuestion() === []) {
            $text = __('assistant.chat.confirm_text');
        }

        try {
            $session = $this->assistant()->ask($this->user(), $this->session(), $text);
        } catch (BusinessRuleException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $this->sessionId = $session->id;
        $this->question = '';
    }

    /**
     * Vorgegebene Antworten der offenen Rückfrage (ask_user); null, wenn keine offen ist (auch bei einer Auswahlkarte).
     *
     * @return list<string>|null
     */
    private function openQuestion(): ?array
    {
        $session = $this->session();

        if ($session === null || $this->assistant()->openWork($session) !== null) {
            return null;
        }

        $asked = $session->messages()->reorder()->orderByDesc('id')->limit(2)->get()->get(1);

        if ($asked?->kind !== AssistantMessage::QUESTION) {
            return null;
        }

        $ask = collect($asked->toAgentMessage()->toolUses())->first(static fn (ToolUseBlock $use): bool => $use->name === AskUserTool::NAME);

        return $ask === null ? null : array_values(array_map('strval', (array) ($ask->input['options'] ?? [])));
    }

    /** Alle 2 s, solange eine Runde läuft: die Arbeit ein Zeitbudget lang treiben (wie WorkProgress). */
    public function poll(WorkRunner $runner): void
    {
        $item = ($session = $this->session()) === null ? null : $this->assistant()->openWork($session);

        if ($item !== null && $item->user_id === $this->user()->id && ! WorkService::queueDriver()) {
            $runner->advance($item, WorkProgress::budget(), interactive: true);
        }
    }

    public function open(int $id): void
    {
        $this->sessionId = $this->sessions()->whereKey($id)->value('id');
        $this->error = null;
    }

    public function newConversation(): void
    {
        $this->sessionId = null;
        $this->question = '';
        $this->error = null;
    }

    private function deleteConversation(int $id): void
    {
        $session = $this->sessions()->whereKey($id)->first();

        if ($session !== null && $this->assistant()->openWork($session) === null) {
            $session->delete();
        }

        if ($this->sessionId === $id) {
            $this->newConversation();
        }
    }

    public function render(): View
    {
        $user = $this->user();
        $available = $this->assistant()->availableFor($user);
        $session = $available ? $this->session() : null;
        $work = $session === null ? null : $this->assistant()->openWork($session);

        return view('livewire.assistant-chat', [
            'available' => $available,
            'conversations' => $available ? $this->sessions()->latest('updated_at')->limit(30)->get(['id', 'title', 'updated_at']) : collect(),
            'conversationId' => $this->sessionId,
            'messages' => $session === null ? [] : $this->entries($user, $session, $work === null),
            'current' => $session,
            'working' => $work !== null,
            'openQuestion' => $work === null && $session !== null ? $this->openQuestion() : null,
            'progress' => $work === null ? null : $this->progress($work),
            'retentionDays' => HelpConversationsPruneTask::activeDays(),
        ]);
    }

    /**
     * Verlauf für die Anzeige: Fragen der Person, Antworten als HTML mit den Schritten davor, Rückfragen mit Knöpfen
     * (nur die letzte und nur, solange keine Runde läuft), Fehler. Werkzeugergebnisse zeigt die Ansicht nicht; endet eine
     * Runde mit einem Fehler (z. B. an der Grenze), stehen die Karten der Runde, die keine Antwort gesetzt hat, darunter.
     *
     * @return list<array{role: string, text?: string, html?: string, steps?: list<string>, question?: string, options?: list<string>, active?: bool}>
     */
    private function entries(User $user, AssistantSession $session, bool $idle): array
    {
        $entries = [];
        $steps = [];
        $cards = [];
        /** @var array<string, true> $open Karten der laufenden Runde, die noch keine Antwort gesetzt hat */
        $open = [];
        /** @var array<string, true> $proposals Karten von Vorschlägen (propose_process) */
        $proposals = [];
        $messages = $session->messages()->get();
        $chosen = array_column(RecordReference::choices($session), 'key', 'card');
        $lastId = $messages->last()?->id;
        // Rückfragen, die SAFT abgelehnt hat (z. B. Antwort zu lang): Das Modell stellt sie neu, gezeigt wird nur diese
        // (Abnahme v0.16.0, Befund B10).
        $rejected = $messages->flatMap(static fn (AssistantMessage $m): array => $m->role === AgentMessage::USER ? $m->toAgentMessage()->toolResults() : [])
            ->filter(static fn (ToolResultBlock $result): bool => $result->isError)
            ->mapWithKeys(static fn (ToolResultBlock $result): array => [$result->toolUseId => true])
            ->all();

        foreach ($messages as $i => $message) {
            $agent = $message->toAgentMessage();

            if ($message->kind === AssistantMessage::ERROR) {
                $placed = implode("\n\n", array_map(static fn (string $id): string => '[[card:'.$id.']]', array_keys($open)));
                $entries[] = array_filter([
                    'role' => 'error',
                    'text' => $agent->text(),
                    'html' => $placed === '' ? null : $this->assistant()->html($user, $placed, $cards),
                ], static fn (mixed $v): bool => $v !== null);
                $steps = [];
                $open = [];

                continue;
            }

            if ($message->role === AgentMessage::USER) {
                $first = $agent->blocks[0] ?? null;

                if ($first instanceof TextBlock) {
                    // Eine Wahl auf der Auswahlkarte zeigt die Karte selbst; keine zweite Zeile im Chat (B-235).
                    if (! isset($first->meta['choice'])) {
                        $entries[] = ['role' => 'user', 'text' => $agent->text()];
                    }
                    $open = [];
                }

                // Karten der Werkzeugergebnisse (Nr. 53): die Antwort setzt sie über ihre Kennung ein. Eine Auswahlkarte
                // steht für sich, weil die Runde mit ihr endet (B-051 P6a.1b).
                foreach ($agent->toolResults() as $result) {
                    if ($result->name === ChooseRecordTool::NAME && isset($result->meta['card']['id'])) {
                        $id = (string) $result->meta['card']['id'];
                        $entries[] = ['role' => 'assistant', 'steps' => self::counted($steps), 'html' => $this->assistant()->selectionCard(
                            $result->meta['card'],
                            $idle && $message->id === $lastId,
                            $chosen[$id] ?? null,
                        )];
                        $steps = [];

                        continue;
                    }

                    if (isset($result->meta['card']['id'])) {
                        $cards[(string) $result->meta['card']['id']] = $result->meta['card'];
                        $open[(string) $result->meta['card']['id']] = true;

                        if ($result->name === ProposeProcessTool::NAME) {
                            $proposals[(string) $result->meta['card']['id']] = true;
                        }
                    }
                }

                continue;
            }

            foreach ($agent->toolUses() as $use) {
                if (! in_array($use->name, [AskUserTool::NAME, ChooseRecordTool::NAME], true)) {
                    $steps[] = Lang::has($key = 'assistant_chat.tools.'.$use->name) ? __($key) : $use->name;
                }
            }

            $text = trim($agent->text());

            if (preg_match_all('/\[\[card:([A-Za-z0-9_-]+)\]\]/u', $text, $found) > 0) {
                $open = array_diff_key($open, array_flip($found[1]));
            }

            // Vorschlag, dessen Karte die Antwort nicht gesetzt hat: unten anfügen, sonst fehlte der Weg zur
            // Freigabe (Abnahme v0.16.0, Befund B12).
            if ($message->kind === AssistantMessage::ANSWER) {
                $runs = array_keys(array_intersect_key($open, $proposals));
                $text = trim($text."\n\n".implode("\n\n", array_map(static fn (string $id): string => '[[card:'.$id.']]', $runs)));
                $open = array_diff_key($open, array_flip($runs));
            }

            $ask = collect($agent->toolUses())->first(static fn (ToolUseBlock $use): bool => $use->name === AskUserTool::NAME && ! isset($rejected[$use->id]));

            if ($text === '' && $ask === null) {
                continue;
            }

            $entries[] = array_filter([
                'role' => 'assistant',
                'html' => $text === '' ? null : $this->assistant()->html($user, $text, $cards),
                'steps' => self::counted($steps),
                'question' => $ask?->input['question'] ?? null,
                'options' => $ask === null ? null : array_values(array_map('strval', (array) ($ask->input['options'] ?? []))),
                'active' => $ask !== null && $idle && $i === $messages->keys()->last() - 1,
            ], static fn (mixed $v): bool => $v !== null);
            $steps = [];
        }

        if ($steps !== []) {
            $entries[] = ['role' => 'assistant', 'steps' => self::counted($steps)];
        }

        return $entries;
    }

    /**
     * Gleiche Schritte einer Antwort zusammengefasst: „Bedingung geprüft (2×)“.
     *
     * @param  list<string>  $steps
     * @return list<string>
     */
    private static function counted(array $steps): array
    {
        return array_map(
            static fn (string $step, int $count): string => $count > 1 ? __('assistant_chat.step_count', ['step' => $step, 'count' => $count]) : $step,
            array_keys($counts = array_count_values($steps)),
            $counts,
        );
    }

    private function progress(WorkItem $item): string
    {
        return (string) ($item->message ?: __('assistant_chat.working'));
    }
}
