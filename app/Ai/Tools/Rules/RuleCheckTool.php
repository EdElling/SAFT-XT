<?php

declare(strict_types=1);

namespace App\Ai\Tools\Rules;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;

/**
 * `rule_check`: die ganze Regel mit Prüfergebnis (Fehler und Warnungen, auch des Regelgraphen) und Gliederung (B-258).
 * Kein Probelauf: Der braucht einen Datensatz, und den wählt die Person auf der Seite (Stufe 0).
 */
final class RuleCheckTool extends RuleDraftTool
{
    public function name(): string
    {
        return 'rule_check';
    }

    public function description(): string
    {
        return 'Check the whole rule as the page checks it. Returns the rule, the check result with path and code for '
            .'each error and warning, and the outline. There is no trial run: the person tries the rule on a record of '
            .'their choice on the page.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $definition = RuleDraft::draft($this->session($context));

        if ($definition === []) {
            throw new BusinessRuleException('There is no rule; start it with rule_trigger.', 'assistant.draft_missing');
        }

        return new ToolOutcome(['rule' => $definition, ...$this->checked($definition, $context)]);
    }
}
