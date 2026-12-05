<?php

declare(strict_types=1);

namespace App\Apps;

use App\Models\App;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * App-Rechte (B-107; B-187 A1, ARCHITECTURE Nr. 60): Eine Person hat ein App-Recht für ein Objekt der App X, wenn eine
 * ihrer Rollen der App X es gibt (nur bei aktiver App), ein Profil (Rolle ohne App) es gibt oder es ihr direkt gegeben
 * ist. Objekte ohne App (Systemmenüs, System-Aufgaben, Arbeiten ohne App) verwaltet nur, wer das Recht über ein Profil
 * oder direkt hat. Der Super-Admin hat alle Rechte in allen Apps. Bei „Ansicht als Rolle“ zählen die simulierten
 * Rollen, weil nur die geladenen Rollen gelesen werden.
 *
 * App-Rechte (PermissionScopes::APP) werden nie mit can() allein geprüft; der Architekturtest wacht darüber.
 */
final class AppPermissions
{
    /** Recht für ein Objekt der App $appId (null: Objekt ohne App). */
    public static function can(User $user, string $permission, ?int $appId): bool
    {
        if ($user->isSuperAdmin() || self::everywhere($user, $permission)) {
            return true;
        }

        return $appId !== null && self::viaAppRole($user, $permission, $appId);
    }

    /** In der aktuellen App. */
    public static function current(User $user, string $permission): bool
    {
        return self::can($user, $permission, app(CurrentApp::class)->id($user));
    }

    /** Recht in mindestens einer App oder über ein Profil (Listen und Anlegen ohne Datensatz). */
    public static function anywhere(User $user, string $permission): bool
    {
        if ($user->isSuperAdmin() || self::everywhere($user, $permission)) {
            return true;
        }

        return self::roles($user)->contains(static fn (Role $role): bool => $role->app_id !== null
            && $role->app?->is_active === true
            && $role->permissions->contains('name', $permission));
    }

    /**
     * Apps, in denen die Person das Recht hat, in der Reihenfolge der Seite „Apps“. Über ein Profil alle Apps, auch
     * inaktive (zentrale Verwaltung); über eine Rolle mit App nur deren App, solange sie aktiv ist.
     *
     * @return list<int>
     */
    public static function appIds(User $user, string $permission): array
    {
        $apps = App::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'is_active']);

        if ($user->isSuperAdmin() || self::everywhere($user, $permission)) {
            return $apps->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        }

        return $apps
            ->filter(static fn (App $app): bool => self::viaAppRole($user, $permission, (int) $app->id))
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * Listenabfrage auf die Objekte begrenzen, für die die Person das Recht hat: Objekte ihrer Apps, Objekte ohne App
     * nur mit dem Recht über ein Profil. Ein fremdes Objekt ist so auch über die Adresse nicht zu finden (404).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scope(Builder $query, ?User $user, string $permission, string $column = 'app_id'): Builder
    {
        if ($user !== null && ($user->isSuperAdmin() || self::everywhere($user, $permission))) {
            return $query;
        }

        return $query->whereIn($query->qualifyColumn($column), $user === null ? [] : self::appIds($user, $permission));
    }

    /**
     * Speichern gegen die resultierende App (APP_ADMIN.md §5.3): Recht in der neuen App, bei einem Wechsel zusätzlich in
     * der bisherigen. Sonst 403 – das Formular bietet fremde Apps gar nicht an, ein manipulierter Wert endet hier.
     */
    public static function authorizeStore(User $user, string $permission, ?int $newAppId, ?int $oldAppId = null, bool $exists = false): void
    {
        abort_unless(self::can($user, $permission, $newAppId), 403);

        if ($exists && $oldAppId !== $newAppId) {
            abort_unless(self::can($user, $permission, $oldAppId), 403);
        }
    }

    /** Direkt gegebenes Recht oder Recht über ein Profil: gilt in allen Apps und für Objekte ohne App. */
    private static function everywhere(User $user, string $permission): bool
    {
        if ($user->getDirectPermissions()->contains('name', $permission)) {
            return true;
        }

        return self::roles($user)->contains(static fn (Role $role): bool => $role->app_id === null && $role->permissions->contains('name', $permission));
    }

    private static function viaAppRole(User $user, string $permission, int $appId): bool
    {
        return self::roles($user)->contains(static fn (Role $role): bool => $role->app_id === $appId
            && $role->app?->is_active === true
            && $role->permissions->contains('name', $permission));
    }

    /** @return Collection<int, Role> geladene (bei „Ansicht als Rolle“: simulierte) Rollen */
    private static function roles(User $user): Collection
    {
        return $user->roles->loadMissing(['permissions:id,name', 'app:id,is_active'])->toBase()->whereInstanceOf(Role::class);
    }
}
