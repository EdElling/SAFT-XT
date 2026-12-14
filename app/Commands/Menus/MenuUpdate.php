<?php

declare(strict_types=1);

namespace App\Commands\Menus;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Models\Menu;
use App\Navigation\MenuSort;

/**
 * `menu.update` (B-142 P4.4, Nr. 94): einen Menüeintrag der App umbenennen, sein Symbol ändern, ihn in eine andere
 * Gruppe der App verschieben oder umsortieren. Ziel und Recht bleiben (wie „App gestalten“, Nr. 71, Punkt 6). Nicht
 * zurücknehmbar, darum heikel (Frage 13).
 *
 * Wirkung für die Freigabe: `menu.update` auf den Schlüssel des Eintrags.
 */
final readonly class MenuUpdate extends MenuStructureCommand
{
    public const string KEY = 'menu.update';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.menu.update.label');
    }

    public function describe(array $input): string
    {
        $menu = Menu::query()->keyed((string) $input['menu'])->first();

        return __('commands.menu.update.describe', ['menu' => $menu === null ? (string) $input['menu'] : (string) $menu->getTranslation('label', app()->getLocale())]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['menu'], 'additionalProperties' => false,
            'properties' => [
                'menu' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel eines Eintrags der App'],
                'label' => ['type' => ['string', 'object'], 'description' => 'neue Bezeichnung als Text oder je Sprache'],
                'parent' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Gruppe der App'],
                'icon' => ['type' => 'string', 'maxLength' => 100],
                'position' => ['type' => 'integer', 'minimum' => 1, 'description' => '1 = zuerst'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['menu', 'label', 'changed'], 'additionalProperties' => false,
            'properties' => [
                'menu' => ['type' => 'string', 'x-data-level' => 0],
                'label' => ['type' => 'string', 'x-data-level' => 0],
                'changed' => ['type' => 'array', 'x-data-level' => 0, 'items' => ['type' => 'string', 'x-data-level' => 0]],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $this->authorizeFor('update', $this->menu((string) $input['menu'], $context)->uuid, $context);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $menu = $this->menu((string) $input['menu'], $context);
        $changed = [];

        if (isset($input['label'])) {
            $label = self::labelText($input['label']);

            if ($label === null) {
                throw new BusinessRuleException(__('commands.errors.menu_label'), 'commands.menu_label');
            }

            $menu->label = $label;
            $changed[] = 'label';
        }

        if (isset($input['icon'])) {
            $menu->icon = (string) $input['icon'];
            $changed[] = 'icon';
        }

        if (isset($input['parent'])) {
            $parent = $this->group((string) $input['parent'], $context);

            if ($parent->id === $menu->id || $this->isBelow($parent, $menu)) {
                throw new BusinessRuleException(__('commands.errors.menu_cycle'), 'commands.menu_parent');
            }

            $this->assertDepth($parent, 1 + $this->height($menu));
            $menu->parent_id = $parent->id;
            $changed[] = 'parent';
        }

        if (isset($input['parent']) || isset($input['position'])) {
            if (! $context->trial) {
                MenuSort::place($menu, isset($input['position']) ? (int) $input['position'] : null);
            }

            $changed[] = 'position';
        }

        if (! $context->trial) {
            $menu->save();
        }

        return new CommandResult(['menu' => $menu->uuid, 'label' => (string) $menu->getTranslation('label', app()->getLocale()), 'changed' => array_values(array_unique($changed))]);
    }

    /**
     * Eintrag der App per Schlüssel (keine Systemmenüs ohne App).
     *
     * @throws BusinessRuleException mit Code commands.unknown_menu
     */
    private function menu(string $key, CommandContext $context): Menu
    {
        $menu = Menu::query()->keyed($key)->where('app_id', $context->appId)->first();

        return $menu ?? throw new BusinessRuleException(__('commands.errors.unknown_menu', ['menu' => $key]), 'commands.unknown_menu');
    }

    /** Liegt $candidate unter $menu? */
    private function isBelow(Menu $candidate, Menu $menu): bool
    {
        for ($id = $candidate->parent_id, $guard = 0; $id !== null && $guard < 10; $guard++) {
            if ($id === $menu->id) {
                return true;
            }

            $parent = Menu::query()->whereKey($id)->value('parent_id');
            $id = $parent === null ? null : (int) $parent;
        }

        return false;
    }

    /** Ebenen unter einem Eintrag (0 = keine Kinder). */
    private function height(Menu $menu, int $guard = 0): int
    {
        $children = Menu::query()->where('parent_id', $menu->id)->get();

        return $children->isEmpty() || $guard > 5 ? 0 : 1 + $children->max(fn (Menu $child): int => $this->height($child, $guard + 1));
    }
}
