<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Apps\AppPermissions;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Wie ChecksResourcePermissions, aber für Objekte mit App (B-187 A1, ARCHITECTURE Nr. 60): Aktionen an einem Datensatz
 * prüfen das Recht in seiner App (AppPermissions::can), Aktionen ohne Datensatz (Liste, Anlegen, Reihenfolge) verlangen
 * das Recht in mindestens einer App. Abhängige Objekte überschreiben appIdOf() mit der App ihres Elternobjekts.
 *
 * Super-Admins erhalten Zugriff über Gate::after (AppServiceProvider).
 */
trait ChecksAppPermissions
{
    abstract protected function permissionPrefix(): string;

    /** App, an der das Recht für diesen Datensatz endet; null bei Objekten ohne App (nur über ein Profil). */
    protected function appIdOf(Model $record): ?int
    {
        $appId = $record->getAttribute('app_id');

        return $appId === null ? null : (int) $appId;
    }

    protected function hasAppPermission(User $user, string $action, ?Model $record = null): bool
    {
        $permission = "{$this->permissionPrefix()}.{$action}";

        return $record === null
            ? AppPermissions::anywhere($user, $permission)
            : AppPermissions::can($user, $permission, $this->appIdOf($record));
    }

    public function viewAny(User $user): bool
    {
        return $this->hasAppPermission($user, 'view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'view', $record);
    }

    public function create(User $user): bool
    {
        return $this->hasAppPermission($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'update', $record);
    }

    public function reorder(User $user): bool
    {
        return $this->hasAppPermission($user, 'update');
    }

    public function replicate(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'create', $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'delete', $record);
    }

    public function deleteAny(User $user): bool
    {
        return $this->hasAppPermission($user, 'delete');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'delete', $record);
    }

    public function restoreAny(User $user): bool
    {
        return $this->hasAppPermission($user, 'delete');
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'delete', $record);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->hasAppPermission($user, 'delete');
    }
}
