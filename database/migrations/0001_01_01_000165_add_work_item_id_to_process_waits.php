<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warten auf eine Arbeit (B-142 P4.3, ARCHITECTURE Nr. 93, PROCESSES.md Frage 25): Eine Instanz, die einen Export, einen
 * Import oder eine andere Arbeit startet und auf ihr Ende wartet, abonniert die Arbeit in `process_waits`. Endet die
 * Arbeit, läuft die Instanz weiter. Ein solches Abonnement hat keinen Datensatz, darum sind Tabelle und Schlüssel jetzt
 * leer erlaubt. Wird die Arbeit aufgeräumt, bleibt das Abonnement ohne Verweis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_waits', function (Blueprint $table): void {
            $table->foreignId('work_item_id')->nullable()->after('record_key')->constrained('work_items')->nullOnDelete();
            $table->unsignedBigInteger('custom_table_id')->nullable()->change();
            $table->string('record_key', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('process_waits', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('work_item_id');
        });
    }
};
