<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessVersion as BaseProcessVersion;
use App\Models\Concerns\HasAuditLog;
use App\Processes\DeclaredEffect;

/**
 * Version einer Definition (PROCESSES.md §7.5): JSON `saft-process/1`, Prüfergebnis und Freigabe mit der deklarierten
 * Wirkung (Nr. 49). Eine freigegebene Version ändert sich nicht mehr; wer ändert, legt eine neue an.
 */
class ProcessVersion extends BaseProcessVersion
{
    use HasAuditLog;

    /** @return array<string, mixed> */
    public function document(): array
    {
        return (array) $this->definition;
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null && $this->effect !== null;
    }

    /** Freigegebene Wirkung; leer, solange nicht freigegeben. */
    public function approvedEffect(): DeclaredEffect
    {
        return DeclaredEffect::fromArray((array) ($this->effect ?? []));
    }
}
