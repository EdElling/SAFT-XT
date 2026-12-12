<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.1 (PROCESSES.md §7.2, §7.3, ARCHITECTURE Nr. 86): Weckzeit einer Instanz, die an einem Wartepunkt auf Zeit
 * steht (`wait until`/`for`). Die Aufgabenart „Prozesse fortsetzen“ sucht über den Index. Anders als `expires_at`
 * (B-223) ist `wake_at` kein Verfall: Zur Weckzeit läuft die Instanz weiter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->timestamp('wake_at')->nullable()->after('expires_at');
            $table->index(['status', 'wake_at']);
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropIndex(['status', 'wake_at']);
            $table->dropColumn('wake_at');
        });
    }
};
