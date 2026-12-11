<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P2.1 (RULES.md §7.5, §9, ARCHITECTURE Nr. 78): Protokoll der Regeln. Eine Regel hat keine Instanz; je
 * Ausführung, die etwas zu sagen hat (abgelehnt, Fehler), eine Zeile mit Regel, Version, Tabelle, Schlüssel des
 * Datensatzes, Auslöser, Ergebnis, Meldungscode, Dauer und Person. Werte von Datensätzen stehen nie darin.
 * `chain_id` und `depth` bereiten die Ketten aus P2.2 vor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->foreignId('process_definition_id')->constrained('process_definitions')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('table', 64);
            $table->string('record_key', 64)->nullable();
            $table->string('trigger', 16);
            $table->string('outcome', 16);
            $table->string('message', 255)->nullable();
            $table->uuid('chain_id')->nullable();
            $table->unsignedSmallInteger('depth')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['process_definition_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_runs');
    }
};
