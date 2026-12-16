<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Startrecht je Gruppe (B-273 W4, ARCHITECTURE Nr. 108): `processes.group.<uuid>` für die Gruppen, die vor W4 angelegt
 * wurden. Neue Gruppen legen ihr Recht selbst an. Keine Rolle erhält es automatisch.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('process_groups')->pluck('uuid') as $uuid) {
            Permission::findOrCreate('processes.group.'.$uuid, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'like', 'processes.group.%')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
