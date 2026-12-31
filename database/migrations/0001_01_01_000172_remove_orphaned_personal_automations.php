<?php

declare(strict_types=1);

use App\Models\ProcessDefinition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Verwaiste persönliche Läufe und Regeln (B-308, ARCHITECTURE Nr. 116): Bis v0.19 blieben sie beim endgültigen Löschen
 * eines Kontos ohne Eigentümerin stehen und sahen aus wie Definitionen für alle.
 *
 * Merkmal: ohne Eigentümerin, und die geltende Version wurde nie freigegeben. Bei Definitionen für alle setzt nur die
 * Freigabe die geltende Version, sie sind also nie betroffen. Hat jemand anderes inzwischen eine neuere Version
 * gespeichert (die Versionen des gelöschten Kontos nennen niemanden mehr), bleibt die Definition als inaktiver Entwurf.
 */
return new class extends Migration
{
    public function up(): void
    {
        $orphans = DB::table('process_definitions')
            ->join('process_versions', static function ($join): void {
                $join->on('process_versions.process_definition_id', '=', 'process_definitions.id')
                    ->on('process_versions.version', '=', 'process_definitions.current_version');
            })
            ->whereNull('process_definitions.owner_id')
            ->whereIn('process_definitions.kind', ['run', 'rule'])
            ->whereNull('process_versions.approved_at')
            ->orderBy('process_definitions.id')
            ->get(['process_definitions.id', 'process_definitions.current_version']);

        foreach ($orphans as $orphan) {
            // Der Runner hört bei einer Instanz auf, die nicht mehr läuft.
            DB::table('process_instances')->where('process_definition_id', $orphan->id)->whereIn('status', ['running', 'waiting', 'paused'])
                ->update(['status' => 'cancelled', 'finished_at' => now(), 'expires_at' => null, 'message' => __('processes.messages.owner_deleted')]);

            $adopted = DB::table('process_versions')->where('process_definition_id', $orphan->id)
                ->where('version', '>', $orphan->current_version)->whereNotNull('created_by')->exists();

            if ($adopted) {
                DB::table('process_definitions')->where('id', $orphan->id)
                    ->update(['is_active' => false, 'current_version' => null, 'approval_problem' => null, 'updated_at' => now()]);

                continue;
            }

            // Über das Model: Zeitplan und Recht je Definition gehen mit, das Löschen steht im Änderungsprotokoll.
            ProcessDefinition::query()->find($orphan->id)?->delete();
        }
    }

    public function down(): void
    {
        // Gelöschte Definitionen lassen sich nicht wiederherstellen.
    }
};
