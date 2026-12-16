<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use Closure;
use Illuminate\Support\Collection;

/**
 * Aktive Läufe und Prozesse für alle, je Request einmal gelesen (B-269): Das Menü fragt für „Läufe“ und für „Prozesse“,
 * ob die Person etwas starten darf; beide Fragen teilen sich eine Abfrage. Ebenso die Antworten, ob eine Person die
 * Listen sieht (`remember`): „Läufe“ und „Übersicht“ (B-273 W3) fragen dasselbe. `ProcessDefinition` und `ProcessGroup`
 * verwerfen den Stand beim Speichern und Löschen, `ProcessInstance` beim Anlegen.
 */
final class StartableDefinitions
{
    /** @var Collection<int, ProcessDefinition>|null */
    private ?Collection $definitions = null;

    /** @var array<string, bool> */
    private array $answers = [];

    public function flush(): void
    {
        $this->definitions = null;
        $this->answers = [];
    }

    /** Antwort auf eine Frage zu einer Person, je Request einmal ermittelt. */
    public function remember(string $question, int $userId, Closure $answer): bool
    {
        return $this->answers[$question.':'.$userId] ??= (bool) $answer();
    }

    /** @return Collection<int, ProcessDefinition> nur `id`, `app_id`, `key`, `kind`, `process_group_id` (Startrecht der Gruppe) */
    public function ofKind(string $kind): Collection
    {
        $this->definitions ??= ProcessDefinition::query()
            ->whereIn('kind', [ProcessFormat::RUN, ProcessFormat::PROCESS])->where('is_active', true)->whereNull('owner_id')
            ->get(['id', 'app_id', 'key', 'kind', 'process_group_id']);

        return $this->definitions->where('kind', $kind)->values();
    }
}
