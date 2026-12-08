<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Agent\Blocks\Block;
use App\Ai\Agent\Blocks\DocumentBlock;
use App\Ai\Agent\Blocks\ImageBlock;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use InvalidArgumentException;

/** Nachricht im anbieterneutralen Nachrichtenmodell (ARCHITECTURE Nr. 57): Rolle und Blöcke. */
final readonly class AgentMessage
{
    public const string USER = 'user';

    public const string ASSISTANT = 'assistant';

    /** @param  list<Block>  $blocks */
    public function __construct(public string $role, public array $blocks) {}

    public static function userText(string $text): self
    {
        return new self(self::USER, [new TextBlock($text)]);
    }

    /** Zusammengesetzter Text aller Textblöcke. */
    public function text(): string
    {
        return implode('', array_map(static fn (TextBlock $b): string => $b->text, $this->ofType(TextBlock::class)));
    }

    /** @return list<ToolUseBlock> */
    public function toolUses(): array
    {
        return $this->ofType(ToolUseBlock::class);
    }

    /** @return list<ToolResultBlock> */
    public function toolResults(): array
    {
        return $this->ofType(ToolResultBlock::class);
    }

    /**
     * @template T of Block
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    private function ofType(string $class): array
    {
        return array_values(array_filter($this->blocks, static fn (Block $b): bool => $b instanceof $class));
    }

    /** @return array{role: string, blocks: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return ['role' => $this->role, 'blocks' => array_map(static fn (Block $b): array => $b->toArray(), $this->blocks)];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self((string) ($data['role'] ?? self::USER), array_map(self::block(...), array_values((array) ($data['blocks'] ?? []))));
    }

    /** @param  array<string, mixed>  $b */
    private static function block(array $b): Block
    {
        return match ($b['type'] ?? null) {
            TextBlock::TYPE => new TextBlock((string) $b['text'], (array) ($b['meta'] ?? [])),
            ToolUseBlock::TYPE => new ToolUseBlock((string) $b['id'], (string) $b['name'], (array) ($b['input'] ?? [])),
            ToolResultBlock::TYPE => new ToolResultBlock((string) $b['tool_use_id'], (string) $b['content'], (bool) ($b['is_error'] ?? false), (string) ($b['name'] ?? ''), (array) ($b['meta'] ?? [])),
            DocumentBlock::TYPE => new DocumentBlock((string) $b['media_type'], (string) $b['data'], isset($b['title']) ? (string) $b['title'] : null),
            ImageBlock::TYPE => new ImageBlock((string) $b['media_type'], (string) $b['data']),
            default => throw new InvalidArgumentException('Unknown block type: '.json_encode($b['type'] ?? null)),
        };
    }
}
