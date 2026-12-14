<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\ModelView;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessInstance;
use App\Processes\AdHocActor;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessFormat;

/**
 * `propose_process` (PROCESSES.md §11 „Vorschlagen“, ARCHITECTURE Nr. 54, 65): der geprüfte Entwurf wird ein Vorschlag,
 * eine Instanz im Zustand „vorgeschlagen“, die die Person auf der Karte öffnet und freigibt (Stufe A). Mit `after` schliesst
 * er an einen fertigen Lauf dieser Sitzung an und läuft unter dessen Kennung (Stufe B). Ein offener Vorschlag der Sitzung
 * wird ersetzt. Das Modell sieht Zahlen aus Auswahl und Probelauf, die heiklen Schritte und die vorgeschlagene Grenze;
 * ausgeführt wird erst nach der Freigabe.
 */
final class ProposeProcessTool extends DraftTool
{
    public const string NAME = 'propose_process';

    public function __construct(
        RunProposal $proposal,
        private readonly ModelView $view,
        private readonly AiConfig $config,
    ) {
        parent::__construct($proposal);
    }

    public function name(): string
    {
        return self::NAME;
    }

    /** Nur Assistent · Daten: Im Formular-Assistenten (B-233) übernimmt die Person den Entwurf, es läuft nichts. */
    public function modes(): array
    {
        return [AgentMode::Data];
    }

    public function description(): string
    {
        return 'Turn the checked draft into a proposal that the person reviews and approves: SAFT freezes the hits of a run, '
            .'makes a trial run (of a process: up to its first wait point) and suggests limits; nothing runs before the '
            .'approval. A process runs as the person, at most "max_days" days, and stops when she loses her rights. Put the '
            .'returned card into your answer. With "after" (card id of a finished run of this conversation) the proposal is the next step of '
            .'that run and shares its undo. A new proposal replaces an open one of this conversation.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => ['after' => RunReference::schema()],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $definition = RunProposal::draft($this->session($context));

        if ($definition === []) {
            throw new BusinessRuleException('There is no draft; start it with draft_select or draft_process.', 'assistant.draft_missing');
        }

        $errors = $this->proposal->check($definition, $context)->errors;

        if ($errors !== []) {
            return new ToolOutcome(['proposed' => false, 'errors' => $errors]);
        }

        $after = isset($input['after']) ? RunReference::resolve($context, (string) $input['after']) : null;
        $card = $this->proposal->propose($definition, $context, ['after' => $after, 'params' => RunProposal::boundParams($context)]);
        $instance = ProcessInstance::query()->where('uuid', (string) $card->reference['instance'])->firstOrFail();
        $proposal = (array) ($instance->proposal ?? []);
        $output = [
            'table' => (string) ($definition['steps'][0]['table'] ?? ''),
            'reads' => $this->proposal->check($definition, $context)->derivedEffect()->tables(),
            'hits' => count($instance->hitVersions()),
            'trial' => (array) ($proposal['trial'] ?? []),
        ];
        $view = $this->view->projectWith(DraftCheckTool::schema(), $output, $context->maxLevel, $this->config->personalThreshold());

        $process = ($definition['kind'] ?? null) === ProcessFormat::PROCESS;

        return new ToolOutcome([
            'proposed' => true,
            'status' => $instance->status,
            'kind' => $process ? ProcessFormat::PROCESS : ProcessFormat::RUN,
            ...($process ? ['max_days' => AdHocActor::MAX_DAYS] : []),
            // Versand (B-051 P6a.2b): Höchstzahl E-Mails 0, die Person setzt sie bei der Freigabe.
            ...(ProcessFormat::sends((array) ($definition['steps'] ?? [])) ? ['max_mails' => 0] : []),
            ...$view,
            'risky_steps' => array_column((array) ($proposal['risky'] ?? []), 'id'),
            'approve_within_hours' => ProcessExpiry::PROPOSAL_HOURS,
        ], card: $card, number: $output['hits']);
    }
}
