<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use InvalidArgumentException;

/**
 * Der Baum einer Einschränkung mit stabilen Schlüsseln statt IDs, für die App-Definition saft-app/1 (B-020 Z2d-d,
 * ARCHITECTURE Nr. 40): `field_key`, `path_keys`, `master_key`, `exists.table_key`/`via_key` tragen die uuid des Felds
 * bzw. der Tabelle, `me.table_key`/`user_field_key`/`field_key` und `role_key` (has_role) die der Personen-Tabelle, ihrer
 * Felder bzw. der Rolle (Z4, Nr. 77). Beim Installieren werden sie über die dann vorhandenen Felder, Tabellen und Rollen
 * zurück in IDs übersetzt.
 */
final class RowFilterKeys
{
    /**
     * IDs → Schlüssel (Export).
     *
     * @param  array<string, mixed>  $tree
     * @return array<string, mixed>
     */
    public static function toKeys(array $tree): array
    {
        $fields = CustomField::query()->whereKey(RowFilterTree::fieldIds($tree))->pluck('uuid', 'id')->map(static fn (mixed $k): string => (string) $k)->all();
        $tables = CustomTable::query()->whereKey(RowFilterTree::tableIds($tree))->pluck('uuid', 'id')->map(static fn (mixed $k): string => (string) $k)->all();
        $roles = Role::query()->whereKey(RowFilterTree::roleIds($tree))->pluck('uuid', 'id')->map(static fn (mixed $k): string => (string) $k)->all();

        return self::map($tree, 'field_id', 'field_key', $fields, 'table_id', 'table_key', $tables, 'path_ids', 'path_keys', 'master_id', 'master_key', 'via_id', 'via_key', 'user_field_id', 'user_field_key', 'role_id', 'role_key', $roles);
    }

    /**
     * Schlüssel → IDs (Installation); ein unbekannter Schlüssel wirft.
     *
     * @param  array<string, mixed>  $tree
     * @param  array<string, int>  $fieldIds  uuid => ID
     * @param  array<string, int>  $tableIds  uuid => ID
     * @param  array<string, int>  $roleIds  uuid => ID
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    public static function toIds(array $tree, array $fieldIds, array $tableIds, array $roleIds = []): array
    {
        return self::map($tree, 'field_key', 'field_id', $fieldIds, 'table_key', 'table_id', $tableIds, 'path_keys', 'path_ids', 'master_key', 'master_id', 'via_key', 'via_id', 'user_field_key', 'user_field_id', 'role_key', 'role_id', $roleIds);
    }

    /**
     * Schlüssel → andere Schlüssel (Kopie einer App mit neuen Schlüsseln); unbekannte bleiben stehen.
     *
     * @param  array<string, mixed>  $tree
     * @param  array<string, string>  $map  alter Schlüssel => neuer
     * @return array<string, mixed>
     */
    public static function rekey(array $tree, array $map): array
    {
        $keys = [...self::fieldKeys($tree), ...self::tableKeys($tree), ...self::roleKeys($tree)];
        $lenient = array_combine($keys, array_map(static fn (string $key): string => $map[$key] ?? $key, $keys));

        return self::map($tree, 'field_key', 'field_key', $lenient, 'table_key', 'table_key', $lenient, 'path_keys', 'path_keys', 'master_key', 'master_key', 'via_key', 'via_key', 'user_field_key', 'user_field_key', 'role_key', 'role_key', $lenient);
    }

