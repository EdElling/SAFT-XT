<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `group_remove`: einen Gruppen-Eintrag aus dem Entwurf nehmen (B-051 P6b.3a); vorhandene Gruppen bleiben. */
final class GroupRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'group_remove';
    }

    public function description(): string
    {
        return 'Remove a group entry from the draft by its name. Existing groups of the app are not touched.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name'],
            'properties' => ['name' => ['type' => 'string', 'maxLength' => 120]],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $items = AppPartProposal::items($session);
        $gone = ['type' => AutomationStep::GROUP, 'name' => (string) ($input['name'] ?? '')];
        $kept = array_values(array_filter($items, static fn (array $item): bool => ! GroupSetTool::same($item, $gone)));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
