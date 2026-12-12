<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Instanzen (PROCESSES.md §7.7): sehen und steuern (bestätigen, abbrechen) die startende Person und wer die Läufe der
 * App verwaltet. *Prozesse: überwachen* kommt mit P3. Läufe aus dem Assistenten (Nr. 65) steuert nur die Person, die
 * sie freigibt; wer verwaltet, sieht sie, hält sie an und bricht sie ab.
 */
class ProcessInstancePolicy
{
    public function view(User $user, ProcessInstance $instance): bool
    {
        return $instance->user_id === $user->id || ProcessPermissions::canManage($user, $instance->app_id);
    }

    /**
     * Sammeldatei herunterladen (B-142 P1b.2): Die Dokumente sind ohne Zeilenrechte gerendert (deklarierte Wirkung).
     * Wer die Läufe der App verwaltet, darf; die startende Person nur, wenn sie alle Treffer sieht (hidden_hits 0).
     */
    public function download(User $user, ProcessInstance $instance): bool
    {
        return ProcessPermissions::canManage($user, $instance->app_id)
            || ($instance->user_id === $user->id && (int) $instance->hidden_hits === 0);
    }

    /**
     * Steuern (Vorschau bestätigen, fortsetzen): die startende Person oder wer verwaltet; bei einem persönlichen Lauf nur
     * die Eigentümerin, weil das Stück danach als sie läuft (Entscheid 5 zu P1b.1).
     */
    public function update(User $user, ProcessInstance $instance): bool
    {
        // Lauf aus dem Assistenten (Nr. 65): nur die Person, die ihn bekommen und freigegeben hat; er läuft als sie.
        if ($instance->isAdHoc()) {
            return $instance->user_id === $user->id;
        }

        if ($instance->isPersonal()) {
            return $instance->process_definition?->owner_id === $user->id;
        }

        return $this->view($user, $instance);
    }

    /** Abbrechen: wer steuern darf und, auch bei persönlichen Läufen, wer die Läufe der App verwaltet. */
    public function cancel(User $user, ProcessInstance $instance): bool
    {
        return $this->update($user, $instance) || ProcessPermissions::canManage($user, $instance->app_id);
    }

    /**
     * Zurücknehmen (Nr. 50): wer die Instanz steuern darf; die Rücknahme handelt wie der Lauf. Einen persönlichen Lauf
     * nimmt nur seine Eigentümerin zurück, denn die Rücknahme handelt mit ihren Rechten (Entscheid 5 zu P1b.1).
     */
    public function undo(User $user, ProcessInstance $instance): bool
    {
        // Eine Folge aus dem Assistenten (Stufe B) wird nur als Ganzes am ersten Lauf zurückgenommen.
        if ($instance->isAdHoc()) {
            return $instance->parent_id === null && $instance->user_id === $user->id;
        }

        $definition = $instance->process_definition;

        // Prozesse (B-142 P3.1) lassen sich nicht zurücknehmen: zwischen den Stücken liegen Wartepunkte.
        if ($instance->isProcess()) {
            return false;
        }

        return $definition !== null && $definition->isPersonal() ? ProcessPermissions::owns($user, $definition) : $this->update($user, $instance);
    }
}
