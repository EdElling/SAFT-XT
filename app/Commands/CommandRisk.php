<?php

declare(strict_types=1);

namespace App\Commands;

use App\Commands\Documents\DocumentGenerate;
use App\Commands\Messages\Notify;
use App\Commands\Tasks\TaskCreate;
use App\Commands\Work\WorkStart;
use App\Work\WorkRegistry;

/**
 * Was „heikel“ ist, an einer Stelle (PROCESSES.md §5.1, B-142 P4.1, ARCHITECTURE Nr. 91): ein Befehl mit Wirkung nach
 * aussen oder auf die Struktur, der sich nicht zurücknehmen lässt. Ausgenommen sind Mitteilungen, die in SAFT bleiben
 * (`notify`, Entscheid vom 13.12.2026) und Aufgaben in „Meine Aufgaben“ (`task.create`, B-051 P6a.2a). `document.generate` ist heikel, wenn das Dokument versandt wird (`send`);
 * `work.start` nach der Wirkung der Art (`x-effect` im Schema, ohne Angabe „nach aussen“, B-142 P4.3, Nr. 93).
 *
 * Der Prüfer warnt vor heiklen Befehlen ohne Haltepunkt, die Zusammenfassung in Sätzen hebt sie hervor, und der
 * Vorschlag des Assistenten verlangt ein Häkchen je heiklem Schritt (ProcessService::risky()).
 */
final readonly class CommandRisk
{
    /** Wirkung nach aussen, die in SAFT bleibt: nie heikel. */
    private const array INSIDE = [Notify::class, TaskCreate::class];

    public function __construct(private CommandRegistry $commands) {}

    /** @param  array<string, mixed>  $input  Eingabe bzw. Block der Definition */
    public function sensitive(string $key, array $input = []): bool
    {
        if (! $this->commands->has($key)) {
            return false;
        }

        $command = $this->commands->get($key);

        if ($command instanceof DocumentGenerate) {
            return (bool) ($input['send'] ?? false);
        }

        // Eine Arbeit (B-142 P4.3): heikel, wenn sie nach aussen wirkt oder ihre Wirkung nicht nennt; eine unbekannte Art
        // ebenso (der Prüfer meldet sie ohnehin).
        if ($command instanceof WorkStart) {
            $type = app(WorkRegistry::class)->startable()[(string) ($input['type'] ?? '')] ?? null;

            return $type === null || WorkStart::effectOf($type) === 'external';
        }

        return in_array($command->effect(), [Effect::External, Effect::Structure], true)
            && $command->undo() === UndoMode::None
            && ! in_array($command::class, self::INSIDE, true);
    }
}
