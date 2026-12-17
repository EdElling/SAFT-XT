<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\ToolOutcome;
use App\Processes\ProcessFormat;

/**
 * `automation_open`: ein Stück im Schritt „Automatisierung“ öffnen (B-051 P6b.3b, #306): eine neue Regel, einen neuen
 * Lauf oder Prozess oder einen Eintrag des Entwurfs zum Überarbeiten. Am offenen Stück arbeiten ab der nächsten Anfrage
 * die Entwurfswerkzeuge der Formular-Assistenten; `automation_take` übernimmt es in den Entwurf.
 */
final class AutomationOpenTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'automation_open';
    }

    public function description(): string
    {
        return 'Open one new rule, run or process to build it with the draft tools of that kind, or reopen an entry of the '
            .'draft by its key ("entry") to change it. Only one piece is open at a time; take it into the draft with '
            .'automation_take or drop it with automation_remove. The draft tools are available from your next step on.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'kind' => ['type' => 'string', 'enum' => AutomationStep::PIECE_KINDS, 'description' => 'For a new piece.'],
                'entry' => ['type' => 'string', 'description' => 'Key of a rule, run or process in the draft to change.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $open = AutomationStep::piece($session);

        if ($open !== null) {
            return new ToolOutcome(['opened' => false, 'problem' => 'A '.$open['kind'].' is open. Take it into the draft with automation_take or drop it with automation_remove first.']);
        }

        $items = AppPartProposal::items($session);
        $entry = trim((string) ($input['entry'] ?? ''));

        if ($entry !== '') {
            foreach ($items as $item) {
                if (in_array($item['type'] ?? null, AutomationStep::PIECE_KINDS, true) && ($item['name'] ?? null) === $entry) {
                    $kind = (string) $item['type'];
                    AutomationStep::openPiece($session, [
                        'kind' => $kind,
                        'entry' => $entry,
                        'type' => $kind === ProcessFormat::RULE ? RuleDraft::KEY : RunProposal::KEY,
                        'definition' => (array) ($item['definition'] ?? []),
                        'group' => $item['group'] ?? null,
                    ]);

                    return new ToolOutcome(['opened' => true, 'kind' => $kind, 'entry' => $entry, 'definition' => $item['definition'] ?? []]);
                }
            }

            return new ToolOutcome(['opened' => false, 'problem' => 'There is no rule, run or process "'.$entry.'" in the draft. Existing ones of the app are not changed in this step.']);
        }

        $kind = (string) ($input['kind'] ?? '');

        if (! in_array($kind, AutomationStep::PIECE_KINDS, true)) {
            return new ToolOutcome(['opened' => false, 'problem' => 'Give "kind" (rule, run or process) or "entry".']);
        }

        $words = count(array_filter($items, static fn (array $item): bool => in_array($item['type'] ?? null, AutomationStep::PIECE_KINDS, true)));

        if ($words >= AutomationStep::MAX_WORDS) {
            return new ToolOutcome(['opened' => false, 'problem' => __('app_design.automation.errors.too_many_words', ['max' => AutomationStep::MAX_WORDS])]);
        }

        AutomationStep::openPiece($session, ['kind' => $kind, 'entry' => null]);

        return new ToolOutcome(['opened' => true, 'kind' => $kind, 'next' => match ($kind) {
            ProcessFormat::RULE => 'Set the trigger with rule_trigger (with a short name and description), then the blocks with rule_step, then rule_check.',
            ProcessFormat::RUN => 'Set the selection with draft_select (with a short name and description), then parameters and blocks, then draft_check.',
            default => 'Set the start with draft_trigger (with a short name and description), then parameters and blocks, then draft_check.',
        }]);
    }
}
