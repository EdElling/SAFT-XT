<?php

declare(strict_types=1);

use App\Tasks\Types\ActivityPruneTask;
use App\Tasks\Types\AppBackupTask;
use App\Tasks\Types\BackupPruneTask;
use App\Tasks\Types\DatabaseBackupTask;
use App\Tasks\Types\DemoResetTask;
use App\Tasks\Types\FilesPruneTask;
use App\Tasks\Types\HelpConversationsPruneTask;
use App\Tasks\Types\ProcessExpireTask;
use App\Tasks\Types\ProcessPruneTask;
use App\Tasks\Types\ProcessResumeTask;
use App\Tasks\Types\ProcessStartTask;
use App\Tasks\Types\RuleRunsPruneTask;
use App\Tasks\Types\SessionsPruneTask;
use App\Tasks\Types\SnapshotConnectionRefreshTask;
use App\Tasks\Types\SnapshotPruneTask;
use App\Tasks\Types\SnapshotRefreshTask;
use App\Tasks\Types\TaskRunsPruneTask;
use App\Tasks\Types\WorkPruneTask;

/*
| Geplante Aufgaben (Administration › Geplante Aufgaben). Ausgeführt vom Laravel-Scheduler
| (Cron: * * * * * php artisan schedule:run), der jede Minute „tasks:run-due“ startet.
| Neue Arten von Aufgaben: Klasse mit App\Tasks\TaskType anlegen und hier eintragen.
*/
return [
    'types' => [
        SnapshotRefreshTask::class,
        SnapshotConnectionRefreshTask::class,
        SnapshotPruneTask::class,
        TaskRunsPruneTask::class,
        ActivityPruneTask::class,
        FilesPruneTask::class,
        DatabaseBackupTask::class,
        BackupPruneTask::class,
        DemoResetTask::class,
        WorkPruneTask::class,
        SessionsPruneTask::class,
        AppBackupTask::class,
        HelpConversationsPruneTask::class,
        ProcessStartTask::class,
        ProcessExpireTask::class,
        ProcessResumeTask::class,
        RuleRunsPruneTask::class,
        ProcessPruneTask::class,
    ],

    // Ein Lauf, der länger als so viele Stunden auf „läuft“ steht, gilt als abgebrochen.
    'hanging_hours' => (int) env('TASKS_HANGING_HOURS', 6),

    // Läuft der Scheduler länger nicht, warnt die Verwaltung (Minuten).
    'heartbeat_minutes' => (int) env('TASKS_HEARTBEAT_MINUTES', 15),

    // Web-Cron (B-117) für Hosting ohne Cron: Ein externer Dienst ruft /web-cron mit dem Token auf; das tut dasselbe
    // wie der Cron-Eintrag (fällige Aufgaben, dann offene Arbeiten). Ohne Token (mindestens 32 Zeichen) gibt es die
    // Adresse nicht.
    'web_cron' => [
        'token' => (string) env('WEB_CRON_TOKEN', ''),
        // Zeitbudget je Aufruf in Sekunden, immer unter max_execution_time; danach beginnt keine weitere Aufgabe.
        'budget' => (int) env('WEB_CRON_BUDGET', 25),
        // Mindestabstand zweier Aufrufe in Sekunden; frühere Aufrufe bekommen 429.
        'min_interval' => (int) env('WEB_CRON_MIN_INTERVAL', 55),
    ],

];
