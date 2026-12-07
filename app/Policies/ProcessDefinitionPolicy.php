<?php

declare(strict_types=1);

namespace App\Policies;

use App\Apps\AppPermissions;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;

/**
 * Läufe (B-142 P1a.2, PROCESSES.md Frage 7, ARCHITECTURE Nr. 60): verwalten (anlegen, ändern, freigeben, löschen) mit
 * *Prozesse: verwalten* in der App der Definition, starten zusätzlich mit dem Recht je Definition. Super-Admins über
 * Gate::after (nur wo eine Regel nichts sagt).
 *
 * Persönliche Läufe (B-142 P1b.1, Nr. 51): ändern, starten und löschen nur die Eigentümerin mit *Eigene
 * Automatisierungen*; wer die Läufe der App verwaltet, sieht sie, kopiert sie und schaltet sie ab, handelt aber nie in
 * ihrem Namen (Entscheid 5 zu P1b.1).
 */
class ProcessDefinitionPolicy
{
    /** Liste „Läufe“: wer verwaltet, eigene Läufe hat oder anlegen darf, oder mindestens einen Lauf starten darf. */
    public function viewAny(User $user): bool
    {
        return ProcessPermissions::seesList($user);
    }

    public function view(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canView($user, $definition);
    }

    /** Lauf für alle anlegen. */
    public function create(User $user): bool
    {
        return AppPermissions::anywhere($user, ProcessPermissions::MANAGE);
    }

    /** Persönlichen Lauf anlegen. */
    public function createPersonal(User $user): bool
    {
        return AppPermissions::anywhere($user, ProcessPermissions::OWN);
    }

    public function update(User $user, ProcessDefinition $definition): bool
    {
        return $definition->isPersonal()
            ? ProcessPermissions::owns($user, $definition)
            : ProcessPermissions::canManage($user, $definition->app_id);
    }

    public function delete(User $user, ProcessDefinition $definition): bool
    {
        return $this->update($user, $definition) && ! $definition->hasOpenInstance();
    }

    /** Freigeben gibt es nur für Läufe für alle; ein persönlicher braucht keine Freigabe. */
    public function approve(User $user, ProcessDefinition $definition): bool
    {
        return ! $definition->isPersonal() && ProcessPermissions::canManage($user, $definition->app_id);
    }

    public function start(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canStart($user, $definition);
    }

    /** Persönlichen Lauf abschalten: die Eigentümerin oder wer die Läufe der App verwaltet. */
    public function deactivate(User $user, ProcessDefinition $definition): bool
    {
        return $definition->isPersonal() && ($definition->owner_id === $user->id || ProcessPermissions::canManage($user, $definition->app_id));
    }

    /** Kopieren: wer die Läufe der App verwaltet (jeden), die Eigentümerin ihren eigenen. */
    public function copy(User $user, ProcessDefinition $definition): bool
    {
        return ProcessPermissions::canManage($user, $definition->app_id) || ProcessPermissions::owns($user, $definition);
    }
}
