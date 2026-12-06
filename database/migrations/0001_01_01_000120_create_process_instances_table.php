<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1a.2 (ARCHITECTURE Nr. 48, 50, PROCESSES.md §7.1, §7.2): eine Ausführung einer Definition. Kennung `run` =
 * `process:<uuid>`; Zustand, Position, Parameter, Variablen, Grenzen und Zähler; die eingefrorene Trefferliste mit der
 * Version je Treffer (wie bulk_changes.record_ids) und die abgewählten Treffer aus der Vorschau. Rücknahme
 * (undo_of/undone_by) kommt mit P1b.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_instances', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('process_definition_id')->nullable()->constrained('process_definitions')->nullOnDelete();
            $table->foreignId('process_version_id')->nullable()->constrained('process_versions')->nullOnDelete();
            $table->foreignId('app_id')->nullable()->constrained('apps')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origin', 16);
            $table->string('status', 16);
            $table->json('position')->nullable();
            $table->json('params')->nullable();
            $table->json('variables')->nullable();
            $table->json('limits')->nullable();
            $table->json('counters')->nullable();
            $table->json('hits')->nullable();
            $table->json('deselected')->nullable();
            $table->unsignedInteger('hidden_hits')->default(0);
            $table->foreignId('work_item_id')->nullable()->constrained('work_items')->nullOnDelete();
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['process_definition_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_instances');
    }
};
