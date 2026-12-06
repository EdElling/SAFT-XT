<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-051 A1a (ARCHITECTURE Nr. 51, AI_AGENTS.md §13.2): App-Recht assistant.data – *Assistent: Daten bearbeiten*. Es wird
 * keiner Rolle vergeben (der Super-Admin hat es über Gate::after); die Verwaltung einer App gibt es über ihre Rollen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('assistant.data', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'assistant.data')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
