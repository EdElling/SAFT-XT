<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\AppPermissions;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Models\App;
use App\Models\User;
use App\Navigation\MenuTree;
use App\Support\IconCatalog;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Schritt „Menüs“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 3, Nr. 71): neue Gruppen in der App anlegen, vorhandene
 * Einträge der App verschieben (anderes Elternmenü), umsortieren, umbenennen und ihr Symbol ändern. Nicht: deaktivieren,
 * löschen, Ziel oder Recht ändern, Systemmenüs umbenennen, Einträge anderer Apps.
 *
 * Ein Eintrag des Entwurfs ist `{entry, label, parent, position, icon}`: `entry` ist der heutige Pfad eines Eintrags
 * (ändern) oder leer (neue Gruppe); `parent` ist der heutige Pfad eines Eintrags der App oder die Bezeichnung einer neuen
 * Gruppe des Entwurfs. Gerechnet wird über die Schlüssel der Einträge; danach bekommen alle betroffenen Einträge, ihre
 * Elternangaben und die ausgeblendeten Menüs der Rollen die neuen Pfade, damit die Definition in sich stimmt.
 */
final class MenusStep implements DesignStep
{
    public const string KEY = 'menus';

    /** Höchstens so viele Einträge je Vorschlag. */
    public const int MAX_ITEMS = 20;

    /** Eigenschaften, die dieser Schritt an vorhandenen Einträgen ändern darf. */
    private const array CHANGEABLE = ['label', 'icon', 'parent', 'sort_order'];

    public function key(): string
    {
        return self::KEY;
    }

    public function permission(): string
    {
        return 'menus.update';
    }

