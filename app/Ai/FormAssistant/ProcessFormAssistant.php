<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\AgentLoop;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\ProcessFormProfile;
use App\Ai\AiConfig;
use App\Ai\AiConversation;
use App\Ai\AiUsage;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\AskUserTool;
use App\Apps\AppPermissions;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Documentation\Documentation;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSummary;
use App\Settings\AppSettings;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Throwable;

/**
 * Formular-Assistent der Läufe (B-233, ARCHITECTURE Nr. 69): eine Sitzung im Modus Gestalten mit dem Kontext
 * `{assistant: processes, subject, personal}` in der App des Laufs. Anders als die übrigen Formular-Assistenten (Nr. 67)
 * arbeitet er mit der Werkzeugschleife (Nr. 57): Jede Runde ist die Arbeit AssistantTurnWork, die Seite fragt nach.
 * Der Entwurf ist der ganze Lauf aus dem Editor; „Übernehmen“ gibt ihn als Dokument für den Editor zurück.
 */
final class ProcessFormAssistant
{
    /** Recht je App (*KI-Assistent: Läufe*). */
    public const string PERMISSION = 'processes.assistant';

    public function __construct(
        private readonly AiConfig $config,
        private readonly AppSettings $settings,
        private readonly WorkService $work,
        private readonly RunProposal $proposal,
    ) {}

