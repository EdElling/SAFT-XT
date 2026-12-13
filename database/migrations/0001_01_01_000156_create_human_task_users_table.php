<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.3 (ARCHITECTURE Nr. 88): Personen, denen eine Aufgabe zugewiesen ist (`to.user`, `to.starter`), beim Anlegen
 * aufgelöst. Eine eigene Tabelle statt einer JSON-Liste, damit „Meine Aufgaben“ auf allen drei Datenbanken gleich sucht.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('human_task_users', function (Blueprint $table): void {
            $table->foreignId('human_task_id')->constrained('human_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->primary(['human_task_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('human_task_users');
    }
};
