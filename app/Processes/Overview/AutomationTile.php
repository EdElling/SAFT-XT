<?php

declare(strict_types=1);

namespace App\Processes\Overview;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use Carbon\CarbonInterface;

/**
 * Kachel eines Laufs oder Prozesses (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): was die Seite „Automatisierung“,
 * das Dashboard oder später eine Startseite (B-279) zeigt. Rechte sind schon geprüft (`AutomationTiles`); die Kachel
 * trägt nur noch, welcher Knopf gilt.
 */
final readonly class AutomationTile
{
    /** Knopf „Starten“ (Parameterdialog). */
    public const string START = 'start';

    /** Knopf „Vorschau öffnen“: eine Vorschau des Laufs wartet auf die Person. */
    public const string PREVIEW = 'preview';

    /** Knopf „Läuft“: offene Instanz eines Laufs, der Start ist gesperrt. */
    public const string RUNNING = 'running';

    /** Link „Bearbeiten“: inaktiv bzw. nicht freigegeben, nur für wer verwaltet oder den persönlichen Lauf besitzt. */
    public const string INACTIVE = 'inactive';

    /** Kein Knopf: Prozess für einen Datensatz (Start am Datensatz) oder ohne Recht zu starten. */
    public const string NONE = 'none';

    public function __construct(
        public ProcessDefinition $definition,
        public bool $personal,
        public string $button,
        public ?ProcessInstance $last,
        public ?ProcessInstance $open,
        public int $running,
        public int $waiting,
        public ?CarbonInterface $next,
        /** Tabelle eines Prozesses für einen Datensatz (Bezeichnung), sonst null. */
        public ?string $recordTable,
        /** Name dieser Tabelle (Link auf die Datenseite). */
        public ?string $recordTableName,
        /** Startet die Person ihn von Hand am Datensatz (`trigger.manual`, Nr. 104)? */
        public bool $manualAtRecord,
        /** Darf die Person die Liste „Überwachung“ öffnen (Link „Instanzen“)? */
        public bool $instancesLink,
        /** Darf die Person die letzte bzw. offene Instanz sehen (Link)? */
        public bool $viewInstance,
        /** Aktiv und freigegeben (startbar); sonst abgeblendete Kachel für die Verwaltung. */
        public bool $active = true,
    ) {}

    public function isProcess(): bool
    {
        return $this->definition->isProcess();
    }

    public function key(): string
    {
        return (string) $this->definition->uuid;
    }
}
