<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kennzeichnung „personenbezogen“ je Tabelle (B-215, ARCHITECTURE Nr. 62): Bei einer personenbezogenen Tabelle zeigt
 * der Projektor dem Modell kleine Anzahlen nur als „weniger als n“ und keine Feldwerte (Min/Max).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_tables', function (Blueprint $table): void {
            $table->boolean('is_personal')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('custom_tables', function (Blueprint $table): void {
            $table->dropColumn('is_personal');
        });
    }
};
