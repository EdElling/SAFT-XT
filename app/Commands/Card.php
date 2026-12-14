<?php

declare(strict_types=1);

namespace App\Commands;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionFilter;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Models\User;
use App\Processes\ProcessHitsFilter;
use App\Reports\ReportRunner;

/**
 * Karte eines Befehlsergebnisses für die Person (ARCHITECTURE Nr. 53): Art, Titel und ein **Verweis**, kein Inhalt.
 * SAFT löst den Verweis beim Anzeigen mit den aktuellen Rechten der Person auf; eine Oberfläche dafür kommt mit A1.
 *
 * Verweise: `selection` (Tabelle und Formel nach Nr. 52), `record` (Tabelle und Schlüssel), `instance` (UUID einer
 * Instanz eines Laufs, B-142 P1a.2) und `report` (Schlüssel einer gespeicherten Auswertung, B-142 P4.2). Eine Auswahl mit Instanz hat deren eingefrorene Trefferliste; der Sprunglink führt
 * auf diese Liste (?process=), auch bei ganz übersetzbarer Auswahl, weil die Bedingung nach dem Lauf andere Datensätze
 * träfe. Ohne Instanz öffnet er nur ganz übersetzbare Auswahlen.
 */
final readonly class Card
{
    /**
     * @param  array{selection?: array{table: string, where: string}, record?: array{table: string, id: int|string}, instance?: string, report?: string}  $reference
     */
    public function __construct(public CardKind $kind, public string $title, public array $reference) {}

    /** @return array{kind: string, title: string, reference: array<string, mixed>} zum Speichern (z. B. im Verlauf des Assistenten) */
    public function toArray(): array
    {
        return ['kind' => $this->kind->value, 'title' => $this->title, 'reference' => $this->reference];
    }

    /** @param  array<string, mixed>  $data  aus toArray(); null bei unbekannter Art */
    public static function fromArray(array $data): ?self
    {
        $kind = CardKind::tryFrom((string) ($data['kind'] ?? ''));

        /** @var array{selection?: array{table: string, where: string}, record?: array{table: string, id: int|string}, instance?: string, report?: string} $reference */
        $reference = (array) ($data['reference'] ?? []);

        return $kind === null ? null : new self($kind, (string) ($data['title'] ?? ''), $reference);
    }

    /** Trefferliste einer Auswahl; leere Formel = alle sichtbaren Datensätze der Tabelle. */
    public static function hits(string $title, string $table, string $where): self
    {
        return new self(CardKind::Hits, $title, ['selection' => ['table' => $table, 'where' => $where]]);
    }

    /** Auswahlkarte (B-051 P6a.1b): die Person wählt aus den Treffern einen Datensatz, das Modell bekommt einen Verweis. */
    public static function selection(string $title, string $table, string $where): self
    {
        return new self(CardKind::Selection, $title, ['selection' => ['table' => $table, 'where' => $where]]);
    }

    public static function record(string $title, string $table, int|string $id): self
    {
        return new self(CardKind::Record, $title, ['record' => ['table' => $table, 'id' => $id]]);
    }

    /** Vorschau eines Laufs: die Auswahl und die eingefrorene Trefferliste der Instanz. */
    public static function preview(string $title, string $table, string $where, string $instance): self
    {
        return new self(CardKind::Preview, $title, ['selection' => ['table' => $table, 'where' => $where], 'instance' => $instance]);
    }

    /**
     * Ergebnis einer gespeicherten Auswertung (`report.run`, B-142 P4.2, Nr. 92): Verweis auf die Auswertung über ihren
     * stabilen Schlüssel, mit Instanz, wenn sie in einem Lauf oder Prozess lief.
     */
    public static function report(string $title, string $report, ?string $instance = null): self
    {
        return new self(CardKind::Report, $title, ['report' => $report, ...($instance !== null ? ['instance' => $instance] : [])]);
    }

    /** Instanz eines Laufs (Zustand, Fortschritt, Protokoll). */
    public static function instance(string $title, string $instance): self
    {
        return new self(CardKind::Instance, $title, ['instance' => $instance]);
    }

    /**
     * Sprunglink, aufgelöst mit den aktuellen Rechten der angemeldeten Person. Eine Instanz ohne Auswahl öffnet die
     * Instanzseite. Eine Auswahl öffnet die Datenansicht: mit Instanz deren eingefrorene Trefferliste (?process=), sonst
     * den Filter „Auswahl“ (?where=), wenn sie ganz übersetzbar ist, und null bei gemischter oder nur-PHP-Auswahl.
     */
    public function url(): ?string
    {
        $instance = $this->reference['instance'] ?? null;

        if (isset($this->reference['report'])) {
            return self::reportUrl((string) $this->reference['report']);
        }

        $target = $this->reference['selection'] ?? $this->reference['record'] ?? null;

        if ($target === null) {
            return $instance === null ? null : self::instanceUrl($instance);
        }

        $table = app(CustomTableLookup::class)->byName($target['table']);

        if ($table === null || ! DataAccess::current($table, 'view')) {
            return null;
        }

        if (isset($this->reference['record'])) {
            return DynamicDataPage::urlFor($table->name, $this->reference['record']['id']);
        }

        if ($instance !== null) {
            return ProcessHitsFilter::instance($table, $instance) === null ? null : DynamicDataPage::urlFor($table->name, process: $instance);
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

    /** Ergebnisseite der Auswertung, wenn die Person sie sieht und ausführen darf. */
    private static function reportUrl(string $key): ?string
    {
        $user = auth()->user();
        $report = $user instanceof User ? Report::query()->visibleTo($user)->keyed($key)->first() : null;

        return $report !== null && app(ReportRunner::class)->canRun($report, $user) ? ReportResource::getUrl('view', ['record' => $report]) : null;
    }

    /** Instanzseite, wenn die Person die Instanz sehen darf. */
    private static function instanceUrl(string $uuid): ?string
    {
        $found = ProcessInstance::query()->where('uuid', $uuid)->first();

        return $found !== null && (auth()->user()?->can('view', $found) ?? false) ? ProcessInstanceResource::getUrl('view', ['record' => $found]) : null;
    }
}
