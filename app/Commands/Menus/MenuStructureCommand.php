<?php

declare(strict_types=1);

namespace App\Commands\Menus;

use App\Apps\AppPermissions;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Exceptions\BusinessRuleException;
use App\Models\Menu;
use App\Navigation\MenuSort;
use App\Support\Translations;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Gemeinsames der Strukturbefehle für Menüeinträge (`menu.create`, `menu.update`; B-142 P4.4, ARCHITECTURE Nr. 94).
 * Geschrieben wird wie im Menü-Formular (MenuForm::normalize(), Model mit Änderungsprotokoll), einsortiert wie in „App
 * gestalten“ (MenuSort). Nur Einträge der eigenen App, höchstens drei Ebenen, keine Systemmenüs ohne App.
 *
 * Menüs wirken für alle: Ein persönlicher Lauf und ein Lauf aus dem Assistenten (Modus Daten, Nr. 51) dürfen sie nicht
 * ändern. Mit deklarierter Wirkung prüft die Freigabe die Rechte *Menüs: anlegen* bzw. *ändern* der App; die Person
 * braucht sie selbst.
 */
abstract readonly class MenuStructureCommand implements Command
{
    public function effect(): Effect
    {
        return Effect::Structure;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    /**
     * @throws AuthorizationException
     * @throws BusinessRuleException mit Code commands.personal_structure
     */
    protected function authorizeFor(string $ability, ?string $target, CommandContext $context): void
    {
        if ($context->declared()) {
            if (! $context->effect?->covers($this->key(), $target)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => $target ?? '–']));
            }

            return;
        }

        if ($context->personal()) {
            throw new BusinessRuleException(__('commands.errors.personal_menu'), 'commands.personal_structure');
        }

        $user = $context->user;

        if ($user === null || ! AppPermissions::can($user, 'menus.'.$ability, $context->appId)) {
            throw new AuthorizationException(__('commands.errors.menu_forbidden'));
        }
    }

    /**
     * Gruppe der App per Schlüssel (ein Eintrag ohne Ziel).
     *
     * @throws BusinessRuleException mit Code commands.menu_parent
     */
    protected function group(string $key, CommandContext $context): Menu
    {
        $menu = Menu::query()->keyed($key)->where('app_id', $context->appId)->whereNull('route')->whereNull('url')->first();

        return $menu ?? throw new BusinessRuleException(__('commands.errors.menu_parent', ['menu' => $key]), 'commands.menu_parent');
    }

    /**
     * Unter $parent ist noch eine Ebene frei (höchstens drei)?
     *
     * @throws BusinessRuleException mit Code commands.menu_depth
     */
    protected function assertDepth(Menu $parent, int $levels = 1): void
    {
        if (MenuSort::depth($parent->id) + $levels > MenuSort::MAX_DEPTH) {
            throw new BusinessRuleException(__('commands.errors.menu_depth', ['max' => MenuSort::MAX_DEPTH]), 'commands.menu_depth');
        }
    }

    /**
     * Bezeichnung als Text (setzt die aktuelle Sprache, andere bleiben) oder je Sprache (wie im Formular); so schreibt
     * sie das Model (HasTranslatedAttributes, Nr. 36). Leer = null.
     *
     * @return array<string, string>|string|null
     */
    protected static function labelText(mixed $label): array|string|null
    {
        if (! is_array($label)) {
            $text = mb_substr(trim((string) $label), 0, 255);

            return $text === '' ? null : $text;
        }

        $texts = Translations::clean($label);

        return $texts === [] ? null : $texts;
    }

    /** Angezeigte Bezeichnung für Ausgabe und Satz. */
    protected static function shown(mixed $label): string
    {
        if (! is_array($label)) {
            return trim((string) $label);
        }

        return (string) ($label[app()->getLocale()] ?? reset($label) ?: '');
    }
}
