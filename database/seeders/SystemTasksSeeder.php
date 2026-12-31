<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ScheduledTask;
use Illuminate\Database\Seeder;

/**
 * System-Aufgaben (Administration › Geplante Aufgaben): legt fehlende an, ändert vorhandene nicht
 * (Zeitplan, Aktivierung und Parameter darf der Administrator anpassen). Wiederholbar.
 */
class SystemTasksSeeder extends Seeder
{
    /** @var list<array{type: string, at_time: string, parameters: array<string, mixed>|null, is_active?: bool, frequency?: string}> */
    public const array TASKS = [
        ['type' => 'db_backup', 'at_time' => '02:30', 'parameters' => null],
        ['type' => 'backup_prune', 'at_time' => '02:45', 'parameters' => ['days' => 14, 'keep' => 3]],
        ['type' => 'files_prune', 'at_time' => '03:00', 'parameters' => null],
        ['type' => 'snapshot_prune', 'at_time' => '03:15', 'parameters' => null],
        ['type' => 'task_runs_prune', 'at_time' => '03:30', 'parameters' => ['days' => 90]],
        // Regelprotokoll (B-142 P2.3): mit „Protokoll ausführlich“ wächst es mit jedem Speichern.
        ['type' => 'rule_runs_prune', 'at_time' => '03:35', 'parameters' => ['days' => 30]],
        // Löscht Personendaten endgültig: ausgeschaltet, bis die Administration die Fristen bestätigt (Hinweis auf dem Dashboard).
        ['type' => 'activity_prune', 'at_time' => '03:45', 'parameters' => ['days' => 365, 'auth_days' => 90], 'is_active' => false],
        // Zerstörerisch: ausgeschaltet, und auch eingeschaltet nur mit DEMO_RESET=true.
        // Arbeiten (Fundament 2, F3a): stündlich, damit Ergebnisdateien nicht lange über ihre Frist liegen bleiben.
        ['type' => 'work_prune', 'at_time' => '00:20', 'parameters' => ['days' => 30], 'frequency' => 'hourly'],
        // Sitzungen (B-177): ersetzt Laravels Lotterie, stündlich.
        ['type' => 'sessions_prune', 'at_time' => '00:40', 'parameters' => null, 'frequency' => 'hourly'],
        // Hilfe-Unterhaltungen (B-054): nach 180 Tagen ohne Änderung; der Hilfe-Dialog nennt die Frist.
        // Läufe (B-223): wartende und angehaltene Instanzen nach ihrer Wartezeit abbrechen, stündlich.
        ['type' => 'process_expire', 'at_time' => '00:10', 'parameters' => null, 'frequency' => 'hourly'],
        // Prozesse (B-142 P3.1): Instanzen wecken, deren Weckzeit erreicht ist, alle fünf Minuten.
        ['type' => 'process_resume', 'at_time' => '00:00', 'parameters' => null, 'frequency' => 'every_minutes'],
        // Einmalige Ausführungen (B-275/E2): ausgeführte nach 365 Tagen, nie freigegebene nach 30.
        ['type' => 'process_prune', 'at_time' => '03:55', 'parameters' => ['days' => 365, 'proposed_days' => 30]],
        ['type' => 'help_conversations_prune', 'at_time' => '03:50', 'parameters' => ['days' => 180]],
        ['type' => 'demo_reset', 'at_time' => '04:00', 'parameters' => ['demos' => ['shop', 'lager', 'forschung'], 'backup' => true], 'is_active' => false],
    ];

    public function run(): void
    {
        foreach (self::TASKS as $task) {
            ScheduledTask::query()->firstOrCreate(
                ['type' => $task['type'], 'is_system' => true],
                ['frequency' => $task['frequency'] ?? 'daily', 'at_time' => $task['at_time'], 'parameters' => $task['parameters'], 'is_active' => $task['is_active'] ?? true],
            );
        }
    }
}
