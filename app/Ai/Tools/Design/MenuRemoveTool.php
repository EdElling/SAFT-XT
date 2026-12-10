<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\MenusStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `menu_remove`: eine Änderung aus dem Entwurf des Schritts „Menüs“ nehmen (B-051 P6b.1b); die App bleibt, wie sie ist. */
final class MenuRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return MenusStep::KEY;
    }

    public function name(): string
    {
        return 'menu_remove';
    }

    public function description(): string
    {
        return 'Remove a change from the draft: by "entry" (path of the existing entry) or by "label" of a new group. '
            .'Nothing in the app is deleted.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'entry' => ['type' => 'string', 'maxLength' => 400],
                'label' => ['type' => 'string', 'maxLength' => 100],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $wanted = array_filter(['entry' => trim((string) ($input['entry'] ?? '')), 'label' => trim((string) ($input['label'] ?? ''))], filled(...));
        $items = AppPartProposal::items($session);
        $kept = $wanted === [] ? $items : array_values(array_filter($items, static fn (array $item): bool => ! MenuSetTool::same($item, $wanted)));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
