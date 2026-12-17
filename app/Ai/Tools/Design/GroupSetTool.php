<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/**
 * `group_set`: eine Gruppe der Läufe und Prozesse im Entwurf des Schritts „Automatisierung“ setzen (B-051 P6b.3a,
 * #305): neu anlegen oder eine vorhandene gleichen Namens ändern, dazu vorhandene Läufe und Prozesse zuordnen. Derselbe
 * Name ersetzt den Eintrag.
 */
final class GroupSetTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'group_set';
    }

    public function description(): string
    {
        return 'Set one group of runs and processes: a new group, or an existing group with the same name to rename it '
            .'(new_name) or to change its description or order. "automations" lists technical keys of existing runs and '
            .'processes that move into the group (rules have no group). The same name replaces the entry. Returns the '
            .'check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name'],
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120],
                'new_name' => ['type' => 'string', 'maxLength' => 120],
                'description' => ['type' => 'string', 'maxLength' => 1000],
                'sort_order' => ['type' => 'integer', 'minimum' => 0],
                'automations' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $members = array_values(array_unique(array_filter(array_map(
            static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '',
            (array) ($input['automations'] ?? []),
        ), filled(...))));
        $item = array_filter([
            'type' => AutomationStep::GROUP,
            'name' => trim((string) ($input['name'] ?? '')),
            'new_name' => trim((string) ($input['new_name'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'sort_order' => isset($input['sort_order']) ? (int) $input['sort_order'] : null,
            'automations' => $members,
        ], static fn (mixed $v): bool => $v !== '' && $v !== null && $v !== []);

        if (! isset($item['name'])) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.automation.errors.group_name', ['group' => '?'])]);
        }

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (self::same($existing, $item)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= AutomationStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.automation.errors.too_many', ['max' => AutomationStep::MAX_ITEMS])]);
        }

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, $items, $context)]);
    }

    /**
     * Dieselbe Gruppe: gleicher Name, ohne Gross- und Kleinschreibung.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        return ($a['type'] ?? null) === AutomationStep::GROUP && ($b['type'] ?? null) === AutomationStep::GROUP
            && mb_strtolower(trim((string) ($a['name'] ?? ''))) === mb_strtolower(trim((string) ($b['name'] ?? '')));
    }
}
