<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\TemplatesStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/** `template_remove`: eine Vorlage aus dem Entwurf des Schritts „Dokumentvorlagen“ nehmen (B-051 P6b.1b). */
final class TemplateRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return TemplatesStep::KEY;
    }

    public function name(): string
    {
        return 'template_remove';
    }

    public function description(): string
    {
        return 'Remove a new template from the draft by its name. Existing templates of the app are not touched.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name'],
            'properties' => ['name' => ['type' => 'string', 'maxLength' => 150]],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $items = AppPartProposal::items($session);
        $kept = array_values(array_filter($items, static fn (array $item): bool => ! RoleSetTool::same($item, ['name' => (string) ($input['name'] ?? '')])));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
