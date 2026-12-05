<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\ChecksAppPermissions;

/**
 * Tabellenverknüpfungen: Rechte report_links.* in der App der Quelltabelle (B-187 A1, Nr. 60). Die Verknüpfung trägt
 * diese App selbst (ReportLink::deriveAppId).
 */
class ReportLinkPolicy
{
    use ChecksAppPermissions;

    protected function permissionPrefix(): string
    {
        return 'report_links';
    }
}
