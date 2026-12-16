<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Apps\GrantablePermissions;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rollen mit einem Startrecht, gepflegt von der Seite der Definition bzw. der Gruppe (B-273 W4, ARCHITECTURE Nr. 108,
 * WORKFLOWS.md §6 Punkt 2): dasselbe Recht wie im Rollenformular (`processes.run.<key>` bzw. `processes.group.<uuid>`),
 * vergeben nur mit *Rollen: bearbeiten* in der App und nur über `GrantablePermissions`. Auch der Dialog „Muster
 * einschalten“ nutzt diese Klasse.
 */
final class StartRoles
{
    /**
     * Rollen der App, deren Rechte die Person ändern darf: alle Rollen der App mit *Rollen: bearbeiten*, sonst keine.
     *
     * @return array<int, string> Kennung => Name
     */
    public static function grantable(User $user, int $appId): array
    {
        if (! AppPermissions::can($user, 'roles.update', $appId)) {
            return [];
        }

        return self::roles($appId);
    }

    /**
     * Rollen der App, die das Recht haben, nach Namen.
     *
     * @return array<int, string> Kennung => Name
     */
    public static function holders(string $permission, int $appId): array
    {
        return Role::query()->where('app_id', $appId)
            ->whereHas('permissions', static fn ($query) => $query->where('name', $permission))
            ->orderBy('name')->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])->all();
    }

    /**
     * Das Recht genau den gewählten Rollen der App geben: hinzufügen, was neu gewählt ist (wenn das Recht vergebbar ist),
     * entfernen, was abgewählt ist. Rollen, die die Person nicht ändern darf, bleiben unberührt.
     *
     * @param  iterable<int|string>  $roleIds
     */
    public static function sync(User $user, string $permission, int $appId, iterable $roleIds): void
    {
        $grantable = array_keys(self::grantable($user, $appId));

        if ($grantable === [] || ! Permission::query()->where('name', $permission)->where('guard_name', 'web')->exists()) {
            return;
        }

        $chosen = array_values(array_intersect(array_map('intval', [...$roleIds]), $grantable));
        $current = array_keys(self::holders($permission, $appId));
        $allowed = GrantablePermissions::filter([$permission], $appId, GrantablePermissions::isCentral($user, 'update')) !== [];
        $add = $allowed ? array_diff($chosen, $current) : [];
        $remove = array_diff(array_intersect($current, $grantable), $chosen);

        if ($add === [] && $remove === []) {
            return;
        }

        foreach (Role::query()->whereKey([...$add, ...$remove])->get() as $role) {
            /** @var Role $role */
            in_array((int) $role->id, $add, true) ? $role->givePermissionTo($permission) : $role->revokePermissionTo($permission);
            // Wie das Rollenformular: Freigaben der Mitglieder neu prüfen (B-225).
            app(ApprovalWatch::class)->role($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return array<int, string> */
    private static function roles(int $appId): array
    {
        return Role::query()->where('app_id', $appId)->orderBy('name')->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])->all();
    }
}
