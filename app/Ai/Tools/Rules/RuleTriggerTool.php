<?php

declare(strict_types=1);

namespace App\Ai\Tools\Rules;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Tools\ToolOutcome;
use App\Processes\Rules\RuleFormat;

/**
 * `rule_trigger`: Auslöser und Phase der Regel setzen (B-258): Tabelle, Ereignisse, Felder, Bedingung „when“, dazu Name
 * und Beschreibung. Ohne Entwurf entsteht das Gerüst; ein Wechsel der Phase entfernt die Blöcke der anderen Phase.
 */
final class RuleTriggerTool extends RuleDraftTool
{
    public function name(): string
    {
        return 'rule_trigger';
    }

    public function description(): string
    {
        return 'Set when the rule acts: the table, the events (created, updated, deleted; or "manual" alone for a button '
            .'that runs the commands of phase "after" without saving), optionally the fields whose '
            .'change triggers it (only with updated), the condition "when" (formula language with changed(), old(), '
            .'isblank(), user(), has_role(); empty for always) and the phase: "before" (blocks reject and set, before '
            .'saving) or "after" (blocks command, in the same transaction after saving). Optionally the name and a '
            .'description of the rule. Fields left out stay as they are. Changing the phase removes the blocks of the '
            .'other phase. Returns the check result, the outline and the removed block ids.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table'],
            'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120, 'description' => 'short name of the rule in the language of the person'],
                'description' => ['type' => 'string', 'maxLength' => 500, 'description' => 'one or two sentences what the rule does'],
                'table' => ['type' => 'string', 'minLength' => 1],
                'events' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => RuleFormat::EVENTS], 'minItems' => 1, 'maxItems' => 3],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'maxItems' => 20],
                'when' => ['type' => 'string', 'maxLength' => 2000],
                'phase' => ['type' => 'string', 'enum' => [RuleFormat::BEFORE, RuleFormat::AFTER]],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $result = RuleDraft::withTrigger(RuleDraft::draft($session), $input);
        RuleDraft::store($session, $result['definition']);

        return new ToolOutcome([...$this->checked($result['definition'], $context), ...($result['removed'] === [] ? [] : ['removed' => $result['removed']])]);
    }
}
