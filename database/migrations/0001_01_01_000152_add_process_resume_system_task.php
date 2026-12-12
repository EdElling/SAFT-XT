<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Neue System-Aufgabe „Prozesse fortsetzen“ (B-142 P3.1, PROCESSES.md §7.3): alle fünf Minuten, eingeschaltet; weckt
 * Instanzen, deren Weckzeit erreicht ist. Eine vorhandene bleibt unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('scheduled_tasks')->where('type', 'process_resume')->where('is_system', true)->exists()) {
            return;
        }

        $now = now();

        DB::table('scheduled_tasks')->insert([
            'name' => null, 'type' => 'process_resume', 'parameters' => null,
            'frequency' => 'every_minutes', 'interval_hours' => null, 'at_time' => '00:00', 'weekday' => null,
            'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('scheduled_tasks')->where('is_system', true)->where('type', 'process_resume')->delete();
    }
};