    public function merge(array $definition, array $items, App $app, User $user): array
    {
        if ($items === []) {
            return ['definition' => $definition, 'problems' => [__('app_design.menus.errors.empty')]];
        }

        $problems = [];

        if (count($items) > self::MAX_ITEMS) {
            $problems[] = __('app_design.menus.errors.too_many', ['max' => self::MAX_ITEMS]);
        }

        /** @var array<string, array<string, mixed>> $nodes Einträge der App nach Schlüssel */
        $nodes = [];
        $byPath = [];

        foreach ((array) ($definition['menus'] ?? []) as $menu) {
            $nodes[(string) $menu['key']] = $menu;
            $byPath[(string) $menu['path']] = (string) $menu['key'];
        }

        // Elterngruppe je Eintrag als Schlüssel (in der App) oder Pfad (ausserhalb), Name im Pfad als „segment“.
        foreach ($nodes as $key => $menu) {
            $parent = $menu['parent'] ?? null;
            $inApp = $parent !== null && isset($byPath[$parent]);
            $nodes[$key]['parent_key'] = $inApp ? $byPath[$parent] : null;
            $nodes[$key]['outside'] = $inApp ? null : $parent;
            $nodes[$key]['segment'] = $parent === null ? (string) $menu['path'] : Str::after((string) $menu['path'], $parent.' › ');
            $nodes[$key]['old_path'] = (string) $menu['path'];
        }

        $roots = array_keys(array_filter($nodes, static fn (array $n): bool => $n['parent_key'] === null));
        $original = $nodes;
        $groups = [];

        // Neue Gruppen vorab: ein Eintrag darf in eine Gruppe, die erst weiter hinten im Entwurf steht. Ihr Schlüssel
        // entsteht aus App und Bezeichnung und ist bei jedem Prüfen desselben Entwurfs gleich.
        foreach ($items as $item) {
            $label = trim((string) ($item['label'] ?? ''));

            if (blank($item['entry'] ?? null) && $label !== '') {
                $groups[mb_strtolower($label)] ??= Uuid::uuid5(Uuid::NAMESPACE_URL, 'saft-app:'.$app->uuid.':menu-group:'.mb_strtolower(trim((string) ($item['parent'] ?? ''))).':'.mb_strtolower($label))->toString();
            }
        }

        $seen = [];
        $changed = [];
        $created = [];

        foreach ($items as $item) {
            $entry = trim((string) ($item['entry'] ?? ''));
            $label = trim((string) ($item['label'] ?? ''));
            $name = $entry !== '' ? $entry : ($label !== '' ? $label : '?');

            if ($entry === '') {
                if ($label === '' || filled($item['parent'] ?? null) === false) {
                    $problems[] = __('app_design.menus.errors.group_incomplete', ['menu' => $name]);

                    continue;
                }

                if (! AppPermissions::can($user, 'menus.create', $app->id)) {
                    $problems[] = __('app_design.menus.errors.no_create', ['menu' => $label]);

                    continue;
                }

                if (isset($seen[mb_strtolower($label)])) {
                    $problems[] = __('app_design.menus.errors.duplicate_group', ['menu' => $label]);

                    continue;
                }

                $seen[mb_strtolower($label)] = true;
                $key = $groups[mb_strtolower($label)];

                // Dieselbe Gruppe gibt es schon (früher mit diesem Schritt angelegt).
                if (isset($nodes[$key])) {
                    $problems[] = __('app_design.menus.errors.duplicate', ['menu' => $label]);

                    continue;
                }
                $nodes[$key] = [
                    'key' => $key, 'label' => [app()->getLocale() => $label], 'icon' => 'heroicon-o-folder', 'permission_name' => null,
                    'sort_order' => 0, 'is_active' => true, 'target' => ['type' => 'group'],
                    'parent_key' => null, 'outside' => null, 'segment' => $label, 'old_path' => null,
                ];
                $created[] = $key;
            } else {
                $key = $byPath[$entry] ?? null;

                if ($key === null) {
                    $problems[] = __('app_design.menus.errors.unknown', ['menu' => $entry]);

                    continue;
                }
            }

            $node = $nodes[$key];

            if ($label !== '' && $node['old_path'] !== null && $label !== $node['segment']) {
                if (filled($node['system_key'] ?? null)) {
                    $problems[] = __('app_design.menus.errors.system_rename', ['menu' => $name]);
                } elseif (mb_strlen($label) > 100) {
                    $problems[] = __('app_design.menus.errors.label', ['menu' => $name]);
                } else {
                    $nodes[$key]['label'] = [app()->getLocale() => $label];
                    $nodes[$key]['segment'] = $label;
                }
            }

            if (filled($item['icon'] ?? null)) {
                $icon = IconCatalog::fromAssistant(Str::after((string) $item['icon'], IconCatalog::ASSISTANT_PREFIX));

                if ($icon === null) {
                    $problems[] = __('app_design.menus.errors.icon', ['menu' => $name, 'icon' => (string) $item['icon']]);
                } elseif (filled($node['system_key'] ?? null)) {
                    $problems[] = __('app_design.menus.errors.system_rename', ['menu' => $name]);
                } else {
                    $nodes[$key]['icon'] = $icon;
                }
            }

            $parentKey = $nodes[$key]['parent_key'];
            $moved = false;

            if (filled($item['parent'] ?? null) && trim((string) $item['parent']) !== ($node['parent'] ?? null)) {
                $parent = trim((string) $item['parent']);
                $parentKey = $byPath[$parent] ?? $groups[mb_strtolower($parent)] ?? null;

                if ($parentKey === null || $parentKey === $key) {
                    $problems[] = __('app_design.menus.errors.parent', ['menu' => $name, 'parent' => $parent]);

                    continue;
                }

                if (in_array($key, $roots, true) && $node['old_path'] !== null) {
                    $problems[] = __('app_design.menus.errors.root', ['menu' => $name]);

                    continue;
                }

                $moved = $parentKey !== $nodes[$key]['parent_key'];
                $nodes[$key]['parent_key'] = $parentKey;
                $nodes[$key]['outside'] = null;
            }

            if ($moved || filled($item['position'] ?? null)) {
                $nodes = $this->place($nodes, $key, $parentKey, filled($item['position'] ?? null) ? max(1, (int) $item['position']) : null);
            }

            $changed[] = $key;
        }

        if ($problems !== []) {
            return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
        }

        // Pfade über die Schlüssel neu rechnen; dabei Zyklen, Tiefe und gleichnamige Geschwister prüfen.
        $paths = [];
        $depths = [];

        foreach (array_keys($nodes) as $key) {
            $chain = [];

            for ($current = $key; $current !== null; $current = $nodes[$current]['parent_key']) {
                if (in_array($current, $chain, true)) {
                    $problems[] = __('app_design.menus.errors.cycle', ['menu' => (string) $nodes[$key]['segment']]);

                    continue 2;
                }

                $chain[] = $current;
            }

            $top = $nodes[end($chain)];
            $segments = array_map(static fn (string $k): string => (string) $nodes[$k]['segment'], array_reverse($chain));
            $prefix = $top['outside'] === null ? [] : [(string) $top['outside']];
            $paths[$key] = implode(' › ', [...$prefix, ...$segments]);
            $depths[$key] = ($top['outside'] === null ? 0 : substr_count((string) $top['outside'], ' › ') + 1) + count($chain);
        }

        foreach ($nodes as $key => $node) {
            if (isset($depths[$key]) && $depths[$key] > MenuTree::MAX_DEPTH && ($depths[$key] > $this->depthOf($original, $key))) {
                $problems[] = __('app_design.menus.errors.depth', ['menu' => (string) $node['segment'], 'max' => MenuTree::MAX_DEPTH]);
            }
        }

        $siblings = [];

        foreach ($nodes as $key => $node) {
            $name = mb_strtolower((string) $node['segment']);
            $group = (string) ($node['parent_key'] ?? 'outside:'.$node['outside']);

            if (isset($siblings[$group][$name]) && (in_array($key, $changed, true) || in_array($siblings[$group][$name], $changed, true))) {
                $problems[] = __('app_design.menus.errors.duplicate', ['menu' => (string) $node['segment']]);
            }

            $siblings[$group][$name] = $key;
        }

        foreach ($created as $key) {
            if (! collect($nodes)->contains(static fn (array $n): bool => $n['parent_key'] === $key)) {
                $problems[] = __('app_design.menus.errors.empty_group', ['menu' => (string) $nodes[$key]['segment']]);
            }
        }

        if ($problems !== []) {
            return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
        }

        $renamed = [];
        $menus = [];

        foreach ($nodes as $key => $node) {
            if ($node['old_path'] !== null) {
                $renamed[$node['old_path']] = $paths[$key];
            }

            $menus[] = [
                ...array_diff_key($node, array_flip(['parent_key', 'outside', 'segment', 'old_path'])),
                'path' => $paths[$key],
                'parent' => $node['parent_key'] === null ? $node['outside'] : $paths[$node['parent_key']],
            ];
        }

        // Ausgeblendete Menüs der Rollen zeigen auf dieselben Einträge (der Änderungsplan vergleicht sie über Schlüssel).
        $definition['roles'] = array_map(static fn (array $role): array => [...$role, 'hidden_menus' => array_values(array_map(
            static fn (mixed $path): mixed => $renamed[(string) $path] ?? $path,
            (array) ($role['hidden_menus'] ?? []),
        ))], (array) ($definition['roles'] ?? []));
        $definition['menus'] = $menus;

        return ['definition' => $definition, 'problems' => []];
    }

