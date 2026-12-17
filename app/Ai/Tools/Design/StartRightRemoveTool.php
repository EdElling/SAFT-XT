<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Apps\AppPermissions;

/** `start_right_remove`: ein Startrecht aus dem Entwurf nehmen (B-051 P6b.3b, #306); vergebene Rechte bleiben. */
final class StartRightRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    /** Nur, wer Rollen der App bearbeiten darf, sieht das Werkzeug (StartRoles, Nr. 108). */
    public function available(AgentContext $context): bool
    {
        return parent::available($context) && $context->appId !== null && AppPermissions::can($context->user, 'roles.update', $context->appId);
    }

    public function name(): string
    {
        return 'start_right_remove';
    }

    public function description(): string
    {
        return 'Remove a start right entry from the draft (role and the same "automation" or "group"). Rights the role '
            .'already has are not touched.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['role'],
            'properties' => [
                'role' => ['type' => 'string'],
                'automation' => ['type' => 'string'],
                'group' => ['type' => 'string'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $items = AppPartProposal::items($session);
        $gone = array_filter(['type' => AutomationStep::START_RIGHT, 'role' => (string) ($input['role'] ?? ''), 'automation' => trim((string) ($input['automation'] ?? '')), 'group' => (string) ($input['group'] ?? '')], static fn (string $v): bool => $v !== '');
        $kept = array_values(array_filter($items, static fn (array $item): bool => ! StartRightSetTool::same($item, $gone)));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
