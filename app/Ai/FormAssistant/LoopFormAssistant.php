<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\AgentLoop;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\AgentProfile;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\FlowFormProfile;
use App\Ai\Agent\ProcessFormProfile;
use App\Ai\Agent\ProcessReviewProfile;
use App\Ai\Agent\RuleFormProfile;
use App\Ai\AiConfig;
use App\Ai\AiConversation;
use App\Ai\AiUsage;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\AskUserTool;
use App\Apps\AppPermissions;
use App\Documentation\Documentation;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Gemeinsames der Formular-Assistenten mit Werkzeugschleife (Läufe B-233, Nr. 69; Regeln B-258, Nr. 81; Prozesse
 * B-051 P6b.2a, Nr. 100; Anträge prüfen B-051 P6b.2b, Nr. 101, ohne Entwurf): eine Sitzung im Modus Gestalten mit dem Kontext `{assistant, subject, …}` in der App des
 * Gegenstands, jede Runde als Arbeit AssistantTurnWork, die Seite fragt nach. Der Entwurf ist die ganze Definition aus
 * dem Editor; Fragen, Warten auf „Übernehmen“ und Übernehmen stehen hier einmal, die Unterklasse liefert Speicher,
 * Dokument für den Editor und die Zeilen von SAFT. Recht *KI-Assistent: Automatisierung* je App.
 */
abstract class LoopFormAssistant
{
    /** Recht je App (*KI-Assistent: Automatisierung*, für Regeln, Läufe und Prozesse). */
    public const string PERMISSION = 'processes.assistant';

    /**
     * Profil je Assistent (Name im Kontext der Sitzung, Nr. 67): Ein weiterer Assistent dieser Art ist ein Eintrag hier.
     *
     * @var array<string, class-string<AgentProfile>>
     */
    public const array PROFILES = [
        ProcessFormProfile::ASSISTANT => ProcessFormProfile::class,
        RuleFormProfile::ASSISTANT => RuleFormProfile::class,
        FlowFormProfile::ASSISTANT => FlowFormProfile::class,
        ProcessReviewProfile::ASSISTANT => ProcessReviewProfile::class,
    ];

    public function __construct(
        protected readonly AiConfig $config,
        protected readonly AppSettings $settings,
        protected readonly WorkService $work,
    ) {}

    /** Name des Assistenten im Kontext der Sitzung. */
    abstract protected function assistant(): string;

    /**
     * Entwurf der Sitzung als Definition; leer ohne Entwurf.
     *
     * @return array<string, mixed>
     */
    abstract protected function draft(?AssistantSession $session): array;

    /**
     * Entwurf speichern; $extra ergänzt oder ersetzt die weiteren Angaben (`editor`, `seeded`, `applied`).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $extra
     */
    abstract protected function store(AssistantSession $session, array $definition, array $extra): void;

    /** Weitere Angabe des Entwurfs; null ohne Entwurf. */
    abstract protected function meta(?AssistantSession $session, string $key): mixed;

