<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Commands\Card;

/**
 * Vorschlagstyp als Vertrag (AI_AGENTS.md §13.8 Anforderung 2, ARCHITECTURE Nr. 54): die Prozessdefinition ist ein
 * Typ (P6a.1); Tabelle, Auswertung, Rolle, Menü und Dokumentvorlage folgen im Modus Gestalten (P6b.1). Jeder Typ bringt
 * Schema, Prüfer, Vorschau als Karte und Anwenden mit; freigegeben wird ein eingefrorenes Objekt. A1 hat noch keinen
 * Typ: Der beratende Assistent schlägt nichts vor.
 */
interface ProposalType
{
    public function key(): string;

    public function mode(): AgentMode;

    /** @return array<string, mixed> JSON-Schema der Definition */
    public function schema(): array;

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string> Fehler; leer, wenn die Definition gültig ist
     */
    public function validate(array $definition, AgentContext $context): array;

    /** @param  array<string, mixed>  $definition */
    public function card(array $definition, AgentContext $context): Card;

    /**
     * Anwenden nach Freigabe des eingefrorenen Objekts.
     *
     * @param  array<string, mixed>  $definition
     */
    public function apply(array $definition, AgentContext $context): void;
}
