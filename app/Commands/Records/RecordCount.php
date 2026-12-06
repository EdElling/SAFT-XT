<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionClass;
use App\DynamicData\Selection\SelectionCount;
use App\Exceptions\BusinessRuleException;

/**
 * `record.count`: Anzahl der Datensätze einer Auswahl, die die Person sieht. Mit Nachfilter genau, solange der Vorfilter
 * höchstens APP_DATA_BULK_MAX Datensätze liefert, darüber „höchstens n“ (0 = ohne Grenze); genau zählt dann eine Arbeit
 * (P1a.2). Karte: Trefferliste.
 */
final class RecordCount extends RecordCommand
{
    public function key(): string
    {
        return 'record.count';
    }

    public function label(): string
    {
        return __('commands.record.count.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.count.describe', ['table' => $this->table($input)->label, 'where' => self::whereText((string) $input['where'])]);
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['table'], 'additionalProperties' => false, 'properties' => self::tableAndWhere()];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table', 'reads', 'count', 'at_most', 'exact', 'class', 'notes'],
            'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Tabelle'],
                'reads' => self::readsSchema(),
                'count' => ['type' => ['integer', 'null'], 'x-data-level' => 1, 'x-count' => true, 'description' => 'genaue Anzahl; null, wenn nur „höchstens“ bekannt ist'],
                'at_most' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'höchstens so viele (Treffer des Vorfilters)'],
                'exact' => ['type' => 'boolean', 'x-data-level' => 1],
                'class' => ['type' => 'string', 'enum' => array_column(SelectionClass::cases(), 'value'), 'x-data-level' => 0],
                'notes' => self::notesSchema(),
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
        $selection = $this->selection($table, $where, $context);

        try {
            $count = $selection === null ? SelectionCount::exactly($this->query($table, null)->count()) : $this->selections->count($selection);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'commands.invalid_selection', previous: $e);
        }

        return new CommandResult([
            'table' => $table->name,
            'reads' => $this->reads($selection),
            'count' => $count->exact,
            'at_most' => $count->atMost,
            'exact' => $count->isExact(),
            'class' => ($selection?->class() ?? SelectionClass::Translatable)->value,
            'notes' => self::notes($selection),
        ], Card::hits(__('commands.cards.hits', ['table' => $table->label]), $table->name, $where));
    }
}