    public function allows(ChangeStep $step): bool
    {
        if ($step->kind !== 'menu') {
            return false;
        }

        if ($step->action === ChangeStep::CREATE) {
            return ($step->target['target']['type'] ?? null) === 'group' && blank($step->target['permission_name'] ?? null) && blank($step->target['system_key'] ?? null);
        }

        return $step->action === ChangeStep::UPDATE
            && collect($step->changes)->every(static fn (array $change): bool => in_array($change['attr'], self::CHANGEABLE, true));
    }

    public function authorize(ChangePlan $plan, App $app, User $user): void {}

    public function summary(array $items): string
    {
        return trans_choice('app_design.lines.menus', count($items), ['count' => count($items)]);
    }

    /**
     * Menübaum für die Vorschau der Seite, eingerückt in Menüreihenfolge. Mit $before markiert: neu, verschoben,
     * umbenannt, neu einsortiert, anderes Symbol (Vergleich über die Schlüssel).
     *
     * @param  list<array<string, mixed>>  $menus
     * @param  list<array<string, mixed>>|null  $before
     * @return list<array{key: string, label: string, depth: int, kind: string, marks: list<string>}>
     */
    public static function rows(array $menus, ?array $before = null): array
    {
        $locale = app()->getLocale();
        $paths = array_column($menus, null, 'path');
        $children = [];

        foreach ($menus as $menu) {
            $parent = $menu['parent'] ?? null;
            $children[$parent !== null && isset($paths[$parent]) ? $parent : ''][] = $menu;
        }

        $oldKeys = array_column($before ?? [], 'key', 'path');
        $old = $before === null ? null : array_column(array_map(static fn (array $m): array => [
            ...$m, 'parent_key' => ($m['parent'] ?? null) === null ? null : ($oldKeys[$m['parent']] ?? $m['parent']),
        ], $before), null, 'key');
        $keys = array_column($menus, 'key', 'path');
        $rows = [];

        $walk = static function (string $parent, int $depth) use (&$walk, &$rows, $children, $old, $keys, $locale): void {
            $list = $children[$parent] ?? [];
            usort($list, static fn (array $a, array $b): int => [(int) ($a['sort_order'] ?? 0), (string) $a['path']] <=> [(int) ($b['sort_order'] ?? 0), (string) $b['path']]);

            foreach ($list as $menu) {
                $label = (array) ($menu['label'] ?? []);
                $marks = [];

                if ($old !== null) {
                    $was = $old[(string) $menu['key']] ?? null;
                    $parentKey = ($menu['parent'] ?? null) === null ? null : ($keys[$menu['parent']] ?? $menu['parent']);
                    $marks = $was === null ? ['new'] : array_keys(array_filter([
                        'moved' => $was['parent_key'] !== $parentKey,
                        'renamed' => ($was['label'] ?? null) != ($menu['label'] ?? null),
                        'sorted' => (int) ($was['sort_order'] ?? 0) !== (int) ($menu['sort_order'] ?? 0),
                        'icon' => ($was['icon'] ?? null) !== ($menu['icon'] ?? null),
                    ]));
                }

                $rows[] = [
                    'key' => (string) $menu['key'],
                    'label' => (string) ($label[$locale] ?? reset($label) ?: $menu['path']),
                    'depth' => $depth,
                    'kind' => filled($menu['system_key'] ?? null) ? 'system' : (string) (($menu['target'] ?? [])['type'] ?? 'group'),
                    'marks' => $marks,
                ];
                $walk((string) $menu['path'], $depth + 1);
            }
        };
        $walk('', 0);

        return $rows;
    }

