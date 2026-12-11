<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\Formula\Printer;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;

/**
 * Der gespeicherte Baum einer Einschränkung (B-020 Z2a-f): Felder über ihre ID, kein Formeltext. Knoten:
 *
 *   Bezug       ['field_id' => 12] · ['system' => 'created_by'] · mit Pfad ['path_ids' => [Verknüpfungen …], 'field_id' | 'system' => …]
 *   Wert        ['num' => '5'] · ['str' => 'offen'] · ['call' => 'user']
 *               ['me' => ['table_id' => 7, 'user_field_id' => 58, 'explicit' => bool, 'field_id' => 12]] (Z4; ohne
 *               field_id der Datensatz selbst, explicit: Benutzer-Feld als zweiter Wert genannt)
 *   Bedingung   ['op' => '=', 'left' => Bezug, 'right' => Wert] · ['op' => 'and'|'or', 'left' => …, 'right' => …]
 *               ['call' => 'isblank', 'args' => [Bezug]] · Bezug auf ein Ja/Nein-Feld allein
 *               ['master_id' => 12] · ['exists' => ['table_id' => 7, 'via_id' => 58, 'explicit' => bool, 'cond' => Bedingung]]
 *               (notexists() nur in der Auswahl: dazu 'negated' => true)
 *               ['role_id' => 5] (has_role('Name'), Z4)
 *
 * Umbenennen kostet nichts; den Text erzeugt print() über den Printer.
 */
final class RowFilterTree
{
    /**
     * Jeden Knoten besuchen (auch in exists()).
     *
     * @param  array<string, mixed>  $tree
     * @param  callable(array<string, mixed>): void  $visit
     */
    public static function walk(array $tree, callable $visit): void
    {
        $visit($tree);

        foreach (['left', 'right'] as $key) {
            if (is_array($tree[$key] ?? null)) {
                self::walk($tree[$key], $visit);
            }
        }

        foreach ((array) ($tree['args'] ?? []) as $arg) {
            if (is_array($arg)) {
                self::walk($arg, $visit);
            }
        }

        if (is_array($tree['exists']['cond'] ?? null)) {
            self::walk($tree['exists']['cond'], $visit);
        }
    }

    /**
     * Nennt der Baum `user()` oder `me()` (hängt an der Person, Z4), auch in exists()? master() folgt erst RowAccess
     * (B-198).
     *
     * @param  array<string, mixed>  $tree
     */
    public static function usesUser(array $tree): bool
    {
        $found = false;
        self::walk($tree, static function (array $node) use (&$found): void {
            $found = $found || ($node['call'] ?? null) === 'user' || isset($node['me']);
        });

        return $found;
    }

