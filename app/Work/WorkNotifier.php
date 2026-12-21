<?php

declare(strict_types=1);

namespace App\Work;

use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\User;
use App\Models\WorkItem;
use App\Support\AppLocale;
use App\Support\Bell;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;

/**
 * Benachrichtigt die startende Person (Glocke), wenn ihre Arbeit fertig oder fehlgeschlagen ist und sie nicht im
 * Browser zugesehen hat – sofort, ohne Queue, in ihrer Sprache. Eine Art mit `ConcludesItself` (die Stücke eines Laufs
 * oder Prozesses, B-270) bestimmt Empfänger und Mitteilung selbst oder verzichtet darauf.
 */
final class WorkNotifier
{
    public function concluded(WorkItem $item): void
    {
        $type = app(WorkRegistry::class)->has($item->type) ? $item->type() : null;
        $user = match (true) {
            $type instanceof ConcludesItself => $type->recipient($item),
            $item->user_id === null => null,
            default => User::query()->find($item->user_id),
        };

        if ($user === null || ! $user->is_active || ! in_array($item->status, [WorkItem::DONE, WorkItem::FAILED], true)) {
            return;
        }

        $previous = App::getLocale();

        try {
            App::setLocale(AppLocale::forUser($user));

            if ($type instanceof ConcludesItself && $item->status === WorkItem::DONE) {
                $own = $type->conclusion($item);

                if ($own !== null) {
                    Bell::send($user, $own);
                }

                return;
            }

            $notification = Notification::make()
                ->title(__('work.notifications.'.$item->status, ['work' => $item->typeLabel()]))
                ->body((string) $item->message)
                ->actions([
                    Action::make('open')->label(__('work.notifications.open'))
                        ->url(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin')),
                ]);

            Bell::send($user, $item->status === WorkItem::DONE ? $notification->success() : $notification->danger());
        } finally {
            App::setLocale($previous);
        }
    }
}
