<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\AiPurpose;

/**
 * Vertrag des Anbieters für den Assistenten (ARCHITECTURE Nr. 57, AI_AGENTS.md V1): eine Anfrage mit Systemteilen,
 * Werkzeugen und Verlauf im neutralen Nachrichtenmodell, eine Antwort mit Text und Werkzeugaufrufen. Die Schleife treibt
 * SAFT (AgentLoop), nie der Anbieter. Heute Claude (AnthropicAgentClient); vorgesehen ist ein Treiber
 * „OpenAI-kompatibel“ für lokale Modelle (B-052).
 */
interface AgentClient
{
    public function model(): string;

    /** Dieselbe Verbindung für einen Zweck (B-128): bestimmt das Modell nach den KI-Einstellungen. */
    public function withPurpose(AiPurpose $purpose): static;

    /**
     * @param  list<array{text: string, cache?: bool}>  $system  unveränderliche Teile zuerst; „cache“ ist ein Hinweis
     * @param  list<ToolDefinition>  $tools
     * @param  list<AgentMessage>  $messages  Verlauf, zuletzt eine Nachricht der Person (Text oder Werkzeugergebnisse)
     * @param  bool  $answer  nur antworten, kein Werkzeug rufen (letzter Schritt einer Runde); die Werkzeuge gehen trotzdem
     *                        mit, weil der Verlauf Aufrufe enthält und der Cache sie braucht
     */
    public function turn(array $system, array $tools, array $messages, bool $answer = false): AgentReply;
}
