<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1a.2 (ARCHITECTURE Nr. 48, PROCESSES.md §7.2): gespeicherte Definitionen `saft-process/1` (Regeln, Läufe,
 * Prozesse) je App. Der Inhalt steht versioniert in process_versions; hier Schlüssel, Art, Name je Sprache, aktiv und
 * die aktuelle Version. Eigentümerin und „geteilt“ nach dem Muster der Auswertungen (Nr. 51), genutzt ab P1b.
 * Der Schlüssel ist in der Installation eindeutig, weil das Recht je Definition `processes.run.<key>` heisst.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_definitions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->string('key', 64)->unique();
            $table->string('kind', 16);
            $table->json('name');
            $table->json('description')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('current_version')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_shared')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_definitions');
    }
};
