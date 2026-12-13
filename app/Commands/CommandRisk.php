<?php

declare(strict_types=1);

namespace App\Commands;

use App\Commands\Documents\DocumentGenerate;
use App\Commands\Messages\Notify;

/**
 * Was „heikel“ ist, an einer Stelle (PROCESSES.md §5.1, B-142 P4.1, ARCHITECTURE Nr. 91): ein Befehl mit Wirkung nach
 * aussen oder auf die Struktur, der sich nicht zurücknehmen lässt. Ausgenommen sind Mitteilungen, die in SAFT bleiben
 * (`notify`, Entscheid vom 13.12.2026). `document.generate` ist heikel, wenn das Dokument versandt wird (`send`).
 *
 * Der Prüfer warnt vor heiklen Befehlen ohne Haltepunkt, die Zusammenfassung in Sätzen hebt sie hervor, und der
 * Vorschlag des Assistenten verlangt ein Häkchen je heiklem Schritt (ProcessService::risky()).
 */
final readonly class CommandRisk
{
    /** Wirkung nach aussen, die in SAFT bleibt: nie heikel. */
    private const array INSIDE = [Notify::class];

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

        return in_array($command->effect(), [Effect::External, Effect::Structure], true)
            && $command->undo() === UndoMode::None
            && ! in_array($command::class, self::INSIDE, true);
    }
}
