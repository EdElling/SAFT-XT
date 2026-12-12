<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-267 (ARCHITECTURE Nr. 85): App-Recht assistant.formulas – *KI-Assistent: Formeln*, die KI-Hilfe im Formeleditor
 * („Formel aus Worten“, „Formel erklären“). Es wird keiner Rolle vergeben (der Super-Admin hat es über Gate::after);
 * die Rollen der Apps bekommen es über das Rollenformular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('assistant.formulas', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'assistant.formulas')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
