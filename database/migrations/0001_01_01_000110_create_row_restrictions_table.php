<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Einschränkungen der Zeilenrechte je Rolle und Tabelle (B-020 Z2a, ARCHITECTURE Nr. 37/38): *sehen* und *ändern* als
 * JSON-Baum mit Feld-IDs, nie als Formeltext. Geht mit der Rolle bzw. der Tabelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('row_restrictions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('custom_table_id')->constrained('custom_tables')->cascadeOnDelete();
            // „view“ ist in MySQL ein reserviertes Wort (Z2a-o).
            $table->json('view_filter')->nullable();
            $table->json('change_filter')->nullable();
            $table->timestamps();

            $table->unique(['role_id', 'custom_table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('row_restrictions');
    }
};
