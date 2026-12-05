<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomField;
use App\Models\User;
use App\Policies\Concerns\ChecksAppPermissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Felder gehören zur Struktur ihrer Tabelle: Anlegen, Ändern und Reihenfolge erfordern custom_tables.update, Löschen
 * custom_tables.delete – jeweils in der App der Tabelle (B-187 A1, Nr. 60).
 */
class CustomFieldPolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'custom_tables';
    }

    protected function appIdOf(Model $record): ?int
    {
        $appId = $record instanceof CustomField ? $record->custom_table?->app_id : null;

        return $appId === null ? null : (int) $appId;
    }

    public function create(User $user): bool
    {
        return $this->hasAppPermission($user, 'update');
    }

    public function replicate(User $user, Model $record): bool
    {
        return $this->hasAppPermission($user, 'update', $record);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
