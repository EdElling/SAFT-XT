<?php

declare(strict_types=1);

namespace App\Policies;

use App\Apps\AppPermissions;
use App\Models\User;
use App\Policies\Concerns\ChecksAppPermissions;
use App\Settings\AuthSettings;
use Illuminate\Database\Eloquent\Model;

/**
 * Rollen enden an ihrer App (B-187 A2, ARCHITECTURE Nr. 60, APP_ADMIN.md §6): Eine Rolle der App X mit „Rollen“ verwaltet
 * nur Rollen von X; Profile (Rollen ohne App) nur, wer das Recht über ein Profil hat. Geschützt bleiben der Super-Admin
 * (unveränderlich) und die Standardrolle (nicht löschen; bearbeiten nur zentral, weil jedes neue Konto sie erhält).
 */
class RolePolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'roles';
    }

    public function update(User $user, Model $record): bool
    {
        if ($this->isSuperAdminRole($record)) {
            return false;
        }

        return $this->isDefaultRole($record)
            ? AppPermissions::can($user, 'roles.update', null)
            : $this->hasAppPermission($user, 'update', $record);
    }

    public function replicate(User $user, Model $record): bool
    {
        return ! $this->isSuperAdminRole($record) && $this->hasAppPermission($user, 'create', $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return ! $this->isSuperAdminRole($record) && ! $this->isDefaultRole($record) && $this->hasAppPermission($user, 'delete', $record);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }

    private function isSuperAdminRole(Model $record): bool
    {
        return $record->getAttribute('name') === User::ROLE_SUPER_ADMIN;
    }

    private function isDefaultRole(Model $record): bool
    {
        return $record->getAttribute('name') === app(AuthSettings::class)->default_role;
    }
}
