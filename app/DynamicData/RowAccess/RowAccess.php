<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Auth\RoleSimulation;
use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaException;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;

/**
 * Zeilenrechte der Person (B-020, ARCHITECTURE Nr. 37): welche Datensätze einer Tabelle sie für eine Aktion sieht bzw.
 * ändern darf, als RowRule für den Query Builder. Für Eloquent-Lesestellen über RowAccessScope (Z2b), für den
 * Schreibweg über RowWriteGuard (Z3a).
 *
 * - **Oder über die Rollen** mit dem Recht: Eine Rolle mit Recht und ohne Einschränkung lässt alle zu.
 * - **Klammerung** je Rolle (Nr. 39): *sehen* allein für `view` und `export`; *sehen* ∧ *ändern* für `create`,
 *   `update` und `delete`, nur über die Rollen mit diesem Recht.
 * - **Zu bei Fehler:** Eine Einschränkung, die sich nicht (mehr) übersetzen lässt, lässt für ihre Rolle nichts durch;
 *   die übrigen Rollen gelten weiter (Z2a-p).
 * - Super-Admin (ohne „Ansicht als Rolle“) und direkte Rechte am Benutzer: alle. Ohne angemeldete Person: alle (Scope
 *   aus, Nr. 37).
 *
 * Gehalten je Schlüssel aus Person, simulierten Rollen, simulierter Person und App, nicht einfach je Request:
 * WorkRunner::within() wechselt die Person im selben Prozess, der Schlüssel wechselt damit von selbst. Je Schlüssel
 * eine Abfrage (die Einschränkungen der Rollen); geleert beim Speichern einer Rolle, einer Einschränkung oder der
 * Struktur (CustomTableLookup::forget()).
 */
final class RowAccess
{
    /** Aktionen mit der Einschränkung *ändern* zusätzlich zu *sehen*. */
    public const array CHANGING = ['create', 'update', 'delete'];

    /** @var array<string, array<int, array<int, RowRestriction>>> Schlüssel => Rolle => Tabelle => Einschränkung */
    private array $restrictions = [];

    /** @var array<string, RowRule> Schlüssel|Tabelle|Aktion => Regel */
    private array $rules = [];

    public function __construct(private readonly RowFilterCompiler $compiler, private readonly RoleSimulation $simulation) {}

