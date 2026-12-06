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
}
