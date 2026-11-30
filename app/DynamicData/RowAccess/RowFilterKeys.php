<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use InvalidArgumentException;

/**
 * Der Baum einer Einschränkung mit stabilen Schlüsseln statt IDs, für die App-Definition saft-app/1 (B-020 Z2d-d,
 * ARCHITECTURE Nr. 40): `field_key`, `path_keys`, `master_key`, `exists.table_key`/`via_key` tragen die uuid des Felds
 * bzw. der Tabelle. Beim Installieren werden sie über die dann vorhandenen Felder zurück in IDs übersetzt.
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

        return self::map($tree, 'field_id', 'field_key', $fields, 'table_id', 'table_key', $tables, 'path_ids', 'path_keys', 'master_id', 'master_key', 'via_id', 'via_key');
    }

    /**
     * Schlüssel → IDs (Installation); ein unbekannter Schlüssel wirft.
     *
     * @param  array<string, mixed>  $tree
     * @param  array<string, int>  $fieldIds  uuid => ID
     * @param  array<string, int>  $tableIds  uuid => ID
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    public static function toIds(array $tree, array $fieldIds, array $tableIds): array
    {
        return self::map($tree, 'field_key', 'field_id', $fieldIds, 'table_key', 'table_id', $tableIds, 'path_keys', 'path_ids', 'master_key', 'master_id', 'via_key', 'via_id');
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
        $keys = [...self::fieldKeys($tree), ...self::tableKeys($tree)];
        $lenient = array_combine($keys, array_map(static fn (string $key): string => $map[$key] ?? $key, $keys));

        return self::map($tree, 'field_key', 'field_key', $lenient, 'table_key', 'table_key', $lenient, 'path_keys', 'path_keys', 'master_key', 'master_key', 'via_key', 'via_key');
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
        });

        return array_values(array_unique($keys));
    }

    /**
     * Alle Tabellenschlüssel aus exists() eines Baums mit Schlüsseln.
     *
     * @param  array<string, mixed>  $tree
     * @return list<string>
     */
    public static function tableKeys(array $tree): array
    {
        $keys = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$keys): void {
            if (isset($node['exists']['table_key'])) {
                $keys[] = (string) $node['exists']['table_key'];
            }
        });

        return array_values(array_unique($keys));
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int|string, int|string>  $fields
     * @param  array<int|string, int|string>  $tables
     * @return array<string, mixed>
     */
    private static function map(array $node, string $fieldFrom, string $fieldTo, array $fields, string $tableFrom, string $tableTo, array $tables, string $pathFrom, string $pathTo, string $masterFrom, string $masterTo, string $viaFrom, string $viaTo): array
    {
        $again = fn (array $child): array => self::map($child, $fieldFrom, $fieldTo, $fields, $tableFrom, $tableTo, $tables, $pathFrom, $pathTo, $masterFrom, $masterTo, $viaFrom, $viaTo);
        $field = static fn (mixed $value): int|string => $fields[is_int($value) ? $value : (string) $value] ?? throw new InvalidArgumentException('row_access: unknown field '.(string) $value);
        $table = static fn (mixed $value): int|string => $tables[is_int($value) ? $value : (string) $value] ?? throw new InvalidArgumentException('row_access: unknown table '.(string) $value);
        $out = [];

        foreach ($node as $key => $value) {
            match (true) {
                $key === $fieldFrom => $out[$fieldTo] = $field($value),
                $key === $masterFrom => $out[$masterTo] = $field($value),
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
