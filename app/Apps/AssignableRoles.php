<?php

declare(strict_types=1);

namespace App\Apps;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Welche Rollen eine Person anderen zuweisen und entziehen darf (B-187 A3, ARCHITECTURE Nr. 60, APP_ADMIN.md §7) – das
 * Gegenstück zu GrantablePermissions. Massgeblich ist das App-Recht „Rollen: zuweisen“ (roles.assign) in der App der
 * Rolle: Eine Rolle der App X weist zu, wer es in X hat (Rolle von X bei aktiver App) oder über ein Profil; ein Profil
 * (Rolle ohne App) nur, wer es über ein Profil hat. Den Super-Admin weist nur ein Super-Admin zu.
 *
 * Reiter „Mitglieder“ und Benutzerformular nutzen diese Klasse; die Prüfung auf dem Server (authorize) gilt für jede
 * hinzugefügte und jede entfernte Rolle.
 */
final class AssignableRoles
{
    public const string PERMISSION = 'roles.assign';

    public static function canAssign(User $editor, Role $role): bool
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return $editor->isSuperAdmin();
        }

        return AppPermissions::can($editor, self::PERMISSION, $role->app_id);
    }

    /**
     * Abfrage der Rollen, die die Person zuweisen darf (Auswahl im Benutzerformular).
     *
     * @param  Builder<Role>  $query
     * @return Builder<Role>
     */
    public static function scope(Builder $query, User $editor): Builder
    {
        $query->where($query->qualifyColumn('guard_name'), 'web');

        if ($editor->isSuperAdmin()) {
            return $query;
        }

        $query->where($query->qualifyColumn('name'), '!=', User::ROLE_SUPER_ADMIN);

        if (AppPermissions::can($editor, self::PERMISSION, null)) {
            return $query;
        }

        return $query->whereIn($query->qualifyColumn('app_id'), AppPermissions::appIds($editor, self::PERMISSION));
    }

    /**
     * Zuweisen bzw. Entziehen prüfen: Jede hinzugefügte und jede entfernte Rolle muss zuweisbar sein, sonst 403. Die
     * Auswahl bietet nichts anderes an – ein manipulierter Wert endet hier.
     *
     * @param  iterable<int|string>  $before  Rollen-IDs vorher
     * @param  iterable<int|string>  $after  Rollen-IDs nachher
     */
    public static function authorize(User $editor, iterable $before, iterable $after): void
    {
        $before = self::ids($before);
        $after = self::ids($after);
        $changed = array_values(array_unique([...array_diff($after, $before), ...array_diff($before, $after)]));

        if ($changed === []) {
            return;
        }

        /** @var Collection<int, Role> $roles */
        $roles = Role::query()->whereKey($changed)->get();

        abort_unless($roles->count() === count($changed), 403);
        abort_unless($roles->every(static fn (Role $role): bool => self::canAssign($editor, $role)), 403);
    }

    /**
     * Auswahl im Benutzerformular prüfen: Die Auswahl enthält nur zuweisbare Rollen; Rollen der Person, die die
     * bearbeitende Person nicht zuweisen darf, bleiben beim Speichern erhalten (Filament entfernt nur Werte der
     * eingeschränkten Abfrage). Massgeblich ist der Zustand danach.
     *
     * @param  iterable<int|string>  $current  Rollen-IDs der Person vor dem Speichern
     * @param  iterable<int|string>  $selected  Rollen-IDs der Auswahl
     */
    public static function authorizeSelection(User $editor, iterable $current, iterable $selected): void
    {
        $current = self::ids($current);
        $kept = Role::query()->whereKey($current)->get()
            ->reject(static fn (Role $role): bool => self::canAssign($editor, $role))
            ->map(static fn (Role $role): int => (int) $role->getKey())
            ->all();

        self::authorize($editor, $current, [...$kept, ...self::ids($selected)]);
    }

    /**
     * @param  iterable<int|string>  $ids
     * @return list<int>
     */
    private static function ids(iterable $ids): array
    {
        $result = [];

        foreach ($ids as $id) {
            $result[] = (int) $id;
        }

        return array_values(array_unique($result));
    }
}
