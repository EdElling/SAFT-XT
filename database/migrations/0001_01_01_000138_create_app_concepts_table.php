<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 P6b.1a (APPS.md §7.1.2, AI_AGENTS.md §13.8 Anforderung 4): das Fachkonzept einer App als Markdown, in Fassungen.
 * Bei einer neuen App gehört es zuerst zur Sitzung des Assistenten · Gestalten und geht beim Erzeugen an die App über.
 * Die Originaldatei bleibt als Anhang (`source_path`, Ablage unter documents/ und damit in der Sicherung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_concepts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('app_id')->nullable()->constrained('apps')->cascadeOnDelete();
            $table->foreignId('assistant_session_id')->nullable()->constrained('assistant_sessions')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->longText('content');
            $table->string('source_name', 255)->nullable();
            $table->string('source_path', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['app_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_concepts');
    }
};
