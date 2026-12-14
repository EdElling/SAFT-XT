<?php

declare(strict_types=1);

namespace App\Commands\Schema;

use App\Commands\DataLevel;
use App\Commands\ModelView;

/**
 * Prüfer für die Teilmenge von JSON-Schema, die Befehle verwenden (ohne neue Abhängigkeit): `type` (auch als Liste),
 * `properties`, `required`, `additionalProperties` (bool oder Schema), `items`, `enum`, `minimum`, `maximum`,
 * `minLength`, `maxLength`, `minItems`, `maxItems`, `default`, dazu die Beschreibungen `title` und `description` und
 * die Datenstufe `x-data-level` und die Kennzeichen `x-count`, `x-field-value` und `x-column-levels` des Projektors (ModelView),
 * für Parameter von Arbeiten (DescribesParameters) `x-effect` und `format: date` (Text „JJJJ-MM-TT“). Andere Schlüsselwörter sind ein Fehler im Schema (schemaErrors()), damit sich nie
 * still eine Bedingung verliert.
 */
final class SchemaValidator
{
    public const array KEYWORDS = [
        'type', 'properties', 'required', 'additionalProperties', 'items', 'enum', 'minimum', 'maximum',
        'minLength', 'maxLength', 'minItems', 'maxItems', 'default', 'title', 'description', DataLevel::KEYWORD,
        ModelView::COUNT, ModelView::FIELD_VALUE, ModelView::COLUMN_LEVELS,
        // Parameter von Arbeiten (DescribesParameters, B-142 P4.3): Wirkung der Art und `format: date`.
        'x-effect', 'format',
    ];

    public const array TYPES = ['object', 'array', 'string', 'integer', 'number', 'boolean', 'null'];

    /**
     * Verstösse eines Werts gegen das Schema, je „Pfad: Grund“; leer, wenn er passt.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    public function validate(array $schema, mixed $value, string $path = '$'): array
    {
        $types = (array) ($schema['type'] ?? []);

        if ($types !== [] && ! $this->matchesType($types, $value)) {
            return [$path.': '.__('commands.schema.type', ['type' => implode('|', $types)])];
        }

        if (isset($schema['enum']) && ! in_array($value, (array) $schema['enum'], true)) {
            return [$path.': '.__('commands.schema.enum', ['values' => implode(', ', array_map(static fn ($v): string => (string) json_encode($v, JSON_UNESCAPED_UNICODE), (array) $schema['enum']))])];
        }

        return match (true) {
            is_string($value) => $this->validateString($schema, $value, $path),
            is_int($value) || is_float($value) => $this->validateNumber($schema, $value, $path),
            is_array($value) && array_is_list($value) && ! $this->isObjectSchema($schema, $value) => $this->validateArray($schema, $value, $path),
            is_array($value) => $this->validateObject($schema, $value, $path),
            default => [],
        };
    }

    /**
     * Vorgaben (`default`) für fehlende Eigenschaften einsetzen, auch in verschachtelten Objekten.
     *
     * @param  array<string, mixed>  $schema
     */
    public function withDefaults(array $schema, mixed $value): mixed
    {
        if (! is_array($value) || ! isset($schema['properties']) || ($value !== [] && array_is_list($value))) {
            return $value;
        }

        foreach ((array) $schema['properties'] as $name => $property) {
            if (! array_key_exists($name, $value) && is_array($property) && array_key_exists('default', $property)) {
                $value[$name] = $property['default'];
            } elseif (array_key_exists($name, $value) && is_array($property)) {
                $value[$name] = $this->withDefaults($property, $value[$name]);
            }
        }

        return $value;
    }

