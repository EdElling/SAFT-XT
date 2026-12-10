<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\MenusStep;
use App\Apps\Definition\DefinitionParts;
use App\Models\App;
use App\Models\Menu;
use App\Navigation\MenuTree;
use App\Support\IconCatalog;

/**
 * Profil des Assistenten · Gestalten im Schritt „Menüs“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 3, Nr. 71): Der Assistent
 * ordnet die Menüs der App: neue Gruppen, verschieben, umsortieren, umbenennen, Symbol. Den heutigen Menübaum der App
 * bekommt er im Wissensblock; aus dem Fachkonzept baut er nichts ungefragt um (Nr. 71, Punkt 8).
 */
final class AppMenusProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.menus', [], app()->getLocale());

        return implode("\n", [
            self::frame('menus'),
            '',
            'In this step you arrange the menus of the app: create new groups in the app, move entries of the app to another',
            'group, change their order, rename them and change their icon. You cannot deactivate or delete entries, change',
            'their target or the permission they need, rename or re-icon system menus (kind "system"), or touch menus of',
            'other apps; for these say that the menu editor does it. The menu tree of the app is in the context.',
            '',
            'Tools: "menu_set" sets ONE entry of the draft: with "entry" (the path of an existing entry, exactly as in the',
            'context) it changes that entry; without "entry" it creates a new group with "label" and "parent". "parent" is',
            'the path of an entry of the app or the label of a new group of the draft; "position" is the place among the',
            'entries of the group (1 = first); "icon" is a short icon name from the context. Calling menu_set again for the',
            'same entry or group replaces it. "menu_remove" removes one from the draft; "design_check" checks the draft;',
            '"propose_design" proposes the checked draft to the person; "ask_user" asks one question.',
            '',
            'Rules:',
            '1. Change only what the person asks for. When the person asks in general how the menus should look, suggest a',
            '   structure (from the business concept and the tables) with ask_user and let the person choose; change',
            '   nothing before.',
            '2. Menus have at most '.MenuTree::MAX_DEPTH.' levels. A new group must get at least one entry. Labels are short,',
            '   unique among their siblings, in the language of the person.',
            '3. At most '.MenusStep::MAX_ITEMS.' entries per proposal. Moving an entry changes where people find it; the',
            '   person sees it marked in the plan.',
            '4. When design_check reports no problems, call propose_design, then answer in two or three sentences what changes',
            '   and that the button "'.$button.'" on the page applies it. Name the button exactly so.',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    protected function stepKnowledge(App $app, AgentContext $context): string
    {
        return 'Menu tree of the app now (JSON; path = labels from the top, joined with " › "):'."\n"
            .json_encode(self::menuTree($app), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\n\nIcons (short names): ".implode(', ', IconCatalog::assistantNames());
    }

    protected function draftText(array $items): string
    {
        if ($items === []) {
            return 'The draft has no menu changes yet.';
        }

        return 'Menu changes in the draft now (JSON):'."\n".json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return list<array<string, mixed>> Einträge der App: Pfad, Bezeichnung, Art, Ziel, Position, Symbol */
    public static function menuTree(App $app): array
    {
        $parts = app(DefinitionParts::class);
        $locale = app()->getLocale();

        return Menu::query()->where('app_id', $app->id)->orderBy('sort_order')->get()
            ->map(static function (Menu $menu) use ($parts, $locale): array {
                $part = $parts->menu($menu);
                $target = (array) $part['target'];

                return array_filter([
                    'path' => $part['path'],
                    'label' => $menu->displayTexts()[$locale] ?? null,
                    'kind' => $menu->system_key !== null ? 'system' : (string) ($target['type'] ?? 'group'),
                    'target' => $target['table'] ?? $target['report'] ?? $target['route'] ?? $target['url'] ?? null,
                    'sort_order' => $part['sort_order'],
                    'icon' => is_string($part['icon']) && str_starts_with($part['icon'], IconCatalog::ASSISTANT_PREFIX) ? substr($part['icon'], strlen(IconCatalog::ASSISTANT_PREFIX)) : $part['icon'],
                    'active' => $part['is_active'] ? null : false,
                ], static fn (mixed $v): bool => $v !== null && $v !== '');
            })->sortBy('path')->values()->all();
    }
}
