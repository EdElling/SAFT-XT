<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksAppPermissions;

/**
 * Table-Designer: Struktur von Tabellen (nicht deren Datensätze, siehe data.<tabelle>.*). Die Rechte enden an der App
 * der Tabelle (B-187 A1, Nr. 60).
 */
class CustomTablePolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'custom_tables';
    }

    /** Neue Tabelle samt Daten aus einer CSV-/Excel-Datei anlegen. */
    public function import(User $user): bool
    {
        return $this->hasAppPermission($user, 'import');
    }
}
