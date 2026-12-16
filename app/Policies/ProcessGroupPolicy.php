<?php

declare(strict_types=1);

namespace App\Policies;

use App\Apps\AppPermissions;
use App\Models\ProcessGroup;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Gruppen der Läufe und Prozesse (B-273 W3, ARCHITECTURE Nr. 107): pflegen mit *Prozesse: verwalten* in der App der
 * Gruppe; kein eigenes Recht. Sehen ist Teil der Kacheln (Name der Gruppe), keine eigene Liste für Anwender.
 */
class ProcessGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return AppPermissions::anywhere($user, ProcessPermissions::MANAGE);
    }

    public function create(User $user): bool
    {
        return AppPermissions::anywhere($user, ProcessPermissions::MANAGE);
    }

    public function update(User $user, ProcessGroup $group): bool
    {
        return ProcessPermissions::canManage($user, $group->app_id);
    }

    public function delete(User $user, ProcessGroup $group): bool
    {
        return $this->update($user, $group);
    }
}
