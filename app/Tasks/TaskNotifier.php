<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Filament\Resources\ScheduledTasks\ScheduledTaskResource;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Support\AppLocale;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;

/** Benachrichtigt alle aktiven Super-Admins (Glocke), jeweils in ihrer Sprache – sofort, ohne Queue. */
final class TaskNotifier
{
    public function failed(ScheduledTask $task, TaskRun $run): void
    {
        $this->send($task, $run, 'failed');
    }

    public function recovered(ScheduledTask $task, TaskRun $run): void
    {
        $this->send($task, $run, 'recovered');
    }

    private function send(ScheduledTask $task, TaskRun $run, string $kind): void
    {
        $previous = App::getLocale();

        try {
            foreach (User::query()->superAdmins()->where('is_active', true)->orderBy('id')->get() as $admin) {
                // Jede Person in ihrer Sprache, ohne eigene die Vorgabe der Installation (B-059).
                App::setLocale(AppLocale::forUser($admin));

                $notification = Notification::make()
                    ->title(__("tasks.notifications.{$kind}", ['task' => $task->displayName()]))
                    ->body(trim($task->description().($kind === 'failed' ? "\n".$run->message : '')))
                    ->actions([
                        Action::make('open')->label(__('tasks.notifications.open'))
                            ->url(ScheduledTaskResource::getUrl('edit', ['record' => $task], panel: 'admin')),
                    ]);

                // notifyNow statt sendToDatabase: Filaments Datenbank-Benachrichtigung ist ShouldQueue, SAFT läuft ohne Queue-Worker.
                $admin->notifyNow(($kind === 'failed' ? $notification->danger() : $notification->success())->toDatabase());
            }
        } finally {
            App::setLocale($previous);
        }
    }
}
