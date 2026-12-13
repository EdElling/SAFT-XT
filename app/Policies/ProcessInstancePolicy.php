<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Instanzen (PROCESSES.md §7.7, ARCHITECTURE Nr. 90): Wer sehen, steuern, abbrechen, wiederholen und zurücknehmen darf,
 * entscheidet ProcessPermissions an einer Stelle (WORKFLOWS.md §9 Leitplanke 7): die startende Person, wer die Läufe der
 * App verwaltet, und für Instanzen der Definitionen für alle, wer *Prozesse: überwachen* hat. Läufe aus dem Assistenten
 * (Nr. 65) steuert nur die Person, die sie freigibt; wer verwaltet, sieht sie, hält sie an und bricht sie ab.
 *
 * Bewusst ohne viewAny: Filament liesse sonst niemanden ohne *verwalten* oder *überwachen* auf die Seite der eigenen
 * Instanz. Die Liste „Überwachung“ prüft ihren Zugang selbst (ListProcessInstances::canAccess()).
 */
class ProcessInstancePolicy
{
    public function view(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canViewInstance($user, $instance);
    }

    /**
     * Sammeldatei herunterladen (B-142 P1b.2): Die Dokumente sind ohne Zeilenrechte gerendert (deklarierte Wirkung).
     * Wer die Läufe der App verwaltet, darf; die startende Person nur, wenn sie alle Treffer sieht (hidden_hits 0). Wer
     * nur überwacht, darf nicht.
     */
    public function download(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canManage($user, $instance->app_id)
            || ($instance->user_id === $user->id && (int) $instance->hidden_hits === 0);
    }

    /** Steuern (Vorschau bestätigen, fortsetzen). */
    public function update(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canControlInstance($user, $instance);
    }

    /** Abbrechen und anhalten. */
    public function cancel(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canCancelInstance($user, $instance);
    }

    /** „Schritt wiederholen“ nach einem Fehler (nur Prozesse). */
    public function retry(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canRetryInstance($user, $instance);
    }

    /** Zurücknehmen (Nr. 50). */
    public function undo(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canUndoInstance($user, $instance);
    }
}
