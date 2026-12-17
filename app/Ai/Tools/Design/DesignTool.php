<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\AgentTool;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;

/**
 * Werkzeug eines Schritts nach dem Datenmodell im Assistenten · Gestalten (B-051 P6b.1b, Nr. 71): SAFT hält die
 * Einträge des Schritts in der Sitzung, das Modell setzt sie einzeln und bekommt nach jedem Werkzeug das Prüfergebnis.
 * Stufe 0. Ein Werkzeug gilt für einen Schritt (step()) oder, ohne, für alle.
 */
abstract class DesignTool implements AgentTool
{
    public function __construct(protected readonly AppPartProposal $proposal) {}

    /** Schritt, für den das Werkzeug gilt; null = jeder Schritt. */
    protected function step(): ?string
    {
        return null;
    }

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
        $step = $context->designStep();

        return $context->sessionId !== null && $step !== null && ($this->step() === null || $this->step() === $step);
    }

    /** @throws BusinessRuleException */
    protected function session(AgentContext $context): AssistantSession
    {
        return $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
    }

    /**
     * Einträge speichern und das Prüfergebnis für das Modell.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{valid: bool, problems: list<string>, items: list<string>}
     */
    protected function save(AssistantSession $session, array $items, AgentContext $context): array
    {
        AppPartProposal::store($session, $items);

        return $this->checked($items, $context);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{valid: bool, problems: list<string>, items: list<string>}
     */
    protected function checked(array $items, AgentContext $context): array
    {
        $problems = $items === [] ? [] : $this->proposal->compile($items, $context)['problems'];

        return [
            'valid' => $items !== [] && $problems === [],
            'problems' => array_slice($problems, 0, 30),
            'items' => array_values(array_map(static fn (array $item): string => ($item['type'] ?? null) === AutomationStep::START_RIGHT
                ? 'start right: '.($item['role'] ?? '?').' → '.(isset($item['group']) ? 'group '.$item['group'] : ($item['automation'] ?? '?'))
                : (string) ($item['title'] ?? $item['name'] ?? $item['entry'] ?? $item['label'] ?? ''), $items)),
        ];
    }
}
