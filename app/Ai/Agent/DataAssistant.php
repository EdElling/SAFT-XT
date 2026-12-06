<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\PersonMenu;
use App\Apps\AppPermissions;
use App\Apps\CurrentApp;
use App\Documentation\Documentation;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Support\Str;

/**
 * „Assistent · Daten“ (B-051 A1, ARCHITECTURE Nr. 51): Frage annehmen, Sitzung führen und die Runde als Arbeit starten
 * (AssistantTurnWork); Antworten als HTML mit geprüften Links. Verfügbar mit eingerichteter KI, eingeschaltetem
 * Hauptschalter „KI-Assistent“ und dem Recht *KI-Assistent: Daten bearbeiten* in der aktuellen App.
 */
final class DataAssistant
{
    public const int MAX_QUESTION = 2000;

    public function __construct(
        private readonly AiConfig $config,
        private readonly CurrentApp $apps,
        private readonly WorkService $work,
        private readonly PersonMenu $menu,
        private readonly AppSettings $settings,
    ) {}

    public function availableFor(?User $user): bool
    {
        return $user instanceof User
            && $this->config->configured()
            && $this->settings->ai_assistant_enabled
            && $this->apps->id($user) !== null
            && AppPermissions::current($user, AgentMode::Data->permission());
    }

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue in der aktuellen App. Startet die Runde als Arbeit.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, string $question): AssistantSession
    {
        $question = trim($question);

        if (! $this->availableFor($user)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if ($question === '' || mb_strlen($question) > self::MAX_QUESTION) {
            throw new BusinessRuleException(__($question === '' ? 'assistant.errors.prompt_empty' : 'assistant.errors.prompt_length', ['max' => self::MAX_QUESTION]));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        $appId = $this->apps->id($user);

        if ($session !== null && ($session->user_id !== $user->getKey() || $session->app_id !== $appId || $session->mode !== AgentMode::Data->value)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if ($session !== null && $this->openWork($session) !== null) {
            throw new BusinessRuleException(__('assistant_chat.errors.busy'));
        }

        $session ??= AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $appId,
            'mode' => AgentMode::Data->value,
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $question) ?? $question, 120),
            'language' => app()->getLocale(),
        ]);

        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => AgentMessage::userText($question)->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, $appId)->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** Laufende Runde der Sitzung, sonst null. */
    public function openWork(AssistantSession $session): ?WorkItem
    {
        return $session->work_item_id === null ? null
            : WorkItem::query()->whereKey($session->work_item_id)->whereIn('status', WorkItem::OPEN)->first();
    }

    /**
     * Antworttext als HTML: Markdown ohne eingebettetes HTML; `[Text](page:<Kennung>)` wird zum Link auf die Seite im
     * heutigen Menü der Person, eine unbekannte Kennung und jeder andere Link zu Text (Nr. 53, wie checkLinks der Hilfe).
     */
    public function html(User $user, string $markdown): string
    {
        $paths = [];

        foreach (array_keys($this->menu->entries($user)) as $path) {
            $paths[PersonMenu::key($path)] = $path;
        }

        $markdown = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]*)\)/u', static function (array $m) use ($paths): string {
            $key = str_starts_with($m[2], 'page:') ? substr($m[2], 5) : null;

            return $key !== null && isset($paths[$key]) ? '['.$m[1].']('.$paths[$key].')' : $m[1];
        }, $markdown) ?? $markdown;

        $html = Documentation::markdown($markdown);

        return preg_replace('/<a href="(\/[^"]*)"/', '<a href="$1" data-assistant-page', $html) ?? $html;
    }
}
