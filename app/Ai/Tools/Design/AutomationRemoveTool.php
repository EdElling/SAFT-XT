<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/**
 * `automation_remove`: eine Regel, einen Lauf oder Prozess aus dem Entwurf nehmen oder, ohne Schlüssel, das offene
 * Stück verwerfen (B-051 P6b.3b, #306). Vorhandene Definitionen der App bleiben.
 */
final class AutomationRemoveTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'automation_remove';
    }

    public function description(): string
    {
        return 'Remove a rule, run or process from the draft by its key ("entry"), or without "entry" drop the open piece. '
            .'Existing rules, runs and processes of the app are not touched.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => ['entry' => ['type' => 'string']],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $entry = trim((string) ($input['entry'] ?? ''));
        $piece = AutomationStep::piece($session);

        if ($entry === '' || ($piece['entry'] ?? null) === $entry) {
            AutomationStep::openPiece($session, null);
            $session->refresh();
        }

        $items = AppPartProposal::items($session);

        if ($entry === '') {
            return new ToolOutcome(['removed' => $piece !== null, ...$this->checked($items, $context)]);
        }

        $kept = array_values(array_filter($items, static fn (array $item): bool => ! (in_array($item['type'] ?? null, AutomationStep::PIECE_KINDS, true) && ($item['name'] ?? null) === $entry)));

        return new ToolOutcome(['removed' => count($kept) < count($items), ...$this->save($session, $kept, $context)]);
    }
}
