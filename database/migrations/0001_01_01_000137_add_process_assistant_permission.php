<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-233 (ARCHITECTURE Nr. 69): App-Recht processes.assistant – *KI-Assistent: Läufe*, der Assistent im Andockfenster der
 * Seiten eines Laufs (anlegen und bearbeiten, für alle und persönlich). Wird keiner Rolle vergeben; die Rollen der Apps
 * bekommen es über das Rollenformular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('processes.assistant', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'processes.assistant')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
