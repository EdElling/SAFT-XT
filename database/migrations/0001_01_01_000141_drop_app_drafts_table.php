<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 P6b.1b (ARCHITECTURE Nr. 71, Punkt 10): Auswertungen entstehen im Schritt „Auswertungen“ der Seite „App
 * gestalten“. Die erzeugten Entwürfe des früheren App-Designers (`app_drafts`, nach Migration 140 nur noch mit ihren
 * Auswertungswünschen) entfallen samt Tabelle; offene Arbeiten „Auswertungen der App anlegen“ werden mit Hinweis beendet.
 */
return new class extends Migration
{
    public function up(): void
    {
        $locale = (string) config('app.locale', 'de');

        DB::table('work_items')->where('type', 'app_designer_reports')->whereIn('status', ['queued', 'running'])
            ->update(['status' => 'failed', 'message' => __('app_design.reports.migrated_work', [], $locale), 'updated_at' => now()]);

        Schema::dropIfExists('app_drafts');
    }

    public function down(): void
    {
        // Leere Tabelle wie nach den Migrationen 86 und 87; die entfernten Entwürfe kommen nicht zurück.
        (require __DIR__.'/0001_01_01_000086_create_app_drafts.php')->up();
        (require __DIR__.'/0001_01_01_000087_add_reports_to_app_drafts.php')->up();
    }
};
