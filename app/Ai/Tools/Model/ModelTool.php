<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\AgentTool;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;

/**
 * Werkzeug des Schritts „Datenmodell“ im Assistenten · Gestalten (B-051 P6b.1a, AI_AGENTS.md §13.5): SAFT hält den
 * Entwurf in der Sitzung, das Modell setzt ihn Tabelle für Tabelle und Feld für Feld und bekommt nach jedem Schritt das
 * Prüfergebnis des DraftCompiler (Stufe 0: Namen, Typen, Formeln, nie Datensätze). Nur in dieser Sitzung.
 */
abstract class ModelTool implements AgentTool
{
    public function __construct(protected readonly AppModelProposal $proposal) {}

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
        return $context->sessionId !== null && $context->isAppModel();
    }

    /** @throws BusinessRuleException */
    protected function session(AgentContext $context): AssistantSession
    {
        return $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
    }

    /**
     * Entwurf speichern und das Prüfergebnis für das Modell.
     *
     * @param  array<string, mixed>  $model
     * @return array{valid: bool, problems: list<string>, tables: list<string>, added_fields: array<string, list<string>>}
     */
    protected function save(AssistantSession $session, array $model, AgentContext $context): array
    {
        AppModelProposal::store($session, $model);

        return $this->checked($model, $context);
    }

    /**
     * @param  array<string, mixed>  $model
     * @return array{valid: bool, problems: list<string>, tables: list<string>, added_fields: array<string, list<string>>}
     */
    protected function checked(array $model, AgentContext $context): array
    {
        $problems = $this->proposal->validate($model, $context);

        return [
            'valid' => $problems === [],
            'problems' => array_slice($problems, 0, 30),
            'tables' => array_values(array_map(static fn (array $t): string => (string) ($t['name'] ?? ''), array_filter((array) ($model['tables'] ?? []), 'is_array'))),
            'added_fields' => array_map(static fn (mixed $fields): array => array_values(array_map(static fn (mixed $f): string => (string) ($f['name'] ?? ''), (array) $fields)), (array) ($model['fields'] ?? [])),
        ];
    }

    /**
     * @param  array<string, mixed>  $model
     * @return int|false Index der Tabelle im Entwurf
     */
    protected static function tableIndex(array $model, string $name): int|false
    {
        foreach (array_values((array) ($model['tables'] ?? [])) as $i => $table) {
            if (is_array($table) && (string) ($table['name'] ?? '') === $name) {
                return $i;
            }
        }

        return false;
    }
}
