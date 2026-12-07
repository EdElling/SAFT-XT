<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P1b.2 (PROCESSES.md §8.2 Punkt 4, §8.3): Sammeldateien einer Instanz. Ein Block `document.generate` mit
 * `collect` sammelt seine Dokumente im Ordner der Instanz (processes/<uuid>/); der Abschluss fügt sie zu einem PDF
 * bzw. ZIP zusammen. Je Block ein Eintrag: Block, Format, Dateiname und Anzahl Dokumente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->json('files')->nullable()->after('undo_result');
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropColumn('files');
        });
    }
};
