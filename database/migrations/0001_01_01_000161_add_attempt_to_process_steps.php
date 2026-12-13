<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P3.4b (PROCESSES.md §7.7): „Schritt wiederholen“. Die gescheiterte Protokollzeile bleibt stehen, der neue
 * Versuch protokolliert eigens: `attempt` zählt die Wiederholungen der Instanz (0 = erster Gang) und gehört zum
 * eindeutigen Schlüssel. Der neue Schlüssel entsteht vor dem Löschen des alten, weil MySQL für den Fremdschlüssel auf
 * `process_instance_id` jederzeit einen Index verlangt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_steps', function (Blueprint $table): void {
            $table->unsignedSmallInteger('attempt')->default(0)->after('hit');
        });

        Schema::table('process_steps', function (Blueprint $table): void {
            $table->unique(['process_instance_id', 'block', 'hit', 'attempt'], 'process_steps_instance_block_hit_attempt_unique');
        });

        Schema::table('process_steps', function (Blueprint $table): void {
            $table->dropUnique(['process_instance_id', 'block', 'hit']);
        });
    }

    public function down(): void
    {
        Schema::table('process_steps', function (Blueprint $table): void {
            $table->unique(['process_instance_id', 'block', 'hit']);
        });

        Schema::table('process_steps', function (Blueprint $table): void {
            $table->dropUnique('process_steps_instance_block_hit_attempt_unique');
            $table->dropColumn('attempt');
        });
    }
};
