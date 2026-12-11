<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Neue System-Aufgabe „Regelprotokoll kürzen“ (B-142 P2.3, täglich um 03:35, 30 Tage, eingeschaltet); eine vorhandene
 * bleibt unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('scheduled_tasks')->where('type', 'rule_runs_prune')->where('is_system', true)->exists()) {
            return;
        }

        $now = now();
        DB::table('scheduled_tasks')->insert([
            'name' => null, 'type' => 'rule_runs_prune', 'parameters' => json_encode(['days' => 30]),
            'frequency' => 'daily', 'interval_hours' => null, 'at_time' => '03:35', 'weekday' => null,
            'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('scheduled_tasks')->where('is_system', true)->where('type', 'rule_runs_prune')->delete();
    }
};