    /**
     * Der Entwurf, wie er in den Editor kommt: ohne Name und Beschreibung, mit abgeleiteter Wirkung.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    abstract protected function document(AssistantSession $session, array $definition): array;

    /**
     * Zeilen von SAFT unter dem wartenden Entwurf (das Modell sieht sie nicht).
     *
     * @return list<string|array{text: string, depth: int}>
     */
    abstract public function lines(AssistantSession $session): array;

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue mit $context. Hat sich die Definition im Editor seit dem letzten
     * Stand geändert, wird sie der Entwurf (Änderungen von Hand und im Formular zählen). Startet die Runde als Arbeit.
     *
     * @param  array<string, mixed>|null  $editor  Definition im Editor (null = kein gültiges JSON)
     * @param  array<string, string>  $name  Name aus dem Formular {Sprache: Text}
     * @param  array<string, mixed>  $context  weiterer Kontext einer neuen Sitzung (z. B. `personal`)
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, int $appId, ?int $subject, string $prompt, ?array $editor, array $name = [], array $context = []): AssistantSession
    {
        $session = $this->begin($user, $session, $appId, $prompt, ['subject' => $subject === null ? null : (string) $subject, ...$context]);

        if ($editor !== null && RunProposal::hash($editor) !== $this->meta($session, 'editor')) {
            $names = array_filter($name, static fn (mixed $text): bool => is_string($text) && trim($text) !== '');
            $seeded = [...$editor, ...($names === [] ? [] : ['name' => $names])];
            $this->store($session, $seeded, ['editor' => RunProposal::hash($editor), 'seeded' => RunProposal::hash($seeded), 'applied' => null]);
        }

        return $this->startTurn($user, $session, $appId, $prompt);
    }

    /** Wartet ein Entwurf auf „Übernehmen“: vorhanden, nicht übernommen und anders als die Definition im Editor? */
    public function pending(?AssistantSession $session): bool
    {
        $definition = $this->draft($session);

        if ($definition === []) {
            return false;
        }

        $hash = RunProposal::hash($definition);

        return $hash !== $this->meta($session, 'applied') && $hash !== $this->meta($session, 'seeded');
    }

    /**
     * „Übernehmen“: der Entwurf als Dokument für den Editor, dazu Name und Beschreibung des Entwurfs; null, wenn nichts
     * wartet. Merkt sich den Stand, damit er nicht noch einmal wartet.
     *
     * @return array{document: array<string, mixed>, name: array<string, string>, description: array<string, string>}|null
     */
    public function apply(AssistantSession $session): ?array
    {
        $definition = $this->draft($session);

        if ($definition === [] || ! $this->pending($session)) {
            return null;
        }

        $document = $this->document($session, $definition);
        $this->store($session, $definition, ['applied' => RunProposal::hash($definition), 'seeded' => null, 'editor' => RunProposal::hash($document)]);

        return [
            'document' => $document,
            'name' => array_map('strval', array_filter((array) ($definition['name'] ?? []), 'is_string')),
            'description' => array_map('strval', array_filter((array) ($definition['description'] ?? []), 'is_string')),
        ];
    }

    /** KI eingerichtet, Hauptschalter an, Recht in der App (beim Anlegen ohne App: in irgendeiner). */
    public function availableFor(?User $user, ?int $appId): bool
    {
        return $user instanceof User && $this->config->configured() && $this->settings->ai_assistant_enabled
            && ($appId === null ? AppPermissions::anywhere($user, self::PERMISSION) : AppPermissions::can($user, self::PERMISSION, $appId));
    }

    /** Letztes Gespräch der Person zu einem gespeicherten Gegenstand. */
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

    /** Nach dem ersten Speichern eines neuen Gegenstands gehört das Gespräch zu ihm. */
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

    /**
     * Prüfungen vor einer Frage und die Sitzung dazu; ohne Sitzung beginnt eine neue mit $context.
     *
     * @param  array<string, mixed>  $context  Kontext einer neuen Sitzung ohne `assistant`
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    protected function begin(User $user, ?AssistantSession $session, int $appId, string $prompt, array $context): AssistantSession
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

            return $session;
        }

        return AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $appId,
            'mode' => AgentMode::Design->value,
            'context' => ['assistant' => $this->assistant(), ...$context],
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $prompt) ?? $prompt, 120),
            'language' => app()->getLocale(),
        ]);
    }

    /** Frage der Person in die Sitzung und die Runde als Arbeit starten. */
    protected function startTurn(User $user, AssistantSession $session, int $appId, string $prompt): AssistantSession
    {
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => AgentMessage::userText($prompt)->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, $appId)->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** @return Builder<AssistantSession> */
    protected function query(User $user): Builder
    {
        return AssistantSession::query()->ownedBy($user)
            ->where('mode', AgentMode::Design->value)
            ->where('context->assistant', $this->assistant());
    }
}
