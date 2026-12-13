<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-142 P3.4b (ARCHITECTURE Nr. 90, PROCESSES.md §7.7): App-Recht processes.monitor – *Prozesse: überwachen*: die
 * Instanzen der Läufe und Prozesse für alle einer App sehen, anhalten, fortsetzen, abbrechen, einen Schritt wiederholen
 * und zurücknehmen, ohne die Definitionen zu ändern. Wird keiner Rolle vergeben; die Rollen der Apps bekommen es über
 * das Rollenformular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('processes.monitor', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'processes.monitor')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
