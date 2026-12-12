<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.2 (PROCESSES.md §7.2, §7.3, ARCHITECTURE Nr. 87): offene Wartepunkte auf einen Datensatz (`wait when`) als
 * Abonnement – Instanz, Block, Tabelle und Schlüssel des Datensatzes. Der Schreibweg markiert die Abonnements eines
 * geschriebenen Datensatzes in seiner Transaktion (`touched_at`); nach dem Commit bzw. durch die Aufgabenart „Prozesse
 * fortsetzen“ prüft SAFT die Bedingung neu. Die Tabelle über ihre id, damit Umbenennen nichts bricht. Die Frist eines
 * Wartepunkts steht wie bei `wait until` in `process_instances.wake_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_waits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('process_instance_id')->constrained('process_instances')->cascadeOnDelete();
            $table->string('block', 64);
            $table->foreignId('custom_table_id')->constrained('custom_tables')->cascadeOnDelete();
            $table->string('record_key', 64);
            $table->timestamp('touched_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique('process_instance_id');
            $table->index(['custom_table_id', 'record_key']);
            $table->index('touched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_waits');
    }
};
