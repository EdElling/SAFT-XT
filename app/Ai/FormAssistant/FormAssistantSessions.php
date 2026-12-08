<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\Blocks\TextBlock;
use App\Apps\CurrentApp;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Gespräche der Formular-Assistenten (B-211, ARCHITECTURE Nr. 67): eine Sitzung im Modus Gestalten mit dem Kontext
 * `assistant` (reports, tables, tables_edit, templates) und `subject` (Kennung des Gegenstands; leer beim Anlegen).
 * Die Nachrichten sind Textblöcke, wie der Chat sie zeigt; der Verlauf für das Modell steht im Entwurf (`draft.history`),
 * weil die Assistenten ihn in ihrem eigenen Format führen. Nur die Eigentümerin sieht die Sitzung.
 */
final class FormAssistantSessions
{
    public function __construct(private readonly CurrentApp $apps) {}

    /** Letztes Gespräch der Person zu diesem Gegenstand; beim Anlegen (ohne Gegenstand) keins. */
    public function latest(User $user, string $assistant, ?int $subject): ?AssistantSession
    {
        return $subject === null ? null : $this->query($user, $assistant)
            ->where('context->subject', (string) $subject)
            ->latest('updated_at')->latest('id')->first();
    }

    public function find(User $user, string $assistant, ?int $id): ?AssistantSession
    {
        return $id === null ? null : $this->query($user, $assistant)->find($id);
    }

    /**
     * Nachricht anhängen; ohne Sitzung beginnt eine neue (Titel aus dem ersten Text).
     *
     * @param  array<string, mixed>  $meta  nur für die Anzeige (Zeilen, übernommen, Rückfrage)
     */
    public function append(User $user, ?AssistantSession $session, string $assistant, ?int $subject, string $role, string $text, ?string $kind = null, array $meta = []): AssistantSession
    {
        $session ??= AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $this->apps->id($user),
            'mode' => AgentMode::Design->value,
            'context' => ['assistant' => $assistant, 'subject' => $subject === null ? null : (string) $subject],
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $text) ?? $text, 120),
            'language' => app()->getLocale(),
        ]);

        $session->assistant_messages()->create([
            'role' => $role,
            'blocks' => (new AgentMessage($role, [new TextBlock($text, $meta)]))->toArray()['blocks'],
            'kind' => $kind,
        ]);
        $session->touch();

        return $session;
    }

    /**
     * Entwurf der Sitzung: Verlauf für das Modell, ggf. ein Vorschlag, der auf „Übernehmen“ wartet.
     *
     * @return array<string, mixed>
     */
    public function draft(?AssistantSession $session): array
    {
        return $session === null ? [] : (array) $session->draft;
    }

    /** @param  array<string, mixed>  $draft */
    public function saveDraft(AssistantSession $session, array $draft): void
    {
        $session->forceFill(['draft' => $draft])->saveQuietly();
    }

    /** Nach dem ersten Speichern: das Gespräch gehört zum neuen Gegenstand und übersteht damit das Neuladen. */
    public function attach(AssistantSession $session, int $subject): void
    {
        $context = (array) $session->context;

        if (($context['subject'] ?? null) === null) {
            $session->forceFill(['context' => [...$context, 'subject' => (string) $subject]])->saveQuietly();
        }
    }

    /**
     * Verlauf für die Anzeige.
     *
     * @return list<array{role: string, kind: string|null, text: string, meta: array<string, mixed>}>
     */
    public function entries(?AssistantSession $session): array
    {
        if ($session === null) {
            return [];
        }

        return $session->messages()->get()->map(static function (AssistantMessage $message): array {
            $block = (array) ($message->blocks[0] ?? []);

            return [
                'role' => $message->role,
                'kind' => $message->kind,
                'text' => (string) ($block['text'] ?? ''),
                'meta' => (array) ($block['meta'] ?? []),
            ];
        })->values()->all();
    }

    /** @return Builder<AssistantSession> */
    private function query(User $user, string $assistant): Builder
    {
        return AssistantSession::query()->ownedBy($user)
            ->where('mode', AgentMode::Design->value)
            ->where('context->assistant', $assistant);
    }
}
