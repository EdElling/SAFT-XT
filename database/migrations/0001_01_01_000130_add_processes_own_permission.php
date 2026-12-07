<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-142 P1b.1 (ARCHITECTURE Nr. 51, PROCESSES.md §5.4): App-Recht processes.own – *Eigene Automatisierungen*: persönliche
 * Läufe anlegen, ändern, planen und starten; sie laufen als ihre Eigentümerin mit deren Rechten. Wird keiner Rolle
 * vergeben; die Rollen der Apps bekommen es über das Rollenformular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('processes.own', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'processes.own')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
