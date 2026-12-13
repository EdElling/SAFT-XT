<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-142 P4.1 (ARCHITECTURE Nr. 91, PROCESSES.md §5.2): App-Recht mail.send – *E-Mails: versenden*: der Befehl `mail`
 * im Namen der Person (Plugin, Assistent) und die Freigabe von Regeln, Läufen und Prozessen, die E-Mails versenden.
 * Wird keiner Rolle vergeben; die Rollen der Apps bekommen es über das Rollenformular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('mail.send', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'mail.send')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
