<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Models\Menu;
use Illuminate\Support\Facades\DB;

/** Menüvorschläge eines Plugins übernehmen (Seite „Plugins“). */
final class PluginMenus
{
    /** @return list<MenuSuggestion> Vorschläge, zu deren Route es noch keinen Menüeintrag gibt */
    public function missing(SaftPlugin $plugin): array
    {
        $existing = Menu::query()->whereIn('route', array_map(static fn (MenuSuggestion $s): string => $s->route, $plugin->menuSuggestions()))->pluck('route')->all();

        return array_values(array_filter($plugin->menuSuggestions(), static fn (MenuSuggestion $s): bool => ! in_array($s->route, $existing, true)));
    }

    /** Legt die fehlenden Einträge an (bei Bedarf auch die Gruppe) und liefert ihre Anzahl. */
    public function adopt(SaftPlugin $plugin): int
    {
        return DB::transaction(function () use ($plugin): int {
            $missing = $this->missing($plugin);

            foreach ($missing as $suggestion) {
                $parent = $this->byKey($suggestion->groupKey, null) ?? ($suggestion->group === null ? null : $this->group($suggestion->group));

                if ($parent !== null) {
                    $parent = $this->byKey($suggestion->subgroupKey, $parent) ?? ($suggestion->subgroup === null ? $parent : $this->subgroup($parent, $suggestion->subgroup));
                }

                Menu::create([
                    'parent_id' => $parent?->id,
                    'label' => $suggestion->label,
                    'route' => $suggestion->route,
                    'icon' => $suggestion->icon,
                    'permission_name' => $suggestion->permission,
                    'sort_order' => $suggestion->sortOrder,
                    'is_active' => true,
                ]);
            }

            return count($missing);
        });
    }

    /**
     * Gruppe über die Kennung eines Systemmenüs (groupKey bzw. subgroupKey, API 1.14): auf der obersten Ebene bzw. in
     * der Gruppe, ohne eigenes Ziel. Null, wenn keine Kennung genannt ist oder es das Menü hier nicht gibt.
     */
    private function byKey(?string $key, ?Menu $parent): ?Menu
    {
        if (blank($key)) {
            return null;
        }

        return Menu::query()->where('system_key', $key)->where('parent_id', $parent?->id)->whereNull('route')->whereNull('url')->orderBy('sort_order')->first();
    }

    /**
     * Untermenü einer Gruppe (dritte Ebene): ohne eigenes Ziel; Filament öffnet beim Klick die erste Seite darin.
     * Gefunden über eine übereinstimmende Bezeichnung in irgendeiner Sprache (Menu::matchesLabel), auch bei Systemmenüs
     * über ihren Text aus lang/.
     *
     * @param  array<string, string>  $label
     */
    private function subgroup(Menu $group, array $label): Menu
    {
        $subgroup = Menu::query()->where('parent_id', $group->id)->whereNull('route')->whereNull('url')->orderBy('sort_order')->get()
            ->first(static fn (Menu $m): bool => $m->matchesLabel($label));

        return $subgroup ?? Menu::create([
            'parent_id' => $group->id,
            'label' => $label,
            'sort_order' => (int) Menu::query()->where('parent_id', $group->id)->max('sort_order') + 10,
            'is_active' => true,
        ]);
    }

    /** @param  array<string, string>  $label */
    private function group(array $label): Menu
    {
        $group = Menu::query()->whereNull('parent_id')->whereNull('route')->whereNull('url')->orderBy('sort_order')->get()
            ->first(static fn (Menu $m): bool => $m->matchesLabel($label));

        return $group ?? Menu::create([
            'parent_id' => null,
            'label' => $label,
            'sort_order' => (int) Menu::query()->whereNull('parent_id')->where('sort_order', '<', 800)->max('sort_order') + 10,
            'is_active' => true,
        ]);
    }
}
