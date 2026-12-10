<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B-051 P6b.1a (APPS.md §7.1): „App gestalten“ ersetzt den KI-App-Designer in einer Antwort (Etappe 7a). Offene Entwürfe
 * (app_drafts mit Status draft) werden Sitzungen des Assistenten · Gestalten, Schritt Datenmodell: der Entwurf mit App,
 * Tabellen und Feldern (Menügruppen und Auswertungswünsche entfallen, sie kommen mit späteren Schritten), dazu ein
 * Hinweis im Gespräch; Entwürfe ohne Tabellen entfallen. Erzeugte Entwürfe bleiben für den Stand ihrer Auswertungen
 * (Etappe 7c). Offene Arbeiten der entfernten Arten (Runde, Erzeugen) werden beendet.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $locale = (string) config('app.locale', 'de');

        foreach (DB::table('app_drafts')->where('status', 'draft')->orderBy('id')->get() as $draft) {
            $proposal = json_decode((string) $draft->proposal, true);

            // Ohne Tabellen (nur eine erste Frage) gibt es nichts zu übernehmen.
            if (! is_array($proposal) || ! is_array($proposal['tables'] ?? null) || $proposal['tables'] === []) {
                DB::table('app_drafts')->where('id', $draft->id)->delete();

                continue;
            }

            $sessionId = DB::table('assistant_sessions')->insertGetId([
                'user_id' => $draft->user_id,
                'app_id' => null,
                'mode' => 'design',
                'context' => json_encode(['assistant' => 'app_model', 'step' => 'datamodel', 'subject' => null]),
                'title' => mb_substr((string) $draft->title, 0, 200),
                'language' => mb_substr($locale, 0, 5),
                'draft' => json_encode(['type' => 'app_model', 'model' => ['app' => (array) ($proposal['app'] ?? []), 'tables' => array_values($proposal['tables'])]]),
                'created_at' => $draft->created_at ?? $now,
                'updated_at' => $draft->updated_at ?? $now,
            ]);

            DB::table('assistant_messages')->insert([
                'assistant_session_id' => $sessionId,
                'role' => 'assistant',
                'kind' => 'answer',
                'blocks' => json_encode([['type' => 'text', 'text' => __('app_design.migrated', [], $locale)]]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('app_drafts')->where('id', $draft->id)->delete();
        }

        DB::table('work_items')->whereIn('type', ['app_designer_turn', 'app_designer_create'])->whereIn('status', ['queued', 'running'])
            ->update(['status' => 'failed', 'message' => __('app_design.migrated_work', [], $locale), 'updated_at' => $now]);
    }

    public function down(): void
    {
        // Die Umwandlung lässt sich nicht zurücknehmen; die Sitzungen bleiben.
    }
};
