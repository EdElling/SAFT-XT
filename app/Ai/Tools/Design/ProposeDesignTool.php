<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;

/**
 * `propose_design`: den geprüften Entwurf des Schritts einfrieren (B-051 P6b.1b, Nr. 54). Die Person sieht ihn auf der
 * Seite „App gestalten“ und wendet ihn dort an; das Modell führt nichts aus.
 */
final class ProposeDesignTool extends DesignTool
{
    public function name(): string
    {
        return 'propose_design';
    }

    public function description(): string
    {
        return 'Propose the checked draft of this step to the person. SAFT shows it on the page with the change plan; the '
            .'person applies it there. Call it when design_check reports no problems.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $items = AppPartProposal::items($this->session($context));

        try {
            $card = $this->proposal->propose(['items' => $items], $context);
        } catch (BusinessRuleException) {
            return new ToolOutcome(['proposed' => false, ...$this->checked($items, $context)]);
        }

        return new ToolOutcome(['proposed' => true, 'card' => 'shown to the person'], card: $card);
    }
}
