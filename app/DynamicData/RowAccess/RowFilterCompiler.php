<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Formula\FormulaException;
use App\ExternalData\Snapshots\SnapshotService;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Reports\Dialects\QueryDialectResolver;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;

/**
 * Übersetzt den Baum einer Einschränkung (RowFilterTree) in Aufrufe des Query Builders – der dritte Auswertungsweg der
 * Formelsprache (B-020 Z2a, ARCHITECTURE Nr. 38). Kein Raw-SQL, keine Dialektklasse:
 *
 * - Vergleich → `where`; Leer wie die Leer-Regel: ein Vergleich mit leerer Seite ist nicht erfüllt (NULL in SQL, bei
 *   Auswahlfeldern zusätzlich `''`), `isblank()` wie EmptyFilter
 * - Pfad → verschachteltes `whereIn(verknüpfung, Unterabfrage)`, **mit** Papierkorb (Z2a-c); `isblank()` über einen
 *   Pfad ist auch bei leerer Verknüpfung erfüllt
 * - `exists()` → `whereExists`, **ohne** Papierkorb
 * - `master(x)` → `whereIn(x, gefilterter Master)` mit Papierkorb; Master ohne Einschränkung: Feld gesetzt (Z2a-d)
 * - `user()` als fester Wert; ohne Person nicht erfüllt (Z2a-g)
 * - `me()` als Liste fester Werte aus dem eigenen Datensatz der Person (RowFilterContext::$meValues), `=` → `whereIn`,
 *   `<>` → `whereNotIn`; ohne Datensatz nicht erfüllt. `has_role()` als festes Wahr bzw. Falsch (`whereNotIn(…, [])`
 *   ist 1 = 1, `whereIn(…, [])` 0 = 1), damit `or` stimmt (Z4, Nr. 77)
 * - mit Datenständen (RowFilterContext::$sources, Auswertungen): angebundene Tabellen aus ihrer Kopie `ds_…`, Pfade und
 *   `master()` auf den Stand des Masters; ohne Stand nicht erfüllt, eine fehlende Spalte macht die Einschränkung
 *   ungültig (Z2c-c, Z2c-d)
 *
 * prepare() löst den Baum gegen die aktuellen Metadaten auf und wirft, wenn er nicht (mehr) gültig ist; die gelieferte
 * Funktion hängt die Bedingung an eine Abfrage und wirft nicht mehr.
 */
final class RowFilterCompiler
{
    /** Fortlaufend über alle Abfragen, damit Aliase verschiedener Bedingungen in einer Abfrage nie zusammenfallen. */
    private static int $aliases = 0;

    public function __construct(
        private readonly CustomTableLookup $lookup,
        private readonly DynamicDataNamespace $namespace,
        private readonly QueryDialectResolver $dialects,
    ) {}

    /**
     * @param  array<string, mixed>  $tree
     * @param  list<int>  $chain  Tabellen-IDs der master()-Kette bis hier (Kreis- und Tiefenprüfung)
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void Bedingung für die Spalten unter einem Tabellennamen bzw. Alias
     *
     * @throws FormulaException wenn der Baum nicht gültig ist
     */
    public function prepare(CustomTable $table, array $tree, RowFilterContext $context, array $chain = []): Closure
    {
        return $this->condition($tree, $table, $context, $chain, 0);
    }

