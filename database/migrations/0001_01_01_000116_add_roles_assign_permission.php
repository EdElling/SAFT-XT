<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-187 A3 (ARCHITECTURE Nr. 60, APP_ADMIN.md §7): App-Recht roles.assign – Personen Rollen zuweisen und entziehen,
 * getrennt von „Rollen: bearbeiten“. Wer bisher Benutzer bearbeiten durfte (users.update über ein Profil oder direkt),
 * erhält es, damit sich für die zentrale Verwaltung nichts ändert. Rollen mit App enthalten seit Migration 115 kein
 * users.update mehr.
 */
return new class extends Migration
{
    public function up(): void
    {
        $assign = Permission::findOrCreate('roles.assign', 'web');
        $update = DB::table('permissions')->where('name', 'users.update')->where('guard_name', 'web')->value('id');

        if ($update !== null) {
            $profiles = DB::table('role_has_permissions')
                ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
                ->where('role_has_permissions.permission_id', $update)
                ->whereNull('roles.app_id')
                ->pluck('roles.id');

            foreach ($profiles as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $assign->id, 'role_id' => $roleId]);
            }

            foreach (DB::table('model_has_permissions')->where('permission_id', $update)->get(['model_type', 'model_id']) as $direct) {
                DB::table('model_has_permissions')->insertOrIgnore([
                    'permission_id' => $assign->id,
                    'model_type' => $direct->model_type,
                    'model_id' => $direct->model_id,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'roles.assign')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
