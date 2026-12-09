<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\SelectionClass;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\DynamicRecord;
use Illuminate\Database\Eloquent\Builder;

/**
 * `record.statistics`: Kennzahlen je Feld über die Datensätze einer Auswahl, die die Person sieht (AI_AGENTS.md V2):
 * Füllgrad und Anzahl verschiedener Werte (Stufe 1), kleinster und grösster Wert bei Zahl und Datum (Stufe 1), Summe
 * und Durchschnitt bei Zahlen (Stufe 1, B-227), Verteilung über die Auswahlwerte eines Auswahlfelds (Stufe 2). Werte
 * eines Felds (`x-field-value`) sieht das Modell bei personenbezogenen Daten nie (Nr. 62); die Karte zeigt sie der Person. Alles in der Datenbank über den Query Builder; darum
 * nur für ganz übersetzbare Auswahlen – über einen Nachfilter rechnet erst eine Arbeit (P1a.2).
 */
final class RecordStatistics extends RecordCommand
{
    private const array RANGE_TYPES = [FieldType::Integer, FieldType::Decimal, FieldType::Date, FieldType::DateTime];

    private const array NUMBER_TYPES = [FieldType::Integer, FieldType::Decimal];

    private const array TEXT_TYPES = [FieldType::String, FieldType::Text, FieldType::Select];

    public function key(): string
    {
        return 'record.statistics';
    }

    public function label(): string
    {
        return __('commands.record.statistics.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.statistics.describe', [
            'table' => $this->table($input)->label,
            'fields' => implode(', ', array_map('strval', (array) $input['fields'])),
            'where' => self::whereText((string) $input['where']),
        ]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table', 'fields'],
            'additionalProperties' => false,
            'properties' => [
                ...self::tableAndWhere(),
                'fields' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'minItems' => 1, 'maxItems' => 20],
            ],
        ];
    }

    public function outputSchema(): array
    {
        $value = ['type' => ['number', 'string', 'null'], 'x-data-level' => 1, 'x-field-value' => true, 'description' => 'nur bei Zahl und Datum'];

        return [
            'type' => 'object',
            'required' => ['table', 'reads', 'count', 'fields'],
            'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Tabelle'],
                'reads' => self::readsSchema(),
                'count' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'Anzahl der Datensätze'],
                'fields' => [
                    'type' => 'object', 'x-data-level' => 1, 'description' => 'je Feldname',
                    'additionalProperties' => [
                        'type' => 'object', 'x-data-level' => 1, 'required' => ['filled', 'distinct'], 'additionalProperties' => false,
                        'properties' => [
                            'filled' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'Datensätze mit Wert'],
                            'distinct' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'Anzahl verschiedener Werte'],
                            'min' => $value,
                            'max' => $value,
                            'sum' => ['type' => ['number', 'null'], 'x-data-level' => 1, 'x-field-value' => true, 'description' => 'Summe, nur bei Zahlen'],
                            'avg' => ['type' => ['number', 'null'], 'x-data-level' => 1, 'x-field-value' => true, 'description' => 'Durchschnitt der gefüllten Werte, nur bei Zahlen'],
                            'distribution' => [
                                'type' => 'object', 'x-data-level' => 2, 'description' => 'Anzahl je Auswahlwert, nur bei Auswahlfeldern',
                                'additionalProperties' => ['type' => 'integer', 'x-data-level' => 2, 'x-count' => true],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $fields = $this->fields($table, array_map('strval', (array) $input['fields']));
        $selection = $this->selection($table, (string) $input['where'], $context);

        if ($selection !== null && $selection->class() !== SelectionClass::Translatable) {
            throw new BusinessRuleException(__('commands.errors.selection_not_translatable', ['terms' => implode('; ', array_column($selection->notes, 'term'))]), 'commands.selection_not_translatable');
        }

        $query = $this->query($table, $selection);
        $result = [];

        foreach ($fields as $name => $field) {
            $result[$name] = $this->statistics((clone $query), $name, $field);
        }

        return new CommandResult(
            ['table' => $table->name, 'reads' => $this->reads($selection), 'count' => (clone $query)->count(), 'fields' => $result],
            Card::hits(__('commands.cards.statistics', ['table' => $table->label]), $table->name, (string) $input['where']),
        );
    }

    /**
     * @param  Builder<DynamicRecord>  $query
     * @return array<string, mixed>
     */
    private function statistics(Builder $query, string $name, CustomField $field): array
    {
        $type = $field->valueType();
        $filled = (clone $query)->whereNotNull($name);

        if (in_array($type, self::TEXT_TYPES, true)) {
            $filled->where($name, '<>', '');
        }

        $statistics = [
            'filled' => (clone $filled)->count(),
            'distinct' => (clone $filled)->distinct()->count($name),
        ];

        if (in_array($type, self::RANGE_TYPES, true)) {
            $statistics['min'] = self::value((clone $filled)->min($name), $type);
            $statistics['max'] = self::value((clone $filled)->max($name), $type);
        }

        if (in_array($type, self::NUMBER_TYPES, true)) {
            $scale = $type === FieldType::Integer ? 0 : (int) ($field->optionsArray()['scale'] ?? 2);
            $sum = (clone $filled)->sum($name);
            $avg = (clone $filled)->avg($name);
            $statistics['sum'] = $type === FieldType::Integer ? (int) $sum : round((float) $sum, $scale);
            $statistics['avg'] = $avg === null ? null : round((float) $avg, $scale + 2);
        }

        if ($type === FieldType::Select) {
            $statistics['distribution'] = [];

            foreach ((array) ($field->optionsArray()['options'] ?? []) as $option) {
                $value = (string) ($option['value'] ?? '');
                $statistics['distribution'][$value] = (clone $query)->where($name, $value)->count();
            }
        }

        return $statistics;
    }

    /** Kleinster bzw. grösster Wert JSON-fähig: Zahl oder Datum als Text, wie die Datenbank ihn liefert (gekürzt). */
    private static function value(mixed $value, FieldType $type): int|float|string|null
    {
        return match (true) {
            $value === null => null,
            $type === FieldType::Integer => (int) $value,
            $type === FieldType::Decimal => (float) $value,
            $type === FieldType::Date => substr((string) $value, 0, 10),
            default => substr((string) $value, 0, 19),
        };
    }
}
