<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menü „Automatisierung › Übersicht“ (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): Seite „Automatisierung“ der
 * aktuellen App mit den Sichten „Starten“ und „Überwachen“, als erster Eintrag der Gruppe „Automatisierung“
 * (Migration 123). Systemmenü mit Kennung und ohne Text (Nr. 36); die Bezeichnung kommt aus
 * lang/<sprache>/menus.php. Ohne Recht am Eintrag: Sichtbar ist er, wenn die Seite es erlaubt.
 */
return new class extends Migration
{
    private const string GROUP = 'automation';

    private const string KEY = 'automation.overview';

    private const string ROUTE = 'filament.admin.pages.automation';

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
            'icon' => 'heroicon-o-squares-2x2',
            'permission_name' => null,
            'sort_order' => 1,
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
