<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Commands\DataLevel;
use App\Exceptions\BusinessRuleException;

/**
 * Werkzeug des Assistenten, das kein Befehl des Katalogs ist (AI_AGENTS.md V2): `schema`, `pages`, `validate`,
 * `ask_user`, später `propose_process` und die Werkzeuge des Entwurfs. Lesende Befehle (Nr. 47) kommen über den
 * Projektor dazu (A1 Teil 2). Ein Werkzeug prüft Rechte selbst und läuft als die Person (Nr. 56).
 */
interface AgentTool
{
    /** Name für das Modell: Kleinbuchstaben, Ziffern, Unterstrich und Punkt. */
    public function name(): string;

    /** Beschreibung für das Modell (Englisch). */
    public function description(): string;

    /** @return array<string, mixed> JSON-Schema der Eingabe (Teilmenge nach App\Commands\Schema\SchemaValidator) */
    public function inputSchema(): array;

    /** Kleinste Datenstufe, ab der das Werkzeug dem Modell etwas liefert (Nr. 55). */
    public function dataLevel(): DataLevel;

    /** @return list<AgentMode> */
    public function modes(): array;

    /** Darf die Person es in diesem Kontext nutzen (zusätzlich zum Recht auf den Modus)? */
    public function available(AgentContext $context): bool;

    /**
     * @param  array<string, mixed>  $input  gegen inputSchema() geprüft
     *
     * @throws BusinessRuleException als Fehler an das Modell
     */
    public function run(array $input, AgentContext $context): ToolOutcome;
}
