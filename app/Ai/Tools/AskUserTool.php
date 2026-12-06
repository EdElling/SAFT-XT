<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Commands\DataLevel;

/**
 * `ask_user`: Rückfrage an die Person (Antwortform „Rückfrage“). Die Runde endet; die Oberfläche zeigt die Frage mit den
 * vorgeschlagenen Antworten als Knöpfe (B-211 Punkt 3), die Person kann auch frei antworten.
 */
final readonly class AskUserTool implements AgentTool
{
    public const string NAME = 'ask_user';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): string
    {
        return 'Ask the person one short question when the request is ambiguous, e.g. which table or field is meant. '
            .'Offer up to four short answers as options (the first is your suggestion). This ends your turn.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['question'],
            'additionalProperties' => false,
            'properties' => [
                'question' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 500],
                'options' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 80], 'maxItems' => 4],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Data, AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        return true;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        return new ToolOutcome('The question is shown to the person; their answer follows as the next message.', endsTurn: true);
    }
}
