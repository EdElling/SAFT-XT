<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menü „Meine Aufgaben“ (B-142 P3.3, PROCESSES.md §10, ARCHITECTURE Nr. 88): oben gleich nach dem Dashboard, für jede
 * angemeldete Person (ohne Recht am Eintrag; die Seite zeigt nur die eigenen Aufgaben). Systemmenü mit Kennung und ohne
 * Text (Nr. 36); die Bezeichnung kommt aus lang/<sprache>/menus.php.
 */
return new class extends Migration
{
    private const string KEY = 'my_tasks';

    private const string ROUTE = 'filament.admin.resources.my-tasks.index';

    public function up(): void
    {
        if (DB::table('menus')->where('system_key', self::KEY)->orWhere('route', self::ROUTE)->exists()) {
            return;
        }

        DB::table('menus')->insert([
            'uuid' => (string) Str::uuid(),
            'parent_id' => null,
            'system_key' => self::KEY,
            'label' => null,
            'route' => self::ROUTE,
            'icon' => 'heroicon-o-inbox-stack',
            'permission_name' => null,
            'sort_order' => 5,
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
