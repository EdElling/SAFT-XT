<?php

declare(strict_types=1);

namespace App\Models;

use App\Ai\Agent\AgentMessage;
use App\Models\Base\AssistantMessage as BaseAssistantMessage;

/**
 * Nachricht einer Sitzung des Assistenten im neutralen Nachrichtenmodell (ARCHITECTURE Nr. 57). Kein eigenes
 * Änderungsprotokoll: jede Runde steht als KI-Anfrage im Protokoll (AiUsage), Nachrichten werden nicht geändert.
 */
class AssistantMessage extends BaseAssistantMessage
{
    /** Antwort der Runde. */
    public const string ANSWER = 'answer';

    /** Rückfrage (Werkzeug ask_user), die Runde wartet auf die Person. */
    public const string QUESTION = 'question';

    /** Die Runde endete mit einem Fehler oder an einer Grenze. */
    public const string ERROR = 'error';

    public function toAgentMessage(): AgentMessage
    {
        return AgentMessage::fromArray(['role' => $this->role, 'blocks' => (array) $this->blocks]);
    }
}
