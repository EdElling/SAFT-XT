<?php

declare(strict_types=1);

namespace App\Ai\Agent;

/** Antwort eines AgentClient: die Nachricht des Modells, Grund des Endes und Verbrauch. */
final readonly class AgentReply
{
    public const string END_TURN = 'end_turn';

    public const string TOOL_USE = 'tool_use';

    public const string MAX_TOKENS = 'max_tokens';

    public const string REFUSAL = 'refusal';

    public function __construct(
        public AgentMessage $message,
        public ?string $stopReason,
        public int $inputTokens,
        public int $outputTokens,
        public int $cacheReadTokens = 0,
        public int $cacheWriteTokens = 0,
    ) {}

    /** @return array{in: int, out: int, cache: int} für AiUsage::log() */
    public function usage(): array
    {
        return ['in' => $this->inputTokens + $this->cacheWriteTokens, 'out' => $this->outputTokens, 'cache' => $this->cacheReadTokens];
    }
}