    /**
     * Eintrag unter seinen Geschwistern einordnen: an Position (1 = zuerst) oder ans Ende. Die Zahl liegt zwischen den
     * Nachbarn; nur wenn keine Lücke frei ist, werden die Geschwister neu nummeriert (10, 20, …).
     *
     * @param  array<string, array<string, mixed>>  $nodes
     * @return array<string, array<string, mixed>>
     */
    private function place(array $nodes, string $key, ?string $parentKey, ?int $position): array
    {
        $siblings = collect($nodes)
            ->filter(static fn (array $n, string $k): bool => $k !== $key && $n['parent_key'] === $parentKey && ($parentKey !== null || $n['outside'] === $nodes[$key]['outside']))
            ->sortBy('sort_order')->keys()->values()->all();
        $index = $position === null ? count($siblings) : min($position - 1, count($siblings));
        $before = $index > 0 ? (int) $nodes[$siblings[$index - 1]]['sort_order'] : null;
        $after = $index < count($siblings) ? (int) $nodes[$siblings[$index]]['sort_order'] : null;

        $sort = match (true) {
            $before === null && $after === null => 10,
            $after === null => $before + 10,
            $before === null => $after - 10,
            $after - $before > 1 => intdiv($before + $after, 2),
            default => null,
        };

        if ($sort !== null) {
            $nodes[$key]['sort_order'] = $sort;

            return $nodes;
        }

        array_splice($siblings, $index, 0, [$key]);

        foreach ($siblings as $i => $sibling) {
            $nodes[$sibling]['sort_order'] = ($i + 1) * 10;
        }

        return $nodes;
    }

    /**
     * Tiefe eines Eintrags heute (bestehende, zu tiefe Einträge sperren den Schritt nicht).
     *
     * @param  array<string, array<string, mixed>>  $nodes
     */
    private function depthOf(array $nodes, string $key): int
    {
        if (! isset($nodes[$key])) {
            return 0;
        }

        $depth = 0;

        for ($current = $key; $current !== null && $depth < 10; $current = $nodes[$current]['parent_key']) {
            $depth++;
            $top = $nodes[$current];
        }

        return $depth + (($top['outside'] ?? null) === null ? 0 : substr_count((string) $top['outside'], ' › ') + 1);
    }
}
