<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Models\ProcessInstance;
use App\Processes\AdHocActor;
use App\Processes\HumanTasks;
use App\Processes\ProcessService;
use App\Tasks\TaskResult;
use App\Tasks\TaskType;

/**
 * System-Aufgabe „Prozesse fortsetzen“ (B-142 P3.1, ARCHITECTURE Nr. 86, PROCESSES.md §7.3), alle fünf Minuten: weckt
 * die Instanzen, deren Weckzeit erreicht ist (`wait until`/`for`), und führt ihr nächstes Stück aus – ohne Person, mit
 * der deklarierten Wirkung; dazu erinnert sie einmal an To-dos (`task.create`) mit erreichter Frist (P3.3). Instanzen gesperrter Apps und solche ohne gültige Freigabe bleiben stehen und kommen beim
 * nächsten Durchgang dran. Ohne Cron übernimmt der Web-Cron; ohne beides weckt die Seite des Prozesses bzw. der Instanz.
 */
final readonly class ProcessResumeTask implements TaskType
{
    public const string KEY = 'process_resume';

    public function __construct(private ProcessService $processes, private HumanTasks $tasks) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.process_resume');
    }

    public function creatable(): bool
    {
        return false;
    }

    public function parameterFields(): array
    {
        return [];
    }

    public function describe(array $parameters): string
    {
        return __('tasks.describe_type.process_resume');
    }

    public function run(array $parameters): TaskResult
    {
        // Flüchtige Instanzen nach „Laufzeit bis“ zuerst festhalten (B-051 P6a.2a), damit sie nicht mehr geweckt werden.
        $held = AdHocActor::holdExpired();
        $woken = $this->processes->wakeDue();
        $this->tasks->remindDue();

        return new TaskResult(
            trans_choice('tasks.results.process_resume', count($woken), ['count' => count($woken)]),
            ['woken' => count($woken), 'held' => $held, 'instances' => array_map(static fn (ProcessInstance $instance): string => $instance->uuid, $woken)],
        );
    }
}
