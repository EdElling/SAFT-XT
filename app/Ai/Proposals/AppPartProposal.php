<?php

declare(strict_types=1);

namespace App\Ai\Proposals;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\ProposalType;
use App\Ai\Design\DesignsAutomations;
use App\Ai\Design\DesignStep;
use App\Ai\Design\DesignSteps;
use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\DefinitionAutomations;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangePlanner;
use App\Commands\Card;
use App\Commands\CardKind;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;

/**
 * Vorschlagstyp der Schritte nach dem Datenmodell (B-051 P6b.1b, ARCHITECTURE Nr. 71, AI_AGENTS.md §13.8
 * Anforderung 2): Der Entwurf in der Sitzung ist eine Liste von Einträgen eines Schritts (DesignStep). Der Schritt fügt
 * sie in die aus der Datenbank erzeugte Definition der App ein; der Änderungsplan rechnet den Weg dorthin, und nur die
 * Schritte des Plans, die der Schritt zulässt, sind erlaubt. Vorschlagen friert Einträge, Hash und Signatur des Plans
 * ein; angewendet wird nur, solange beide noch passen (Nr. 54).
 */
final readonly class AppPartProposal implements ProposalType
{
    public const string KEY = 'app_part';

    public function __construct(
        private AppDefinition $definitions,
        private ChangePlanner $planner,
        private DefinitionAutomations $automations,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function mode(): AgentMode
    {
        return AgentMode::Design;
    }

    public function schema(): array
    {
        return ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'object']]]];
    }

    public function validate(array $definition, AgentContext $context): array
    {
        return $this->compile((array) ($definition['items'] ?? []), $context)['problems'];
    }

    /**
     * Einträge prüfen: in die Definition einfügen, Änderungsplan rechnen, nur zugelassene Schritte.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{definition: array<string, mixed>|null, problems: list<string>, plan: ChangePlan|null}
     */
    public function compile(array $items, AgentContext $context): array
    {
        $step = self::step($context);
        $app = $context->appId === null ? null : App::query()->find($context->appId);

        if ($step === null || $app === null) {
            return ['definition' => null, 'problems' => [__('assistant.errors.not_available')], 'plan' => null];
        }

        $merged = $step->merge($this->base($app, $step, $context), array_values($items), $app, $context->user);

        if ($merged['problems'] !== []) {
            return ['definition' => null, 'problems' => $merged['problems'], 'plan' => null];
        }

        $plan = $this->planner->plan($app, $merged['definition'], $context->user, fromCurrent: true);
        $problems = $plan->blockers;

        foreach ($plan->steps as $change) {
            if (! $step->allows($change)) {
                $problems[] = __('app_design.errors.not_allowed', ['step' => $change->label]);
            } elseif ($change->blocked !== null) {
                $problems[] = $change->label.': '.$change->blocked;
            }
        }

        return ['definition' => $merged['definition'], 'problems' => array_values(array_unique($problems)), 'plan' => $plan];
    }

    /**
     * Stand der App für den Schritt: ohne Regeln, Läufe und Prozesse (B-142 P5.1), ausser der Schritt gestaltet sie
     * (P6b.3a) – dann mit der neuesten Version jeder Definition, wie der ChangePlanner den aktuellen Stand liest.
     *
     * @return array<string, mixed>
     */
    private function base(App $app, DesignStep $step, AgentContext $context): array
    {
        if (! $step instanceof DesignsAutomations) {
            return $this->definitions->build($app, AppDefinition::designParts(), $context->user);
        }

        $definition = $this->definitions->build($app, AppDefinition::PARTS, $context->user);
        $definition['automations'] = $this->automations->export($app, latest: true);

        return $definition;
    }

    public function card(array $definition, AgentContext $context): Card
    {
        return new Card(CardKind::ChangePlan, __('app_design.card'), ['proposal' => self::hash((array) ($definition['items'] ?? []))]);
    }

    /**
     * Einfrieren (Nr. 54): Einträge, Hash und Schritte des Plans in der Sitzung.
     *
     * @throws BusinessRuleException mit den Problemen, wenn der Entwurf nicht gültig ist
     */
    public function propose(array $definition, AgentContext $context, array $options = []): Card
    {
        $session = $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
        $items = array_values((array) ($definition['items'] ?? []));
        $compiled = $this->compile($items, $context);

        if ($compiled['problems'] !== [] || $compiled['definition'] === null) {
            throw new BusinessRuleException(implode(' ', $compiled['problems']), 'assistant.draft_invalid');
        }

        self::store($session, $items, ['proposed' => [
            'hash' => self::hash($items),
            'steps' => AppModelProposal::signature($compiled['plan']),
            'at' => now()->toIso8601String(),
        ]]);

        return $this->card($definition, $context);
    }

    public static function step(AgentContext $context): ?DesignStep
    {
        $key = $context->designStep();

        return DesignSteps::has($key) ? DesignSteps::get((string) $key) : null;
    }

    /** @return list<array<string, mixed>> Einträge des Entwurfs der Sitzung */
    public static function items(?AssistantSession $session): array
    {
        $draft = (array) ($session->draft ?? []);

        return ($draft['type'] ?? null) === self::KEY ? array_values(array_filter((array) ($draft['items'] ?? []), 'is_array')) : [];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $extra  weitere Angaben (proposed, applied); bleiben sonst erhalten
     */
    public static function store(AssistantSession $session, array $items, array $extra = []): void
    {
        $draft = (array) ($session->draft ?? []);
        $keep = ($draft['type'] ?? null) === self::KEY ? array_diff_key($draft, array_flip(['type', 'items'])) : [];
        $session->forceFill(['draft' => [...$keep, ...$extra, 'type' => self::KEY, 'items' => array_values($items)]])->saveQuietly();
    }

    public static function meta(?AssistantSession $session, string $key): mixed
    {
        $draft = (array) ($session->draft ?? []);

        return ($draft['type'] ?? null) === self::KEY ? ($draft[$key] ?? null) : null;
    }

    /** @param  list<array<string, mixed>>  $items */
    public static function hash(array $items): string
    {
        return AppModelProposal::hash(['items' => $items]);
    }

    /** Offener Vorschlag: eingefroren und seither weder geändert noch angewendet. */
    public static function pending(?AssistantSession $session): bool
    {
        $proposed = (array) (self::meta($session, 'proposed') ?? []);

        return ($proposed['hash'] ?? null) !== null
            && $proposed['hash'] === self::hash(self::items($session))
            && $proposed['hash'] !== self::meta($session, 'applied');
    }
}
