<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1a.2 (ARCHITECTURE Nr. 53, PROCESSES.md §5.3, §7.2): Protokoll je Schritt einer Instanz, ohne Datensatzwerte –
 * Block, Treffer (Schlüssel), Befehl, Zählungen bzw. angelegte Schlüssel, Code und Feld eines Fehlers, Dauer. Der
 * eindeutige Index (Instanz, Block, Treffer) ist zugleich das Journal: Ein wiederholtes Stück überspringt, was hier
 * schon steht (Idempotenz). Treffer '' = Schritt ohne Treffer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('process_instance_id')->constrained('process_instances')->cascadeOnDelete();
            $table->string('block', 64);
            $table->string('hit', 64)->default('');
            $table->string('command', 64)->nullable();
            $table->string('status', 16);
            $table->json('output')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->string('error_field', 64)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['process_instance_id', 'block', 'hit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_steps');
    }
};
