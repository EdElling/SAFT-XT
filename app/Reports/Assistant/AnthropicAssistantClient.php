<?php

declare(strict_types=1);

namespace App\Reports\Assistant;

use Anthropic\Bedrock\MantleClient;
use Anthropic\Client;
use Anthropic\Vertex;
use App\Ai\AiConfig;
use App\Ai\AiPurpose;
use App\Exceptions\BusinessRuleException;

/**
 * Claude über das offizielle PHP-SDK – direkt bei Anthropic, über Amazon Bedrock oder Google Vertex AI
 * (config/ai.php). Strukturierte Ausgabe per JSON-Schema; das Datenmodell im System-Prompt wird zwischengespeichert.
 */
final class AnthropicAssistantClient implements AssistantClient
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

    public function complete(array $system, array $messages, array $schema, bool $strict = true): AssistantReply
    {
        // Ohne erzwungene Form: das Schema als Vorgabe im Auftrag (nach den zwischengespeicherten Blöcken).
        if (! $strict) {
            $system[] = ['type' => 'text', 'text' => "Respond with exactly one JSON object and nothing else – no Markdown, no code fences, no comments. It must match this JSON schema (all properties required):\n".json_encode($schema, JSON_UNESCAPED_UNICODE)];
        }

        $blocks = array_map(static fn (array $b): array => array_filter([
            'type' => 'text',
            'text' => $b['text'],
            'cacheControl' => ($b['cache'] ?? false) ? ['type' => 'ephemeral'] : null,
        ]), $system);
        $common = [
            'model' => $this->model(),
            'maxTokens' => (int) config('ai.max_tokens', 16000),
            'system' => $blocks,
            'messages' => $messages,
            'outputConfig' => array_filter([
                'effort' => $this->config->effort(),
                'format' => $strict ? ['type' => 'json_schema', 'schema' => $schema] : null,
            ]),
            'requestOptions' => ['timeout' => (float) config('ai.timeout', 120)],
        ];

        $message = match ($this->config->provider()) {
            // Direkt: bei einer Ablehnung aus Sicherheitsgründen übernimmt serverseitig ein Ersatzmodell.
            'anthropic' => self::anthropic($this->config)->beta->messages->create(
                ...$common,
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
                inferenceGeo: $this->config->inferenceGeo(),
            ),
            'bedrock' => self::bedrock($this->config)->messages->create(...$common),
            'vertex' => self::vertex($this->config)->messages->create(...$common),
            default => throw new BusinessRuleException(__('assistant.errors.not_configured')),
        };

        $text = null;

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text = $block->text;
                break;
            }
        }

        // Ohne erzwungene Form schreiben Modelle gelegentlich doch einen Codeblock um das JSON.
        if (! $strict && $text !== null && preg_match('/^\s*```(?:json)?\s*(.*?)\s*```\s*$/s', $text, $m) === 1) {
            $text = $m[1];
        }

        return new AssistantReply(
            text: $text,
            stopReason: $message->stopReason,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
            cacheReadTokens: (int) ($message->usage->cacheReadInputTokens ?? 0),
            cacheWriteTokens: (int) ($message->usage->cacheCreationInputTokens ?? 0),
        );
    }

    /** Schlüssel ausdrücklich übergeben: bei zwischengespeicherter Konfiguration liest das SDK die .env nicht. */
    public static function anthropic(AiConfig $config, ?string $apiKey = null): Client
    {
        return new Client(apiKey: $apiKey ?? $config->apiKey(), baseUrl: $config->baseUrl());
    }

    public static function bedrock(AiConfig $config): MantleClient
    {
        return new MantleClient(awsRegion: $config->bedrockRegion());
    }

    public static function vertex(AiConfig $config): Vertex\Client
    {
        return Vertex\Client::fromEnvironment(location: $config->vertexLocation(), projectId: $config->vertexProject());
    }
}
