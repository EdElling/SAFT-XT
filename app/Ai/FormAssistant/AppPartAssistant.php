<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentLoop;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\Design\AutomationStep;
use App\Ai\Design\DesignsAutomations;
use App\Ai\Design\DesignStep;
use App\Ai\Design\DesignSteps;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\AppPermissions;
use App\Apps\Designer\DraftTranslator;
use App\Apps\Update\ChangeExecutor;
use App\Apps\Update\ChangePlanner;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Work\Types\AppModelApplyWork;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Assistent · Gestalten, Schritte nach dem Datenmodell (B-051 P6b.1b, APPS.md §7.1.3, ARCHITECTURE Nr. 71): je App
 * und Schritt eine Sitzung im Modus Gestalten mit dem Kontext `{assistant: app_design, step, subject}`. Jede Runde ist
 * die Arbeit AssistantTurnWork mit dem Profil des Schritts. Den eingefrorenen Vorschlag wendet die Person an, als Arbeit
 * AppModelApplyWork mit dem Parameter `step`: neue Bezeichnungen übersetzen, dann den Änderungsplan ausführen (mit
 * Sicherung, als lokale Anpassung).
 */
final class AppPartAssistant
{
    public function __construct(
        private readonly AiConfig $config,
        private readonly AppSettings $settings,
        private readonly WorkService $work,
        private readonly AppPartProposal $proposal,
    ) {}

