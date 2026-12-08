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
 */
final class ModelView
{
    /** Schlüsselwort im Ausgabeschema: Anzahl von Datensätzen. */
    public const string COUNT = 'x-count';

    /** Schlüsselwort im Ausgabeschema: Wert eines Felds der Tabelle. */
    public const string FIELD_VALUE = 'x-field-value';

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
     * @param  array{max: int, round: bool, threshold: int, personal: bool}  $context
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

        $result = [];

        foreach ($value as $key => $child) {
            $key = (string) $key;
            $childSchema = isset($schema['properties'][$key])
                ? (array) $schema['properties'][$key]
                : (is_array($schema['additionalProperties'] ?? null) ? $schema['additionalProperties'] : null);

            if ($childSchema !== null && $this->visible($childSchema, $context)) {
                $result[$key] = $this->value($childSchema, $child, $context);
            }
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
