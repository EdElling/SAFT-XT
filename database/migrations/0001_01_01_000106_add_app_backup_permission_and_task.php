<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * App-Sicherung (B-141, W1): Recht apps.backup (Liste der Sicherungen, „Jetzt sichern“) für alle Rollen, die Apps
 * verwalten dürfen, und ab Werk eine Aufgabe „App sichern“ für alle Apps, täglich um 02:50 (nach Vollsicherung und
 * Aufräumen), eingeschaltet. Keine System-Aufgabe: Zeitplan, Aufbewahrung und Umfang lassen sich ändern, sie lässt
 * sich auch löschen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $backup = Permission::findOrCreate('apps.backup', 'web');
        $manage = DB::table('permissions')->where('name', 'apps.manage')->where('guard_name', 'web')->value('id');

        if ($manage !== null) {
            foreach (DB::table('role_has_permissions')->where('permission_id', $manage)->pluck('role_id') as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $backup->id, 'role_id' => $roleId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (DB::table('scheduled_tasks')->where('type', 'app_backup')->exists()) {
            return;
        }

        $now = now();
        DB::table('scheduled_tasks')->insert([
            'name' => null, 'type' => 'app_backup',
            'parameters' => json_encode(['app' => null, 'files' => true, 'keep' => 7, 'days' => 30]),
            'frequency' => 'daily', 'interval_hours' => null, 'at_time' => '02:50', 'weekday' => null,
            'is_active' => true, 'is_system' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('scheduled_tasks')->where('type', 'app_backup')->delete();
        Permission::query()->where('name', 'apps.backup')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
