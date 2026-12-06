<?php

declare(strict_types=1);

namespace App\Commands;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionFilter;
use App\Filament\Pages\DynamicDataPage;

/**
 * Karte eines Befehlsergebnisses für die Person (ARCHITECTURE Nr. 53): Art, Titel und ein **Verweis**, kein Inhalt.
 * SAFT löst den Verweis beim Anzeigen mit den aktuellen Rechten der Person auf; eine Oberfläche dafür kommt mit A1.
 *
 * Verweise: `selection` (Tabelle und Formel nach Nr. 52) und `record` (Tabelle und Schlüssel).
 */
final readonly class Card
{
    /**
     * @param  array{selection?: array{table: string, where: string}, record?: array{table: string, id: int|string}}  $reference
     */
    public function __construct(public CardKind $kind, public string $title, public array $reference) {}

    /** Trefferliste einer Auswahl; leere Formel = alle sichtbaren Datensätze der Tabelle. */
    public static function hits(string $title, string $table, string $where): self
    {
        return new self(CardKind::Hits, $title, ['selection' => ['table' => $table, 'where' => $where]]);
    }

    public static function record(string $title, string $table, int|string $id): self
    {
        return new self(CardKind::Record, $title, ['record' => ['table' => $table, 'id' => $id]]);
    }

    /**
     * Sprunglink in die Datenansicht, aufgelöst mit den aktuellen Rechten der angemeldeten Person: für eine Auswahl nur,
     * wenn sie ganz übersetzbar ist (vorübergehender Filter „Auswahl“, ?where=), sonst null – die eingefrorene
     * Trefferliste der Instanz kommt mit P1a.2.
     */
    public function url(): ?string
    {
        $target = $this->reference['selection'] ?? $this->reference['record'] ?? null;

        if ($target === null) {
            return null;
        }

        $table = app(CustomTableLookup::class)->byName($target['table']);

        if ($table === null || ! DataAccess::current($table, 'view')) {
            return null;
        }

        if (isset($this->reference['record'])) {
            return DynamicDataPage::urlFor($table->name, $this->reference['record']['id']);
        }

        $where = trim($this->reference['selection']['where'] ?? '');

        if ($where === '') {
            return DynamicDataPage::urlFor($table->name);
        }

        try {
            return SelectionFilter::translatable($table, $where) === null ? null : DynamicDataPage::urlFor($table->name, where: $where);
        } catch (FormulaException) {
            return null;
        }
    }
}
