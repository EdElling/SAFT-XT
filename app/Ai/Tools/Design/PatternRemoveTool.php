<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `pattern_remove`: eine Kopie eines Musters aus dem Entwurf nehmen (B-051 P6b.3a); vorhandene Prozesse bleiben. */
final class PatternRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'pattern_remove';
    }

    public function description(): string
    {
        return 'Remove a pattern copy from the draft by pattern key and table. Existing processes of the app are not touched.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['pattern', 'table'],
            'properties' => ['pattern' => ['type' => 'string'], 'table' => ['type' => 'string']],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $items = AppPartProposal::items($session);
        $gone = ['type' => AutomationStep::PATTERN, 'pattern' => trim((string) ($input['pattern'] ?? '')), 'table' => trim((string) ($input['table'] ?? ''))];
        $kept = array_values(array_filter($items, static fn (array $item): bool => ! PatternSetTool::same($item, $gone)));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
