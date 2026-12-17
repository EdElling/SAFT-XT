<?php

declare(strict_types=1);

namespace App\Ai\Tools\Rules;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Tools\AgentTool;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Processes\ProcessFormat;

/**
 * Werkzeug des Entwurfs einer Regel (B-258, ARCHITECTURE Nr. 81): nur im Formular-Assistenten der Regeln, Stufe 0. Nach
 * jeder Änderung bekommt das Modell das Prüfergebnis des RuleValidator mit Pfad und Code, nie Datensätze.
 */
abstract class RuleDraftTool implements AgentTool
{
    public function __construct(protected readonly RuleDraft $rules) {}

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && $context->draftKind() === ProcessFormat::RULE;
    }

    /** @throws BusinessRuleException */
    protected function session(AgentContext $context): AssistantSession
    {
        return $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
    }

    /**
     * Prüfergebnis und Gliederung des Entwurfs für das Modell.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    protected function checked(array $definition, AgentContext $context): array
    {
        $validation = $this->rules->formCheck($definition, (int) $context->appId);

        return ['valid' => $validation->ok(), 'errors' => $validation->errors, 'warnings' => $validation->warnings, 'outline' => RuleDraft::outline($definition)];
    }
}
