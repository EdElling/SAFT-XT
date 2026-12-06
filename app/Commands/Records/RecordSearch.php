<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\DynamicData\Selection\SelectionClass;
use App\Exceptions\BusinessRuleException;

/**
 * `record.search`: Datensätze einer Auswahl, die die Person sieht, sortiert und begrenzt (Vorgabe 50, höchstens 200).
 * Mit Nachfilter prüft PHP höchstens APP_DATA_BULK_MAX Kandidaten (0 = ohne Grenze); darüber ist die Gesamtzahl
 * unbekannt („höchstens“). Das Modell sieht ab Stufe 1 nur Anzahlen, die Zeilen erst auf Stufe 3; die Person die
 * Trefferliste als Karte (ARCHITECTURE Nr. 53).
 */
final class RecordSearch extends RecordCommand
{
    public const int DEFAULT_LIMIT = 50;

    public const int MAX_LIMIT = 200;

    public function key(): string
    {
        return 'record.search';
    }

    public function label(): string
    {
        return __('commands.record.search.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.search.describe', ['table' => $this->table($input)->label, 'where' => self::whereText((string) $input['where'])]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table'],
            'additionalProperties' => false,
            'properties' => [
                ...self::tableAndWhere(),
                'sort' => [
                    'type' => 'array', 'maxItems' => 3, 'default' => [],
                    'items' => [
                        'type' => 'object', 'required' => ['field'], 'additionalProperties' => false,
                        'properties' => [
                            'field' => ['type' => 'string', 'minLength' => 1],
                            'direction' => ['type' => 'string', 'enum' => ['asc', 'desc'], 'default' => 'asc'],
                        ],
                    ],
                ],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'default' => self::DEFAULT_LIMIT],
                'fields' => ['type' => ['array', 'null'], 'items' => ['type' => 'string'], 'maxItems' => 100, 'default' => null, 'description' => 'Felder der Zeilen; null = alle aktiven'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table', 'reads', 'count', 'total', 'at_most', 'class', 'notes', 'rows'],
            'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Tabelle'],
                'reads' => self::readsSchema(),
                'count' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'Anzahl gelieferter Zeilen'],
                'total' => ['type' => ['integer', 'null'], 'x-data-level' => 1, 'x-count' => true, 'description' => 'Anzahl aller Treffer; null, wenn nur „höchstens“ bekannt ist'],
                'at_most' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true],
                'class' => ['type' => 'string', 'enum' => array_column(SelectionClass::cases(), 'value'), 'x-data-level' => 0],
                'notes' => self::notesSchema(),
                'rows' => [
                    'type' => 'array', 'x-data-level' => 3, 'description' => 'Zeilen mit Schlüssel id und Feldwerten',
                    'items' => ['type' => 'object', 'x-data-level' => 3],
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
        $where = (string) $input['where'];
        $fields = $this->fields($table, $input['fields'] === null ? null : array_map('strval', (array) $input['fields']));
        $selection = $this->selection($table, $where, $context);
        $query = $this->query($table, $selection);
        $limit = (int) $input['limit'];

        foreach ((array) $input['sort'] as $sort) {
            $name = (string) $sort['field'];

            if (! array_key_exists($name, $this->fields($table, null))) {
                throw new BusinessRuleException(__('commands.errors.unknown_field', ['field' => $name, 'table' => $table->label]), 'commands.unknown_field');
            }

            $query->orderBy($name, (string) ($sort['direction'] ?? 'asc'));
        }

        $query->orderBy($query->getModel()->getQualifiedKeyName());
        $candidates = (clone $query)->count();
        $rows = [];

        if ($selection === null || $selection->post === []) {
            $total = $candidates;

            foreach ((clone $query)->limit($limit)->get() as $record) {
                $rows[] = $this->row($record, $fields);
            }
        } else {
            $max = (int) config('dynamic_data.bulk_max');
            $complete = $max <= 0 || $candidates <= $max;
            $matches = 0;
            $scanned = 0;
            $masters = [];

            foreach ($query->cursor() as $record) {
                if (! $complete && ($scanned >= $max || count($rows) >= $limit)) {
                    break;
                }

                $scanned++;

                if ($this->selections->matches($selection, $record, $masters)) {
                    $matches++;

                    if (count($rows) < $limit) {
                        $rows[] = $this->row($record, $fields);
                    }
                }
            }

            $total = $complete ? $matches : null;
        }

        return new CommandResult([
            'table' => $table->name,
            'reads' => $this->reads($selection),
            'count' => count($rows),
            'total' => $total,
            'at_most' => $total ?? $candidates,
            'class' => ($selection?->class() ?? SelectionClass::Translatable)->value,
            'notes' => self::notes($selection),
            'rows' => $rows,
        ], Card::hits(__('commands.cards.hits', ['table' => $table->label]), $table->name, $where));
    }
}
