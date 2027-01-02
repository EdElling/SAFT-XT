<?php

declare(strict_types=1);

namespace App\DynamicData\Assistant;

use App\DynamicData\Files\FileKinds;
use App\DynamicData\Numbering\NumberPattern;
use App\DynamicData\Schema\FieldDefinitionNormalizer;
use App\Support\AppLocale;

/**
 * JSON-Schemas der Antworten des Tabellen-Assistenten (neue Tabelle bzw. Änderungen an einer bestehenden) und die
 * Übersetzung eines vorgeschlagenen Felds in den Formularzustand des Table-Designers (FieldForm).
 */
final class TableProposalSchema
{
    /**
     * Feldtypen, die der Assistent vorschlagen darf; berechnete Felder mit Formel (B-122), Nummernkreise (B-135),
     * Benutzer-Felder ohne Vorbelegung (B-020 Z1b: keine weitere Eigenschaft wegen der Grenze der Grammatik). Berechnete
     * Felder mit Ergebnis Datum bzw. Datum und Uhrzeit (B-206) sind aus demselben Grund zwei weitere Werte des Typs
     * statt einer Eigenschaft „result“ (COMPUTED_RESULTS).
     */
    public const array TYPES = ['string', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'select', 'relation', 'file', 'computed', 'number', 'user', 'url', 'computed_date', 'computed_datetime'];

    /** Typ im Vorschlag => Ergebnisart eines berechneten Felds (B-206); im Formular sind beide der Typ „computed“. */
    public const array COMPUTED_RESULTS = ['computed_date' => 'date', 'computed_datetime' => 'datetime'];

    /** @return list<string> */
    public static function locales(): array
    {
        return AppLocale::active();
    }

    /** @return array<string, mixed> neue Tabelle */
    public static function table(): array
    {
        return self::object([
            'kind' => ['type' => 'string', 'enum' => ['table', 'question']],
            'question' => self::nullable(['type' => 'string']),
            // Antworten der Rückfrage als Knöpfe (B-252); Pflicht-Array statt null.
            'options' => ['type' => 'array', 'items' => ['type' => 'string']],
            'app' => self::nullable(['type' => 'integer']),
            'name' => ['type' => 'string'],
            'label' => self::translations(),
            'description' => self::nullable(self::translations()),
            // Personenbezogen (B-215, Nr. 62); nur beim Anlegen, bestehende Tabellen ändert die Person im Formular
            // (Schema der Änderungen an der Grammatik-Grenze).
            'personal' => ['type' => 'boolean'],
            'icon' => self::nullable(['type' => 'string']),
            'menu_group' => self::nullable(['type' => 'string']),
            'fields' => ['type' => 'array', 'items' => self::field()],
        ]);
    }

    /** @return array<string, mixed> Änderungen an einer bestehenden Tabelle */
    public static function changes(): array
    {
        return self::object([
            'kind' => ['type' => 'string', 'enum' => ['changes', 'question']],
            // Einfache Texte statt „Text oder null“: Das Schema der Änderungen liegt an der Grenze der Anthropic-
            // Grammatik („compiled grammar is too large“). Leer = keine Rückfrage bzw. Symbol unverändert.
            'question' => ['type' => 'string'],
            // Antworten der Rückfrage als Knöpfe (B-252); leer = keine Auswahl.
            'options' => ['type' => 'array', 'items' => ['type' => 'string']],
            'icon' => ['type' => 'string'],
            'add' => ['type' => 'array', 'items' => self::field()],
            'change' => ['type' => 'array', 'items' => self::object([
                'name' => ['type' => 'string'],
                // Leere Bezeichnungen bzw. Anzeigefelder = unverändert (spart „oder null“ für die Grammatik-Grenze).
                'label' => self::translations(),
                // Feldbeschreibung (B-172) in der Sprache der Person; "" = unverändert.
                'description' => ['type' => 'string'],
                'required' => self::nullable(['type' => 'boolean']),
                'unique' => self::nullable(['type' => 'boolean']),
                'searchable' => self::nullable(['type' => 'boolean']),
                'sortable' => self::nullable(['type' => 'boolean']),
                'add_choices' => ['type' => 'array', 'items' => self::choice()],
                'relation_display' => ['type' => 'array', 'items' => ['type' => 'string']],
                // Geänderte Feldregeln als Text (RuleText), „max=“ entfernt; leer = unverändert.
                'rules' => ['type' => 'string'],
            ])],
            // Neue Tabellenregeln als Text (RuleText), z. B. „ende >= beginn“.
            'add_rules' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]);
    }

