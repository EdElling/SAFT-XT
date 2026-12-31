<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Neue System-Aufgabe „Einmalige Ausführungen aufräumen“ (B-275/E2, täglich um 03:55, eingeschaltet): ausgeführte nach 365
 * Tagen, nie freigegebene nach 30. Eine vorhandene bleibt unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('scheduled_tasks')->where('type', 'process_prune')->where('is_system', true)->exists()) {
            return;
        }

        $now = now();
        DB::table('scheduled_tasks')->insert([
            'name' => null, 'type' => 'process_prune', 'parameters' => json_encode(['days' => 365, 'proposed_days' => 30]),
            'frequency' => 'daily', 'interval_hours' => null, 'at_time' => '03:55', 'weekday' => null,
            'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('scheduled_tasks')->where('is_system', true)->where('type', 'process_prune')->delete();
    }
};
