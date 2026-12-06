<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1a.2 (PROCESSES.md §7.2, §7.5): je Definition die Versionen mit dem JSON `saft-process/1`, dem Prüfergebnis
 * und der Freigabe (Person, Zeitpunkt, deklarierte Wirkung, Nr. 49). Instanzen hängen an ihrer Version.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('process_definition_id')->constrained('process_definitions')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('definition');
            $table->json('validation')->nullable();
            $table->json('effect')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['process_definition_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_versions');
    }
};
