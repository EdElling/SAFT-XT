<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Parameter im Formular (B-261; seit B-142 P5.3a eigene Klasse): die Liste `params` eines Laufs oder Prozesses und die
 * Felder einer Aufgabe „Eingeben“ (`human.fields`) als Zeilen mit `name`, `type`, `label` je Sprache, `default`,
 * `required`, `table`, `display`. Eine Abbildung für alle Stellen (WORKFLOWS.md §9 Nr. 3, MASKS.md §11 Nr. 4).
 */
final class ParamRows
{
    public const array KEYS = ['name', 'type', 'label', 'default', 'required', 'table', 'display'];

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
                || ! is_bool($param['required'] ?? false) || ! PartValues::names($param['display'] ?? [])) {
                return null;
            }

            $rows['p'.$i] = [
                'name' => (string) ($param['name'] ?? ''),
                'type' => (string) ($param['type'] ?? ''),
                'label' => PartValues::localized($param['label'] ?? ''),
                'default' => (string) $default,
                'required' => (bool) ($param['required'] ?? false),
                'table' => $param['table'] ?? null,
                'display' => array_values($param['display'] ?? []),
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
            $label = PartValues::cleanTexts($row['label'] ?? []);
            $display = array_values(array_filter((array) ($row['display'] ?? []), 'is_string'));

            $params[] = array_filter([
                'name' => trim((string) ($row['name'] ?? '')),
                'type' => (string) ($row['type'] ?? ''),
                'table' => $record ? (string) ($row['table'] ?? '') : null,
                'display' => $record && $display !== [] ? $display : null,
                // Ein Datensatz wird immer gewählt und hat keine Vorgabe (Prüfer).
                'default' => $record ? null : PartValues::filled($row['default'] ?? null),
                'required' => ! $record && ($row['required'] ?? false) ? true : null,
                'label' => $label === [] ? null : $label,
            ], static fn (mixed $v): bool => $v !== null);
        }

        return $params;
    }
}
