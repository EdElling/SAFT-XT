<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-225 (ARCHITECTURE Nr. 83): Grund, warum die Freigabe eines Laufs bzw. einer Regel nicht mehr gilt, an der
 * Definition (`approval_problem`, beim Freigeben geleert), und Halt einer offenen Instanz, bis neu freigegeben ist
 * (`approval_hold`, derselbe Code).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->string('approval_problem', 32)->nullable()->after('is_active');
        });

        Schema::table('process_instances', function (Blueprint $table): void {
            $table->string('approval_hold', 32)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropColumn('approval_problem');
        });

        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropColumn('approval_hold');
        });
    }
};
