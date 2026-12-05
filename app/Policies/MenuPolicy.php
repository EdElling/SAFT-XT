<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\ChecksAppPermissions;

/** Menüs: Rechte in der App des Eintrags; Systemmenüs (ohne App) nur über ein Profil (B-187 A1, Nr. 60). */
class MenuPolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'menus';
    }
}
