<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\ToolOutcome;
use App\Apps\Update\ChangeStep;

/** `model_check`: den ganzen Entwurf prüfen; beim Ergänzen mit den Schritten des Änderungsplans (B-051 P6b.1a). */
final class ModelCheckTool extends ModelTool
{
    public function name(): string
    {
        return 'model_check';
    }

    public function description(): string
    {
        return 'Check the whole draft as SAFT would create it: names, fields, relations, formulas, rules; for an existing '
            .'app also the change plan (only additions are allowed). Returns problems and the planned steps.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $model = AppModelProposal::draft($this->session($context));
        $compiled = $this->proposal->compile($model, $context);

        return new ToolOutcome([
            ...$this->checked($model, $context),
            'warnings' => array_slice($compiled['warnings'], 0, 10),
            'steps' => array_map(static fn (ChangeStep $s): string => $s->kind.' '.$s->action.': '.$s->label, $compiled['plan']->steps ?? []),
        ]);
    }
}
