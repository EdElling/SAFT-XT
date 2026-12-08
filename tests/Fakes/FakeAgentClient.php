<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentReply;
use App\Ai\Agent\Blocks\Block;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\ToolDefinition;
use App\Ai\AiPurpose;
use RuntimeException;

/** AgentClient für Tests: liefert vorbereitete Antworten und merkt sich, was gesendet wurde. */
final class FakeAgentClient implements AgentClient
{
    /** @var list<array{system: list<array{text: string, cache?: bool}>, tools: list<ToolDefinition>, messages: list<AgentMessage>}> */
    public array $calls = [];

    /** @var list<AgentReply|RuntimeException> */
    private array $replies = [];

    /** Aufrufe und offene Antworten verwerfen (mehrere Runden in einem Test). */
    public function reset(): self
    {
        $this->calls = [];
        $this->replies = [];

        return $this;
    }

    public function text(string $text, string $stopReason = AgentReply::END_TURN): self
    {
        return $this->reply([new TextBlock($text)], $stopReason);
    }

    /** @param  array<string, mixed>  $input */
    public function tool(string $name, array $input = [], string $id = ''): self
    {
        return $this->reply([new ToolUseBlock($id === '' ? 'call_'.count($this->replies) : $id, $name, $input)], AgentReply::TOOL_USE);
    }

    /** @param  list<Block>  $blocks */
    public function reply(array $blocks, string $stopReason): self
    {
        $this->replies[] = new AgentReply(new AgentMessage(AgentMessage::ASSISTANT, $blocks), $stopReason, 1200, 150, 1000);

        return $this;
    }

    public function fail(): self
    {
        $this->replies[] = new RuntimeException('Netzwerkfehler');

        return $this;
    }

    /** @var list<AiPurpose> Zwecke, für die die Attrappe geholt wurde */
    public array $purposes = [];

    public function withPurpose(AiPurpose $purpose): static
    {
        $this->purposes[] = $purpose;

        return $this;
    }

    public function model(): string
    {
        return 'fake-model';
    }

    public function turn(array $system, array $tools, array $messages, bool $answer = false): AgentReply
    {
        $this->calls[] = ['system' => $system, 'tools' => $tools, 'messages' => $messages, 'answer' => $answer];
        $reply = array_shift($this->replies) ?? new AgentReply(new AgentMessage(AgentMessage::ASSISTANT, [new TextBlock('Antwort')]), AgentReply::END_TURN, 10, 5);

        if ($reply instanceof RuntimeException) {
            throw $reply;
        }

        return $reply;
    }

    /** @return list<string> Namen der Werkzeuge der Anfrage $call */
    public function toolNames(int $call = 0): array
    {
        return array_map(static fn (ToolDefinition $t): string => $t->name, $this->calls[$call]['tools']);
    }

    /** Ergebnisse der Werkzeuge in der letzten Nachricht der Anfrage $call (Name => [Inhalt, Fehler]). */
    public function results(int $call): array
    {
        $last = $this->calls[$call]['messages'][array_key_last($this->calls[$call]['messages'])];
        $results = [];

        foreach ($last->toolResults() as $result) {
            $results[] = ['name' => $result->name, 'content' => $result->content, 'error' => $result->isError];
        }

        return $results;
    }
}
