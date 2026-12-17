<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Commands\DataLevel;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;

/**
 * `validate`: prüft eine Auswahl (Formelbedingung nach Nr. 52) oder eine Formel gegen eine Tabelle, im Namen der Person
 * (Stufe 0: Ergebnis sind Gültigkeit, Klasse, Hinweise und Fehlertext, nie Datensätze).
 */
final readonly class ValidateTool implements AgentTool
{
    public function __construct(
        private CustomTableLookup $lookup,
        private SelectionAnalyzer $selections,
        private FormulaAnalyzer $formulas,
    ) {}

    public function name(): string
    {
        return 'validate';
    }

    public function description(): string
    {
        return 'Check a selection condition (kind "selection": a formula condition over the fields of a table, as used '
            .'for filters, e.g. isblank(receipt) and amount > 100) or a formula (kind "formula": a value expression '
            .'over the fields) against a table. Returns whether it is valid, the error otherwise. Use it before you '
            .'give the person a condition or formula.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['kind', 'table', 'text'],
            'additionalProperties' => false,
            'properties' => [
                'kind' => ['type' => 'string', 'enum' => ['selection', 'formula']],
                'table' => ['type' => 'string', 'minLength' => 1],
                'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        // Auch im Formular-Assistenten der Läufe (B-233): Tabellen, Felder und Formeln sind Stufe 0.
        return [AgentMode::Data, AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        // Im Schritt Datenmodell prüft model_check Formeln gegen den Entwurf, nicht gegen gespeicherte Tabellen.
        // Die Schritte nach dem Datenmodell prüfen mit eigenen Werkzeugen (B-051 P6b.1b), ausser beim offenen Stück
        // des Schritts „Automatisierung“ (P6b.3b): Bedingungen wie im Formular-Assistenten.
        return ! $context->isAppModel() && ($context->designStep() === null || $context->draftKind() !== null);
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $table = $this->lookup->byName((string) $input['table']);

        if ($table === null || ! DataAccess::current($table, 'view')) {
            throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => (string) $input['table']]), 'commands.unknown_table');
        }

        $text = (string) $input['text'];

        try {
            if ($input['kind'] === 'selection') {
                $selection = $this->selections->analyze($table, $text);

                return new ToolOutcome(['valid' => true, 'class' => $selection->class()->value, 'notes' => $selection->notes]);
            }

            $fields = $table->fields->where('is_active', true)->keyBy('name')->all();
            /** @var array<string, CustomField> $fields */
            $compiled = $this->formulas->compile($text, $fields, '__check__', $table->name);

            return new ToolOutcome(['valid' => true, 'type' => $compiled['type']]);
        } catch (FormulaException|BusinessRuleException $e) {
            return new ToolOutcome(['valid' => false, 'error' => $e->getMessage()]);
        }
    }
}
