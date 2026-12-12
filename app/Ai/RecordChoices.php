<?php

declare(strict_types=1);

namespace App\Ai;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\DynamicData\CustomTableLookup;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Datensätze einer Auswahlkarte (B-051 P6a.1b, ARCHITECTURE Nr. 53): höchstens LIMIT Treffer einer Auswahl mit ihrer
 * Bezeichnung, gelesen über `record.search` bzw. `record.get` als die angemeldete Person (Rechte und Zeilenrechte beim
 * Anzeigen und beim Wählen). Die Bezeichnung folgt derselben Regel wie die Auswahl „Datensatz“ im Startdialog: erstes
 * aktives Text- oder Zahlenfeld. Nichts davon geht an das Modell.
 */
final readonly class RecordChoices
{
    /** Höchstzahl der Zeilen einer Auswahlkarte; darüber bittet die Karte, die Bedingung einzugrenzen. */
    public const int LIMIT = 20;

    public function __construct(private CommandExecutor $executor, private CustomTableLookup $tables) {}

    /**
     * @return array{label: string, rows: list<array{id: int|string, label: string}>, total: int|null, at_most: int}
     *
     * @throws BusinessRuleException unbekannte Tabelle, ungültige Bedingung, kein Leserecht
     */
    public function rows(string $table, string $where): array
    {
        $found = $this->table($table);
        $display = self::displayFields($found);
        $result = $this->executor->run('record.search', [
            'table' => $found->name,
            'where' => $where,
            'limit' => self::LIMIT,
            'fields' => $display,
            'sort' => array_map(static fn (string $field): array => ['field' => $field], $display),
        ], CommandContext::person());

        return [
            'label' => (string) $found->label,
            'rows' => array_map(static fn (array $row): array => ['id' => $row['id'], 'label' => self::label($row, $display)], (array) $result->output['rows']),
            'total' => is_int($result->output['total'] ?? null) ? $result->output['total'] : null,
            'at_most' => (int) ($result->output['at_most'] ?? 0),
        ];
    }

    /** Bezeichnung eines Datensatzes, wenn die Person ihn jetzt sieht; sonst null. */
    public function labelOf(string $table, int|string $key): ?string
    {
        try {
            $found = $this->table($table);
            $display = self::displayFields($found);
            $result = $this->executor->run('record.get', ['table' => $found->name, 'id' => $key, 'fields' => $display], CommandContext::person());
        } catch (BusinessRuleException|AuthorizationException) {
            // Ohne Leserecht auf die Tabelle (z. B. wer die Prozesse verwaltet, aber die Daten nicht sieht): nur der Schlüssel.
            return null;
        }

        return ($result->output['found'] ?? false) ? self::label((array) $result->output['record'], $display) : null;
    }

    /**
     * Felder für die Bezeichnung: erstes aktives Text- oder Zahlenfeld (wie StartProcessAction); leer = nur der Schlüssel.
     *
     * @return list<string>
     */
    public static function displayFields(CustomTable $table): array
    {
        return array_values(array_filter([$table->loadMissing('fields')->fields
            ->first(static fn (CustomField $field): bool => $field->is_active && in_array($field->type->value, ['string', 'number'], true))?->name]));
    }

    /** @throws BusinessRuleException */
    private function table(string $name): CustomTable
    {
        return $this->tables->byName($name) ?? throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => $name]), 'commands.unknown_table');
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $display
     */
    private static function label(array $row, array $display): string
    {
        $text = trim(implode(' ', array_map(static fn (string $field): string => is_scalar($row[$field] ?? null) ? (string) $row[$field] : '', $display)));

        return $text !== '' ? $text : '#'.$row['id'];
    }
}
