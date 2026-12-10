<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\AppConcept as BaseAppConcept;
use App\Models\Concerns\HasAuditLog;

/**
 * Fachkonzept einer App als Markdown in Fassungen (B-051 P6b.1a, APPS.md §7.1.2): Ersetzen legt eine neue Fassung an,
 * die vorherige bleibt lesbar. Bei einer neuen App gehört es zuerst zur Sitzung des Assistenten · Gestalten
 * (`assistant_session_id`) und geht beim Erzeugen an die App über. Geht als Wissensquelle an die KI (Datenstufe 0).
 */
class AppConcept extends BaseAppConcept
{
    use HasAuditLog;

    /** Der Text kann lang sein; protokolliert werden Fassung, Quelle und Zuordnung. */
    protected array $auditExcept = ['content'];
}
