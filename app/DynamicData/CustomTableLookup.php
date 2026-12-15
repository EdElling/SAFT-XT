<?php

declare(strict_types=1);

namespace App\DynamicData;

use App\DynamicData\RowAccess\RowAccess;
use App\Models\CustomTable;

/**
 * Tabellen des Table-Designers nach Namen, je Request einmal geladen (scoped im Container).
 *
 * Verknüpfungszellen, Detailtabellen und Protokoll-Links fragen dieselbe Tabelle sonst je Zeile und Zelle
 * neu ab (Lager-Demo: 462 gleiche Abfragen je Klick auf einen Lagerort, Messung 25.11.2026). Der Speicher
 * lebt nur einen Request bzw. Job lang; Speichern oder Löschen einer Tabelle und DynamicRecord::forget()
 * leeren ihn, damit Strukturänderungen im selben Request greifen.
 *
 * Daneben merkt er sich weitere aus dem Schema abgeleitete Angaben (remember()): Details einer Tabelle,
 * abhängige berechnete Felder, Dokumentvorlagen, Auswahllisten. Jede Detailtabelle der Kaskade fragt sie sonst
 * erneut ab (Lager-Demo: 58 Abfragen je Klick, davon rund 30 gleiche, B-150). Speichern oder Löschen einer
 * Tabelle, eines Felds, einer Tabellenverknüpfung oder einer Dokumentvorlage leert alles.
 */
final class CustomTableLookup
{
    /** @var array<string, CustomTable|null> */
    private array $tables = [];

    /** @var array<string, mixed> */
    private array $remembered = [];

    /** Tabelle samt Feldern oder null, wenn es sie nicht (mehr) gibt. */
    public function byName(string $name): ?CustomTable
    {
        if (! array_key_exists($name, $this->tables)) {
            $this->tables[$name] = CustomTable::query()->with('fields')->where('name', $name)->first();
        }

        return $this->tables[$name];
    }

    /** Tabelle samt Feldern über ihre ID (Einschränkungen nennen Kind-Tabellen über die ID, B-020 Z2a). */
    public function byId(int $id): ?CustomTable
    {
        $name = $this->remember('table-name:'.$id, static fn (): ?string => CustomTable::query()->whereKey($id)->value('name'));

        return $name === null ? null : $this->byName($name);
    }

    /**
     * Abgeleitete Angabe je Request einmal berechnen.
     *
     * @template T
     *
     * @param  callable(): T  $compute
     * @return T
     */
    public function remember(string $key, callable $compute): mixed
    {
        if (! array_key_exists($key, $this->remembered)) {
            $this->remembered[$key] = $compute();
        }

        return $this->remembered[$key];
    }

    /**
     * Für die Dauer von $work gilt $table als der Stand der Tabelle dieses Namens, ohne dass etwas gespeichert wird
     * (B-142 P3.4b und P5.2, ProcessUsages: „was nutzt die Definition, wenn Tabelle und Felder aktiv wären?“). Danach gilt wieder,
     * was vorher gemerkt war.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    public function pretending(CustomTable $table, callable $work): mixed
    {
        [$tables, $remembered] = [$this->tables, $this->remembered];
        $this->tables[(string) $table->name] = $table;
        $this->remembered = [];

        try {
            return $work();
        } finally {
            [$this->tables, $this->remembered] = [$tables, $remembered];
        }
    }

    /** Eine gemerkte Angabe verwerfen, z. B. nach dem Speichern der Spaltenauswahl. */
    public function forgetRemembered(string $key): void
    {
        unset($this->remembered[$key]);
    }

    public function forget(?string $name = null): void
    {
        $this->remembered = [];

        // Vorbereitete Zeilenrechte nennen Felder und Tabellen: mit der Struktur verwerfen (B-020 Z2a).
        if (app()->resolved(RowAccess::class)) {
            app(RowAccess::class)->flush();
        }

        if ($name === null) {
            $this->tables = [];
        } else {
            unset($this->tables[$name]);
        }
    }
}
