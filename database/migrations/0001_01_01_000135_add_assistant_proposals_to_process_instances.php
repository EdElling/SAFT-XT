<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 P6a.1a (PROCESSES.md §11, ARCHITECTURE Nr. 65): Ein Vorschlag des Assistenten ist eine Instanz ohne
 * Definition. Sie trägt die eingefrorene Definition selbst (`definition`), den Bezug zur Sitzung, den Vorgänger in einer
 * Folge der Stufe B (`parent_id`, gemeinsame Kennung), das Ergebnis von Prüfer und Probelauf (`proposal`) und den
 * Zeitpunkt der Freigabe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->json('definition')->nullable()->after('process_version_id');
            $table->foreignId('assistant_session_id')->nullable()->after('definition')->constrained('assistant_sessions')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->after('assistant_session_id')->constrained('process_instances')->nullOnDelete();
            $table->json('proposal')->nullable()->after('parent_id');
            $table->timestamp('approved_at')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('process_instances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('assistant_session_id');
            $table->dropColumn(['definition', 'proposal', 'approved_at']);
        });
    }
};
