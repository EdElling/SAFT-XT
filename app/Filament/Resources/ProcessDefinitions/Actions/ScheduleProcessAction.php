<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Filament\Resources\ScheduledTasks\Schemas\ScheduledTaskForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSchedule;
use App\Tasks\Frequency;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Zeitplan“ eines persönlichen Laufs (B-142 P1b.1, PROCESSES.md §8.5): nur die Eigentümerin, ohne Rechte für geplante
 * Aufgaben. Legt genau eine Aufgabe „Prozess starten“ an bzw. ändert oder entfernt sie. Läufe für alle plant die
 * Verwaltung über die geplanten Aufgaben.
 */
final class ScheduleProcessAction
{
    public static function make(): Action
    {
        return Action::make('schedule')
            ->label(__('processes.ui.actions.schedule'))
            ->icon('heroicon-o-clock')
            ->color('gray')
            ->visible(static fn (ProcessDefinition $record): bool => self::allowed($record))
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.schedule.heading', ['name' => $record->displayName()]))
            ->modalDescription(__('processes.ui.schedule.help'))
            ->modalSubmitActionLabel(__('processes.ui.schedule.save'))
            ->schema([Grid::make(3)->schema(ScheduledTaskForm::scheduleFields())])
            ->fillForm(static function (ProcessDefinition $record): array {
                $task = app(ProcessSchedule::class)->personalTask($record);

                return $task === null
                    ? ['frequency' => Frequency::Daily->value, 'at_time' => '06:00', 'minute' => 0, 'weekday' => 1, 'is_active' => true]
                    : ScheduledTaskForm::toForm($task->only(['frequency', 'interval_hours', 'at_time', 'weekday', 'is_active']));
            })
            ->extraModalFooterActions(static fn (ProcessDefinition $record): array => [
                Action::make('removeSchedule')
                    ->label(__('processes.ui.schedule.remove'))
                    ->color('danger')
                    ->visible(app(ProcessSchedule::class)->personalTask($record) !== null)
                    ->requiresConfirmation()
                    ->modalHeading(__('processes.ui.schedule.remove_heading'))
                    ->cancelParentActions()
                    ->action(static function () use ($record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(ProcessSchedule::class)->removePersonal($record, $user);
                        Notification::make()->success()->title(__('processes.ui.schedule.removed'))->send();
                    }),
            ])
            ->action(static function (array $data, ProcessDefinition $record): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                $values = ScheduledTaskForm::toRecord([...$data, 'name' => null]);

                try {
                    $task = app(ProcessSchedule::class)->setPersonal($record, $user, [
                        'frequency' => (string) $values['frequency'],
                        'at_time' => (string) ($values['at_time'] ?? '00:00'),
                        'interval_hours' => $values['interval_hours'],
                        'weekday' => $values['weekday'],
                        'is_active' => (bool) ($values['is_active'] ?? true),
                    ]);
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('processes.ui.schedule.saved'))
                    ->body($task->is_active ? $task->schedule()->describe() : __('processes.ui.schedule.paused'))->send();
            });
    }

    private static function allowed(ProcessDefinition $definition): bool
    {
        $user = auth()->user();

        return $definition->isPersonal() && $user instanceof User && ProcessPermissions::owns($user, $definition);
    }
}