    /**
     * Alle Feldschlüssel eines Baums mit Schlüsseln (Validator).
     *
     * @param  array<string, mixed>  $tree
     * @return list<string>
     */
    public static function fieldKeys(array $tree): array
    {
        $keys = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$keys): void {
            foreach ((array) ($node['path_keys'] ?? []) as $key) {
                $keys[] = (string) $key;
            }

            foreach (['field_key', 'master_key'] as $name) {
                if (isset($node[$name])) {
                    $keys[] = (string) $node[$name];
                }
            }

            if (isset($node['exists']['via_key'])) {
                $keys[] = (string) $node['exists']['via_key'];
            }

            foreach (['user_field_key', 'field_key'] as $name) {
                if (isset($node['me'][$name])) {
                    $keys[] = (string) $node['me'][$name];
                }
            }
        });

        return array_values(array_unique($keys));
    }

    /**
     * Alle Tabellenschlüssel aus exists() und me() eines Baums mit Schlüsseln.
     *
     * @param  array<string, mixed>  $tree
     * @return list<string>
     */
    public static function tableKeys(array $tree): array
    {
        $keys = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$keys): void {
            foreach (['exists', 'me'] as $name) {
                if (isset($node[$name]['table_key'])) {
                    $keys[] = (string) $node[$name]['table_key'];
                }
            }
        });

        return array_values(array_unique($keys));
    }

    /**
     * Alle Rollenschlüssel aus has_role() eines Baums mit Schlüsseln (Z4).
     *
     * @param  array<string, mixed>  $tree
     * @return list<string>
     */
    public static function roleKeys(array $tree): array
    {
        $keys = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$keys): void {
            if (isset($node['role_key'])) {
                $keys[] = (string) $node['role_key'];
            }
        });

        return array_values(array_unique($keys));
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int|string, int|string>  $fields
     * @param  array<int|string, int|string>  $tables
     * @param  array<int|string, int|string>  $roles
     * @return array<string, mixed>
     */
    private static function map(array $node, string $fieldFrom, string $fieldTo, array $fields, string $tableFrom, string $tableTo, array $tables, string $pathFrom, string $pathTo, string $masterFrom, string $masterTo, string $viaFrom, string $viaTo, string $userFrom, string $userTo, string $roleFrom, string $roleTo, array $roles): array
    {
        $again = fn (array $child): array => self::map($child, $fieldFrom, $fieldTo, $fields, $tableFrom, $tableTo, $tables, $pathFrom, $pathTo, $masterFrom, $masterTo, $viaFrom, $viaTo, $userFrom, $userTo, $roleFrom, $roleTo, $roles);
        $field = static fn (mixed $value): int|string => $fields[is_int($value) ? $value : (string) $value] ?? throw new InvalidArgumentException('row_access: unknown field '.(string) $value);
        $table = static fn (mixed $value): int|string => $tables[is_int($value) ? $value : (string) $value] ?? throw new InvalidArgumentException('row_access: unknown table '.(string) $value);
        $role = static fn (mixed $value): int|string => $roles[is_int($value) ? $value : (string) $value] ?? throw new InvalidArgumentException('row_access: unknown role '.(string) $value);
        $out = [];

        foreach ($node as $key => $value) {
            match (true) {
                $key === $fieldFrom => $out[$fieldTo] = $field($value),
                $key === $masterFrom => $out[$masterTo] = $field($value),
                $key === $roleFrom => $out[$roleTo] = $role($value),
                $key === 'me' && is_array($value) => $out['me'] = [
                    ...array_diff_key($value, [$tableFrom => 1, $userFrom => 1, $fieldFrom => 1]),
                    $tableTo => $table($value[$tableFrom] ?? null),
                    $userTo => $field($value[$userFrom] ?? null),
                    ...(isset($value[$fieldFrom]) ? [$fieldTo => $field($value[$fieldFrom])] : []),
                ],
                $key === $pathFrom => $out[$pathTo] = array_values(array_map($field, (array) $value)),
                $key === 'exists' && is_array($value) => $out['exists'] = [
                    ...array_diff_key($value, [$tableFrom => 1, $viaFrom => 1, 'cond' => 1]),
                    $tableTo => $table($value[$tableFrom] ?? null),
                    $viaTo => $field($value[$viaFrom] ?? null),
                    'cond' => $again((array) ($value['cond'] ?? [])),
                ],
                in_array($key, ['left', 'right'], true) && is_array($value) => $out[$key] = $again($value),
                $key === 'args' => $out[$key] = array_map(static fn (mixed $a): mixed => is_array($a) ? $again($a) : $a, (array) $value),
                default => $out[$key] = $value,
            };
        }

        return $out;
    }
}
