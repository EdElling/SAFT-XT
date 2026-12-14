<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Models\Menu;

/**
 * Einsortieren eines Menüeintrags unter seine Geschwister (ARCHITECTURE Nr. 71, Punkt 6; B-142 P4.4, Nr. 94): Die Zahl
 * liegt in einer Lücke zwischen den Nachbarn; nur wenn keine frei ist, werden die Geschwister neu nummeriert (10, 20, …).
 * Gemeinsam für „App gestalten“ (Schritt Menüs, auf der Definition) und die Befehle `menu.create`/`menu.update` (auf den
 * Einträgen in der Datenbank).
 */
final class MenuSort
{
    /** Höchstens so viele Ebenen (Nr. 71, Punkt 6). */
    public const int MAX_DEPTH = 3;

    /** Zahl zwischen zwei Nachbarn; null = keine Lücke, neu nummerieren. */
    public static function between(?int $before, ?int $after): ?int
    {
        return match (true) {
            $before === null && $after === null => 10,
            $after === null => $before + 10,
            $before === null => $after - 10,
            $after - $before > 1 => intdiv($before + $after, 2),
            default => null,
        };
    }

    /**
     * Eintrag in der Datenbank unter $parentId einordnen: an Position (1 = zuerst) oder ans Ende. Speichert die
     * Geschwister nur, wenn neu nummeriert werden muss.
     */
    public static function place(Menu $menu, ?int $position): void
    {
        $siblings = Menu::query()
            ->where('parent_id', $menu->parent_id)
            ->when($menu->exists, static fn ($q) => $q->whereKeyNot($menu->getKey()))
            ->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $position === null ? $siblings->count() : max(0, min($position - 1, $siblings->count()));
        $before = $index > 0 ? (int) $siblings[$index - 1]->sort_order : null;
        $after = $index < $siblings->count() ? (int) $siblings[$index]->sort_order : null;
        $sort = self::between($before, $after);

        if ($sort !== null) {
            $menu->sort_order = $sort;

            return;
        }

        $ordered = $siblings->all();
        array_splice($ordered, $index, 0, [$menu]);

        foreach ($ordered as $i => $sibling) {
            $sibling->sort_order = ($i + 1) * 10;

            if ($sibling !== $menu) {
                $sibling->save();
            }
        }
    }

    /** Ebene eines Eintrags in der Datenbank (1 = oberste). */
    public static function depth(?int $menuId): int
    {
        $depth = 0;

        for ($id = $menuId; $id !== null && $depth < 10; $depth++) {
            $parent = Menu::query()->whereKey($id)->value('parent_id');
            $id = $parent === null ? null : (int) $parent;
        }

        return $depth;
    }
}
