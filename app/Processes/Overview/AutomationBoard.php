<?php

declare(strict_types=1);

namespace App\Processes\Overview;

use App\Models\App;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;

/**
 * Sicht „Starten“ einer App für eine Person (B-273 W3, Nr. 107): „Braucht mich“, Kacheln je Gruppe in deren
 * Reihenfolge, „Weitere“ (ohne Gruppe) und „Meine Automatisierungen“ (eigene persönliche Läufe).
 */
final readonly class AutomationBoard
{
    /**
     * @param  list<array{group: ProcessGroup|null, tiles: list<AutomationTile>}>  $sections  Gruppen, zuletzt „Weitere“ (group null)
     * @param  list<AutomationTile>  $personal
     * @param  list<ProcessInstance>  $previews  wartende Vorschauen der Person in der App
     */
    public function __construct(
        public ?App $app,
        public array $sections,
        public array $personal,
        public int $openTasks,
        public array $previews,
    ) {}

    public function isEmpty(): bool
    {
        return $this->sections === [] && $this->personal === [] && ! $this->needsMe();
    }

    public function needsMe(): bool
    {
        return $this->openTasks > 0 || $this->previews !== [];
    }
}
