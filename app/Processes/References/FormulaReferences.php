<?php

declare(strict_types=1);

namespace App\Processes\References;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\ProcessScope;

/**
 * Felder, die ein Formelbaum einer Definition nennt, je mit ihrer Tabelle (B-142 P5.2, ARCHITECTURE Nr. 98): eigene
 * Felder der Grundtabelle, Pfade über Verknüpfungen und in Kind-Tabellen (`verknüpfung.feld`, `sum(kinder.betrag)`,
 * `exists(kinder, …)`), `@name.feld`, `param(x).feld…` und `me('tabelle').feld…`. Derselbe Durchlauf benennt um: Der
 * Besucher gibt für ein Feld einen neuen Namen zurück oder null.
 *
 * Gelesen wird der Baum vor dem Einsetzen der festen Teile (ProcessScope::bind), mit der Grundtabelle und den
 * Variablen und Parametern des Prüfers zu dieser Stelle.
 */
final readonly class FormulaReferences
{
    /** Funktionen, deren erstes Argument eine Kind-Tabelle nennt und deren übrige Argumente in ihr gelten. */
    private const array CHILD_CONDITIONS = ['exists', 'notexists'];

    /**
     * @param  array<string, mixed>  $node  geparster Baum (Parser), nicht gebunden
     * @param  callable(string, ?string): ?string  $visit  Tabelle, Feld (null = nur die Tabelle) → neuer Feldname
     * @return array<string, mixed> der Baum mit umbenannten Feldern
     */
    public static function walk(array $node, ?CustomTable $base, ?ProcessScope $scope, callable $visit): array
    {
        $call = $node['call'] ?? null;

        if ($call === 'param') {
            $table = $scope?->paramTable(self::argName($node));

            return $table === null ? $node : [...$node, 'param_path' => self::path(self::table($table), (array) ($node['param_path'] ?? []), $visit)];
        }

        if ($call === 'me') {
            $table = (string) ($node['args'][0]['str'] ?? '');

            return $table === '' ? $node : [...$node, 'me_path' => self::path(self::table($table), (array) ($node['me_path'] ?? []), $visit)];
        }

        if (isset($node['var'])) {
            $table = $scope?->tableOf((string) $node['var']);
            $field = $node['var_field'] ?? null;

            if ($table !== null && is_string($field) && self::field($table, $field) !== null) {
                $node['var_field'] = $visit((string) $table->name, $field) ?? $field;
            }

            return $node;
        }

        if (isset($node['path'])) {
            return [...$node, 'path' => self::path($base, (array) $node['path'], $visit, children: true)];
        }

        if (isset($node['field'])) {
            $name = (string) $node['field'];

            if ($base !== null && self::field($base, $name) !== null) {
                $node['field'] = $visit((string) $base->name, $name) ?? $name;
            }

            return $node;
        }

        if (is_string($call) && (in_array($call, self::CHILD_CONDITIONS, true) || in_array($call, FormulaAnalyzer::AGGREGATES, true))) {
            $child = self::childTable($base, (array) ($node['args'][0] ?? []));

            if ($child !== null) {
                $visit((string) $child->name, null);
                $args = (array) $node['args'];

                // exists(kinder, bedingung): die Bedingung gilt in der Kind-Tabelle. sum(kinder.betrag[, via]): der
                // Ausdruck nennt die Kind-Tabelle im Pfad, `via` ist eine Verknüpfung der Kind-Tabelle.
                foreach ($args as $i => $arg) {
                    if (! is_array($arg) || ($i === 0 && isset($arg['field']))) {
                        continue;
                    }

                    $args[$i] = match (true) {
                        $i === 0 => self::walk($arg, $base, $scope, $visit),
                        in_array($call, self::CHILD_CONDITIONS, true) => self::walk($arg, $child, $scope, $visit),
                        default => self::walk($arg, $child, null, $visit),
                    };
                }

                return [...$node, 'args' => $args];
            }
        }

        foreach ($node as $key => $child) {
            if (is_array($child) && $key !== 'pos') {
                $node[$key] = array_is_list($child)
                    ? array_map(static fn (mixed $c): mixed => is_array($c) ? self::walk($c, $base, $scope, $visit) : $c, $child)
                    : self::walk($child, $base, $scope, $visit);
            }
        }

        return $node;
    }

    /**
     * Glieder eines Pfads: jedes ausser dem letzten eine Verknüpfung; mit $children darf das erste eine Kind-Tabelle sein.
     *
     * @param  array<int, mixed>  $segments
     * @param  callable(string, ?string): ?string  $visit
     * @return array<int, mixed>
     */
    private static function path(?CustomTable $table, array $segments, callable $visit, bool $children = false): array
    {
        $last = array_key_last($segments);

        foreach ($segments as $i => $segment) {
            if ($table === null || ! is_string($segment)) {
                break;
            }

            $field = self::field($table, $segment);

            if ($i === $last) {
                if ($field !== null) {
                    $segments[$i] = $visit((string) $table->name, $segment) ?? $segment;
                }

                break;
            }

            if ($field !== null && $field->valueType() === FieldType::Relation) {
                $segments[$i] = $visit((string) $table->name, $segment) ?? $segment;
                $table = self::table((string) ($field->optionsArray()['table'] ?? ''));
            } elseif ($children && $i === 0 && ($child = self::table($segment)) !== null) {
                $visit((string) $child->name, null);
                $table = $child;
            } else {
                break;
            }
        }

        return $segments;
    }

    /** @param  array<string, mixed>  $arg  erstes Argument von exists()/sum() usw. */
    private static function childTable(?CustomTable $base, array $arg): ?CustomTable
    {
        $name = isset($arg['field']) ? (string) $arg['field'] : (string) (((array) ($arg['path'] ?? []))[0] ?? '');

        if ($name === '' || ($base !== null && self::field($base, $name)?->valueType() === FieldType::Relation)) {
            return null;
        }

        return self::table($name);
    }

    /** @param  array<string, mixed>  $node */
    private static function argName(array $node): string
    {
        $args = (array) ($node['args'] ?? []);

        return count($args) === 1 ? (string) ($args[0]['field'] ?? $args[0]['str'] ?? '') : '';
    }

    private static function field(CustomTable $table, string $name): ?CustomField
    {
        return $table->loadMissing('fields')->fields->first(static fn (CustomField $f): bool => $f->name === $name);
    }

    private static function table(string $name): ?CustomTable
    {
        return $name === '' ? null : app(CustomTableLookup::class)->byName($name);
    }
}
