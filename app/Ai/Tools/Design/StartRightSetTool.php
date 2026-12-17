<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Apps\AppPermissions;

/**
 * `start_right_set`: ein Startrecht einer Rolle der App in den Entwurf des Schritts „Automatisierung“ setzen (B-051
 * P6b.3b, #306): für einen Lauf, Prozess oder eine Regel mit Knopf (auch eine neue im Entwurf) oder für eine Gruppe.
 * Nur hinzufügen; die Prüfung (Rollen: bearbeiten, GrantablePermissions) macht der Schritt.
 */
final class StartRightSetTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    /** Nur, wer Rollen der App bearbeiten darf, sieht das Werkzeug (StartRoles, Nr. 108). */
    public function available(AgentContext $context): bool
    {
        return parent::available($context) && $context->appId !== null && AppPermissions::can($context->user, 'roles.update', $context->appId);
    }

    public function name(): string
    {
        return 'start_right_set';
    }

    public function description(): string
    {
        return 'Let a role of the app start one run, process or rule with a button ("automation": its key, also one in the '
            .'draft) or all runs and processes of a group ("group": its name, also one in the draft). Only adds a right; '
            .'removing rights is done in the role form. Returns the check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['role'],
            'properties' => [
                'role' => ['type' => 'string', 'description' => 'Name of a role of the app.'],
                'automation' => ['type' => 'string', 'description' => 'Key of a run, process or rule with a button.'],
                'group' => ['type' => 'string', 'description' => 'Name of a group.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $item = array_filter([
            'type' => AutomationStep::START_RIGHT,
            'role' => trim((string) ($input['role'] ?? '')),
            'automation' => trim((string) ($input['automation'] ?? '')),
            'group' => trim((string) ($input['group'] ?? '')),
        ], static fn (string $v): bool => $v !== '');
        $items = AppPartProposal::items($session);

        foreach ($items as $existing) {
            if (self::same($existing, $item)) {
                return new ToolOutcome(['set' => true, ...$this->checked($items, $context)]);
            }
        }

        if (count($items) >= AutomationStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.automation.errors.too_many', ['max' => AutomationStep::MAX_ITEMS])]);
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, [...$items, $item], $context)]);
    }

    /**
     * Dasselbe Startrecht: Rolle und Ziel.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        $norm = static fn (mixed $v): string => mb_strtolower(trim((string) $v));

        return ($a['type'] ?? null) === AutomationStep::START_RIGHT && ($b['type'] ?? null) === AutomationStep::START_RIGHT
            && $norm($a['role'] ?? '') === $norm($b['role'] ?? '')
            && ($a['automation'] ?? '') === ($b['automation'] ?? '')
            && $norm($a['group'] ?? '') === $norm($b['group'] ?? '');
    }
}
