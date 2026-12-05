<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feldbeschreibung (B-172, AI_AGENTS.md V15): optionaler Text je Sprache neben der Bezeichnung, wie
 * custom_tables.description. Hilfetext im Formular und Semantik im Datenmodell der Assistenten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_fields', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('custom_fields', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
