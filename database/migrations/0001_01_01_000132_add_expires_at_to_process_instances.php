<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B-223 (PROCESSES.md §8.4): Eine wartende (Vorschau) oder angehaltene Instanz verfällt. `expires_at` wird beim Eintritt
 * in `waiting` bzw. `paused` gesetzt (Wartezeit aus `limits.expire_hours` der Definition oder der Vorgabe in den
 * Einstellungen) und beim Weiterlaufen geleert. Die Aufgabenart „Abgelaufene Läufe abbrechen“ sucht über den Index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('finished_at');
            $table->index(['status', 'expires_at']);
        });

        // Schon wartende bzw. angehaltene Instanzen verfallen ab jetzt nach der Vorgabe (24 Stunden), nicht nie.
        DB::table('process_instances')->whereIn('status', ['waiting', 'paused'])->whereNull('expires_at')
            ->update(['expires_at' => now()->addHours(24)]);
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn('expires_at');
        });
    }
};
