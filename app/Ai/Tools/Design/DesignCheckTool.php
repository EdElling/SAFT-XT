<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `design_check`: den ganzen Entwurf des Schritts prüfen (B-051 P6b.1b), mit dem Änderungsplan. */
final class DesignCheckTool extends DesignTool
{
    public function name(): string
    {
        return 'design_check';
    }

    public function description(): string
    {
        return 'Check the whole draft of this step as SAFT will apply it. Returns valid and the problems.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $items = AppPartProposal::items($this->session($context));

        return new ToolOutcome($items === [] ? ['valid' => false, 'problems' => [__('app_design.errors.empty')], 'items' => []] : $this->checked($items, $context));
    }
}
