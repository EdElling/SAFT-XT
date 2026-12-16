<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Parameter im Formular (B-261; seit B-142 P5.3a eigene Klasse): die Liste `params` eines Laufs oder Prozesses und die
 * Felder einer Aufgabe „Eingeben“ (`human.fields`) als Zeilen mit `name`, `type`, `label` je Sprache, `default`,
 * `required`, `table`, `display`, dazu die Auswahlliste eines Texts (`options` als Liste von Texten, `options_of` als
 * Tabelle und Feld, B-236, B-272 W1; Werte mit Bezeichnung je Sprache nur im JSON). Eine Abbildung für alle Stellen (WORKFLOWS.md §9 Nr. 3, MASKS.md §11 Nr. 4).
 */
final class ParamRows
{
    public const array KEYS = ['name', 'type', 'label', 'default', 'required', 'table', 'display', ProcessFormat::OPTIONS, ProcessFormat::OPTIONS_OF];

    /**
     * @return array<string, array<string, mixed>>|null null, wenn das Formular die Liste nicht vollständig darstellen kann
     */
    public static function rows(mixed $params): ?array
    {
        if (! is_array($params) || ! array_is_list($params)) {
            return null;
        }

        $rows = [];

        foreach ($params as $i => $param) {
            $default = is_array($param) ? ($param['default'] ?? '') : null;

            if (! is_array($param) || ! PartValues::only($param, self::KEYS) || ! PartValues::texts($param, ['name', 'type', 'table'])
                || ! PartValues::translatable($param['label'] ?? '') || ! (is_string($default) || is_int($default) || is_float($default))
                || ! is_bool($param['required'] ?? false) || ! PartValues::names($param['display'] ?? [])
                || ! PartValues::names($param[ProcessFormat::OPTIONS] ?? []) || ! self::source($param[ProcessFormat::OPTIONS_OF] ?? null)) {
                return null;
            }

            $source = (array) ($param[ProcessFormat::OPTIONS_OF] ?? []);

            $rows['p'.$i] = [
                'name' => (string) ($param['name'] ?? ''),
                'type' => (string) ($param['type'] ?? ''),
                'label' => PartValues::localized($param['label'] ?? ''),
                'default' => (string) $default,
                'required' => (bool) ($param['required'] ?? false),
                'table' => $param['table'] ?? null,
                'display' => array_values($param['display'] ?? []),
                'options' => array_values($param[ProcessFormat::OPTIONS] ?? []),
                'options_table' => $source['table'] ?? null,
                'options_field' => $source['field'] ?? null,
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public static function list(mixed $rows): array
    {
        $params = [];

        foreach (is_array($rows) ? array_filter($rows, 'is_array') : [] as $row) {
            $record = ($row['type'] ?? null) === ProcessFormat::RECORD_PARAM;
            $person = ($row['type'] ?? null) === ProcessFormat::PERSON_PARAM;
            $text = ($row['type'] ?? null) === ProcessFormat::TEXT;
            $options = $text ? array_values(array_filter(array_map(static fn (mixed $value): string => trim((string) $value), (array) ($row['options'] ?? [])), static fn (string $value): bool => $value !== '')) : [];
            $source = $text && $options === [] && filled($row['options_table'] ?? null) && filled($row['options_field'] ?? null)
                ? ['table' => (string) $row['options_table'], 'field' => (string) $row['options_field']] : null;
            $label = PartValues::cleanTexts($row['label'] ?? []);
            $display = array_values(array_filter((array) ($row['display'] ?? []), 'is_string'));

            $params[] = array_filter([
                'name' => trim((string) ($row['name'] ?? '')),
                'type' => (string) ($row['type'] ?? ''),
                'table' => $record ? (string) ($row['table'] ?? '') : null,
                'display' => $record && $display !== [] ? $display : null,
                // Ein Datensatz wird immer gewählt und hat keine Vorgabe (Prüfer), eine Person auch nicht (B-272 W1).
                'default' => $record || $person ? null : PartValues::filled($row['default'] ?? null),
                'required' => ! $record && ($row['required'] ?? false) ? true : null,
                'label' => $label === [] ? null : $label,
                ProcessFormat::OPTIONS => $options === [] ? null : array_values(array_unique($options)),
                ProcessFormat::OPTIONS_OF => $source,
            ], static fn (mixed $v): bool => $v !== null);
        }

        return $params;
    }

    /** Auswahlfeld als {table, field} aus Texten, oder nichts. */
    private static function source(mixed $source): bool
    {
        return $source === null || (is_array($source) && count($source) === 2 && is_string($source['table'] ?? null) && is_string($source['field'] ?? null));
    }
}
