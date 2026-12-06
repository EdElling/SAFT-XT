<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 A1a (ARCHITECTURE Nr. 53, 57): Nachrichten einer Sitzung im neutralen Nachrichtenmodell (Blöcke Text,
 * Werkzeugaufruf, Werkzeugergebnis, Dokument, Bild). Werkzeugergebnisse stehen in der Modell-Sicht, bis Stufe 2 ohne
 * Werte von Datensätzen. kind: answer, question oder error bei der letzten Nachricht einer Runde.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assistant_session_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);
            $table->json('blocks');
            $table->string('kind', 20)->nullable();
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->unsignedInteger('tokens_cache')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_messages');
    }
};
