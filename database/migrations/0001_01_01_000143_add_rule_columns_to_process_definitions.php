<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P2.1 (ARCHITECTURE Nr. 78, RULES.md §9): Regeln liegen in process_definitions mit Art `rule`. Eigen für sie
 * sind die Grundtabelle der freigegebenen Version (für die Suche je Tabelle beim Speichern) und die Reihenfolge je
 * Tabelle. Wird die Tabelle gelöscht, bleibt die Regel ohne Grundtabelle und läuft nicht mehr.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->foreignId('custom_table_id')->nullable()->after('kind')->constrained('custom_tables')->nullOnDelete();
            $table->integer('sort_order')->default(0)->after('custom_table_id');
            $table->index(['custom_table_id', 'kind', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropIndex(['custom_table_id', 'kind', 'is_active']);
            $table->dropConstrainedForeignId('custom_table_id');
            $table->dropColumn('sort_order');
        });
    }
};
