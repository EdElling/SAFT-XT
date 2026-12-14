<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 P6a.2a (PROCESSES.md §11, Frage 16): Pflichtgrenze „Laufzeit bis“ einer flüchtigen Instanz der Art `process`
 * (Definition in der Instanz, etwa ein Vorschlag des Assistenten). Die Aufgabenart „Prozesse fortsetzen“ hält offene
 * Instanzen über den Index fest, sobald die Zeit erreicht ist; die Person kann verlängern. Anders als `expires_at`
 * (B-223) bricht nichts ab.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->timestamp('run_until')->nullable()->after('wake_at');
            $table->index(['status', 'run_until']);
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropIndex(['status', 'run_until']);
            $table->dropColumn('run_until');
        });
    }
};
