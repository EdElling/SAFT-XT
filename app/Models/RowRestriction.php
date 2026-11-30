<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\RowRestriction as BaseRowRestriction;
use App\Models\Concerns\HasAuditLog;

/**
 * Einschränkung der Zeilenrechte einer Rolle in einer Tabelle (B-020, ARCHITECTURE Nr. 37/38): *sehen* und *ändern*
 * als Formelbaum mit Feld-IDs (RowFilterTree), den Text erzeugt der Printer. Eine Zeile je Rolle und Tabelle; sind
 * beide Einschränkungen leer, entfällt die Zeile.
 */
class RowRestriction extends BaseRowRestriction
{
    use HasAuditLog;

    protected static function booted(): void
    {
        static::saved(static function (self $restriction): void {
            if ($restriction->view_filter === null && $restriction->change_filter === null) {
                $restriction->delete();
            }
        });
    }
}
