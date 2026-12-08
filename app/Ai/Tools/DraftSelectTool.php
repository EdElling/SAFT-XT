<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\CommandRegistry;
use App\Commands\ModelView;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessFormat;

/**
 * `draft_select`: beginnt bzw. ändert den Entwurf eines Laufs mit Name, Tabelle und Auswahl (Formelbedingung, Nr. 52).
 * Antwort: Prüfergebnis und die Anzahl der Treffer über `record.count` als die Person (Projektor mit Schwelle, Nr. 61);
 * die Person sieht die Karte mit der genauen Zahl.
 */
final class DraftSelectTool extends DraftTool
{
    public function __construct(
        RunProposal $proposal,
        private readonly CommandExecutor $executor,
        private readonly CommandRegistry $commands,
        private readonly ModelView $view,
        private readonly AiConfig $config,
    ) {
        parent::__construct($proposal);
    }

    public function name(): string
    {
        return 'draft_select';
    }

    public function description(): string
    {
        return 'Start or change the draft of a run: its name, the table and the selection condition (formula language, '
            .'as for "validate"), optional sort fields ("-field" descending) and what happens after an error on a hit '
            .'(continue, pause, fail). The steps per hit are kept while the table stays the same. Returns the check '
            .'result and how many records the selection meets now.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['name', 'table'],
            'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120, 'description' => 'short name of the run in the language of the person'],
                'description' => ['type' => 'string', 'maxLength' => 500, 'description' => 'one or two sentences what the run does'],
                'table' => ['type' => 'string', 'minLength' => 1],
                'where' => ['type' => 'string', 'maxLength' => 2000],
                'order' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'maxItems' => 3],
                'on_error' => ['type' => 'string', 'enum' => ProcessFormat::ON_ERROR],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $definition = RunProposal::withSelection(RunProposal::draft($session), $input);
        RunProposal::store($session, $definition);
        $content = $this->checked($definition, $context);

        try {
            $result = $this->executor->run('record.count', ['table' => (string) $input['table'], 'where' => (string) ($input['where'] ?? '')], CommandContext::person());
        } catch (BusinessRuleException) {
            return new ToolOutcome($content);
        }

        $count = $this->view->project($this->commands->get('record.count'), $result->output, $context->maxLevel, $this->config->personalThreshold());

        return new ToolOutcome([...$content, 'count' => $count], card: $result->card, number: $result->output['count'] ?? $result->output['at_most'] ?? null, exact: (bool) ($result->output['exact'] ?? true));
    }
}
