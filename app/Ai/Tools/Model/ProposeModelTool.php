<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;

/**
 * `propose_model`: den geprüften Entwurf als Vorschlag einfrieren (B-051 P6b.1a, Nr. 54). Die Person sieht ihn auf der
 * Seite mit Vorschau bzw. Änderungsplan und erzeugt bzw. ergänzt dort selbst; das Modell führt nichts aus.
 */
final class ProposeModelTool extends ModelTool
{
    public function name(): string
    {
        return 'propose_model';
    }

    public function description(): string
    {
        return 'Propose the checked draft to the person. SAFT shows it on the page (preview or change plan); the person '
            .'creates the app or applies the additions there. Call it when model_check reports no problems.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $model = AppModelProposal::draft($this->session($context));

        try {
            $card = $this->proposal->propose($model, $context);
        } catch (BusinessRuleException $e) {
            return new ToolOutcome(['proposed' => false, ...$this->checked($model, $context)]);
        }

        return new ToolOutcome(['proposed' => true, 'card' => 'shown to the person'], card: $card);
    }
}
