<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Commands\Card;

/**
 * Vorschlagstyp als Vertrag (AI_AGENTS.md §13.8 Anforderung 2, ARCHITECTURE Nr. 54): die Prozessdefinition ist ein
 * Typ (P6a.1); Tabelle, Auswertung, Rolle, Menü und Dokumentvorlage folgen im Modus Gestalten (P6b.1). Jeder Typ bringt
 * Schema, Prüfer, Vorschau als Karte und Vorschlagen mit; freigegeben wird ein eingefrorenes Objekt. Der erste Typ ist
 * der Lauf (App\Ai\Proposals\RunProposal, B-051 P6a.1a).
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
     * Vorschlagen: die geprüfte Definition als Objekt einfrieren, das die Person freigibt (Nr. 54); die Karte führt zur
     * Freigabe. Angewendet wird erst bei der Freigabe, am eingefrorenen Objekt (Lauf: ProcessService::approve()).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $options  je Typ, z. B. `after` (Lauf: Vorgänger in einer Folge der Stufe B)
     */
    public function propose(array $definition, AgentContext $context, array $options = []): Card;
}
