<?php

declare(strict_types=1);

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Dashboard-Widget „Meine Aufgaben“ (B-142 P3.3, ARCHITECTURE Nr. 88): persönliches Recht widgets.my_tasks, gleich an
 * alle Rollen und Profile, die „Meine letzten Änderungen“ sehen.
 */
return new class extends Migration
{
    private const string PERMISSION = 'widgets.my_tasks';

    public function up(): void
    {
        $permission = Permission::findOrCreate(self::PERMISSION, 'web');

        Role::query()->whereHas('permissions', static fn ($query) => $query->where('name', 'widgets.my_changes'))
            ->get()
            ->each(static fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', self::PERMISSION)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
