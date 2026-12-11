<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentLoop;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentProfile;
use App\Ai\Agent\AppModelProfile;
use App\Ai\Agent\DataProfile;
use App\Ai\Agent\LoopStep;
use App\Ai\Agent\ProcessFormProfile;
use App\Ai\Agent\RuleFormProfile;
use App\Ai\AiUsage;
use App\Ai\Design\DesignSteps;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\User;
use App\Work\LongSteps;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use Illuminate\Support\Facades\Auth;

/**
 * Arbeit „Assistent antwortet“ (B-051 A1a, ARCHITECTURE Nr. 57, AI_AGENTS.md V4): eine Runde des Assistenten. Jeder
 * Schritt ist eine Anfrage an das Modell samt Werkzeugaufrufen (AgentLoop::step()), lang wegen der Anfrage; der Zustand
 * zählt Anfragen, Werkzeugaufrufe und Tokens der Runde. Die Sitzung wartet, nicht die Arbeit. Läuft als die Person in
 * der App der Sitzung (WorkRunner). Das Profil folgt der Sitzung: Assistent · Daten oder der Formular-Assistent der Läufe
 * (B-233, Modus Gestalten).
 *
 * Parameter: session_id.
 */
final readonly class AssistantTurnWork implements LongSteps, WorkType
{
    public const string KEY = 'assistant_turn';

    public function __construct(private AgentLoop $loop, private DataProfile $profile, private ProcessFormProfile $processForm, private RuleFormProfile $ruleForm, private AppModelProfile $appModel) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.assistant_turn');
    }

    public function describe(array $parameters): string
    {
        return (string) AssistantSession::query()->whereKey((int) ($parameters['session_id'] ?? 0))->value('title');
    }

    public function stepSeconds(): int
    {
        return (int) config('ai.timeout', 120) + 60;
    }

    public function prepare(array $parameters): WorkPlan
    {
        return new WorkPlan(LoopStep::initial());
    }

    public function step(WorkStep $step): StepOutcome
    {
        $user = Auth::user();
        $session = AssistantSession::query()->find((int) ($step->parameters['session_id'] ?? 0));

        if (! $user instanceof User || $session === null || $session->user_id !== $user->getKey()) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        /** @var array{calls: int, tools: int, in: int, out: int, cache: int} $state */
        $state = [...LoopStep::initial(), ...$step->state];
        $context = AgentContext::of($session, $user);
        $profile = $this->profile($context);
        $result = $this->loop->step($session, $context, $profile, $state);

        if (! $result->finished) {
            return StepOutcome::continue($result->state, 1);
        }

        $question = $session->messages()->where('role', AgentMessage::USER)->get()
            ->map(static fn ($m): string => $m->toAgentMessage()->text())->filter()->last() ?? '';
        AiUsage::log($user, 'assistant', (string) $question, (string) $result->kind,
            ['in' => $result->state['in'], 'out' => $result->state['out'], 'cache' => $result->state['cache']], $this->loop->model($profile), tools: (int) $result->state['tools']);
        $session->touch();

        return StepOutcome::finished($result->message, ['kind' => $result->kind, 'calls' => $result->state['calls'], 'tools' => $result->state['tools']], 1);
    }

    private function profile(AgentContext $context): AgentProfile
    {
        return match (true) {
            $context->isProcessForm() => $this->processForm,
            $context->isRuleForm() => $this->ruleForm,
            $context->isAppModel() => $this->appModel,
            $context->designStep() !== null => app(DesignSteps::PROFILES[$context->designStep()] ?? throw new BusinessRuleException(__('assistant.errors.not_available'))),
            default => $this->profile,
        };
    }
}
