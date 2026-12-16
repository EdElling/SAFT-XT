<?php

declare(strict_types=1);

namespace App\Ai\Tools\Rules;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;
use App\Processes\FixedRecipients;

/**
 * `rule_step`: einen Block der Regel hinzufügen, ersetzen oder entfernen, über seine Kennung (B-258). Antwort:
 * Prüfergebnis des ganzen Entwurfs mit Pfad und Code und die Gliederung.
 */
final class RuleStepTool extends RuleDraftTool
{
    public function name(): string
    {
        return 'rule_step';
    }

    public function description(): string
    {
        return 'Add, replace or remove one block of the rule by its id. Add puts it at the end or before the block '
            .'"before". Phase before: {"block": "reject", "message": {"de": "..."}} or {"block": "set", "values": '
            .'{"field": "formula"}}. Phase after: {"block": "command", "command": "record.create" | "record.update" | '
            .'"notify", ...}. Recipients in "to" may keep or drop "users" (people the person chose in the form), never add ids. Returns the check result of the whole draft with path and code for each error, and the outline.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['action', 'id'],
            'additionalProperties' => false,
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['add', 'replace', 'remove']],
                'id' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'id of the block: letters, digits, _ and -'],
                'block' => ['type' => 'object', 'description' => 'the block for add and replace, without id'],
                'before' => ['type' => 'string', 'description' => 'add before the block with this id; default at the end'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $before = RuleDraft::draft($session);
        $definition = RuleDraft::withStep($before, $input);

        // Fest gewählte Personen wählt nur die Person im Formular (B-262).
        if (FixedRecipients::added($before, $definition) !== []) {
            throw new BusinessRuleException(__('processes.validation.users_assistant'), 'processes.users_assistant');
        }

        RuleDraft::store($session, $definition);

        return new ToolOutcome($this->checked($definition, $context));
    }
}
