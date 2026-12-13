<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.3 (PROCESSES.md §7.2, §10, ARCHITECTURE Nr. 88): Aufgaben für Menschen – aus einem Block `human` eines
 * Prozesses (Freigeben, Eingeben; die Instanz wartet) oder aus dem Befehl `task.create` (To-do, ohne Warten). Titel und
 * Text je Sprache mit eingesetzten Platzhaltern, Felder einer Eingabe als Beschreibung wie `params`, Bezug zum Datensatz
 * über die Tabelle (id) und den Schlüssel. Zugewiesen an eine Rolle (`role_id`, gilt für alle, die sie haben) und bzw.
 * oder an Personen (human_task_users). Die Frist steht in `due_at`, bei einer Instanz zugleich als Weckzeit in
 * `process_instances.wake_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('human_tasks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('app_id')->nullable()->constrained('apps')->nullOnDelete();
            $table->foreignId('process_instance_id')->nullable()->constrained('process_instances')->cascadeOnDelete();
            $table->string('block', 64)->nullable();
            $table->string('kind', 16);
            $table->json('title');
            $table->json('text')->nullable();
            $table->json('fields')->nullable();
            $table->foreignId('record_table_id')->nullable()->constrained('custom_tables')->nullOnDelete();
            $table->string('record_key', 64)->nullable();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->string('status', 16);
            $table->timestamp('due_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->json('result')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'app_id']);
            $table->index(['status', 'due_at']);
            $table->index('role_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('human_tasks');
    }
};
