<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menü „Automatisierung › Überwachung“ (B-142 P3.4b, PROCESSES.md §7.7, §12, ARCHITECTURE Nr. 90): Liste der Instanzen
 * der Apps, in denen die Person Prozesse verwaltet oder überwacht, nach Regeln, Läufen und Prozessen in der Gruppe
 * „Automatisierung“ (Migration 123). Systemmenü mit Kennung und ohne Text (Nr. 36); die Bezeichnung kommt aus
 * lang/<sprache>/menus.php. Ohne Recht am Eintrag: Sichtbar ist er, wenn die Resource es erlaubt.
 */
return new class extends Migration
{
    private const string GROUP = 'automation';

    private const string KEY = 'automation.monitoring';

    private const string ROUTE = 'filament.admin.resources.process-instances.index';

    public function up(): void
    {
        $group = DB::table('menus')->where('system_key', self::GROUP)->value('id');

        if ($group === null || DB::table('menus')->where('system_key', self::KEY)->orWhere('route', self::ROUTE)->exists()) {
            return;
        }

        DB::table('menus')->insert([
            'uuid' => (string) Str::uuid(),
            'parent_id' => $group,
            'system_key' => self::KEY,
            'label' => null,
            'route' => self::ROUTE,
            'icon' => 'heroicon-o-eye',
            'permission_name' => null,
            'sort_order' => 20,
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
