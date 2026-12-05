<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ScheduledTask;
use App\Models\User;
use App\Policies\Concerns\ChecksAppPermissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Geplante Aufgaben: Rechte tasks.* in der App der Aufgabe; System-Aufgaben (ohne App) nur über ein Profil
 * (B-187 A1, Nr. 60). System-Aufgaben lassen sich nicht löschen, auch nicht vom Super-Admin.
 */
class ScheduledTaskPolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'tasks';
    }

    public function delete(User $user, Model $record): bool
    {
        return ! ($record instanceof ScheduledTask && $record->is_system) && $this->hasAppPermission($user, 'delete', $record);
    }

    /** Fehlerdetails der Läufe (Stack-Trace). */
    public function details(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'details', $record);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
