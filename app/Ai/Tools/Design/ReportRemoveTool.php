<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\ReportsStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `report_remove`: eine Auswertung aus dem Entwurf des Schritts „Auswertungen“ nehmen (B-051 P6b.1b). */
final class ReportRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return ReportsStep::KEY;
    }

    public function name(): string
    {
        return 'report_remove';
    }

    public function description(): string
    {
        return 'Remove a report from the draft by its title. Existing reports of the app are not affected.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['title'],
            'properties' => ['title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100]],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $title = mb_strtolower(trim((string) $input['title']));
        $items = AppPartProposal::items($session);
        $kept = array_values(array_filter($items, static fn (array $item): bool => mb_strtolower(trim((string) ($item['title'] ?? ''))) !== $title));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
