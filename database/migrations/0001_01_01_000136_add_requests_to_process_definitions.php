<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-051 P6a.1b (ARCHITECTURE Nr. 51, 65, 66): Ein persönlicher Lauf kann aus einem Lauf des Assistenten entstehen
 * (`source_instance_id`, „für mich speichern“), und seine Eigentümerin kann beantragen, dass er für alle gilt. Der Antrag
 * steht an der Definition: Zustand, eingefrorene Version, Notiz, Antwort, wer wann entschieden hat und die Kopie für alle,
 * die bei der Übernahme entstand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->foreignId('source_instance_id')->nullable()->after('is_shared')->constrained('process_instances')->nullOnDelete();
            $table->string('request_status', 16)->nullable()->after('source_instance_id')->index();
            $table->unsignedInteger('request_version')->nullable()->after('request_status');
            $table->text('request_note')->nullable()->after('request_version');
            $table->timestamp('requested_at')->nullable()->after('request_note');
            $table->text('request_reply')->nullable()->after('requested_at');
            $table->foreignId('request_decided_by')->nullable()->after('request_reply')->constrained('users')->nullOnDelete();
            $table->timestamp('request_decided_at')->nullable()->after('request_decided_by');
            $table->foreignId('request_result_id')->nullable()->after('request_decided_at')->constrained('process_definitions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('process_definitions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('request_result_id');
            $table->dropConstrainedForeignId('request_decided_by');
            $table->dropConstrainedForeignId('source_instance_id');
            $table->dropIndex(['request_status']);
            $table->dropColumn(['request_status', 'request_version', 'request_note', 'requested_at', 'request_reply', 'request_decided_at']);
        });
    }
};
