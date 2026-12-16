<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Herkunft einer Kopie je Tabelle (Schlüssel und Fassung des
 * Musters), damit SAFT eine neuere Fassung als Hinweis nennen kann. Nur in dieser Installation, nicht in `saft-app/1`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->string('pattern', 64)->nullable();
            $table->unsignedSmallInteger('pattern_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropColumn(['pattern', 'pattern_version']);
        });
    }
};
