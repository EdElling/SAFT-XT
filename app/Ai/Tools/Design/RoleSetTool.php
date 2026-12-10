<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\RolesStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\DynamicData\DataPermissions;

/**
 * `role_set`: eine neue Rolle des Entwurfs im Schritt „Rollen“ ganz setzen (B-051 P6b.1b, Nr. 71). Ein zweiter Aufruf
 * mit demselben Namen ersetzt sie.
 */
final class RoleSetTool extends DesignTool
{
    protected function step(): string
    {
        return RolesStep::KEY;
    }

    public function name(): string
    {
        return 'role_set';
    }

    public function description(): string
    {
        return 'Set one new role of the draft, completely: name, rights per table, business rights, hidden menu entries and '
            .'row access. The same name replaces the role. Returns the check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name'],
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                'tables' => [
                    'type' => 'object',
                    'description' => 'Table name → actions.',
                    'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => DataPermissions::ACTIONS]],
                ],
                'permissions' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Business rights from the context.'],
                'hidden_menus' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Paths of menu entries the role hides.'],
                'row_access' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['table'],
                        'properties' => [
                            'table' => ['type' => 'string'],
                            'view' => ['type' => 'string', 'maxLength' => 1000, 'description' => 'Formula: records the role sees.'],
                            'change' => ['type' => 'string', 'maxLength' => 1000, 'description' => 'Formula: records the role may change and delete.'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $strings = static fn (mixed $list): array => array_values(array_unique(array_filter(array_map(
            static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '',
            is_array($list) ? $list : [],
        ), filled(...))));
        $tables = [];

        foreach ((array) ($input['tables'] ?? []) as $table => $actions) {
            if (($actions = $strings($actions)) !== []) {
                $tables[trim((string) $table)] = $actions;
            }
        }

        $rowAccess = array_values(array_filter(array_map(static fn (mixed $r): array => array_filter([
            'table' => trim((string) (((array) $r)['table'] ?? '')),
            'view' => trim((string) (((array) $r)['view'] ?? '')),
            'change' => trim((string) (((array) $r)['change'] ?? '')),
        ], filled(...)), (array) ($input['row_access'] ?? [])), static fn (array $r): bool => count($r) > 1));

        $item = array_filter([
            'name' => trim((string) ($input['name'] ?? '')),
            'tables' => $tables,
            'permissions' => $strings($input['permissions'] ?? []),
            'hidden_menus' => $strings($input['hidden_menus'] ?? []),
            'row_access' => $rowAccess,
        ], static fn (mixed $v): bool => $v !== '' && $v !== []);

        if (! isset($item['name'])) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.roles.errors.name', ['role' => '?'])]);
        }

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (self::same($existing, $item)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= RolesStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.roles.errors.too_many', ['max' => RolesStep::MAX_ITEMS])]);
        }

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, $items, $context)]);
    }

    /**
     * Dieselbe Rolle: gleicher Name, ohne Gross- und Kleinschreibung.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        return mb_strtolower(trim((string) ($a['name'] ?? ''))) === mb_strtolower(trim((string) ($b['name'] ?? '')));
    }
}
