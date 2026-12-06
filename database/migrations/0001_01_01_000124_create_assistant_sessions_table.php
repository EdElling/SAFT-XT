<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 A1a (AI_AGENTS.md V4 und §13.8, ARCHITECTURE Nr. 51, 57): Sitzung des Assistenten. Gehört einer Person, hat
 * genau einen Modus (data, später design) und arbeitet in einer App; der Kontext nennt Gegenstand und Schritt (für den
 * Modus Gestalten), der Entwurf ist allgemein (§13.5). Die Runde läuft als Arbeit (work_item_id der laufenden Runde).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('app_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 20);
            $table->json('context')->nullable();
            $table->string('title', 200);
            $table->string('language', 5);
            $table->json('draft')->nullable();
            $table->unsignedBigInteger('work_item_id')->nullable();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->unsignedInteger('tokens_cache')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'mode', 'app_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_sessions');
    }
};