    /**
     * Fehler im Schema selbst: unbekannte Schlüsselwörter, Typen und Datenstufen.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    public function schemaErrors(array $schema, string $path = '$'): array
    {
        $errors = [];

        foreach (array_keys($schema) as $keyword) {
            if (! in_array($keyword, self::KEYWORDS, true)) {
                $errors[] = "{$path}: Schlüsselwort {$keyword} wird nicht unterstützt";
            }
        }

        foreach ((array) ($schema['type'] ?? []) as $type) {
            if (! in_array($type, self::TYPES, true)) {
                $errors[] = "{$path}: Typ {$type} wird nicht unterstützt";
            }
        }

        if (array_key_exists(DataLevel::KEYWORD, $schema) && (! is_int($schema[DataLevel::KEYWORD]) || DataLevel::tryFrom($schema[DataLevel::KEYWORD]) === null)) {
            $errors[] = "{$path}: Datenstufe muss 0 bis 3 sein";
        }

        foreach ([ModelView::COUNT, ModelView::FIELD_VALUE] as $flag) {
            if (array_key_exists($flag, $schema) && $schema[$flag] !== true) {
                $errors[] = "{$path}: {$flag} ist nur als true erlaubt";
            }
        }

        foreach ((array) ($schema['properties'] ?? []) as $name => $property) {
            $errors = [...$errors, ...$this->schemaErrors((array) $property, "{$path}.{$name}")];
        }

        foreach (['items' => '[]', 'additionalProperties' => '.*'] as $keyword => $suffix) {
            if (isset($schema[$keyword]) && is_array($schema[$keyword])) {
                $errors = [...$errors, ...$this->schemaErrors($schema[$keyword], $path.$suffix)];
            }
        }

        return $errors;
    }

    /** @param  list<string>|array<int, mixed>  $types */
    private function matchesType(array $types, mixed $value): bool
    {
        foreach ($types as $type) {
            $matches = match ($type) {
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
                'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                default => false,
            };

            if ($matches) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ein leeres PHP-Array ist Liste und Objekt zugleich; das Schema entscheidet.
     *
     * @param  array<string, mixed>  $schema
     * @param  array<mixed>  $value
     */
    private function isObjectSchema(array $schema, array $value): bool
    {
        return $value === [] && in_array('object', (array) ($schema['type'] ?? []), true);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private function validateString(array $schema, string $value, string $path): array
    {
        $length = mb_strlen($value);

        return match (true) {
            isset($schema['minLength']) && $length < (int) $schema['minLength'] => [$path.': '.__('commands.schema.min_length', ['min' => $schema['minLength']])],
            isset($schema['maxLength']) && $length > (int) $schema['maxLength'] => [$path.': '.__('commands.schema.max_length', ['max' => $schema['maxLength']])],
            ($schema['format'] ?? null) === 'date' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1 => [$path.': '.__('commands.schema.date')],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private function validateNumber(array $schema, int|float $value, string $path): array
    {
        return match (true) {
            isset($schema['minimum']) && $value < $schema['minimum'] => [$path.': '.__('commands.schema.minimum', ['min' => $schema['minimum']])],
            isset($schema['maximum']) && $value > $schema['maximum'] => [$path.': '.__('commands.schema.maximum', ['max' => $schema['maximum']])],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  list<mixed>  $value
     * @return list<string>
     */
    private function validateArray(array $schema, array $value, string $path): array
    {
        $count = count($value);

        if (isset($schema['minItems']) && $count < (int) $schema['minItems']) {
            return [$path.': '.__('commands.schema.min_items', ['min' => $schema['minItems']])];
        }

        if (isset($schema['maxItems']) && $count > (int) $schema['maxItems']) {
            return [$path.': '.__('commands.schema.max_items', ['max' => $schema['maxItems']])];
        }

        $errors = [];

        if (isset($schema['items']) && is_array($schema['items'])) {
            foreach ($value as $index => $item) {
                $errors = [...$errors, ...$this->validate($schema['items'], $item, "{$path}[{$index}]")];
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<array-key, mixed>  $value
     * @return list<string>
     */
    private function validateObject(array $schema, array $value, string $path): array
    {
        $errors = [];
        $properties = (array) ($schema['properties'] ?? []);

        foreach ((array) ($schema['required'] ?? []) as $name) {
            if (! array_key_exists($name, $value)) {
                $errors[] = "{$path}.{$name}: ".__('commands.schema.required');
            }
        }

        $additional = $schema['additionalProperties'] ?? true;

        foreach ($value as $name => $item) {
            if (isset($properties[$name])) {
                $errors = [...$errors, ...$this->validate((array) $properties[$name], $item, "{$path}.{$name}")];
            } elseif ($additional === false) {
                $errors[] = "{$path}.{$name}: ".__('commands.schema.unknown');
            } elseif (is_array($additional)) {
                $errors = [...$errors, ...$this->validate($additional, $item, "{$path}.{$name}")];
            }
        }

        return $errors;
    }
}
