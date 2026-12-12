<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.2 (PROCESSES.md §7.2, §9, ARCHITECTURE Nr. 87): der Datensatz eines Prozesses, der beim Speichern bzw. aus
 * einer Regel gestartet wurde (`trigger.on: record`, `@record`) – Tabelle über ihre id und Schlüssel. Je Prozess und
 * Datensatz gibt es höchstens eine offene Instanz (Index). `depth` ist die Starttiefe: Startet ein Stück einer Instanz
 * über eine Regel einen weiteren Prozess, ist dessen Tiefe um 1 höher, auch über Wartepunkte hinweg (Schutz vor Kreisen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->foreignId('record_table_id')->nullable()->after('app_id')->constrained('custom_tables')->nullOnDelete();
            $table->string('record_key', 64)->nullable()->after('record_table_id');
            $table->unsignedTinyInteger('depth')->default(0)->after('record_key');
            $table->index(['process_definition_id', 'record_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropIndex(['process_definition_id', 'record_key', 'status']);
            $table->dropConstrainedForeignId('record_table_id');
            $table->dropColumn(['record_key', 'depth']);
        });
    }
};
