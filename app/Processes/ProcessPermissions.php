<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Models\ProcessDefinition;
use App\Models\User;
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