    /** KI eingerichtet, Hauptschalter an, Recht in der App (beim Anlegen ohne App: in irgendeiner). */
    public function availableFor(?User $user, ?int $appId): bool
    {
        return $user instanceof User && $this->config->configured() && $this->settings->ai_assistant_enabled
            && ($appId === null ? AppPermissions::anywhere($user, self::PERMISSION) : AppPermissions::can($user, self::PERMISSION, $appId));
    }

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue. Hat sich der Lauf im Editor seit dem letzten Stand geändert, wird er
     * der Entwurf (Änderungen von Hand zählen). Startet die Runde als Arbeit.
     *
     * @param  array<string, mixed>|null  $editor  Lauf im Editor (null = kein gültiges JSON)
     * @param  array<string, string>  $name  Name aus dem Formular {Sprache: Text}
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, int $appId, bool $personal, ?int $subject, string $prompt, ?array $editor, array $name = []): AssistantSession
    {
        if (! $this->availableFor($user, $appId)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if ($prompt === '' || mb_strlen($prompt) > 2000) {
            throw new BusinessRuleException(__($prompt === '' ? 'assistant.errors.prompt_empty' : 'assistant.errors.prompt_length', ['max' => 2000]));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        if ($session !== null) {
            if ($session->app_id !== $appId) {
                throw new BusinessRuleException(__('processes.ui.form_assistant.app_changed'));
            }

            if ($this->openWork($session) !== null) {
                throw new BusinessRuleException(__('assistant_chat.errors.busy'));
            }

            if (app(AgentLoop::class)->overBudget($session)) {
                throw new BusinessRuleException(__('assistant_chat.errors.budget'));
            }
        }

        $session ??= AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $appId,
            'mode' => AgentMode::Design->value,
            'context' => ['assistant' => ProcessFormProfile::ASSISTANT, 'subject' => $subject === null ? null : (string) $subject, 'personal' => $personal],
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $prompt) ?? $prompt, 120),
            'language' => app()->getLocale(),
        ]);

        if ($editor !== null && RunProposal::hash($editor) !== RunProposal::meta($session, 'editor')) {
            $names = array_filter($name, static fn (mixed $text): bool => is_string($text) && trim($text) !== '');
            $seeded = [...$editor, ...($names === [] ? [] : ['name' => $names])];
            RunProposal::store($session, $seeded, [], ['editor' => RunProposal::hash($editor), 'seeded' => RunProposal::hash($seeded), 'applied' => null]);
        }

        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => AgentMessage::userText($prompt)->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, $appId)->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** Letztes Gespräch der Person zu einem gespeicherten Lauf. */
    public function latest(User $user, ?int $subject): ?AssistantSession
    {
        return $subject === null ? null : $this->query($user)->where('context->subject', (string) $subject)->latest('updated_at')->latest('id')->first();
    }

    public function find(User $user, ?int $id): ?AssistantSession
    {
        return $id === null ? null : $this->query($user)->find($id);
    }

    /** Laufende Runde der Sitzung, sonst null. */
    public function openWork(AssistantSession $session): ?WorkItem
    {
        return $session->work_item_id === null ? null
            : WorkItem::query()->whereKey($session->work_item_id)->whereIn('status', WorkItem::OPEN)->first();
    }

    /** Nach dem ersten Speichern eines neuen Laufs gehört das Gespräch zu ihm. */
    public function attach(AssistantSession $session, int $subject): void
    {
        $context = (array) $session->context;

        if (($context['subject'] ?? null) === null) {
            $session->forceFill(['context' => [...$context, 'subject' => (string) $subject]])->saveQuietly();
        }
    }

    /**
     * Verlauf für das Andockfenster: Fragen der Person und Antworten, Rückfragen und Fehler des Assistenten; die
     * Werkzeugaufrufe dazwischen nicht. Antworten als HTML (Markdown ohne eingebettetes HTML).
     *
     * @return list<array{role: string, kind: string|null, text: string, html?: string, meta: array<string, mixed>}>
     */
    public function entries(?AssistantSession $session): array
    {
        if ($session === null) {
            return [];
        }

        $entries = [];

        foreach ($session->messages()->get() as $message) {
            $agent = $message->toAgentMessage();

            if ($message->role === AgentMessage::USER) {
                if (($agent->blocks[0] ?? null) instanceof TextBlock) {
                    $entries[] = ['role' => 'user', 'kind' => null, 'text' => $agent->text(), 'meta' => []];
                }

                continue;
            }

            if ($message->kind === null) {
                continue;
            }

            $text = trim(preg_replace('/\[\[card:[A-Za-z0-9_-]+\]\]/u', '', $agent->text()) ?? '');
            $options = [];

            if ($message->kind === AssistantMessage::QUESTION) {
                $ask = collect($agent->toolUses())->first(static fn (ToolUseBlock $use): bool => $use->name === AskUserTool::NAME);
                $text = trim($text."\n".(string) ($ask->input['question'] ?? ''));
                $options = AiConversation::options($ask->input['options'] ?? []);
            }

            $entries[] = [
                'role' => 'assistant',
                'kind' => $message->kind,
                'text' => $text,
                ...($message->kind === AssistantMessage::ANSWER ? ['html' => Documentation::markdown($text)] : []),
                // Antworten von ask_user werden Knöpfe im Andockfenster (B-252).
                'meta' => $options === [] ? [] : ['options' => $options],
            ];
        }

        return $entries;
    }

    /** Wartet ein Entwurf auf „Übernehmen“: vorhanden, nicht übernommen und anders als der Lauf im Editor? */
    public function pending(?AssistantSession $session): bool
    {
        $definition = RunProposal::draft($session);

        if ($definition === []) {
            return false;
        }

        $hash = RunProposal::hash($definition);

        return $hash !== RunProposal::meta($session, 'applied') && $hash !== RunProposal::meta($session, 'seeded');
    }

    /**
     * Zeilen von SAFT unter dem wartenden Entwurf, mit den Rechten der Person: Prüfung, Treffer jetzt und der letzte
     * Probelauf dieses Stands, darunter die Zusammenfassung in Sätzen. Das Modell sieht davon nichts.
     *
     * @return list<string|array{text: string, depth: int}>
     */
    public function lines(AssistantSession $session): array
    {
        $definition = RunProposal::draft($session);
        $personal = (bool) (((array) $session->context)['personal'] ?? false);
        $appId = (int) $session->app_id;
        $errors = count($this->proposal->formCheck($definition, $appId, $personal)->errors);
        $lines = [$errors === 0 ? __('processes.ui.form_assistant.lines.valid') : trans_choice('processes.ui.form_assistant.lines.errors', $errors, ['count' => $errors])];
        $select = collect((array) ($definition['steps'] ?? []))->first(static fn (mixed $b): bool => is_array($b) && ($b['block'] ?? null) === ProcessFormat::SELECT);

        // Gezählt nur ohne Parameter: Die Auswahl braucht sonst Werte aus dem Startdialog.
        if (is_array($select) && ($definition['params'] ?? []) === []) {
            try {
                $count = app(CommandExecutor::class)->run('record.count', ['table' => (string) ($select['table'] ?? ''), 'where' => (string) ($select['where'] ?? '')], CommandContext::person())->output;
                $number = (int) ($count['count'] ?? $count['at_most'] ?? 0);
                $lines[] = trans_choice('processes.ui.form_assistant.lines.hits', $number, ['count' => $number]);
            } catch (Throwable) {
                // Ungültige Auswahl: Das sagt die Prüfung.
            }
        }

        $trial = (array) (RunProposal::meta($session, 'trial') ?? []);

        if (($trial['hash'] ?? null) === RunProposal::hash($definition) && is_array($trial['trial'] ?? null)) {
            $lines[] = __('processes.ui.form_assistant.lines.trial', ['tried' => (int) ($trial['trial']['tried'] ?? 0), 'ok' => (int) ($trial['trial']['ok'] ?? 0), 'failed' => (int) ($trial['trial']['failed'] ?? 0)]);
        }

        // Zusammenfassung in Sätzen, eingerückt wie im Formular.
        foreach ($definition === [] ? [] : app(ProcessSummary::class)->lines($definition) as $line) {
            $lines[] = ['text' => $line['text'], 'depth' => (int) $line['depth']];
        }

        return $lines;
    }

    /**
     * „Übernehmen“: der Entwurf als Dokument für den Editor (ohne Name und Beschreibung; Wirkung abgeleitet bzw. ohne beim
     * persönlichen Lauf), dazu Name und Beschreibung des Entwurfs. Merkt sich den Stand, damit er nicht noch einmal wartet.
     *
     * @return array{document: array<string, mixed>, name: array<string, string>, description: array<string, string>}|null
     */
    public function apply(AssistantSession $session): ?array
    {
        $definition = RunProposal::draft($session);

        if ($definition === [] || ! $this->pending($session)) {
            return null;
        }

        $document = $this->proposal->formDocument($definition, (int) $session->app_id, (bool) (((array) $session->context)['personal'] ?? false));
        RunProposal::store($session, $definition, extra: ['applied' => RunProposal::hash($definition), 'seeded' => null, 'editor' => RunProposal::hash($document)]);

        return [
            'document' => $document,
            'name' => array_map('strval', array_filter((array) ($definition['name'] ?? []), 'is_string')),
            'description' => array_map('strval', array_filter((array) ($definition['description'] ?? []), 'is_string')),
        ];
    }

    /** @return Builder<AssistantSession> */
    private function query(User $user): Builder
    {
        return AssistantSession::query()->ownedBy($user)
            ->where('mode', AgentMode::Design->value)
            ->where('context->assistant', ProcessFormProfile::ASSISTANT);
    }
}
