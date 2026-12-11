<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-142 P2.3 (ARCHITECTURE Nr. 80, RULES.md §7.5): „Protokoll ausführlich“ je Regel. Eingeschaltet hält `rule_runs`
 * auch „ausgeführt“ und „Bedingung falsch“ fest, sonst nur Ablehnungen und Fehler.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->boolean('log_verbose')->default(false)->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropColumn('log_verbose');
        });
    }
};
