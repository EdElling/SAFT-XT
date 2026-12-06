<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1b.1 (ARCHITECTURE Nr. 50, PROCESSES.md §7.6): Rücknahme einer Instanz über den Kopf je Kennung. Die Rücknahme
 * ist eine Arbeit (`undo`), keine eigene Instanz; an der Instanz stehen Zeitpunkt, Person und Zählungen der letzten
 * Rücknahme. Zustand `undone` (string, ohne Schemaänderung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->timestamp('undone_at')->nullable()->after('finished_at');
            $table->foreignId('undone_by')->nullable()->after('undone_at')->constrained('users')->nullOnDelete();
            $table->json('undo_result')->nullable()->after('undone_by');
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('undone_by');
            $table->dropColumn(['undone_at', 'undo_result']);
        });
    }
};
