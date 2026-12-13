<?php

declare(strict_types=1);

namespace App\Commands\Messages;

use App\Commands\CommandContext;
use App\Models\User;
use App\Processes\ProcessNotices;
use Closure;

/**
 * Gescheiterter Versand nach dem Commit (B-142 P4.1, Nr. 91): Die Datensätze stehen schon, also wird nichts
 * zurückgerollt und nichts von selbst wiederholt. Gemeldet wird ohne Adressen und ohne Werte (die Meldung des
 * Mailservers steht im Fehlerprotokoll):
 *
 * - **Schritt einer Instanz:** Der ProcessRunner hat im Kontext gesetzt, wohin (CommandContext::withMailFailure()); die
 *   Protokollzeile bekommt den Code `commands.mail_failed`, beim ersten Fehlschlag der Instanz folgt eine Mitteilung.
 * - **sonst** (Regel, Aufruf einer Person): eine Mitteilung an die Person, die gespeichert bzw. aufgerufen hat.
 */
final readonly class MailFailures
{
    /** Code in der Protokollzeile (process_steps.error_code). */
    public const string CODE = 'commands.mail_failed';

    /** @param  Closure(int): void|null  $journal */
    private function __construct(private ?Closure $journal, private ?User $user) {}

    public static function for(CommandContext $context): self
    {
        return new self($context->mailFailed, $context->user);
    }

    public function report(int $failed): void
    {
        if ($failed < 1) {
            return;
        }

        if ($this->journal !== null) {
            ($this->journal)($failed);
        } elseif ($this->user !== null) {
            ProcessNotices::mailsFailedForPerson($this->user, $failed);
        }
    }
}
