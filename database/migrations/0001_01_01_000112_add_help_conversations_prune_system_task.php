<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Neue System-Aufgabe „Hilfe-Unterhaltungen aufräumen“ (täglich 03:50, eingeschaltet, 180 Tage; B-054): löscht
 * Unterhaltungen mit dem Hilfe-Assistenten ohne Änderung seit der Frist. Eine vorhandene bleibt unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('scheduled_tasks')->where('type', 'help_conversations_prune')->where('is_system', true)->exists()) {
            return;
        }

        $now = now();
        DB::table('scheduled_tasks')->insert([
            'name' => null, 'type' => 'help_conversations_prune', 'parameters' => json_encode(['days' => 180]),
            'frequency' => 'daily', 'interval_hours' => null, 'at_time' => '03:50', 'weekday' => null,
            'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('scheduled_tasks')->where('is_system', true)->where('type', 'help_conversations_prune')->delete();
    }
};
