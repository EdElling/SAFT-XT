<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menü „Automatisierung › Läufe“ (B-142 P1a.2, PROCESSES.md §12 und Frage 14): eigene Gruppe auf oberster Ebene
 * zwischen „Auswertungen“ und „Administration“, weil auch Personen, die Läufe nur starten, sie sehen (unter
 * Administration bliebe die Gruppe für sie leer). Später kommen Regeln und Prozesse dazu. Systemmenüs mit Kennung und
 * ohne Text (Nr. 36); die Bezeichnungen kommen aus lang/<sprache>/menus.php. Ohne Recht am Eintrag: Sichtbar ist er,
 * wenn die Resource es erlaubt (verwalten oder ein Lauf zum Starten, MenuNavigationBuilder::resourceAllows()).
 */
return new class extends Migration
{
    private const string GROUP = 'automation';

    private const string KEY = 'automation.runs';

    private const string ROUTE = 'filament.admin.resources.process-definitions.index';

    public function up(): void
    {
        if (DB::table('menus')->where('system_key', self::KEY)->orWhere('route', self::ROUTE)->exists()) {
            return;
        }

        $group = DB::table('menus')->where('system_key', self::GROUP)->value('id') ?? DB::table('menus')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'parent_id' => null,
            'system_key' => self::GROUP,
            'label' => null,
            'route' => null,
            'icon' => null,
            'permission_name' => null,
            'sort_order' => 850,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('menus')->insert([
            'uuid' => (string) Str::uuid(),
            'parent_id' => $group,
            'system_key' => self::KEY,
            'label' => null,
            'route' => self::ROUTE,
            'icon' => 'heroicon-o-play-circle',
            'permission_name' => null,
            'sort_order' => 10,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('system_key', self::KEY)->delete();
        DB::table('menus')->where('system_key', self::GROUP)->whereNotExists(
            static fn ($query) => $query->from('menus as children')->whereColumn('children.parent_id', 'menus.id'),
        )->delete();
    }
};
