<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\DataLevel;
use App\Commands\ModelView;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessTrial;

/**
 * `draft_check`: der ganze Entwurf mit Prüfergebnis und, wenn er gültig ist, einem Probelauf über die ersten Treffer
 * (ProcessTrial, alles zurückgerollt). Das Modell sieht Anzahlen (mit Schwelle) und Fehler als Code, Feld und Anzahl, nie
 * Werte (Nr. 53, PROCESSES.md Frage 24).
 */
final class DraftCheckTool extends DraftTool
{
    public function __construct(
        RunProposal $proposal,
        private readonly ProcessTrial $trial,
        private readonly ModelView $view,
        private readonly AiConfig $config,
    ) {
        parent::__construct($proposal);
    }

    public function name(): string
    {
        return 'draft_check';
    }

    public function description(): string
    {
        return 'Check the whole draft and, when it is valid, make a trial run of its steps on the first hits; nothing is '
            .'kept and nobody is notified. Returns the draft, the check result, the number of hits and the trial result: '
            .'how many hits went through, how many failed, and the errors as code, field and count.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $definition = RunProposal::draft($this->session($context));

        if ($definition === []) {
            throw new BusinessRuleException('There is no draft; start it with draft_select.', 'assistant.draft_missing');
        }

        $content = ['draft' => $definition, ...$this->checked($definition, $context)];

        if (! $content['valid']) {
            return new ToolOutcome($content);
        }

        $result = $this->trial->draft($context->user, (int) $context->appId, $definition, RunProposal::boundParams($context));
        $table = (string) ($definition['steps'][0]['table'] ?? '');
        // Personenbezogen auch über die Tabellen, aus denen die Bedingungen lesen (Nr. 62).
        $reads = $this->proposal->check($definition, $context)->derivedEffect()->tables();

        return new ToolOutcome([...$content, ...$this->view->projectWith(self::schema(), ['table' => $table, 'reads' => $reads, ...$result], $context->maxLevel, $this->config->personalThreshold())]);
    }

    /**
     * Ausgabeschema für den Projektor: Anzahlen Stufe 1 mit Schwelle, Codes Stufe 0.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $count = ['type' => 'integer', DataLevel::KEYWORD => 1, ModelView::COUNT => true];
        $level0 = [DataLevel::KEYWORD => 0];

        return ['type' => 'object', 'properties' => [
            'table' => ['type' => 'string', ...$level0],
            'reads' => ['type' => 'array', ...$level0, 'items' => ['type' => 'string', ...$level0]],
            'hits' => $count,
            'trial' => ['type' => 'object', ...$level0, 'properties' => [
                'tried' => $count, 'ok' => $count, 'failed' => $count, 'records' => $count,
                'stopped' => ['type' => 'boolean', ...$level0],
                'errors' => ['type' => 'array', ...$level0, 'items' => ['type' => 'object', ...$level0, 'properties' => [
                    'code' => ['type' => 'string', ...$level0], 'field' => ['type' => ['string', 'null'], ...$level0], 'count' => $count,
                ]]],
            ]],
        ]];
    }
}
