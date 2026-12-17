<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\RunProposal;
use App\Exceptions\BusinessRuleException;
use App\Processes\FixedRecipients;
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
        return 'Add, replace or remove one block of the run or process by its id. Replace and remove find the block anywhere. '
            .'Add puts it at the end of "parent" (or before "before"): without "parent" into the first foreach block of a '
            .'run, i.e. a step for each hit, and to the top level of a process; otherwise into the block with that id '
            .'("branch": "then" or "else" of an if, "steps" or "on_max" of a repeat, "on_timeout" of a wait or human block) '
            .'or "top" for the top level. A step is a block "command" (with "command" and its inputs, e.g. record.update '
            .'with "values") or "if" (with "condition", "then", "else" as lists of blocks with their own ids); a process '
            .'also has "wait", "human", "repeat", "call", "fail" and "end". Recipients in "to" may keep or drop "users" (people '
            .'the person chose in the form), never add ids. A "human" block or a task.create command about one record names '
            .'it in "record" ("param(x)" or "@name"). Returns the check result of the whole draft '
            .'with path and code for each error, and the outline of all blocks.';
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
                'branch' => ['type' => 'string', 'enum' => ['then', 'else', 'steps', 'on_max', 'on_timeout'], 'description' => 'for add into a block with several lists; default the first (then, steps, do, on_timeout)'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $before = RunProposal::draft($session);
        $definition = RunProposal::withStep($before, $input);

        // Fest gewählte Personen wählt nur die Person im Formular (B-262).
        if (FixedRecipients::added($before, $definition) !== []) {
            throw new BusinessRuleException(__('processes.validation.users_assistant'), 'processes.users_assistant');
        }

        RunProposal::store($session, $definition);

        $process = ($definition['kind'] ?? null) === ProcessFormat::PROCESS;

        return new ToolOutcome([
            ...$this->checked($definition, $context),
            ...($process ? [] : ['steps' => array_column((array) ($definition['steps'][1]['do'] ?? []), 'id')]),
            'outline' => RunProposal::outline($definition),
            'blocks' => $process ? ProcessFormat::PROCESS_BLOCKS : ProcessFormat::BLOCKS,
        ]);
    }
}
