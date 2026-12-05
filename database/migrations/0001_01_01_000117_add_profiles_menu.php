<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menüeintrag „Profile“ (B-220) unter Administration › Benutzer und Zugriff, direkt nach „Rollen“. Profile (Rollen ohne
 * App, Nr. 35) haben eine eigene Liste; die Rollenliste zeigt nur noch Rollen mit App. Systemmenü mit Kennung und ohne
 * Text (Nr. 36): die Bezeichnung kommt aus lang/<sprache>/menus.php. Sichtbar nur für die zentrale Verwaltung
 * (MenuNavigationBuilder prüft den Zugang der Resource). Kein Eingriff ins Datenmodell.
 */
return new class extends Migration
{
    private const string KEY = 'admin.access.profiles';

    private const string ROUTE = 'filament.admin.resources.profiles.index';

    public function up(): void
    {
        $parent = DB::table('menus')->where('system_key', 'admin.access')->value('id');

        if ($parent === null || DB::table('menus')->where('system_key', self::KEY)->orWhere('route', self::ROUTE)->exists()) {
            return;
        }

        DB::table('menus')->insert([
            'uuid' => (string) Str::uuid(),
            'parent_id' => $parent,
            'system_key' => self::KEY,
            'label' => null,
            'route' => self::ROUTE,
            'icon' => 'heroicon-o-identification',
            'permission_name' => 'roles.view',
            'sort_order' => 25,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('system_key', self::KEY)->delete();
    }
};
