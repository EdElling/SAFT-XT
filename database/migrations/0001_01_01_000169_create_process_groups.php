<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gruppen der Läufe und Prozesse (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): kleine Tabelle je App mit stabilem
 * Schlüssel (`uuid`), Name und Beschreibung je Sprache und Reihenfolge. Eine Definition gehört zu höchstens einer
 * Gruppe; ohne Gruppe steht sie unter „Weitere“. Teil von `saft-app/1`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_groups', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('app_id')->constrained('apps')->cascadeOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->foreignId('process_group_id')->nullable()->constrained('process_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('process_group_id');
        });

        Schema::dropIfExists('process_groups');
    }
};
