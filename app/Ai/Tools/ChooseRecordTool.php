<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\AiConfig;
use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\CommandRegistry;
use App\Commands\DataLevel;
use App\Commands\ModelView;

/**
 * `choose_record` (B-051 P6a.1b, ARCHITECTURE Nr. 53): zeigt der Person eine **Auswahlkarte** mit den Treffern einer
 * Bedingung (höchstens RecordChoices::LIMIT, mit ihren Rechten beim Anzeigen gelesen); die Runde endet wie bei einer
 * Rückfrage. Wählt die Person, erfährt das Modell nur einen Verweis „r1“ und setzt ihn als Parameter der Art
 * „Datensatz“ in den Entwurf (`draft_select`, `params`). Das Modell sieht die Anzahl über den Projektor mit Schwelle, nie
 * Zeilen oder Schlüssel.
 */
final readonly class ChooseRecordTool implements AgentTool
{
    public const string NAME = 'choose_record';

    public function __construct(
        private CommandExecutor $executor,
        private CommandRegistry $commands,
        private ModelView $view,
        private AiConfig $config,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): string
    {
        return 'Let the person pick one record, e.g. "the customer Müller" or "this semester": SAFT shows a selection card '
            .'with the records of the table that meet the condition (at most 20; narrow the condition, e.g. by a name, '
            .'so the right one is among them). This ends your turn. When the person has chosen, the next message gives '
            .'you a reference like r1, never the record: use it in draft_select as a parameter {"name", "ref"} and compare '
            .'a link field with param(name) in the condition, or follow a field of the chosen record with param(name).field '
            .'instead of letting the person choose again. The parameter table is the table of the chosen record.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table', 'question'],
            'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'minLength' => 1],
                'where' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'condition in the formula language; empty = all records'],
                'question' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'description' => 'short title of the card in the language of the person, e.g. "Which customer?"'],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Data];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $table = (string) $input['table'];
        $where = trim((string) ($input['where'] ?? ''));
        $result = $this->executor->run('record.count', ['table' => $table, 'where' => $where], CommandContext::person());
        $count = $this->view->project($this->commands->get('record.count'), $result->output, $context->maxLevel, $this->config->personalThreshold());

        return new ToolOutcome(
            ['shown' => true, ...$count, 'note' => 'The person chooses on the card; wait for the next message with the reference.'],
            endsTurn: true,
            card: Card::selection((string) $input['question'], $table, $where),
            number: $result->output['count'] ?? $result->output['at_most'] ?? null,
            exact: (bool) ($result->output['exact'] ?? true),
        );
    }
}
