<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-241 (ARCHITECTURE Nr. 75): Testdaten aus dem Schritt „Testdaten“ der Seite „App gestalten“. Ein Kopf je Lauf
 * (Kennung `testdata:<uuid>` im Änderungsprotokoll), dazu jeder erzeugte Datensatz mit Tabelle und Schlüssel, damit
 * „Testdaten entfernen“ genau sie löscht und Liste und Datensatz sie als Testdaten zeigen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_test_data', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->string('run', 64)->unique();
            $table->text('hint')->nullable();
            $table->json('summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('app_test_data_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('app_test_data_id')->constrained('app_test_data')->cascadeOnDelete();
            $table->foreignId('custom_table_id')->constrained('custom_tables')->cascadeOnDelete();
            $table->unsignedBigInteger('record_id');

            $table->unique(['custom_table_id', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_test_data_records');
        Schema::dropIfExists('app_test_data');
    }
};
