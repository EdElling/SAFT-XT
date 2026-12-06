<?php

declare(strict_types=1);

namespace App\Commands;

use App\Exceptions\BusinessRuleException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Ein Befehl des Katalogs (ARCHITECTURE Nr. 47, PROCESSES.md §5): was Regeln, Prozesse, der Assistent, Plugins und
 * später REST und MCP in der Fachanwendung tun. Eingetragen in config/commands.php, ausgeführt nur über den
 * CommandExecutor.
 *
 * Schemata sind JSON-Schema in der Teilmenge des SchemaValidator. Das Ausgabeschema nennt je Eigenschaft die
 * Datenstufe (`x-data-level`, Nr. 53); CommandOutputSchemaTest verlangt sie überall.
 */
interface Command
{
    /** Stabiler Schlüssel „familie.name“, z. B. „record.count“, oder ein Wort für Wirkungen nach aussen („notify“). */
    public function key(): string;

    /** Name in der aktuellen Sprache. */
    public function label(): string;

    /**
     * Satz in Worten für Freigabe und Protokoll, z. B. „Datensätze in Bestellungen zählen: status = 'offen'“.
     *
     * @param  array<string, mixed>  $input  geprüfte Eingabe
     */
    public function describe(array $input): string;

    /** @return array<string, mixed> */
    public function inputSchema(): array;

    /** @return array<string, mixed> mit `x-data-level` je Eigenschaft */
    public function outputSchema(): array;

    public function effect(): Effect;

    public function trial(): TrialMode;

    public function undo(): UndoMode;

    /** Kleinste Datenstufe, ab der der Befehl einem Modell etwas liefert (= kleinste Stufe im Ausgabeschema). */
    public function dataLevel(): DataLevel;

    /**
     * Rechte und Zeilenrechte des Handelnden (Nr. 49, 56).
     *
     * @param  array<string, mixed>  $input  geprüfte Eingabe
     *
     * @throws AuthorizationException
     */
    public function authorize(array $input, CommandContext $context): void;

    /**
     * @param  array<string, mixed>  $input  geprüfte Eingabe mit Vorgaben
     *
     * @throws BusinessRuleException bei fachlichen Fehlern (mit Code)
     */
    public function run(array $input, CommandContext $context): CommandResult;
}
