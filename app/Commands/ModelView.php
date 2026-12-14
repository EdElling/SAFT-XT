<?php

declare(strict_types=1);

namespace App\Commands;

use App\DynamicData\CustomTableLookup;

/**
 * Der Projektor (ARCHITECTURE Nr. 53, 55, 62): leitet aus der vollständigen Ausgabe eines Befehls die Sicht für ein
 * KI-Modell ab, an einer Stelle für alle Befehle (Assistent, später MCP). Der Befehl filtert nie selbst.
 *
 * - Eine Eigenschaft über der Höchststufe (`x-data-level`) fällt weg, ebenso jede, die das Schema nicht kennt.
 * - Personenbezogen ist die Ausgabe, wenn die Tabelle (`table`) oder eine Tabelle, aus der die Bedingung liest
 *   (`reads`), so gekennzeichnet ist; eine unbekannte Tabelle zählt ebenfalls (lieber gerundet als ein Einzelwert).
 * - Dann wird eine Anzahl (`x-count`) von 1 bis unter der Schwelle zu „fewer than n“; 0 und Anzahlen ab der Schwelle
 *   bleiben genau, Schwelle 0 schaltet das aus. Feldwerte (`x-field-value`, z. B. Min/Max) gelten als Stufe 3.
 * - Zeilen einer Auswertung (`x-column-levels`, B-142 P4.2): je Zelle die Stufe ihrer Spalte.
 */
final class ModelView
{
    /** Schlüsselwort im Ausgabeschema: Anzahl von Datensätzen. */
    public const string COUNT = 'x-count';

    /** Schlüsselwort im Ausgabeschema: Wert eines Felds der Tabelle. */
    public const string FIELD_VALUE = 'x-field-value';

    /**
     * Schlüsselwort im Ausgabeschema (B-142 P4.2, Nr. 92): Die Eigenschaft enthält Zeilen, deren Zellen der Projektor nach
     * der Stufe ihrer Spalte filtert; der Wert nennt die Geschwister-Eigenschaft mit den Spalten (Liste aus `key`,
     * `level`, `count`, `field_value`). Unbekannte Spalten fallen weg.
     */
    public const string COLUMN_LEVELS = 'x-column-levels';

    public function __construct(private readonly CustomTableLookup $lookup) {}

    /**
     * @param  array<string, mixed>  $output  vollständige Ausgabe nach dem Ausgabeschema
     * @param  int  $threshold  Schwelle für kleine Anzahlen, 0 = aus
     * @return array<string, mixed>
     */
    public function project(Command $command, array $output, DataLevel $max, int $threshold): array
    {
        return $this->projectWith($command->outputSchema(), $output, $max, $threshold);
    }

    /**
     * Dasselbe für ein Ergebnis, das kein Befehl ist (Werkzeuge des Entwurfs, Vorschlag; B-051 P6a.1a), nach $schema.
     *
     * @param  array<string, mixed>  $schema  Ausgabeschema mit `x-data-level` je Eigenschaft
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    public function projectWith(array $schema, array $output, DataLevel $max, int $threshold): array
    {
        $personal = $this->personal($output);
        $context = [
            'max' => $max->value,
            'round' => $threshold > 0 && $personal,
            'threshold' => $threshold,
            'personal' => $personal,
        ];

        return (array) $this->value($schema, $output, $context);
    }

    /**
     * Personenbezogen: Tabelle oder eine gelesene Tabelle gekennzeichnet bzw. unbekannt; ohne Angabe einer Tabelle
     * ebenfalls.
     *
     * @param  array<string, mixed>  $output
     */
    private function personal(array $output): bool
    {
        if (! is_string($output['table'] ?? null)) {
            return true;
        }

        foreach ([$output['table'], ...(array) ($output['reads'] ?? [])] as $name) {
            $table = is_string($name) ? $this->lookup->byName($name) : null;

            if ($table === null || $table->isPersonal()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array{max: int, round: bool, threshold: int, personal: bool, columns?: array<string, array{level: int, count: bool, field_value: bool}>}  $context
     */
    private function value(array $schema, mixed $value, array $context): mixed
    {
        if (($schema[self::COUNT] ?? false) === true && is_int($value) && $context['round'] && $value > 0 && $value < $context['threshold']) {
            return 'fewer than '.$context['threshold'];
        }

        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value) && isset($schema['items']) && is_array($schema['items'])) {
            return $this->visible($schema['items'], $context)
                ? array_map(fn (mixed $item): mixed => $this->value($schema['items'], $item, $context), $value)
                : [];
        }

        if (isset($context['columns'])) {
            return $this->cells($value, $context);
        }

        $result = [];

        foreach ($value as $key => $child) {
            $key = (string) $key;
            $childSchema = isset($schema['properties'][$key])
                ? (array) $schema['properties'][$key]
                : (is_array($schema['additionalProperties'] ?? null) ? $schema['additionalProperties'] : null);

            if ($childSchema !== null && $this->visible($childSchema, $context)) {
                $result[$key] = $this->value($childSchema, $child, is_string($childSchema[self::COLUMN_LEVELS] ?? null)
                    ? [...$context, 'columns' => self::columns($value[$childSchema[self::COLUMN_LEVELS]] ?? [])]
                    : $context);
            }
        }

        return $result;
    }

    /**
     * Spalten nach Schlüssel: Stufe, Anzahl, Feldwert.
     *
     * @return array<string, array{level: int, count: bool, field_value: bool}>
     */
    private static function columns(mixed $columns): array
    {
        $result = [];

        foreach (is_array($columns) ? $columns : [] as $column) {
            if (is_array($column) && isset($column['key'])) {
                $result[(string) $column['key']] = [
                    'level' => (int) ($column['level'] ?? DataLevel::Records->value),
                    'count' => (bool) ($column['count'] ?? false),
                    'field_value' => (bool) ($column['field_value'] ?? false),
                ];
            }
        }

        return $result;
    }

    /**
     * Eine Zeile: Zellen bis zur Höchststufe; ein Feldwert bei Personendaten gilt als Stufe 3, eine Anzahl wird wie
     * sonst gerundet.
     *
     * @param  array<array-key, mixed>  $row
     * @param  array{max: int, round: bool, threshold: int, personal: bool, columns?: array<string, array{level: int, count: bool, field_value: bool}>}  $context
     * @return array<string, mixed>
     */
    private function cells(array $row, array $context): array
    {
        $result = [];

        foreach ($row as $key => $cell) {
            $column = $context['columns'][(string) $key] ?? null;

            if ($column === null) {
                continue;
            }

            $level = $column['field_value'] && $context['personal'] ? DataLevel::Records->value : $column['level'];

            if ($level > $context['max']) {
                continue;
            }

            $result[(string) $key] = $column['count'] && is_int($cell) && $context['round'] && $cell > 0 && $cell < $context['threshold']
                ? 'fewer than '.$context['threshold']
                : $cell;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array{max: int, round: bool, threshold: int, personal: bool}  $context
     */
    private function visible(array $schema, array $context): bool
    {
        $level = (int) ($schema[DataLevel::KEYWORD] ?? DataLevel::Records->value);

        if (($schema[self::FIELD_VALUE] ?? false) === true && $context['personal']) {
            $level = DataLevel::Records->value;
        }

        return $level <= $context['max'];
    }
}
