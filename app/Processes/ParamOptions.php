<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Support\Translations;

/**
 * Auswahlliste eines Parameters `text` (B-236, B-272 W1, WORKFLOWS.md §9 Leitplanke 3): feste Werte (`options`: Texte
 * oder {value, label je Sprache}) oder die Optionen eines Auswahlfelds (`options_of`: {table, field}). Startdialog,
 * Prüfer, Start und Zusammenfassung lesen die Liste nur hier.
 */
final class ParamOptions
{
    /**
     * Wert => Bezeichnung in der Sprache der Anwendung; null, wenn der Parameter keine Liste hat. Ein Auswahlfeld, das
     * es nicht (mehr) gibt, ergibt eine leere Liste.
     *
     * @param  array<string, mixed>  $param
     * @return array<string, string>|null
     */
    public static function choices(array $param, ?CustomTableLookup $lookup = null): ?array
    {
        if (is_array($param[ProcessFormat::OPTIONS] ?? null)) {
            $choices = [];

            foreach ($param[ProcessFormat::OPTIONS] as $option) {
                $value = is_array($option) ? ($option['value'] ?? null) : $option;

                if (is_string($value) && $value !== '') {
                    $choices[$value] = Translations::pick(self::label(is_array($option) ? ($option['label'] ?? null) : null), $value);
                }
            }

            return $choices;
        }

        $source = $param[ProcessFormat::OPTIONS_OF] ?? null;

        if (! is_array($source)) {
            return null;
        }

        $table = ($lookup ?? app(CustomTableLookup::class))->byName((string) ($source['table'] ?? ''));
        $field = $table?->fields->first(static fn (CustomField $field): bool => $field->name === ($source['field'] ?? null) && $field->is_active);

        if ($field === null || $field->valueType() !== FieldType::Select) {
            return [];
        }

        $choices = [];

        foreach ((array) ($field->optionsArray()['options'] ?? []) as $option) {
            if (is_array($option) && isset($option['value'])) {
                $choices[(string) $option['value']] = Translations::pick(self::label($option['label'] ?? null), (string) $option['value']);
            }
        }

        return $choices;
    }

    /**
     * Werte der Liste, null ohne Liste.
     *
     * @param  array<string, mixed>  $param
     * @return list<string>|null
     */
    public static function values(array $param, ?CustomTableLookup $lookup = null): ?array
    {
        $choices = self::choices($param, $lookup);

        return $choices === null ? null : array_map('strval', array_keys($choices));
    }

    /** @return array<string, string>|string|null */
    private static function label(mixed $label): array|string|null
    {
        return is_array($label) ? array_filter($label, 'is_string') : (is_string($label) ? $label : null);
    }
}
