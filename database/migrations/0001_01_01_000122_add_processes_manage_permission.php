<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-142 P1a.2 (PROCESSES.md Frage 7, ARCHITECTURE Nr. 60): App-Recht processes.manage – Läufe einer App anlegen,
 * ändern, freigeben und fremde Instanzen sehen. Vorläufig nur für die Administration: Es wird keiner Rolle vergeben
 * (der Super-Admin hat es über Gate::after); App-Verantwortliche bekommen es über eine Rolle ihrer App. Die Rechte je
 * Definition (processes.run.<key>) legt SAFT beim Speichern einer Definition an.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('processes.manage', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'like', 'processes.%')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
