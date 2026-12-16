<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abschnitt „Workflows“ am Datensatz (B-272 W1): Instanzen eines Datensatzes über Tabelle und Schlüssel finden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->index(['record_table_id', 'record_key']);
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropIndex(['record_table_id', 'record_key']);
        });
    }
};
