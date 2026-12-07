<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Tasks\Types\ProcessStartTask;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/**
 * Zeitplan eines Laufs (B-142 P1b.1, PROCESSES.md §8.5): geplante Aufgaben der Art „Prozess starten“. Läufe für alle
 * plant die Verwaltung über die geplanten Aufgaben; einen persönlichen Lauf plant seine Eigentümerin an der Definition,
 * ohne Rechte für geplante Aufgaben (genau eine Aufgabe je persönlichem Lauf). Abschalten lässt die Aufgaben ruhen,
 * Löschen der Definition löscht sie.
 */
final class ProcessSchedule
{
    /** @return Collection<int, ScheduledTask> Aufgaben, die diese Definition starten */
    public function tasksOf(ProcessDefinition $definition): Collection
    {
        // Wenige Aufgaben je App; der Parameter wird in PHP verglichen (kein JSON-SQL, Nr. 9).
        return ScheduledTask::query()->where('type', ProcessStartTask::KEY)->orderBy('id')->get()
            ->filter(static fn (ScheduledTask $task): bool => ($task->parameterValues()[ProcessStartTask::PARAMETER] ?? null) === $definition->uuid)
            ->values();
    }

    /** Die Aufgabe eines persönlichen Laufs, falls geplant. */
    public function personalTask(ProcessDefinition $definition): ?ScheduledTask
    {
        return $this->tasksOf($definition)->first();
    }

    /**
     * Zeitplan eines persönlichen Laufs setzen (nur die Eigentümerin).
     *
     * @param  array{frequency: string, at_time?: string|null, interval_hours?: int|null, weekday?: int|null, is_active?: bool}  $schedule
     *
     * @throws AuthorizationException
     */
    public function setPersonal(ProcessDefinition $definition, User $owner, array $schedule): ScheduledTask
    {
        if (! ProcessPermissions::owns($owner, $definition)) {
            throw new AuthorizationException(__('processes.errors.schedule'));
        }

        $task = $this->personalTask($definition) ?? new ScheduledTask([
            'type' => ProcessStartTask::KEY,
            'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid],
            'created_by' => $owner->id,
        ]);

        $task->fill([
            'frequency' => $schedule['frequency'],
            'at_time' => $schedule['at_time'] ?? '00:00',
            'interval_hours' => $schedule['interval_hours'] ?? null,
            'weekday' => $schedule['weekday'] ?? null,
            'is_active' => (bool) ($schedule['is_active'] ?? true),
        ])->save();

        return $task;
    }

    /** @throws AuthorizationException */
    public function removePersonal(ProcessDefinition $definition, User $owner): void
    {
        if (! ProcessPermissions::owns($owner, $definition)) {
            throw new AuthorizationException(__('processes.errors.schedule'));
        }

        $this->delete($definition);
    }

    /** Abschalten: Die Aufgaben ruhen (wieder einschalten über den Zeitplan bzw. die geplante Aufgabe). */
    public function pause(ProcessDefinition $definition): void
    {
        foreach ($this->tasksOf($definition) as $task) {
            if ($task->is_active) {
                $task->update(['is_active' => false]);
            }
        }
    }

    public function delete(ProcessDefinition $definition): void
    {
        $this->tasksOf($definition)->each->delete();
    }
}
