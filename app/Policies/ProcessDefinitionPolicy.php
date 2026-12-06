<?php

declare(strict_types=1);

namespace App\Policies;

use App\Apps\AppPermissions;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Läufe (B-142 P1a.2, PROCESSES.md Frage 7, ARCHITECTURE Nr. 60): verwalten (anlegen, ändern, freigeben, löschen) mit
 * *Prozesse: verwalten* in der App der Definition, starten zusätzlich mit dem Recht je Definition. Super-Admins über
 * Gate::after.
 */
class ProcessDefinitionPolicy
{
    /** Liste „Läufe“: wer verwaltet oder mindestens einen Lauf starten darf. */
    public function viewAny(User $user): bool
    {
        return ProcessPermissions::seesList($user);
    }

    public function view(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canStart($user, $definition);
    }

    public function create(User $user): bool
    {
        return AppPermissions::anywhere($user, ProcessPermissions::MANAGE);
    }

    public function update(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canManage($user, $definition->app_id);
    }

    public function delete(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canManage($user, $definition->app_id) && ! $definition->hasOpenInstance();
    }

    public function approve(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canManage($user, $definition->app_id);
    }

    public function start(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canStart($user, $definition);
    }
}
