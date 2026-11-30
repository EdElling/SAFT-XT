<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomTable;
use Closure;

/**
 * Was der Compiler über die Person weiss: ihre ID für `user()` (null ohne Person: Bedingung nicht erfüllt, Z2a-g) und
 * die Regel *sehen* eines Masters für `master()` (über alle ihre Rollen, Z2a-d). Mit $sources liest er angebundene
 * Tabellen aus ihren Datenständen (Auswertungen, Z2c-c).
 */
final readonly class RowFilterContext
{
    /**
     * @param  Closure(CustomTable, list<int>): RowRule  $masterRule  Regel *sehen* der Tabelle; zweiter Wert: Kette der Tabellen-IDs bis hier
     */
    public function __construct(public ?int $userId, public Closure $masterRule, public ?SnapshotSources $sources = null) {}

    /** Ohne Rollen: Master sind sichtbar, wenn das Feld gesetzt ist (für Konformität und Tests). */
    public static function forUser(?int $userId, ?SnapshotSources $sources = null): self
    {
        return new self($userId, static fn (): RowRule => RowRule::all(), $sources);
    }
}
