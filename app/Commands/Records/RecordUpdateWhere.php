<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\Selection;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionQuery;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\DynamicRecord;
use App\Processes\ProcessFormat;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `record.update_where`: dieselben Werte in allen Datensätzen einer Tabelle setzen, die eine Bedingung im Kontext
 * „Auswahl“ erfüllen (PROCESSES.md §5.2, §6.3, ARCHITECTURE Nr. 52; B-142 P1b.2). Die Werte sind fest (wie bei der
 * Sammeländerung); Werte je Datensatz rechnet ein Lauf mit `select` und `foreach`.
 *
 * Läuft in der Transaktion des Aufrufers (im Lauf: der Block bzw. der Treffer), darum mit einer harten Obergrenze
 * (`commands.set_max`, PROCESS_SET_MAX): Sie wird vor dem ersten Schreiben geprüft; darüber schreibt der Befehl nichts
 * (Frage 25). Akteur Person: Lese- und Änderungsrecht, Bedingung mit ihren Zeilenrechten. Akteur deklarierte Wirkung:
 * `record.update` und `record.search` auf der Tabelle und `record.search` auf jeder Tabelle der Bedingung.
 */
final class RecordUpdateWhere extends RecordWriteCommand
{
    public function __construct(
        CustomTableLookup $lookup,
        RecordWriter $writer,
        RecordChecker $checker,
        private readonly SelectionAnalyzer $analyzer,
        private readonly SelectionQuery $selections,
    ) {
        parent::__construct($lookup, $writer, $checker);
    }

    /** Höchstens so viele Datensätze je Aufruf; 0 = ohne Grenze. */
    public static function max(): int
    {
        return max(0, (int) config('commands.set_max', 200));
    }

    public function key(): string
    {
        return 'record.update_where';
    }

    public function label(): string
    {
        return __('commands.record.update_where.label');
    }

    public function describe(array $input): string
    {
        return __('commands.record.update_where.describe', ['table' => $this->table($input)->label, 'where' => (string) $input['where'], 'fields' => implode(', ', array_keys((array) $input['values']))]);
    }

    public function inputSchema(): array
    {
        return self::input([
            'where' => ['type' => 'string', 'minLength' => 1, 'description' => 'Bedingung im Kontext Auswahl (FORMULA_SPEC §16)'],
            'values' => self::valuesSchema(),
        ], ['where', 'values']);
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['table', 'count', 'changed', 'records'], 'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'x-data-level' => 0],
                'count' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'Datensätze, die die Bedingung erfüllen'],
                'changed' => ['type' => 'integer', 'x-data-level' => 1, 'x-count' => true, 'description' => 'davon geändert'],
                'records' => [
                    'type' => 'array', 'x-data-level' => 3, 'description' => 'Schlüssel der geänderten Datensätze',
                    'items' => ['type' => ['integer', 'string'], 'x-data-level' => 3],
                ],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    protected function action(): string
    {
        return 'update';
    }

    /** @param  array<string, mixed>  $input */
    public function authorize(array $input, CommandContext $context): void
    {
        $table = $this->table($input);

        if ($context->effect === null) {
            if (! DataAccess::current($table, 'view') || ! DataAccess::current($table, 'update')) {
                throw new AuthorizationException(__('commands.errors.forbidden_write', ['table' => $table->label]));
            }

            return;
        }

        foreach (['record.update', ProcessFormat::READ] as $command) {
            if (! $context->effect->covers($command, $table->name)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $command, 'table' => $table->label]));
            }
        }

        if ($table->app_id !== $context->appId || $table->isExternal() || ! $table->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $table->label]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $table = $this->table($input);
        $selection = $this->selection($input, $context);
        $query = $this->selections->query($selection);
        $query->orderBy($query->getModel()->getKeyName());
        $max = self::max();
        $matches = [];
        $masters = [];

        foreach ($query->cursor() as $record) {
            if ($selection->post !== [] && ! $this->selections->matches($selection, $record, $masters)) {
                continue;
            }

            $matches[] = $record;

            if ($max > 0 && count($matches) > $max) {
                throw new BusinessRuleException(__('commands.errors.set_too_many', ['max' => $max, 'table' => $table->label]), 'commands.set_too_many');
            }
        }

        $values = (array) $input['values'];
        $changed = [];

        foreach ($matches as $record) {
            /** @var DynamicRecord $record */
            $this->check($table, $values, $record);
            $record->fill($values);

            if ($record->isDirty()) {
                self::charge($context);
                $this->writer->save($record, $context->writeOptions());
                $changed[] = $record->getKey();
            }
        }

        return new CommandResult(
            ['table' => $table->name, 'count' => count($matches), 'changed' => count($changed), 'records' => $changed],
            Card::hits(__('commands.cards.hits', ['table' => $table->label]), $table->name, (string) $input['where']),
        );
    }

    /**
     * Bedingung im Namen der Person bzw. ohne sie (deklarierte Wirkung, dann jede gelesene Tabelle deklariert).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException mit Code commands.invalid_selection
     * @throws AuthorizationException wenn die Bedingung eine nicht deklarierte Tabelle liest
     */
    private function selection(array $input, CommandContext $context): Selection
    {
        $table = $this->table($input);

        try {
            $selection = $this->analyzer->analyze($table, (string) $input['where'], ! $context->declared(), $context->moment);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'commands.invalid_selection', previous: $e);
        }

        if ($context->effect !== null) {
            foreach ($this->analyzer->readTables($selection) as $other) {
                if (! $context->effect->covers(ProcessFormat::READ, $other->name)) {
                    throw new AuthorizationException(__('commands.errors.not_declared', ['command' => ProcessFormat::READ, 'table' => $other->label]));
                }
            }
        }

        return $selection;
    }
}
