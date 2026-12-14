<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Formula\FormulaException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Work\DescribesParameters;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

/**
 * Parameter einer startbaren Arbeit (`work.start`, B-142 P4.3, Nr. 93) in der Sprache der Prozesse: Das JSON-Schema der
 * Art (DescribesParameters) wird an dieser einen Stelle in Parameterbeschreibungen mit den Arten aus
 * ProcessFormat::PARAM_TYPES übersetzt (WORKFLOWS.md §9 Leitplanke 3, MASKS.md §11 Leitplanke 4). Prüfer, Runner,
 * Freigabe und der Baustein „Arbeit starten“ lesen nur diese Beschreibung.
 *
 * In einer Definition ist jeder Parameter eine Formel (`params: {"tabelle": "'lieferanten'"}`) wie bei `call`.
 */
final readonly class WorkParams
{
    public function __construct(private ProcessExpressions $expressions) {}

    /**
     * Beschreibung je Parameter: Name, Art, Bezeichnung, Pflicht, Vorgabe, Auswahl.
     *
     * @return list<array{name: string, type: string, label: string, required: bool, default?: mixed, enum?: list<mixed>}>
     */
    public static function specs(DescribesParameters $type): array
    {
        $schema = $type->parameterSchema();
        $required = array_map('strval', (array) ($schema['required'] ?? []));
        $specs = [];

        foreach ((array) ($schema['properties'] ?? []) as $name => $property) {
            $property = (array) $property;
            $spec = [
                'name' => (string) $name,
                'type' => self::paramType($property),
                'label' => is_string($property['title'] ?? null) && $property['title'] !== '' ? $property['title'] : (string) $name,
                'required' => in_array((string) $name, $required, true),
            ];

            if (array_key_exists('default', $property)) {
                $spec['default'] = $property['default'];
            }

            if (is_array($property['enum'] ?? null)) {
                $spec['enum'] = array_values($property['enum']);
            }

            $specs[] = $spec;
        }

        return $specs;
    }

    /**
     * Art eines Parameters: `format: date` → date, integer/number → number, boolean → boolean, sonst text.
     *
     * @param  array<string, mixed>  $property
     */
    public static function paramType(array $property): string
    {
        $types = (array) ($property['type'] ?? 'string');

        return match (true) {
            ($property['format'] ?? null) === 'date' => 'date',
            in_array('integer', $types, true), in_array('number', $types, true) => 'number',
            in_array('boolean', $types, true) => 'boolean',
            default => ProcessFormat::TEXT,
        };
    }

    /**
     * Werte der Parameter eines Blocks, gerechnet im Kontext des Treffers bzw. des Datensatzes des Prozesses und in den
     * Typ des Schemas gebracht (Ganzzahl, Zahl, Ja/Nein, Datum als `Y-m-d`, Text).
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    public function values(array $block, DescribesParameters $type, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment, ?DynamicRecord $hit = null): array
    {
        $properties = (array) ($type->parameterSchema()['properties'] ?? []);
        $types = array_column(self::specs($type), 'type', 'name');
        $values = [];

        foreach ((array) ($block['params'] ?? []) as $name => $formula) {
            $value = $this->expressions->param((string) $formula, $types[$name] ?? ProcessFormat::TEXT, $hitTable, $scope, $moment, $hit);
            $values[(string) $name] = self::cast((array) ($properties[$name] ?? []), $value);
        }

        return $values;
    }

    /**
     * Die Parameter eines Blocks, die feste Werte sind (ohne Felder, Parameter und Variablen): für authorizeStart() bei
     * der Freigabe. Was sich erst beim Lauf ergibt, fehlt.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    public function literals(array $block, DescribesParameters $type): array
    {
        $properties = (array) ($type->parameterSchema()['properties'] ?? []);
        $types = array_column(self::specs($type), 'type', 'name');
        $values = [];

        foreach ((array) ($block['params'] ?? []) as $name => $formula) {
            if (! $this->expressions->isConstant((string) $formula)) {
                continue;
            }

            try {
                $value = $this->expressions->param((string) $formula, $types[$name] ?? ProcessFormat::TEXT, null, new ProcessScope, CarbonImmutable::now());
            } catch (Throwable) {
                continue;
            }

            $values[(string) $name] = self::cast((array) ($properties[$name] ?? []), $value);
        }

        return $values;
    }

    /** @param  array<string, mixed>  $property */
    public static function cast(array $property, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $types = (array) ($property['type'] ?? 'string');

        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            in_array('integer', $types, true) && is_numeric($value) => (int) $value,
            in_array('number', $types, true) && is_numeric($value) => $value + 0,
            in_array('boolean', $types, true) => (bool) $value,
            in_array('string', $types, true) && is_scalar($value) => (string) $value,
            default => $value,
        };
    }
}
