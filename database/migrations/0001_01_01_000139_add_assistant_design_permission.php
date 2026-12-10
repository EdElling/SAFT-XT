<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-051 P6b.1a (ARCHITECTURE Nr. 51, AI_AGENTS.md §13.2): App-Recht assistant.design – *KI-Assistent: App gestalten*,
 * der Assistent · Gestalten einer bestehenden App (Fachkonzept, Datenmodell ergänzen). Rollen einer App, die dort schon
 * den Tabellen-Assistenten haben (custom_tables.assistant), bekommen es dazu; sonst vergibt es die Verwaltung.
 */
return new class extends Migration
{
    public function up(): void
    {
        $design = Permission::findOrCreate('assistant.design', 'web');
        $tables = Permission::query()->where('name', 'custom_tables.assistant')->where('guard_name', 'web')->first();

        if ($tables !== null) {
            $roleIds = DB::table('role_has_permissions')
                ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
                ->where('role_has_permissions.permission_id', $tables->id)
                ->whereNotNull('roles.app_id')
                ->pluck('roles.id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $design->id, 'role_id' => $roleId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'assistant.design')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
