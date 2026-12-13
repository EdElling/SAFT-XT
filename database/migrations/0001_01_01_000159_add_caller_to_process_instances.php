<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.4a (PROCESSES.md §6.2, §7.2): Unterprozesse. Startet ein Prozess mit dem Block `call` einen anderen, trägt
 * die Instanz des Unterprozesses ihren Aufrufer (`caller_id`, Herkunft `call`). Der Aufrufer wartet mit der Position
 * `{"wait": "call", "instance": <id>}`; endet der Unterprozess, wird er geweckt. `parent_id` bleibt den Folgen aus dem
 * Assistenten vorbehalten (Nr. 65).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->foreignId('caller_id')->nullable()->after('parent_id')->constrained('process_instances')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('caller_id');
        });
    }
};
