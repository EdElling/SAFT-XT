<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\PersonMenu;
use App\Commands\DataLevel;

/**
 * `pages`: das Menü der Person mit einer Kennung je Seite (Stufe 0). Im Antworttext verweist das Modell mit
 * `[Text](page:<Kennung>)` darauf; SAFT setzt beim Anzeigen die Adresse ein und lässt unbekannte Kennungen weg
 * (AssistantLinks). Sprunglinks mit Auswahl (`?where=`) kommen mit A1 Teil 2.
 */
final readonly class PagesTool implements AgentTool
{
    public function __construct(private PersonMenu $menu) {}

    public function name(): string
    {
        return 'pages';
    }

    public function description(): string
    {
        return 'Pages in the menu of the person (label path and key). Link a page in your answer as [text](page:KEY) '
            .'with a key from this list; never invent keys or addresses.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Data];
    }

    public function available(AgentContext $context): bool
    {
        return true;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $pages = [];

        foreach ($this->menu->entries($context->user) as $path => $label) {
            $pages[] = ['key' => PersonMenu::key($path), 'label' => $label];
        }

        return new ToolOutcome(['pages' => $pages]);
    }
}
