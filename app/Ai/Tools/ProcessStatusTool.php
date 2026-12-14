<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;

/**
 * `process_status` (PROCESSES.md §11 „Überwachen“): der Befehl `process.status` für einen Vorschlag bzw. Lauf dieser
 * Sitzung, angesprochen über die Kennung seiner Karte; das Modell sieht die Sicht des Projektors (Stufe 1).
 */
final class ProcessStatusTool extends CommandTool
{
    public function command(): string
    {
        return 'process.status';
    }

    public function description(): string
    {
        return 'Read the state of a proposal, run or process of this conversation by its card id: status (proposed, running, '
            .'waiting and what for, paused, done, failed, cancelled, rejected, replaced, expired, undone), hits, processed, '
            .'failed and skipped records, and the errors as code, field and count.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['run'], 'additionalProperties' => false, 'properties' => ['run' => RunReference::schema()]];
    }

    protected function number(array $output): array
    {
        return [is_int($output['hits'] ?? null) ? $output['hits'] : null, true];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        return parent::run(['instance' => RunReference::resolve($context, (string) $input['run'])], $context);
    }
}