    /** KI eingerichtet, Hauptschalter an, bestehende App, `assistant.design` und das Recht des Schritts in der App. */
    public function availableFor(?User $user, ?int $appId, string $step): bool
    {
        if (! $user instanceof User || $appId === null || ! DesignSteps::has($step) || ! $this->config->configured() || ! $this->settings->ai_assistant_enabled) {
            return false;
        }

        return AppPermissions::can($user, AgentMode::Design->permission(), $appId)
            && AppPermissions::can($user, DesignSteps::get($step)->permission(), $appId);
    }

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue. Startet die Runde als Arbeit.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, int $appId, string $step, string $prompt): AssistantSession
    {
        if (! $this->availableFor($user, $appId, $step)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        $prompt = trim($prompt);

        if ($prompt === '' || mb_strlen($prompt) > 4000) {
            throw new BusinessRuleException(__($prompt === '' ? 'assistant.errors.prompt_empty' : 'assistant.errors.prompt_length', ['max' => 4000]));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        if ($session !== null) {
            if ($session->app_id !== $appId || ($session->context['step'] ?? null) !== $step) {
                throw new BusinessRuleException(__('app_designer.model.errors.closed'));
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
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => $step, 'subject' => (string) $appId],
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $prompt) ?: __('app_designer.untitled'), 120),
            'language' => app()->getLocale(),
        ]);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => AgentMessage::userText($prompt)->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, $appId)->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** Letzte Sitzung der Person zu App und Schritt. */
    public function latest(User $user, int $appId, string $step): ?AssistantSession
    {
        return $this->query($user)->where('app_id', $appId)->where('context->step', $step)->latest('updated_at')->latest('id')->first();
    }

    /**
     * Zuletzt angewendeter Vorschlag der Person zu App und Schritt, zur Ansicht: `{at, items}`.
     *
     * @return array{at: string, items: list<array<string, mixed>>}|null
     */
    public function lastApplied(User $user, int $appId, string $step): ?array
    {
        $last = AppPartProposal::meta($this->query($user)->where('app_id', $appId)->where('context->step', $step)->whereNotNull('draft->last')->latest('updated_at')->latest('id')->first(), 'last');

        return is_array($last) && is_array($last['items'] ?? null) ? ['at' => (string) $last['at'], 'items' => array_values($last['items'])] : null;
    }

    public function find(User $user, ?int $id): ?AssistantSession
    {
        return $id === null ? null : $this->query($user)->find($id);
    }

    public function openWork(AssistantSession $session): ?WorkItem
    {
        return $session->work_item_id === null ? null
            : WorkItem::query()->whereKey($session->work_item_id)->whereIn('status', WorkItem::OPEN)->first();
    }

    /** @return list<array{role: string, kind: string|null, text: string, html?: string, meta: array<string, mixed>}> */
    public function entries(?AssistantSession $session): array
    {
        return app(ProcessFormAssistant::class)->entries($session);
    }

    /**
     * Vorschlag anwenden: als Arbeit übersetzen, dann den Plan ausführen.
     *
     * @throws BusinessRuleException ohne offenen Vorschlag oder ohne Recht
     */
    public function apply(User $user, AssistantSession $session): WorkItem
    {
        $this->assertApplicable($user, $session);

        if (($open = WorkItem::query()->where('type', AppModelApplyWork::KEY)->whereIn('status', WorkItem::OPEN)->where('parameters->session_id', $session->id)->first()) !== null) {
            return $open;
        }

        return $this->work->start(AppModelApplyWork::KEY, ['session_id' => $session->id, 'step' => (string) $session->context['step']], $user, $session->app_id);
    }

    /** @throws BusinessRuleException */
    public function assertApplicable(User $user, AssistantSession $session): void
    {
        if ($session->user_id !== $user->id || ! $this->availableFor($user, $session->app_id, (string) ($session->context['step'] ?? ''))) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if (! AppPartProposal::pending($session)) {
            throw new BusinessRuleException(__('app_designer.model.errors.no_proposal'));
        }
    }

    /**
     * Anwenden, Teil 1: neu prüfen, Plan mit dem eingefrorenen vergleichen, die neuen Bezeichnungen (neue und
     * umbenannte Menüeinträge) in die übrigen Sprachen übersetzen.
     *
     * @return array{definition: array<string, mixed>, warning: string|null}
     *
     * @throws BusinessRuleException
     */
    public function prepare(User $user, AssistantSession $session): array
    {
        $this->assertApplicable($user, $session);
        $compiled = $this->proposal->compile(AppPartProposal::items($session), AgentContext::of($session, $user));

        if ($compiled['problems'] !== [] || $compiled['definition'] === null || $compiled['plan'] === null) {
            throw new BusinessRuleException(implode(' ', $compiled['problems']));
        }

        if (AppModelProposal::signature($compiled['plan']) !== (array) (AppPartProposal::meta($session, 'proposed')['steps'] ?? [])) {
            throw new BusinessRuleException(__('app_designer.errors.stale'));
        }

        $definition = $compiled['definition'];
        $labelled = static fn (ChangeStep $s): bool => $s->kind === 'menu' && ($s->action === ChangeStep::CREATE
            || ($s->action === ChangeStep::UPDATE && in_array('label', array_column($s->changes, 'attr'), true)));
        $created = array_map(static fn (ChangeStep $s): string => (string) ($s->target['path'] ?? ''), array_filter($compiled['plan']->steps, $labelled));
        $places = [];
        $mini = ['app' => [], 'tables' => [], 'menus' => []];

        foreach ((array) $definition['menus'] as $i => $menu) {
            if (in_array((string) ($menu['path'] ?? ''), $created, true) && ! isset($menu['system_key'])) {
                $mini['menus'][] = $menu;
                $places[] = $i;
            }
        }

        // Neue und geänderte Gruppen (P6b.3a): Name und Beschreibung stehen nur in der Sprache der Person.
        $groupSteps = array_filter($compiled['plan']->steps, static fn (ChangeStep $s): bool => $s->kind === 'automation_group'
            && ($s->action === ChangeStep::CREATE || array_intersect(['name', 'description'], array_column($s->changes, 'attr')) !== []));
        $groupKeys = array_map(static fn (ChangeStep $s): string => $s->key, $groupSteps);
        $groupPlaces = [];

        foreach ((array) ($definition['automation_groups'] ?? []) as $i => $group) {
            if (in_array((string) ($group['key'] ?? ''), $groupKeys, true)) {
                $mini['automation_groups'][] = $group;
                $groupPlaces[] = $i;
            }
        }

        // Beschreibung neuer Musterkopien (P6b.3a), Name und Beschreibung neuer Definitionen aus Worten (P6b.3b): stehen
        // in der Sprache der Person, wenn der Assistent sie schrieb.
        $copyPlaces = [];

        foreach ((array) ($definition['automations'] ?? []) as $i => $automation) {
            if (! isset($automation[AutomationStep::ORIGIN])) {
                continue;
            }

            $texts = array_filter([
                'label' => isset($automation[AutomationStep::ORIGIN]['words']) ? $automation['label'] ?? null : null,
                'description' => $automation['description'] ?? null,
            ], static fn (mixed $text): bool => count(array_filter((array) $text, filled(...))) === 1);

            if ($texts !== []) {
                $mini['automations'][] = $texts;
                $copyPlaces[] = $i;
            }
        }

        $warning = null;

        if ($places !== [] || $groupPlaces !== [] || $copyPlaces !== []) {
            $translated = app(DraftTranslator::class)->translate($user, $mini);
            $warning = $translated['warning'];

            foreach ($places as $j => $i) {
                $label = (array) ($translated['definition']['menus'][$j]['label'] ?? []);
                // Was nicht übersetzt ist, bekommt den Text der Person: kein Menüeintrag ohne Text.
                $source = (string) (reset($label) ?: '');
                $definition['menus'][$i]['label'] = [...array_fill_keys(AppLocale::available(), $source), ...array_filter($label, filled(...))];
            }

            foreach ($copyPlaces as $j => $i) {
                foreach (array_keys($mini['automations'][$j]) as $attr) {
                    $text = (array) ($translated['definition']['automations'][$j][$attr] ?? $definition['automations'][$i][$attr]);
                    $source = (string) (reset($text) ?: '');
                    $definition['automations'][$i][$attr] = [...array_fill_keys(AppLocale::available(), $source), ...array_filter($text, filled(...))];
                }
            }

            foreach ($groupPlaces as $j => $i) {
                foreach (['name', 'description'] as $attr) {
                    $text = (array) ($translated['definition']['automation_groups'][$j][$attr] ?? $definition['automation_groups'][$i][$attr] ?? []);
                    $source = (string) (reset($text) ?: '');

                    if ($source !== '') {
                        $definition['automation_groups'][$i][$attr] = [...array_fill_keys(AppLocale::available(), $source), ...array_filter($text, filled(...))];
                    }
                }
            }
        }

        return ['definition' => $definition, 'warning' => $warning];
    }

    /**
     * Anwenden, Teil 2: den Plan der übersetzten Definition ausführen, ohne neuen Ausgangsstand (lokale Anpassung).
     *
     * @param  array<string, mixed>  $definition
     * @return array{steps: list<string>, summary: string}
     *
     * @throws BusinessRuleException
     */
    public function execute(User $user, AssistantSession $session, array $definition): array
    {
        $this->assertApplicable($user, $session);
        $app = App::query()->findOrFail((int) $session->app_id);
        $step = $this->step($session);
        $plan = app(ChangePlanner::class)->plan($app, $definition, $user, fromCurrent: true);

        foreach ($plan->steps as $change) {
            if (! $step->allows($change)) {
                throw new BusinessRuleException(__('app_design.errors.not_allowed', ['step' => $change->label]));
            }
        }

        $step->authorize($plan, $app, $user);
        $items = AppPartProposal::items($session);
        $result = app(ChangeExecutor::class)->apply($app, $plan, array_map(static fn (ChangeStep $s): string => $s->id, $plan->selectable()), false, $user, package: false);

        if ($step instanceof DesignsAutomations) {
            $step->applied($app, $definition, $user);
        }

        AppPartProposal::store($session, [], ['applied' => AppPartProposal::meta($session, 'proposed')['hash'] ?? null, 'proposed' => null, 'done' => [...(array) (AppPartProposal::meta($session, 'done') ?? []), now()->toIso8601String()], 'last' => ['at' => now()->toIso8601String(), 'items' => $items]]);

        return ['steps' => $result['steps'], 'summary' => $step->summary($items)];
    }

    public function step(AssistantSession $session): DesignStep
    {
        return DesignSteps::get((string) ($session->context['step'] ?? ''));
    }

    /** @return Builder<AssistantSession> */
    private function query(User $user): Builder
    {
        return AssistantSession::query()->ownedBy($user)
            ->where('mode', AgentMode::Design->value)
            ->where('context->assistant', DesignStepProfile::ASSISTANT);
    }
}
