<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Models\ProcessDefinition;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rechte der Läufe (PROCESSES.md §8.5, Frage 7, ARCHITECTURE Nr. 60): *Prozesse: verwalten* (`processes.manage`) und je
 * Definition `processes.run.<key>`, beides App-Rechte. Das Recht je Definition legt SAFT beim Speichern an und entfernt
 * es mit der Definition; ein geänderter Schlüssel benennt es um (Rollen behalten es).
 */
final class ProcessPermissions
{
    public const string MANAGE = 'processes.manage';

    public static function canManage(User $user, ?int $appId): bool
    {
        return AppPermissions::can($user, self::MANAGE, $appId);
    }

    /** Starten: Recht je Definition oder verwalten, in der App der Definition. */
    public static function canStart(User $user, ProcessDefinition $definition): bool
    {
        return self::canManage($user, $definition->app_id) || AppPermissions::can($user, $definition->runPermission(), $definition->app_id);
    }

    /**
     * Aktive Definitionen für alle, die die Person über das Recht je Definition starten darf (Liste „Läufe“ für Personen
     * ohne *verwalten*).
     *
     * @return list<int>
     */
    public static function startableIds(User $user): array
    {
        return ProcessDefinition::query()->where('is_active', true)->whereNull('owner_id')->get(['id', 'app_id', 'key'])
            ->filter(static fn (ProcessDefinition $definition): bool => self::canStart($user, $definition))
            ->map(static fn (ProcessDefinition $definition): int => (int) $definition->id)
            ->values()->all();
    }

    /** Sieht die Person die Liste „Läufe“: verwalten in einer App oder mindestens ein Lauf zum Starten. */
    public static function seesList(User $user): bool
    {
        return AppPermissions::anywhere($user, self::MANAGE) || self::startableIds($user) !== [];
    }

    /** Liste „Läufe“: alle Definitionen der Apps, deren Läufe die Person verwaltet, dazu die, die sie starten darf. */
    public static function scope(Builder $query, User $user): Builder
    {
        if (AppPermissions::can($user, self::MANAGE, null)) {
            return $query;
        }

        $apps = AppPermissions::appIds($user, self::MANAGE);
        $startable = self::startableIds($user);

        return $query->where(static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('app_id'), $apps)
            ->orWhereIn($query->qualifyColumn('id'), $startable));
    }

    public static function sync(ProcessDefinition $definition): void
    {
        $previous = $definition->getOriginal('key');
        $name = $definition->runPermission();

        if (is_string($previous) && $previous !== $definition->key) {
            Permission::query()->where('name', ProcessDefinition::RUN_PERMISSION_PREFIX.$previous)->update(['name' => $name]);
        }

        Permission::findOrCreate($name, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function remove(ProcessDefinition $definition): void
    {
        Permission::query()->where('name', $definition->runPermission())->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
