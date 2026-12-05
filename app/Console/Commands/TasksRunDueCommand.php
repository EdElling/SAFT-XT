<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Apps\AppRemover;
use App\Models\ScheduledTask;
use App\Tasks\TaskRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Fällige geplante Aufgaben ausführen; der Laravel-Scheduler ruft das jede Minute auf. */
#[Signature('tasks:run-due {--budget= : Zeitbudget in Sekunden, danach beginnt keine weitere Aufgabe (Vorgabe ohne)}')]
#[Description('Führt die fälligen geplanten Aufgaben aus (vom Scheduler jede Minute aufgerufen)')]
class TasksRunDueCommand extends Command
{
    public function handle(TaskRunner $runner, AppRemover $remover): int
    {
        $budget = $this->option('budget');
        $runs = $runner->runDue($budget !== null ? microtime(true) + max(1.0, (float) $budget) : null);

        // Vorgemerktes Entfernen von Apps nach Ablauf der Wartezeit (B-107, Etappe 3).
        foreach ($remover->runDue() as $message) {
            $this->line($message);
        }

        foreach ($runs as $run) {
            $this->line(sprintf('%s: %s – %s', $run->task?->displayName(), __('tasks.status.'.$run->status), (string) $run->message));
        }

        $failed = collect($runs)->where('status', ScheduledTask::FAILED)->count();

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