    /**
     * Vorgeschlagenes Feld → Formularzustand eines Felds (wie FieldForm).
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    public static function toFormField(array $field): array
    {
        $proposed = in_array($field['type'] ?? null, self::TYPES, true) ? (string) $field['type'] : 'string';
        $dateResult = self::COMPUTED_RESULTS[$proposed] ?? null;
        $type = $dateResult !== null ? 'computed' : $proposed;

        $options = match ($type) {
            'string' => ['length' => is_int($field['length'] ?? null) && $field['length'] > 0 ? $field['length'] : 255],
            // URL (B-254) ohne Linktext: keine weitere Eigenschaft wegen der Grenze der Grammatik.
            'url' => ['length' => is_int($field['length'] ?? null) && $field['length'] > 0 ? $field['length'] : FieldDefinitionNormalizer::URL_LENGTH],
            // Genauigkeit 0 = Vorgabe 12,2; mit Genauigkeit gilt die angegebene Zahl der Nachkommastellen (auch 0).
            'decimal' => is_int($field['precision'] ?? null) && $field['precision'] > 0
                ? ['precision' => $field['precision'], 'scale' => is_int($field['scale'] ?? null) ? $field['scale'] : 2]
                : ['precision' => 12, 'scale' => 2],
            'select' => ['options' => array_map(fn (array $c): array => ['value' => (string) ($c['value'] ?? ''), 'label' => self::cleanTranslations($c['label'] ?? null)], array_values(array_filter((array) ($field['choices'] ?? []), 'is_array')))],
            'relation' => ['table' => (string) ($field['relation_table'] ?? ''), 'display_fields' => array_values(array_map('strval', (array) ($field['relation_display'] ?? []))), 'separator' => ' '],
            // Grenzen prüft der FieldDefinitionNormalizer beim Anlegen.
            'file' => [
                'kinds' => FileKinds::normalize((array) ($field['file_kinds'] ?? [])),
                'max_mb' => is_int($field['max_mb'] ?? null) && $field['max_mb'] > 0 ? $field['max_mb'] : (int) config('dynamic_data.files.default_max_mb', 10),
                'max_files' => is_int($field['max_files'] ?? null) && $field['max_files'] > 0 ? $field['max_files'] : 1,
            ],
            // Berechnet (B-122): Genauigkeit mit 0 Nachkommastellen = Ganzzahl, sonst Dezimalzahl (Vorgabe 12,2); mit
            // Ergebnis Datum bzw. Datum und Uhrzeit (B-206) ohne Stellen.
            'computed' => $dateResult !== null ? ['formula' => trim((string) ($field['formula'] ?? '')), 'result' => $dateResult] : ['formula' => trim((string) ($field['formula'] ?? '')), ...(is_int($field['precision'] ?? null) && $field['precision'] > 0 && ($field['scale'] ?? null) === 0
                ? ['result' => 'integer']
                : ['result' => 'decimal', ...(is_int($field['precision'] ?? null) && $field['precision'] > 0
                    ? ['precision' => $field['precision'], 'scale' => is_int($field['scale'] ?? null) ? $field['scale'] : 2]
                    : ['precision' => 12, 'scale' => 2])])],
            // Nummernkreis (B-135): Muster in „formula“ (kein eigenes Feld – Grammatik-Grenze), Neubeginn aus dem Muster.
            'number' => self::numberOptions(trim((string) ($field['formula'] ?? ''))),
            default => [],
        };

        return [
            'label' => self::cleanTranslations($field['label'] ?? null),
            'description' => self::description($field['description'] ?? null),
            'name' => (string) ($field['name'] ?? ''),
            'type' => $type,
            'options' => $options,
            'validation_rules' => self::fieldRules($field['rules'] ?? null),
            'is_required' => (bool) ($field['required'] ?? false),
            // Dateifelder sind weder eindeutig noch durchsuchbar noch sortierbar; Nummernkreise immer eindeutig; Benutzer-
            // Felder nie eindeutig und nicht sortierbar.
            'is_unique' => $type === 'number' || (! in_array($type, ['file', 'user'], true) && (bool) ($field['unique'] ?? false)),
            'is_searchable' => $type !== 'file' && (bool) ($field['searchable'] ?? false),
            'is_sortable' => ! in_array($type, ['file', 'user'], true) && (bool) ($field['sortable'] ?? false),
            'show_in_table' => true,
            'show_in_form' => true,
        ];
    }

    /**
     * Nummernkreis aus dem Muster des Assistenten: mit Monat monatlich, mit Jahr jährlich, sonst ohne Neubeginn.
     *
     * @return array<string, mixed>
     */
    private static function numberOptions(string $pattern): array
    {
        $pattern = $pattern === '' ? '{YYYY}-{0000}' : $pattern;
        $year = str_contains($pattern, '{YYYY}') || str_contains($pattern, '{YY}') || str_contains($pattern, '{JJ');

        return [
            NumberPattern::PATTERN => $pattern,
            NumberPattern::RESET => $year && str_contains($pattern, '{MM}') ? 'monthly' : ($year ? 'yearly' : 'never'),
        ];
    }

