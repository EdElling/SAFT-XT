<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\FormAssistant\ProcessReviewAssistant;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessRequests;

/**
 * `request_reply`: Der Prüf-Assistent hinterlegt eine Begründung für das Ablehnen eines Antrags (B-051 P6b.2b,
 * ARCHITECTURE Nr. 101). Sie steht nur in der Sitzung; die Person holt sie mit „Als Begründung verwenden“ in den Dialog
 * „Antrag ablehnen“, ändert sie dort und bestätigt selbst. Das Werkzeug entscheidet nichts.
 */
final readonly class RequestReplyTool implements AgentTool
{
    public const string NAME = 'request_reply';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): string
    {
        return 'Store a reason for declining the request, addressed to the applicant. The administrator gets a button that '
            .'puts it into the decline dialog, where they can change it; nothing is declined by this tool. Calling it '
            .'again replaces the reason.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['text'],
            'additionalProperties' => false,
            'properties' => [
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => ProcessRequests::MAX_TEXT],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && $context->isProcessReview();
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $context->session() ?? throw new BusinessRuleException(__('assistant.errors.not_available'));
        ProcessReviewAssistant::storeReply($session, trim((string) ($input['text'] ?? '')));

        return new ToolOutcome('Stored. The person sees the button under your answer; they decline themselves.');
    }
}
