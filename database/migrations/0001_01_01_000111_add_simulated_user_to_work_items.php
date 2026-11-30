<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * „Ansicht als Rolle und Person“ (B-020 Z2d, ROW_ACCESS.md §8): Eine Arbeit, die unter der Ansicht gestartet wurde,
 * läuft im Hintergrund mit denselben Rollen (simulated_roles) und derselben Person für user(). Kein Fremdschlüssel:
 * Wird der Benutzer gelöscht, bleibt der Wert wie bei user_id stehen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('simulated_user_id')->nullable()->after('simulated_roles');
        });
    }

    public function down(): void
    {
        Schema::table('work_items', function (Blueprint $table): void {
            $table->dropColumn('simulated_user_id');
        });
    }
};
