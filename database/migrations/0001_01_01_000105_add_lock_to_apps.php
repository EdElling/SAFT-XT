<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sperre einer App (B-141, BACKUP_RESTORE.md §4.2): während einer App-Sicherung nur lesbar, später während einer
 * Wiederherstellung ganz gesperrt. Das Kennzeichen steht im Zustand der Arbeit; jeder Schritt verlängert die Sperre bis
 * locked_until, danach gilt sie als aufgehoben (kein Hängenbleiben nach einem abgebrochenen Prozess).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apps', function (Blueprint $table): void {
            $table->string('locked_kind', 16)->nullable()->after('removal_error');
            $table->uuid('lock_token')->nullable()->after('locked_kind');
            $table->timestamp('locked_at')->nullable()->after('lock_token');
            $table->timestamp('locked_until')->nullable()->after('locked_at');
        });
    }

    public function down(): void
    {
        Schema::table('apps', function (Blueprint $table): void {
            $table->dropColumn(['locked_kind', 'lock_token', 'locked_at', 'locked_until']);
        });
    }
};
