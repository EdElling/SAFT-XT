<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\User;
use App\Support\AppLocale;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;

/**
 * Mitteilungen rund um persönliche Läufe (B-142 P1b.1, Nr. 51): Greift jemand anders ein (abbrechen, abschalten), erfährt
 * die Eigentümerin, wer es war, in ihrer Sprache.
 */
final class ProcessNotices
{
    /** @param  'cancelled'|'deactivated'  $action */
    public static function interventionToOwner(ProcessDefinition $definition, User $actor, string $action): void
    {
        $owner = $definition->owner;

        if ($owner === null || $owner->id === $actor->id) {
            return;
        }

        $previous = App::getLocale();

        try {
            App::setLocale(AppLocale::forUser($owner));
            $owner->notifyNow(Notification::make()
                ->title(__('processes.notifications.personal_'.$action, ['name' => $definition->displayName()]))
                ->body(__('processes.notifications.by', ['user' => $actor->name]))
                ->warning()
                ->toDatabase());
        } finally {
            App::setLocale($previous);
        }
    }
}