    /**
     * Feldregeln aus dem Text des Assistenten; Ungültiges meldet TableAssistant (hier leer).
     *
     * @return array<string, mixed>
     */
    public static function fieldRules(mixed $text): array
    {
        try {
            return RuleText::merge([], RuleText::fieldRules((string) $text));
        } catch (\InvalidArgumentException) {
            return [];
        }
    }

    /**
     * Feldbeschreibung (B-172): Das Modell liefert einen Text in der Sprache der Person; gespeichert wird je Sprache.
     *
     * @return array<string, string>
     */
    public static function description(mixed $text): array
    {
        $text = is_string($text) ? mb_substr(trim($text), 0, FieldDefinitionNormalizer::MAX_DESCRIPTION_LENGTH) : '';

        return $text === '' ? [] : [app()->getLocale() => $text];
    }

    /** @return array<string, string> */
    public static function cleanTranslations(mixed $value): array
    {
        return array_filter(array_map(fn (mixed $v): string => trim((string) $v), array_intersect_key((array) $value, array_flip(self::locales()))), static fn (string $v): bool => $v !== '');
    }

    /** @return array<string, mixed> */
    public static function field(): array
    {
        return self::object([
            'name' => ['type' => 'string'],
            'label' => self::translations(),
            // Feldbeschreibung (B-172) als ein Text in der Sprache der Person (vier Sprachfelder sprengen die
            // Grammatik-Grenze); "" = keine.
            'description' => ['type' => 'string'],
            'type' => ['type' => 'string', 'enum' => self::TYPES],
            'required' => ['type' => 'boolean'],
            'unique' => ['type' => 'boolean'],
            'searchable' => ['type' => 'boolean'],
            'sortable' => ['type' => 'boolean'],
            // Einfache Werte statt „oder null“ (Grammatik-Grenze von Anthropic): 0 bzw. "" = trifft nicht zu.
            'length' => ['type' => 'integer'],
            'precision' => ['type' => 'integer'],
            'scale' => ['type' => 'integer'],
            'choices' => ['type' => 'array', 'items' => self::choice()],
            'relation_table' => ['type' => 'string'],
            'relation_display' => ['type' => 'array', 'items' => ['type' => 'string']],
            'file_kinds' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => [...array_keys(FileKinds::MIMES), FileKinds::ANY]]],
            'max_mb' => ['type' => 'integer'],
            'max_files' => ['type' => 'integer'],
            // Feldregeln als kurzer Text (RuleText), z. B. „min=1; max=3“; leer = keine.
            'rules' => ['type' => 'string'],
            // Formel eines berechneten Felds (B-122) bzw. Muster eines Nummernkreises (B-135); "" bei anderen Typen.
            'formula' => ['type' => 'string'],
        ]);
    }

    /** @return array<string, mixed> */
    private static function choice(): array
    {
        return self::object(['value' => ['type' => 'string'], 'label' => self::translations()]);
    }

    /** @return array<string, mixed> Bezeichnung in allen Sprachen */
    public static function translations(): array
    {
        return self::object(array_fill_keys(self::locales(), ['type' => 'string']));
    }

    /**
     * @param  array<string, mixed>  $type
     * @return array<string, mixed>
     */
    private static function nullable(array $type): array
    {
        return ['anyOf' => [$type, ['type' => 'null']]];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }
}