    /**
     * Alle Felder, die der Baum nennt: Felder, Verknüpfungen in Pfaden, master() und die Verknüpfung von exists().
     *
     * @param  array<string, mixed>  $tree
     * @return list<int>
     */
    public static function fieldIds(array $tree): array
    {
        $ids = [];
        self::walk($tree, static function (array $node) use (&$ids): void {
            foreach ((array) ($node['path_ids'] ?? []) as $id) {
                $ids[] = (int) $id;
            }

            foreach (['field_id', 'master_id'] as $key) {
                if (isset($node[$key])) {
                    $ids[] = (int) $node[$key];
                }
            }

            if (isset($node['exists']['via_id'])) {
                $ids[] = (int) $node['exists']['via_id'];
            }

            foreach (['user_field_id', 'field_id'] as $key) {
                if (isset($node['me'][$key])) {
                    $ids[] = (int) $node['me'][$key];
                }
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * Rollen aus has_role() (Z4).
     *
     * @param  array<string, mixed>  $tree
     * @return list<int>
     */
    public static function roleIds(array $tree): array
    {
        $ids = [];
        self::walk($tree, static function (array $node) use (&$ids): void {
            if (isset($node['role_id'])) {
                $ids[] = (int) $node['role_id'];
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * Kind-Tabellen aus exists() und Tabellen aus me().
     *
     * @param  array<string, mixed>  $tree
     * @return list<int>
     */
    public static function tableIds(array $tree): array
    {
        $ids = [];
        self::walk($tree, static function (array $node) use (&$ids): void {
            foreach (['exists', 'me'] as $key) {
                if (isset($node[$key]['table_id'])) {
                    $ids[] = (int) $node[$key]['table_id'];
                }
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * Verknüpfungen aus master().
     *
     * @param  array<string, mixed>  $tree
     * @return list<int>
     */
    public static function masterIds(array $tree): array
    {
        $ids = [];
        self::walk($tree, static function (array $node) use (&$ids): void {
            if (isset($node['master_id'])) {
                $ids[] = (int) $node['master_id'];
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * Formeltext des Baums; ein nicht mehr vorhandenes Feld erscheint als „#ID“.
     *
     * @param  array<string, mixed>  $tree
     */
    public static function print(array $tree): string
    {
        return Printer::print(self::toNames($tree));
    }

    /**
     * Baum mit Namen statt IDs, wie ihn der Parser liefert (für Printer und Tests).
     *
     * @param  array<string, mixed>  $tree
     * @return array<string, mixed>
     */
    public static function toNames(array $tree): array
    {
        $fields = CustomField::query()->whereKey(self::fieldIds($tree))->pluck('name', 'id')->all();
        $tables = CustomTable::query()->whereKey(self::tableIds($tree))->pluck('name', 'id')->all();
        $roles = Role::query()->whereKey(self::roleIds($tree))->pluck('name', 'id')->all();

        return self::named($tree, $fields, $tables, $roles);
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int, string>  $fields
     * @param  array<int, string>  $tables
     * @param  array<int, string>  $roles
     * @return array<string, mixed>
     */
    private static function named(array $node, array $fields, array $tables, array $roles = []): array
    {
        $name = static fn (mixed $id, array $names): string => $names[(int) $id] ?? '#'.(int) $id;

        if (isset($node['role_id'])) {
            return ['call' => 'has_role', 'args' => [['str' => $name($node['role_id'], $roles)]]];
        }

        if (isset($node['me'])) {
            $me = (array) $node['me'];
            $args = [['str' => $name($me['table_id'] ?? 0, $tables)]];

            if ($me['explicit'] ?? false) {
                $args[] = ['str' => $name($me['user_field_id'] ?? 0, $fields)];
            }

            return ['call' => 'me', 'args' => $args, ...(isset($me['field_id']) ? ['me_path' => [$name($me['field_id'], $fields)]] : [])];
        }

        if (isset($node['exists'])) {
            $exists = (array) $node['exists'];
            $args = [['field' => $name($exists['table_id'] ?? 0, $tables)], self::named((array) ($exists['cond'] ?? []), $fields, $tables, $roles)];

            if ($exists['explicit'] ?? false) {
                $args[] = ['field' => $name($exists['via_id'] ?? 0, $fields)];
            }

            return ['call' => ($exists['negated'] ?? false) ? 'notexists' : 'exists', 'args' => $args];
        }

        if (isset($node['master_id'])) {
            return ['call' => 'master', 'args' => [['field' => $name($node['master_id'], $fields)]]];
        }

        if (isset($node['field_id']) || isset($node['system'])) {
            $last = isset($node['system']) ? (string) $node['system'] : $name($node['field_id'], $fields);
            $path = array_map(static fn (mixed $id): string => $name($id, $fields), (array) ($node['path_ids'] ?? []));

            return $path === [] ? ['field' => $last] : ['path' => [...$path, $last]];
        }

        if (isset($node['op'])) {
            return ['op' => $node['op'], 'left' => self::named((array) $node['left'], $fields, $tables, $roles), 'right' => self::named((array) $node['right'], $fields, $tables, $roles)];
        }

        if (isset($node['call'])) {
            return ['call' => $node['call'], 'args' => array_map(static fn (mixed $a): array => self::named((array) $a, $fields, $tables, $roles), (array) ($node['args'] ?? []))];
        }

        return $node;
    }
}
