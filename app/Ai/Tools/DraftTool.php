<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RunProposal;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;

/**
 * Werkzeug des Entwurfs in Schritten (B-051 P6a.1a, AI_AGENTS.md §13.5, ARCHITECTURE Nr. 51): SAFT hält den Entwurf
 * eines Laufs in der Sitzung, das Modell setzt ihn Baustein für Baustein und bekommt nach jedem Schritt das Prüfergebnis
 * mit Pfad und Code (Stufe 0). Nur in einer Sitzung: im Modus Daten, im Modus Gestalten nur im Formular-Assistenten
 * der Läufe (B-233).
 */
abstract class DraftTool implements AgentTool
{
    public function __construct(protected readonly RunProposal $proposal) {}

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Data, AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && ($context->mode === AgentMode::Data || $context->isProcessForm());
    }

    /** @throws BusinessRuleException */
    protected function session(AgentContext $context): AssistantSession
    {
        return $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
    }

    /**
     * Prüfergebnis des Entwurfs für das Modell.
     *
     * @param  array<string, mixed>  $definition
     * @return array{valid: bool, errors: list<array{path: string, code: string, message: string}>, warnings: list<array{path: string, code: string, message: string}>}
     */
    protected function checked(array $definition, AgentContext $context): array
    {
        $validation = $this->proposal->check($definition, $context);

        return ['valid' => $validation->ok(), 'errors' => $validation->errors, 'warnings' => $validation->warnings];
    }
}
