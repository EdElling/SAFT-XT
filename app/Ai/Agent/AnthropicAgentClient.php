<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Agent\Blocks\Block;
use App\Ai\Agent\Blocks\DocumentBlock;
use App\Ai\Agent\Blocks\ImageBlock;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\AiConfig;
use App\Ai\AiPurpose;
use App\Exceptions\BusinessRuleException;
use App\Reports\Assistant\AnthropicAssistantClient;
use stdClass;

/**
 * AgentClient über Claude – direkt bei Anthropic, über Amazon Bedrock oder Google Vertex AI (ARCHITECTURE Nr. 57). Die
 * Schleife treibt SAFT: hier nur eine Anfrage mit Werkzeugen (manuelle Schleife, kein Tool Runner des SDK).
 * Systemteile und Werkzeuge werden zwischengespeichert; aufeinanderfolgende Nachrichten derselben Rolle werden
 * zusammengefasst (Werkzeugergebnisse und die Antwort der Person auf eine Rückfrage).
 */
final class AnthropicAgentClient implements AgentClient
{
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    private ?AiPurpose $purpose = null;

    public function __construct(private readonly AiConfig $config) {}

    public function withPurpose(AiPurpose $purpose): static
    {
        $copy = clone $this;
        $copy->purpose = $purpose;

        return $copy;
    }

    public function model(): string
    {
        return $this->config->model($this->purpose);
    }

    public function turn(array $system, array $tools, array $messages, bool $answer = false): AgentReply
    {
        $common = [
            'model' => $this->model(),
            'maxTokens' => (int) config('ai.max_tokens', 16000),
            ...self::request($system, $tools, $messages),
            'outputConfig' => ['effort' => $this->config->effort()],
            'requestOptions' => ['timeout' => (float) config('ai.timeout', 120)],
            ...($answer ? ['toolChoice' => ['type' => 'none']] : []),
        ];

        $message = match ($this->config->provider()) {
            'anthropic' => AnthropicAssistantClient::anthropic($this->config)->beta->messages->create(
                ...$common,
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
                inferenceGeo: $this->config->inferenceGeo(),
            ),
            'bedrock' => AnthropicAssistantClient::bedrock($this->config)->messages->create(...$common),
            'vertex' => AnthropicAssistantClient::vertex($this->config)->messages->create(...$common),
            default => throw new BusinessRuleException(__('assistant.errors.not_configured')),
        };

        $blocks = [];

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $blocks[] = new TextBlock($block->text);
            } elseif ($block->type === 'tool_use') {
                $blocks[] = new ToolUseBlock($block->id, $block->name, (array) $block->input);
            }
        }

        return new AgentReply(
            message: new AgentMessage(AgentMessage::ASSISTANT, $blocks),
            stopReason: $message->stopReason,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
            cacheReadTokens: (int) ($message->usage->cacheReadInputTokens ?? 0),
            cacheWriteTokens: (int) ($message->usage->cacheCreationInputTokens ?? 0),
        );
    }

    /**
     * Systemteile, Werkzeuge und Nachrichten im Format des SDK (öffentlich für den Test der Abbildung).
     *
     * @param  list<array{text: string, cache?: bool}>  $system
     * @param  list<ToolDefinition>  $tools
     * @param  list<AgentMessage>  $messages
     * @return array{system: list<array<string, mixed>>, tools: list<array<string, mixed>>, messages: list<array<string, mixed>>}
     */
    public static function request(array $system, array $tools, array $messages): array
    {
        $toolParams = [];

        foreach (array_values($tools) as $i => $tool) {
            $toolParams[] = array_filter([
                'name' => $tool->name,
                'description' => $tool->description,
                'inputSchema' => self::schema($tool->inputSchema),
                // Werkzeuge stehen vor dem System: ein Cache-Punkt am letzten deckt alle.
                'cacheControl' => $i === count($tools) - 1 ? ['type' => 'ephemeral'] : null,
            ], static fn (mixed $v): bool => $v !== null);
        }

        $merged = [];

        foreach ($messages as $message) {
            $content = array_map(self::block(...), $message->blocks);
            $last = array_key_last($merged);

            if ($last !== null && $merged[$last]['role'] === $message->role) {
                $merged[$last]['content'] = [...$merged[$last]['content'], ...$content];
            } else {
                $merged[] = ['role' => $message->role, 'content' => $content];
            }
        }

        return [
            'system' => array_map(static fn (array $b): array => array_filter([
                'type' => 'text',
                'text' => $b['text'],
                'cacheControl' => ($b['cache'] ?? false) ? ['type' => 'ephemeral'] : null,
            ]), $system),
            'tools' => $toolParams,
            'messages' => $merged,
        ];
    }

    /** @return array<string, mixed> */
    private static function block(Block $block): array
    {
        return match (true) {
            $block instanceof TextBlock => ['type' => 'text', 'text' => $block->text],
            $block instanceof ToolUseBlock => ['type' => 'tool_use', 'id' => $block->id, 'name' => $block->name, 'input' => $block->input === [] ? new stdClass : $block->input],
            $block instanceof ToolResultBlock => ['type' => 'tool_result', 'toolUseID' => $block->toolUseId, 'content' => $block->content, 'isError' => $block->isError],
            $block instanceof DocumentBlock => array_filter(['type' => 'document', 'title' => $block->title, 'source' => ['type' => 'base64', 'mediaType' => $block->mediaType, 'data' => $block->data]], static fn (mixed $v): bool => $v !== null),
            $block instanceof ImageBlock => ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $block->mediaType, 'data' => $block->data]],
            default => throw new \LogicException('Unknown block '.$block::class),
        };
    }

    /**
     * Eingabeschema für den Anbieter: ohne SAFTs eigene Schlüsselwörter (`x-…`), leere Eigenschaften als Objekt.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function schema(array $schema): array
    {
        $clean = [];

        foreach ($schema as $key => $value) {
            if (str_starts_with((string) $key, 'x-')) {
                continue;
            }

            $clean[$key] = match (true) {
                $key === 'properties' && is_array($value) && $value === [] => new stdClass,
                $key === 'properties' && is_array($value) => array_map(static fn (mixed $p): mixed => is_array($p) ? self::schema($p) : $p, $value),
                in_array($key, ['items', 'additionalProperties'], true) && is_array($value) => self::schema($value),
                default => $value,
            };
        }

        return $clean;
    }
}
