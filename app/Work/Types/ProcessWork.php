<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Models\ProcessInstance;
use App\Models\WorkItem;
use App\Processes\ProcessNotices;
use App\Processes\ProcessRunner;
use App\Work\CleansUp;
use App\Work\ConcludesItself;
use App\Work\DescribesProgress;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use Filament\Notifications\Notification;

/**
 * Arbeit „Prozess“ (ARCHITECTURE Nr. 48, PROCESSES.md §7.3): ein **Stück** einer Instanz – vom Start bzw. von der
 * bestätigten Vorschau bis zum nächsten Wartepunkt oder zum Ende. Die Arbeit endet am Wartepunkt; gewartet wird in der
 * Instanz. Die Transaktionen hält der ProcessRunner selbst (eine je Treffer), darum nicht WritesRecords.
 * Das Ende der Arbeit ist darum nicht das Ende der Instanz: Die Mitteilung richtet sich nach deren Zustand (B-270).
 *
 * Parameter: instance (ID der Instanz).
 */
final readonly class ProcessWork implements CleansUp, ConcludesItself, DescribesProgress, WorkType
{
    public const string KEY = 'process';

    public function __construct(private ProcessRunner $runner) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.process');
    }

    public function describe(array $parameters): string
    {
        $instance = self::instance($parameters);

        return $instance === null ? '–' : $instance->displayName();
    }

    public function prepare(array $parameters): WorkPlan
    {
        $instance = self::instance($parameters);
        $hits = $instance === null ? [] : $instance->hitVersions();

        return new WorkPlan([], $hits === [] || $instance === null ? null : count($hits) - count($instance->deselectedIds()));
    }

    public function step(WorkStep $step): StepOutcome
    {
        $instance = self::instance($step->parameters);

        if ($instance === null) {
            return StepOutcome::finished(__('processes.errors.instance_missing'));
        }

        return $this->runner->advance($instance, $step);
    }

    public function abort(WorkStep $step, string $status, string $message): void
    {
        $instance = self::instance($step->parameters);

        if ($instance !== null && $instance->isOpen()) {
            $instance->update([
                'status' => $status === 'cancelled' ? ProcessInstance::CANCELLED : ProcessInstance::FAILED,
                'message' => $message,
                'finished_at' => now(),
            ]);
        }
    }

    public function conclusion(WorkItem $item): ?Notification
    {
        $instance = self::instance($item->parameterValues());

        return $instance === null ? null : ProcessNotices::pieceConcluded($instance);
    }

    public function progress(array $state, int $done, ?int $total): ?string
    {
        return null;
    }

    /** @param  array<string, mixed>  $parameters */
    private static function instance(array $parameters): ?ProcessInstance
    {
        return ProcessInstance::query()->find((int) ($parameters['instance'] ?? 0));
    }
}
