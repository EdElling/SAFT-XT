<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\RunProposal;
use App\Processes\ProcessFormat;

/**
 * `draft_step`: einen Block im Entwurf hinzufügen, ersetzen oder entfernen, über seine Kennung an jeder Stelle des Laufs
 * (B-233): ohne `parent` in den ersten Block „Je Treffer“, sonst in einen Block „Je Treffer“, einen Zweig einer
 * Entscheidung oder auf die oberste Ebene. Antwort: Prüfergebnis des ganzen Entwurfs mit Pfad und Code, dazu die
 * Gliederung.
 */
final class DraftStepTool extends DraftTool
{
    public function name(): string
    {
        return 'draft_step';
    }

    public function description(): string
    {
        return 'Add, replace or remove one block of the run by its id. Replace and remove find the block anywhere. Add puts '
            .'it at the end of "parent" (or before "before"): without "parent" into the first foreach block, i.e. a step '
            .'for each hit; otherwise into the foreach or if block with that id ("branch": "then" or "else") or "top" for '
            .'the top level. A step is a block "command" (with "command" and its inputs, e.g. record.update with "values") '
            .'or "if" (with "condition", "then", "else" as lists of blocks with their own ids). Returns the check result '
            .'of the whole draft with path and code for each error, and the outline of all blocks.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['action', 'id'],
            'additionalProperties' => false,
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['add', 'replace', 'remove']],
                'id' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'id of the step: letters, digits, _ and -'],
                'block' => ['type' => 'object', 'description' => 'the block for add and replace, without id'],
                'before' => ['type' => 'string', 'description' => 'add before the step with this id; default at the end'],
                'parent' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'for add: id of a foreach or if block, or "top"; default the first foreach'],
                'branch' => ['type' => 'string', 'enum' => ['then', 'else'], 'description' => 'for add into an if block; default then'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $definition = RunProposal::withStep(RunProposal::draft($session), $input);
        RunProposal::store($session, $definition);

        return new ToolOutcome([
            ...$this->checked($definition, $context),
            'steps' => array_column((array) ($definition['steps'][1]['do'] ?? []), 'id'),
            'outline' => RunProposal::outline($definition),
            'blocks' => ProcessFormat::BLOCKS,
        ]);
    }
}