    /** Tabellenname in Abfragen: Designer-Tabelle im Namensraum oder die angebundene Tabelle. */
    public function tableName(CustomTable $table): string
    {
        return $table->isExternal() ? $table->external_schema.'.'.$table->external_table : $this->namespace->qualify($table->name);
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<int>  $chain
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function condition(array $node, CustomTable $table, RowFilterContext $context, array $chain, int $depth): Closure
    {
        if (isset($node['op']) && in_array($node['op'], ['and', 'or'], true)) {
            $left = $this->condition((array) $node['left'], $table, $context, $chain, $depth);
            $right = $this->condition((array) $node['right'], $table, $context, $chain, $depth);

            if ($node['op'] === 'and') {
                return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($left, $right): void {
                    $q->where(static fn ($x) => $left($x, $a))->where(static fn ($x) => $right($x, $a));
                };
            }

            return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($left, $right): void {
                $q->where(static fn ($x) => $x->where(static fn ($y) => $left($y, $a))->orWhere(static fn ($y) => $right($y, $a)));
            };
        }

        if (isset($node['op'])) {
            return $this->comparison($node, $table, $context, $depth);
        }

        if (($node['call'] ?? null) === 'isblank') {
            return $this->reference((array) ($node['args'][0] ?? []), $table, $context, $depth, null, static function (EloquentBuilder|QueryBuilder $q, string $column, string $kind): void {
                if ($kind === RowFilterTypes::SELECT || $kind === RowFilterTypes::TEXT) {
                    $q->where(static fn ($w) => $w->whereNull($column)->orWhere($column, ''));
                } else {
                    $q->whereNull($column);
                }
            }, true);
        }

        if (isset($node['master_id'])) {
            return $this->master((int) $node['master_id'], $table, $context, $chain);
        }

        if (isset($node['role_id'])) {
            return $this->roleCondition((int) $node['role_id'], $context);
        }

        if (isset($node['exists'])) {
            return $this->exists((array) $node['exists'], $table, $context, $chain, $depth);
        }

        if (isset($node['field_id']) || isset($node['system'])) {
            return $this->reference($node, $table, $context, $depth, RowFilterTypes::BOOLEAN, static function (EloquentBuilder|QueryBuilder $q, string $column): void {
                $q->where($column, true);
            });
        }

        throw self::invalid();
    }

    /**
     * @param  array<string, mixed>  $node
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function comparison(array $node, CustomTable $table, RowFilterContext $context, int $depth): Closure
    {
        $op = (string) $node['op'];
        $right = (array) $node['right'];

        if (isset($node['left']['key'])) {
            return $this->recordKey($op, $right, $table, $context);
        }

        if (isset($right['field_id']) || isset($right['system'])) {
            return $this->columns($op, (array) $node['left'], $right, $table, $context);
        }

        if (isset($right['me'])) {
            return $this->me($op, (array) $node['left'], (array) $right['me'], $table, $context, $depth);
        }

        $user = ($right['call'] ?? null) === 'user';

        if (! $user && ! isset($right['num']) && ! isset($right['str'])) {
            throw self::invalid();
        }

        $userId = $context->userId;
        $dialects = $this->dialects;
        $selection = $context->selection;

        return $this->reference((array) $node['left'], $table, $context, $depth, null, static function (EloquentBuilder|QueryBuilder $q, string $column, string $kind) use ($op, $right, $user, $userId, $dialects): void {
            if ($user) {
                // Ohne Person ist user() leer: kein Vergleich erfüllt (Z2a-g).
                $userId === null ? $q->whereIn($column, []) : $q->where($column, $op, $userId);

                return;
            }

            $value = match ($kind) {
                RowFilterTypes::INTEGER => (int) $right['num'],
                RowFilterTypes::BOOLEAN => (string) $right['num'] === '1',
                RowFilterTypes::DECIMAL => (string) $right['num'],
                // Verknüpfung gegen festen Schlüssel (nur Auswahl, Nr. 63).
                RowFilterTypes::RELATION => isset($right['num']) ? (int) $right['num'] : (string) ($right['str'] ?? ''),
                default => (string) ($right['str'] ?? ''),
            };

            if ($kind === RowFilterTypes::TEXT) {
                // Ohne Gross-/Kleinschreibung, sonst genau – auf jeder Datenbank gleich (Z3c, Nr. 41).
                // Verbindung vom Basis-Builder: getConnection() am Eloquent-Builder ginge über toBase() und wendete den
                // Zeilenrecht-Scope erneut an (endlose Rekursion, B-051 P6a.1b).
                $base = $q instanceof EloquentBuilder ? $q->getQuery() : $q;
                $connection = $base->getConnection();
                $connection instanceof Connection ? $dialects->for($connection)->whereTextEquals($base, $column, $op, $value) : throw self::invalid();
            } else {
                $q->where($column, $op, $value);
            }

            // Leertext ist bei Auswahl- und Textfeldern leer: auch `<>` ist dann nicht erfüllt (Leer-Regel).
            if (($kind === RowFilterTypes::SELECT || $kind === RowFilterTypes::TEXT) && $op === '<>') {
                $q->where($column, '<>', '');
            }
        }, relationKey: $selection, check: static function (string $kind) use ($op, $user, $right, $selection): bool {
            if ($kind === RowFilterTypes::RELATION) {
                return $selection && ! $user && in_array($op, ['=', '<>'], true) && (isset($right['num']) || isset($right['str']));
            }

            return in_array($op, RowFilterTypes::OPERATORS[$kind], true)
                && ($kind === RowFilterTypes::PERSON) === $user
                && match ($kind) {
                    RowFilterTypes::INTEGER, RowFilterTypes::DECIMAL, RowFilterTypes::BOOLEAN => isset($right['num']),
                    RowFilterTypes::PERSON => true,
                    default => isset($right['str']),
                };
        });
    }

    /**
     * `has_role()` (Z4): festes Wahr bzw. Falsch; eine gelöschte Rolle macht die Einschränkung ungültig (zu).
     *
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function roleCondition(int $roleId, RowFilterContext $context): Closure
    {
        if ($context->selection || ! Role::query()->whereKey($roleId)->exists()) {
            throw self::invalid();
        }

        $has = in_array($roleId, $context->roleIds, true);

        return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($has): void {
            $has ? $q->whereNotIn($a.'.id', []) : $q->whereIn($a.'.id', []);
        };
    }

    /**
     * Vergleich mit `me()` (Z4, Nr. 77): die Werte des eigenen Datensatzes der Person als feste Liste, einmal beim
     * Vorbereiten aufgelöst. Leere Werte zählen nicht (Leer-Regel); ohne Wert ist auch `<>` nicht erfüllt.
     *
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $me
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function me(string $op, array $left, array $me, CustomTable $table, RowFilterContext $context, int $depth): Closure
    {
        $own = $this->lookup->byId((int) ($me['table_id'] ?? 0));

        if ($context->selection || ! in_array($op, ['=', '<>'], true) || $own === null || $own->isExternal() || (int) $own->app_id !== (int) $table->app_id) {
            throw self::invalid();
        }

        $userField = $this->field($own, (int) ($me['user_field_id'] ?? 0));
        $field = isset($me['field_id']) ? $this->field($own, (int) $me['field_id']) : null;
        $fieldKind = $field === null ? RowFilterTypes::RELATION : RowFilterTypes::kind($field);

        if (RowFilterTypes::kind($userField) !== RowFilterTypes::PERSON || $fieldKind === null || $fieldKind === RowFilterTypes::FILE) {
            throw self::invalid();
        }

        // Verknüpfungen: links auf die Personen-Tabelle (ohne Feld) bzw. auf dieselbe Tabelle wie das Feld.
        $target = $field === null ? $own->name : ($fieldKind === RowFilterTypes::RELATION ? (string) ($field->optionsArray()['table'] ?? '') : null);
        $leftField = isset($left['field_id']) ? CustomField::query()->find((int) $left['field_id']) : null;

        if ($target !== null && (! $leftField instanceof CustomField || (string) ($leftField->optionsArray()['table'] ?? '') !== $target)) {
            throw self::invalid();
        }

        $values = $context->userId === null || $context->meValues === null ? [] : ($context->meValues)($context->userId, $own, $userField, $field);
        $values = array_values(array_filter($values, static fn (mixed $v): bool => $v !== null && $v !== ''));
        $dialects = $this->dialects;

        return $this->reference($left, $table, $context, $depth, $fieldKind, static function (EloquentBuilder|QueryBuilder $q, string $column, string $kind) use ($op, $values, $dialects): void {
            if ($values === []) {
                $q->whereIn($column, []);

                return;
            }

            if ($kind === RowFilterTypes::TEXT) {
                $base = $q instanceof EloquentBuilder ? $q->getQuery() : $q;
                $connection = $base->getConnection();
                $dialect = $connection instanceof Connection ? $dialects->for($connection) : throw self::invalid();

                if ($op === '=') {
                    $base->where(static function (QueryBuilder $any) use ($dialect, $column, $values): void {
                        foreach ($values as $value) {
                            $any->orWhere(static fn (QueryBuilder $one) => $dialect->whereTextEquals($one, $column, '=', (string) $value));
                        }
                    });
                } else {
                    foreach ($values as $value) {
                        $dialect->whereTextEquals($base, $column, '<>', (string) $value);
                    }

                    $q->where($column, '<>', '');
                }

                return;
            }

            if ($op === '=') {
                $q->whereIn($column, $values);

                return;
            }

            $q->whereNotNull($column)->whereNotIn($column, $values);

            if ($kind === RowFilterTypes::SELECT) {
                $q->where($column, '<>', '');
            }
        }, relationKey: true);
    }

    /**
     * Der Datensatz selbst (nur Kontext Auswahl, B-229): Schlüsselspalte gleich bzw. ungleich dem Schlüssel eines Parameters
     * „Datensatz“. Ein leerer Parameter erfüllt keinen Vergleich (Leer-Regel).
     *
     * @param  array<string, mixed>  $right
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function recordKey(string $op, array $right, CustomTable $table, RowFilterContext $context): Closure
    {
        if (! $context->selection || ! in_array($op, ['=', '<>'], true) || (! isset($right['num']) && ! isset($right['str']))) {
            throw self::invalid();
        }

        $key = isset($right['num']) ? (int) $right['num'] : (string) $right['str'];
        $column = $table->keyColumn() ?? throw self::invalid();

        return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($op, $key, $column): void {
            $key === '' ? $q->whereIn($a.'.'.$column, []) : $q->where($a.'.'.$column, $op, $key);
        };
    }

    /**
     * Feld gegen Feld (nur Kontext Auswahl, Nr. 52): beide Spalten der Grundtabelle, Zahl gegen Zahl bzw. gleiche
     * Datumsart. Eine leere Seite ist NULL und damit nicht erfüllt (Leer-Regel).
     *
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function columns(string $op, array $left, array $right, CustomTable $table, RowFilterContext $context): Closure
    {
        if (! $context->selection || isset($left['path_ids']) || isset($right['path_ids']) || ! in_array($op, ['=', '<>', '<', '<=', '>', '>='], true)) {
            throw self::invalid();
        }

        [$leftColumn, $leftKind] = $this->column($left, $table, $context);
        [$rightColumn, $rightKind] = $this->column($right, $table, $context);
        $numbers = [RowFilterTypes::INTEGER, RowFilterTypes::DECIMAL];

        if (! ((in_array($leftKind, $numbers, true) && in_array($rightKind, $numbers, true))
            || ($leftKind === $rightKind && in_array($leftKind, [RowFilterTypes::DATE, RowFilterTypes::DATETIME], true)))) {
            throw self::invalid();
        }

        return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($op, $leftColumn, $rightColumn): void {
            $q->whereColumn($a.'.'.$leftColumn, $op, $a.'.'.$rightColumn);
        };
    }

    /**
     * Spalte und Art eines Felds bzw. einer Systemspalte der Tabelle selbst (ohne Pfad).
     *
     * @param  array<string, mixed>  $node
     * @return array{0: string, 1: string}
     */
    private function column(array $node, CustomTable $table, RowFilterContext $context): array
    {
        if (isset($node['system'])) {
            $column = (string) $node['system'];

            return [$column, RowFilterTypes::isSystem($column) && ! $table->isExternal() ? RowFilterTypes::SYSTEM[$column] : throw self::invalid()];
        }

        $field = $this->field($table, (int) ($node['field_id'] ?? 0));
        $this->assertColumn($context, $table, $field->name);

        return [$field->name, RowFilterTypes::kind($field, $context->selection) ?? throw self::invalid()];
    }

    /**
     * Feld, Systemspalte oder Pfad; $terminal setzt die Bedingung auf die Spalte des letzten Glieds.
     *
     * @param  array<string, mixed>  $node
     * @param  Closure(EloquentBuilder<*>|QueryBuilder, string, string): void  $terminal  Abfrage, Spalte, Art
     * @param  (Closure(string): bool)|null  $check  Art passt zur Bedingung?
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function reference(array $node, CustomTable $table, RowFilterContext $context, int $depth, ?string $expectedKind, Closure $terminal, bool $blank = false, ?Closure $check = null, bool $relationKey = false): Closure
    {
        $hops = [];
        $current = $table;
        $pathIds = array_map('intval', (array) ($node['path_ids'] ?? []));

        if ($depth + count($pathIds) > RowFilterAnalyzer::MAX_DEPTH) {
            throw self::invalid();
        }

        foreach ($pathIds as $id) {
            $relation = $this->field($current, $id);

            if (RowFilterTypes::kind($relation) !== RowFilterTypes::RELATION) {
                throw self::invalid();
            }

            $target = $this->target($current, $relation);
            $this->assertColumn($context, $current, $relation->name);
            $hops[] = [$relation->name, ...$this->source($target, $context), (string) $target->keyColumn(), $context->personScoped ? $target : null];
            $current = $target;
        }

        if (isset($node['system'])) {
            $column = (string) $node['system'];
            $kind = RowFilterTypes::isSystem($column) && ! $current->isExternal() ? RowFilterTypes::SYSTEM[$column] : throw self::invalid();
        } else {
            $field = $this->field($current, (int) ($node['field_id'] ?? 0));
            $column = $field->name;
            $kind = RowFilterTypes::kind($field, $context->selection) ?? throw self::invalid();
        }

        $this->assertColumn($context, $current, $column);

        if (($expectedKind !== null && $kind !== $expectedKind) || ($check !== null && ! $check($kind)) || ($kind === RowFilterTypes::RELATION && ! $blank && ! $relationKey)) {
            throw self::invalid();
        }

        $apply = function (EloquentBuilder|QueryBuilder $q, string $qualifier, int $index) use (&$apply, $hops, $column, $kind, $terminal, $blank): void {
            if ($index === count($hops)) {
                $terminal($q, $qualifier.'.'.$column, $kind);

                return;
            }

            [$relation, $targetTable, $snapshot, $key, $scoped] = $hops[$index];

            // Master ohne Datenstand (Z2c-c): kein Ziel, nur „leer“ ist erfüllt.
            if ($snapshot === false) {
                $blank ? $q->whereNull($qualifier.'.'.$relation) : $q->whereIn($qualifier.'.'.$relation, []);

                return;
            }

            $alias = $this->alias();
            // Mit Papierkorb: Die Zuordnung besteht weiter, auch wenn der Master gelöscht ist (Z2a-c).
            $sub = static function (QueryBuilder $s) use ($apply, $targetTable, $snapshot, $alias, $key, $index, $scoped): void {
                $s->from($targetTable.' as '.$alias)->select($alias.'.'.$key);
                self::inSnapshot($s, $alias, $snapshot);

                // Auswahl im Namen einer Person (Nr. 52): Pfade sehen nur, was sie sehen darf.
                if ($scoped instanceof CustomTable) {
                    RowFilter::apply($s, $scoped, $alias);
                }

                $apply($s, $alias, $index + 1);
            };

            if ($blank) {
                $q->where(static fn ($w) => $w->whereNull($qualifier.'.'.$relation)->orWhereIn($qualifier.'.'.$relation, $sub));
            } else {
                $q->whereIn($qualifier.'.'.$relation, $sub);
            }
        };

        return static fn (EloquentBuilder|QueryBuilder $q, string $qualifier) => $apply($q, $qualifier, 0);
    }

    /**
     * @param  list<int>  $chain
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function master(int $relationId, CustomTable $table, RowFilterContext $context, array $chain): Closure
    {
        $relation = $this->field($table, $relationId);

        if (RowFilterTypes::kind($relation) !== RowFilterTypes::RELATION) {
            throw self::invalid();
        }

        $target = $this->target($table, $relation);
        $chain = [...$chain, (int) $table->id];

        // Zur Sicherheit auch hier (der Analyzer lehnt Kreise beim Speichern ab, Z2a-e).
        if (in_array((int) $target->id, $chain, true) || count($chain) > RowFilterAnalyzer::MAX_DEPTH) {
            throw self::invalid();
        }

        $this->assertColumn($context, $table, $relation->name);
        $rule = ($context->masterRule)($target, $chain);
        $column = $relation->name;
        [$targetTable, $snapshot] = $this->source($target, $context);
        $key = (string) $target->keyColumn();

        // Master ohne Datenstand (Z2c-c): nicht sichtbar.
        if ($snapshot === false) {
            return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($column): void {
                $q->whereIn($a.'.'.$column, []);
            };
        }

        if ($rule->isAll()) {
            return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($column): void {
                $q->whereNotNull($a.'.'.$column);
            };
        }

        if ($rule->isNone()) {
            return static function (EloquentBuilder|QueryBuilder $q, string $a) use ($column): void {
                $q->whereIn($a.'.'.$column, []);
            };
        }

        return function (EloquentBuilder|QueryBuilder $q, string $a) use ($rule, $column, $targetTable, $snapshot, $key): void {
            $alias = $this->alias();
            $q->whereIn($a.'.'.$column, static function (QueryBuilder $s) use ($rule, $targetTable, $snapshot, $alias, $key): void {
                $s->from($targetTable.' as '.$alias)->select($alias.'.'.$key);
                self::inSnapshot($s, $alias, $snapshot);
                $rule->apply($s, $alias, $key);
            });
        };
    }

    /**
     * @param  array<string, mixed>  $exists
     * @param  list<int>  $chain
     * @return Closure(EloquentBuilder<*>|QueryBuilder, string): void
     */
    private function exists(array $exists, CustomTable $table, RowFilterContext $context, array $chain, int $depth): Closure
    {
        $child = $this->lookup->byId((int) ($exists['table_id'] ?? 0));

        if ($child === null || $child->isExternal() || $table->isExternal() || $depth + 1 > RowFilterAnalyzer::MAX_DEPTH) {
            throw self::invalid();
        }

        $via = $this->field($child, (int) ($exists['via_id'] ?? 0));

        if (RowFilterTypes::kind($via) !== RowFilterTypes::RELATION || ($via->optionsArray()['table'] ?? null) !== $table->name) {
            throw self::invalid();
        }

        // Die Kind-Datensätze entscheiden über die Sichtbarkeit dieser Tabelle: master() darin gehört zur Kette.
        $condition = $this->condition((array) ($exists['cond'] ?? []), $child, $context, [...$chain, (int) $table->id], $depth + 1);
        $childTable = $this->tableName($child);
        $column = $via->name;
        $key = (string) $table->keyColumn();
        $scoped = $context->personScoped ? $child : null;
        // notexists() gibt es nur in der Auswahl (B-226).
        $negated = (bool) ($exists['negated'] ?? false);

        if ($negated && ! $context->selection) {
            throw self::invalid();
        }

        return function (EloquentBuilder|QueryBuilder $q, string $a) use ($condition, $childTable, $column, $key, $scoped, $negated): void {
            $alias = $this->alias();
            // Ohne Papierkorb: Ein gelöschter Kind-Datensatz zählt nicht mehr (Z2a-c).
            $q->{$negated ? 'whereNotExists' : 'whereExists'}(static function (QueryBuilder $s) use ($condition, $childTable, $column, $key, $alias, $a, $scoped): void {
                $s->from($childTable.' as '.$alias)->select($alias.'.'.$column)
                    ->whereColumn($alias.'.'.$column, $a.'.'.$key)
                    ->whereNull($alias.'.deleted_at');

                // Auswahl im Namen einer Person (Nr. 52): Es zählen nur Kind-Datensätze, die sie sehen darf.
                if ($scoped instanceof CustomTable) {
                    RowFilter::apply($s, $scoped, $alias);
                }

                $condition($s, $alias);
            });
        };
    }

    /**
     * Woraus eine Tabelle in Unterabfragen gelesen wird: Name, Datenstand (null: lebende Tabelle, false: angebunden, aber
     * ohne Datenstand – Z2c-c).
     *
     * @return array{0: string, 1: int|false|null}
     */
    private function source(CustomTable $table, RowFilterContext $context): array
    {
        if ($context->sources === null || ! $table->isExternal()) {
            return [$this->tableName($table), null];
        }

        $snapshot = $context->sources->snapshot($table);

        return [$this->namespace->qualify(SnapshotService::tableName($table)), $snapshot === null ? false : (int) $snapshot->id];
    }

    private static function inSnapshot(QueryBuilder $query, string $alias, int|false|null $snapshot): void
    {
        if (is_int($snapshot)) {
            $query->where($alias.'.'.SnapshotService::SNAPSHOT_COLUMN, $snapshot);
        }
    }

    /**
     * Im Datenstand fehlt eine Spalte, die die Einschränkung braucht (Feld nach dem Stand angelegt): Die Einschränkung
     * gilt als ungültig und lässt für ihre Rolle nichts durch (Z2c-d).
     */
    private function assertColumn(RowFilterContext $context, CustomTable $table, string $column): void
    {
        if ($context->sources === null || ! $table->isExternal() || $context->sources->snapshot($table) === null
            || $context->sources->hasColumn($table, $column)) {
            return;
        }

        Log::warning('row_access.snapshot_column', ['table' => $table->name, 'column' => $column]);

        throw self::invalid();
    }

    /** Aktives Feld einer Tabelle über seine ID. */
    private function field(CustomTable $table, int $id): CustomField
    {
        return $table->fields->first(static fn (CustomField $f): bool => (int) $f->id === $id && $f->is_active) ?? throw self::invalid();
    }

    /** Zieltabelle einer Verknüpfung in derselben Verbindung, mit einzelnem Schlüssel. */
    private function target(CustomTable $table, CustomField $relation): CustomTable
    {
        $target = $this->lookup->byName((string) ($relation->optionsArray()['table'] ?? ''));

        if ($target === null || $target->keyColumn() === null || RowFilterAnalyzer::connectionOf($target) !== RowFilterAnalyzer::connectionOf($table)) {
            throw self::invalid();
        }

        return $target;
    }

    private function alias(): string
    {
        return 'rf'.(++self::$aliases);
    }

    private static function invalid(): FormulaException
    {
        return FormulaException::general(__('row_access.errors.invalid'));
    }
}
