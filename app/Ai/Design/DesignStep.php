<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\User;

/**
 * Ein Schritt des Assistenten · Gestalten nach dem Datenmodell (B-051 P6b.1b, APPS.md §7.1.3, ARCHITECTURE Nr. 71):
 * Auswertungen, Menüs, Rollen, Dokumentvorlagen. Der Entwurf des Schritts ist eine Liste von Einträgen in der Sitzung;
 * der Schritt fügt sie in die aus der Datenbank erzeugte Definition `saft-app/1` der App ein. Den Weg dorthin rechnet
 * der Änderungsplan; erlaubt ist je Schritt nur, was allows() zulässt (Nr. 71, Punkt 5).
 */
interface DesignStep
{
    /** Schlüssel im Kontext der Sitzung (`step`). */
    public function key(): string;

    /** App-Recht, das die Person zusätzlich zu `assistant.design` braucht (dasselbe wie von Hand). */
    public function permission(): string;

    /**
     * Einträge des Entwurfs in die Definition einfügen und prüfen.
     *
     * @param  array<string, mixed>  $definition  Definition der App, wie AppDefinition::build() sie liefert
     * @param  list<array<string, mixed>>  $items
     * @return array{definition: array<string, mixed>, problems: list<string>}
     */
    public function merge(array $definition, array $items, App $app, User $user): array;

    /** Darf dieser Schritt des Änderungsplans aus diesem Entwurf entstehen? */
    public function allows(ChangeStep $step): bool;

    /**
     * Unmittelbar vor dem Ausführen: was der Schritt zusätzlich zu allows() von der Person verlangt (Rollen: jedes Recht
     * vergebbar, Nr. 60).
     *
     * @throws BusinessRuleException
     */
    public function authorize(ChangePlan $plan, App $app, User $user): void;

    /**
     * Was entsteht, für die Zeile unter dem Vorschlag und die Meldung nach dem Anwenden („2 Auswertungen“).
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function summary(array $items): string;
}
