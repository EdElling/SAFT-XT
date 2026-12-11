<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use Closure;

/**
 * Was der Compiler über die Person weiss: ihre ID für `user()` (null ohne Person: Bedingung nicht erfüllt, Z2a-g) und
 * die Regel *sehen* eines Masters für `master()` (über alle ihre Rollen, Z2a-d). Mit $sources liest er angebundene
 * Tabellen aus ihren Datenständen (Auswertungen, Z2c-c).
 *
 * Kontext Auswahl (B-142 P1a.1, ARCHITECTURE Nr. 52): $selection lässt berechnete Felder als Spalten und Feld gegen
 * Feld zu; $personScoped filtert Pfade und `exists` nach den Zeilenrechten der handelnden Person (RowFilter::apply()).
 *
 * Personen-Tabellen (B-020 Z4, Nr. 77): $roleIds sind die Rollen der Person für `has_role()` (unter „Ansicht als Rolle“
 * die simulierten), $meValues liefert die Werte ihres eigenen Datensatzes für `me()`; ohne ist `me()` nicht erfüllt.
 */
final readonly class RowFilterContext
{
    /**
     * @param  Closure(CustomTable, list<int>): RowRule  $masterRule  Regel *sehen* der Tabelle; zweiter Wert: Kette der Tabellen-IDs bis hier
     * @param  list<int>  $roleIds
     * @param  (Closure(int, CustomTable, CustomField, ?CustomField): list<bool|int|string>)|null  $meValues  Person, Personen-Tabelle, Benutzer-Feld, Feld (null: Schlüssel)
     */
    public function __construct(
        public ?int $userId,
        public Closure $masterRule,
        public ?SnapshotSources $sources = null,
        public bool $selection = false,
        public bool $personScoped = false,
        public array $roleIds = [],
        public ?Closure $meValues = null,
    ) {}

    /** Ohne Rollen: Master sind sichtbar, wenn das Feld gesetzt ist (für Konformität und Tests). */
    public static function forUser(?int $userId, ?SnapshotSources $sources = null): self
    {
        return new self($userId, static fn (): RowRule => RowRule::all(), $sources);
    }

    /**
     * Auswahl (Nr. 52): ohne master(); handelt eine Person, filtern Pfade und exists() nach ihren Zeilenrechten.
     */
    public static function forSelection(?int $userId, bool $personScoped): self
    {
        return new self($userId, static fn (): RowRule => RowRule::none(), null, true, $personScoped);
    }
}
