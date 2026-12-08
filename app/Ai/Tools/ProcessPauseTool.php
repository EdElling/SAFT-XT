<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;

/**
 * `process_pause` (PROCESSES.md §11 „Eingreifen“): der Assistent darf einen laufenden Lauf dieser Sitzung anhalten
 * (`process.pause`, ungefährlich); fortsetzen, abbrechen und zurücknehmen schlägt er nur vor, die Person entscheidet.
 */
final class ProcessPauseTool extends CommandTool
{
    public function command(): string
    {
        return 'process.pause';
    }

    public function description(): string
    {
        return 'Pause a running run of this conversation by its card id, e.g. when its errors pile up. It stops before '
            .'the next hit. Resuming, cancelling and undoing are for the person: suggest them, do not claim them.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['run'], 'additionalProperties' => false, 'properties' => ['run' => RunReference::schema()]];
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
