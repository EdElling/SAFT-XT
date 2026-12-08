<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use Anthropic\Messages\MessageCreateParams;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AnthropicAgentClient;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\ToolDefinition;
use PHPUnit\Framework\TestCase;

/** Abbildung des neutralen Nachrichtenmodells auf die Messages-API (ARCHITECTURE Nr. 57), ohne Netz. */
class AnthropicAgentClientTest extends TestCase
{
    public function test_request_serializes_as_the_messages_api_expects(): void
    {
        $request = AnthropicAgentClient::request(
            [['text' => 'Regeln', 'cache' => true], ['text' => 'Person']],
            [
                new ToolDefinition('pages', 'Menü', ['type' => 'object', 'additionalProperties' => false, 'properties' => []]),
                new ToolDefinition('schema', 'Tabellen', ['type' => 'object', 'properties' => ['tables' => ['type' => 'array', 'x-data-level' => 0, 'items' => ['type' => 'string']]]]),
            ],
            [
                AgentMessage::userText('Frage'),
                new AgentMessage(AgentMessage::ASSISTANT, [new ToolUseBlock('t1', 'pages', [])]),
                new AgentMessage(AgentMessage::USER, [new ToolResultBlock('t1', '{"pages":[]}', false, 'pages')]),
                new AgentMessage(AgentMessage::USER, [new TextBlock('Antwort der Person', ['choice' => ['ref' => 'r1', 'table' => 'kunden', 'key' => 4711]])]),
            ],
        );

        [$params] = MessageCreateParams::parseRequest(['model' => 'm', 'maxTokens' => 10, ...$request], null);
        $json = json_decode((string) json_encode($params), true);

        $this->assertSame([['type' => 'text', 'text' => 'Regeln', 'cache_control' => ['type' => 'ephemeral']], ['type' => 'text', 'text' => 'Person']], $json['system']);
        $raw = (string) json_encode($params);
        $this->assertStringContainsString('"input_schema":{"type":"object","additionalProperties":false,"properties":{}}', $raw, 'Leere Eigenschaften als Objekt.');
        $this->assertArrayNotHasKey('cache_control', $json['tools'][0]);
        $this->assertSame(['type' => 'ephemeral'], $json['tools'][1]['cache_control'], 'Cache-Punkt am letzten Werkzeug.');
        $this->assertStringNotContainsString('x-data-level', (string) json_encode($json['tools']), 'SAFTs Schlüsselwörter gehen nicht mit.');

        $this->assertSame(['user', 'assistant', 'user'], array_column($json['messages'], 'role'), 'Gleiche Rollen zusammengefasst.');
        $this->assertStringContainsString('"input":{}', $raw, 'Leere Eingabe als Objekt.');
        $this->assertSame([
            ['type' => 'tool_result', 'tool_use_id' => 't1', 'content' => '{"pages":[]}', 'is_error' => false],
            ['type' => 'text', 'text' => 'Antwort der Person'],
        ], $json['messages'][2]['content'], 'Werkzeugergebnis vor dem Text der Person; die Metadaten einer Wahl gehen nicht mit.');
        $this->assertStringNotContainsString('4711', $raw);
    }

    public function test_messages_survive_storage(): void
    {
        $message = new AgentMessage(AgentMessage::ASSISTANT, [new TextBlock('a'), new ToolUseBlock('t', 'schema', ['tables' => ['x']])]);
        $choice = new AgentMessage(AgentMessage::USER, [new TextBlock('gewählt', ['choice' => ['ref' => 'r1', 'key' => 3]])]);

        $this->assertEquals($choice, AgentMessage::fromArray($choice->toArray()));

        $this->assertEquals($message, AgentMessage::fromArray($message->toArray()));
    }
}
