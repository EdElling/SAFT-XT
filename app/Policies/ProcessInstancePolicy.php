<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Instanzen (PROCESSES.md §7.7): sehen und steuern (bestätigen, abbrechen) die startende Person und wer die Läufe der
 * App verwaltet. *Prozesse: überwachen* kommt mit P3.
 */
class ProcessInstancePolicy
{
    public function view(User $user, ProcessInstance $instance): bool
    {
        return $instance->user_id === $user->id || ProcessPermissions::canManage($user, $instance->app_id);
    }

    public function update(User $user, ProcessInstance $instance): bool
    {
        return $this->view($user, $instance);
    }

    /**
     * Zurücknehmen (Nr. 50): wer die Instanz steuern darf; die Rücknahme handelt wie der Lauf. Einen persönlichen Lauf
     * nimmt nur seine Eigentümerin zurück, denn die Rücknahme handelt mit ihren Rechten (Entscheid 5 zu P1b.1).
     */
    public function undo(User $user, ProcessInstance $instance): bool
    {
        $owner = $instance->process_definition?->owner_id;

        return $owner === null ? $this->update($user, $instance) : $owner === $user->id;
    }
}
