<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gelöste Dateien eines Laufs oder Prozesses (B-142 P4.2, ARCHITECTURE Nr. 92): Entfernt ein Lauf eine Datei aus einem
 * Dateifeld (`file.detach`, `record.update`), löscht SAFT sie nicht, sondern parkt sie mit der Kennung des Laufs. Die
 * Rücknahme ordnet sie wieder zu; aufgeräumt wird, wenn die Instanz nicht mehr besteht (FilePruner).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('record_files', function (Blueprint $table): void {
            $table->string('detached_run', 100)->nullable()->after('sha256')->index();
        });
    }

    public function down(): void
    {
        Schema::table('record_files', function (Blueprint $table): void {
            $table->dropIndex(['detached_run']);
            $table->dropColumn('detached_run');
        });
    }
};