    /**
     * @param  SnapshotSources|null  $sources  angebundene Tabellen aus ihren Datenständen lesen (Auswertungen, Z2c-c)
     */
    public function rule(CustomTable $table, string $action = 'view', ?SnapshotSources $sources = null): RowRule
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return RowRule::all();
        }

        $key = $this->key($user);

        return $this->rules[$key.'|'.$table->id.'|'.$action.'|'.($sources?->key() ?? '-')] ??= $this->ruleFor($user, $key, $table, $action, [], $sources);
    }

    /**
     * Regel für den Scope der Lesestellen (RowAccessScope): *sehen*, aber ohne Filter, wenn die Person gar kein Recht
     * *sehen* auf die Tabelle hat (Z2b-i). Das Tabellenrecht prüfen wie bisher die Einstiegsstellen (DataAccess);
     * Zeilenrechte schränken nur Rollen mit dem Recht ein. So findet z. B. die Auswahl einer Verknüpfung weiter alle
     * Ziele, wenn die Rolle die Zieltabelle nicht sehen darf. master() bleibt streng (rule(): ohne Recht keine).
     * Auch für Lesestellen mit dem Query Builder (RowFilter, Z2c).
     */
    public function forScope(CustomTable $table, ?SnapshotSources $sources = null): RowRule
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return RowRule::all();
        }

        return self::granted($user, $table, 'view') ? $this->rule($table, 'view', $sources) : RowRule::all();
    }

    /**
     * Regel für die Phase „Zeilenrecht“ im Schreibweg (RowWriteGuard, B-020 Z3a): *sehen* ∧ *ändern* je Rolle mit dem
     * Recht der Aktion, aber ohne Filter, wenn die Person das Recht der Aktion gar nicht hat – wie beim Lesen (Z2b-i)
     * prüfen das Tabellenrecht die Einstiegsstellen (Oberfläche, Import, Sammeländerung, Plugin-API), nicht der Writer.
     *
     * @param  'create'|'update'|'delete'  $action
     */
    public function forWrite(CustomTable $table, string $action): RowRule
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return RowRule::all();
        }

        return self::granted($user, $table, $action) ? $this->rule($table, $action) : RowRule::all();
    }

    /**
     * Die Rollen der Person, die ihre Sicht auf die Tabelle einschränken: mit Recht *sehen* und einer Einschränkung
     * *sehen*. Leer, wenn eine Rolle mit dem Recht alles zulässt (dann filtert nichts), wenn die Person das Recht gar
     * nicht hat, für den Super-Admin und ohne Person. Für den Hinweis „Eingeschränkte Ansicht“ (Z2d), aus den schon
     * geladenen Einschränkungen, ohne weitere Abfrage.
     *
     * @return list<string> Namen der Rollen, sortiert
     */
    public function restrictingRoles(CustomTable $table): array
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return [];
        }

        $permission = DataPermissions::name($table->name, 'view');

        if ($user->permissions->contains('name', $permission)) {
            return [];
        }

        $user->loadMissing('roles.permissions');
        $restrictions = $this->restrictions[$this->key($user)] ??= $this->load($user);
        $names = [];

        foreach ($user->roles as $role) {
            if (! $role instanceof Role || ! $role->permissions->contains('name', $permission)) {
                continue;
            }

            if (! is_array($restrictions[(int) $role->getKey()][(int) $table->id]->view_filter ?? null)) {
                return [];
            }

            $names[] = (string) $role->name;
        }

        sort($names);

        return $names;
    }

    /**
     * Regel *sehen* einer Einschränkung für eine **gegebene** Person, ohne die Anmeldung zu wechseln: `user()` ist diese
     * Person, `master()` folgt ihren Rollen. Nur für den Zähler zur Probe im Rollenformular (RowRestrictionProbe,
     * Z2d-b); die Lesestellen folgen weiter `auth()`.
     *
     * @param  array<string, mixed>  $tree  Baum der Einschränkung *sehen*
     *
     * @throws FormulaException wenn der Baum nicht gültig ist
     */
    public function ruleForPerson(User $person, CustomTable $table, array $tree): RowRule
    {
        $person->loadMissing('roles.permissions');
        $key = 'probe|'.(int) $person->getKey();
        $context = new RowFilterContext(
            (int) $person->getKey(),
            fn (CustomTable $master, array $chain): RowRule => $this->ruleFor($person, $key, $master, 'view', $chain, null),
        );
        $prepared = $this->compiler->prepare($table, $tree, $context);

        return RowRule::any([static function (EloquentBuilder|QueryBuilder $query, string $qualifier) use ($prepared): void {
            $query->where(static fn ($q) => $prepared($q, $qualifier));
        }]);
    }

    /** Hat die Person das Recht der Aktion auf die Tabelle, direkt oder über eine Rolle? */
    private static function granted(User $user, CustomTable $table, string $action): bool
    {
        $permission = DataPermissions::name($table->name, $action);
        $user->loadMissing('roles.permissions');

        return $user->permissions->contains('name', $permission)
            || $user->roles->contains(static fn (mixed $role): bool => $role instanceof Role && $role->permissions->contains('name', $permission));
    }

    /** Alles vergessen (Rolle, Einschränkung oder Struktur gespeichert). */
    public function flush(): void
    {
        $this->restrictions = [];
        $this->rules = [];
    }

    /** Person, simulierte Rollen, simulierte Person und App. */
    private function key(User $user): string
    {
        $roles = $this->simulation->active()?->map(static fn (Role $role): int => (int) $role->getKey())->sort()->implode(',');
        $person = $this->simulation->person()?->getKey();

        return implode('|', [(int) $user->getKey(), $roles ?? '-', $person === null ? '-' : (int) $person, (int) $user->current_app_id]);
    }

    /**
     * @param  list<int>  $chain  Tabellen-IDs der master()-Kette bis hier
     */
    private function ruleFor(User $user, string $key, CustomTable $table, string $action, array $chain, ?SnapshotSources $sources): RowRule
    {
        $permission = DataPermissions::name($table->name, $action);

        if ($user->permissions->contains('name', $permission)) {
            return RowRule::all();
        }

        $user->loadMissing('roles.permissions');
        $restrictions = $this->restrictions[$key] ??= $this->load($user);
        $columns = in_array($action, self::CHANGING, true) ? ['view_filter', 'change_filter'] : ['view_filter'];
        $filters = [];

        foreach ($user->roles as $role) {
            if (! $role instanceof Role || ! $role->permissions->contains('name', $permission)) {
                continue;
            }

            $restriction = $restrictions[(int) $role->getKey()][(int) $table->id] ?? null;
            $trees = array_values(array_filter(array_map(static fn (string $column): mixed => $restriction?->{$column}, $columns), 'is_array'));

            if ($trees === []) {
                return RowRule::all();
            }

            $filter = $this->prepare($user, $key, $table, $role, $trees, $chain, $sources);

            if ($filter !== null) {
                $filters[] = $filter;
            }
        }

        return RowRule::any($filters);
    }

    /**
     * Die Einschränkungen einer Rolle, mit Und verknüpft; null, wenn eine davon nicht gültig ist.
     *
     * @param  list<array<string, mixed>>  $trees
     * @param  list<int>  $chain
     * @return (Closure(EloquentBuilder<*>|QueryBuilder, string): void)|null
     */
    private function prepare(User $user, string $key, CustomTable $table, Role $role, array $trees, array $chain, ?SnapshotSources $sources): ?Closure
    {
        // Unter „Ansicht als Rolle“ ist user() die gewählte Person (Z2d), ohne Person leer (Z2a-g).
        $context = new RowFilterContext(
            $this->simulation->isActive() ? $this->simulation->person()?->getKey() : (int) $user->getKey(),
            fn (CustomTable $master, array $masterChain): RowRule => $this->ruleFor($user, $key, $master, 'view', $masterChain, $sources),
            $sources,
        );

        try {
            $prepared = array_map(fn (array $tree): Closure => $this->compiler->prepare($table, $tree, $context, $chain), $trees);
        } catch (FormulaException $e) {
            Log::warning('row_access.invalid', ['role' => $role->name, 'table' => $table->name, 'message' => $e->getMessage()]);

            return null;
        }

        return static function (EloquentBuilder|QueryBuilder $query, string $qualifier) use ($prepared): void {
            foreach ($prepared as $filter) {
                $query->where(static fn ($q) => $filter($q, $qualifier));
            }
        };
    }

    /**
     * Die Einschränkungen aller Rollen der Person, eine Abfrage je Schlüssel.
     *
     * @return array<int, array<int, RowRestriction>>
     */
    private function load(User $user): array
    {
        $byRole = [];

        foreach (RowRestriction::query()->whereIn('role_id', $user->roles->modelKeys())->get() as $restriction) {
            $byRole[$restriction->role_id][$restriction->custom_table_id] = $restriction;
        }

        return $byRole;
    }
}
