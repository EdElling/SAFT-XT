<?php

declare(strict_types=1);

namespace App\Ai\Agent;

/**
 * Vertrag des Anbieters für den Assistenten (ARCHITECTURE Nr. 57, AI_AGENTS.md V1): eine Anfrage mit Systemteilen,
 * Werkzeugen und Verlauf im neutralen Nachrichtenmodell, eine Antwort mit Text und Werkzeugaufrufen. Die Schleife treibt
 * SAFT (AgentLoop), nie der Anbieter. Heute Claude (AnthropicAgentClient); vorgesehen ist ein Treiber
 * „OpenAI-kompatibel“ für lokale Modelle (B-052).
 */
interface AgentClient
{
    public function model(): string;

    /**
     * @param  list<array{text: string, cache?: bool}>  $system  unveränderliche Teile zuerst; „cache“ ist ein Hinweis
     * @param  list<ToolDefinition>  $tools
     * @param  list<AgentMessage>  $messages  Verlauf, zuletzt eine Nachricht der Person (Text oder Werkzeugergebnisse)
     */
    public function turn(array $system, array $tools, array $messages): AgentReply;
}
