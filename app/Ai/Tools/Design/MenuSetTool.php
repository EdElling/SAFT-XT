<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\MenusStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;

/**
 * `menu_set`: einen Eintrag des Entwurfs im Schritt „Menüs“ setzen (B-051 P6b.1b, Nr. 71): mit `entry` einen
 * vorhandenen Eintrag der App ändern, ohne eine neue Gruppe anlegen. Ein zweiter Aufruf für denselben Eintrag bzw.
 * dieselbe neue Gruppe ersetzt den ersten.
 */
final class MenuSetTool extends DesignTool
{
    protected function step(): string
    {
        return MenusStep::KEY;
    }

    public function name(): string
    {
        return 'menu_set';
    }

    public function description(): string
    {
        return 'Set one menu change in the draft. With "entry" (path of an existing entry of the app) change its label, '
            .'parent group, position or icon; without "entry" create a new group with "label" and "parent". Returns the '
            .'check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'entry' => ['type' => 'string', 'maxLength' => 400, 'description' => 'Path of an existing entry; omit for a new group.'],
                'label' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'description' => 'New label (rename) or label of the new group.'],
                'parent' => ['type' => 'string', 'maxLength' => 400, 'description' => 'Path of the new parent entry, or label of a new group of the draft.'],
                'position' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Place among the entries of the group, 1 = first.'],
                'icon' => ['type' => 'string', 'maxLength' => 60, 'description' => 'Short icon name from the context.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $item = array_filter([
            'entry' => self::text($input['entry'] ?? null),
            'label' => self::text($input['label'] ?? null),
            'parent' => self::text($input['parent'] ?? null),
            'position' => isset($input['position']) ? max(1, (int) $input['position']) : null,
            'icon' => self::text($input['icon'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);

        if (! isset($item['entry']) && (! isset($item['label']) || ! isset($item['parent']))) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.menus.errors.group_incomplete', ['menu' => $item['label'] ?? '?'])]);
        }

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (self::same($existing, $item)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= MenusStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.menus.errors.too_many', ['max' => MenusStep::MAX_ITEMS])]);
        }

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, $items, $context)]);
    }

    /**
     * Derselbe Eintrag: gleicher Pfad, bzw. neue Gruppe mit gleicher Bezeichnung.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        if (isset($a['entry']) || isset($b['entry'])) {
            return ($a['entry'] ?? null) === ($b['entry'] ?? null);
        }

        return mb_strtolower((string) ($a['label'] ?? '')) === mb_strtolower((string) ($b['label'] ?? ''));
    }

    private static function text(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }
}
