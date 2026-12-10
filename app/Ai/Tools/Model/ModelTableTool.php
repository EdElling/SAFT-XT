<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;

/**
 * `model_table`: eine neue Tabelle des Entwurfs anlegen, ganz ersetzen oder entfernen (B-051 P6b.1a). Vorhandene Tabellen
 * der App ändert das Werkzeug nie; ihnen gibt `model_field` neue Felder.
 */
final class ModelTableTool extends ModelTool
{
    public function name(): string
    {
        return 'model_table';
    }

    public function description(): string
    {
        return 'Add, replace or remove one NEW table of the draft with all its fields and table rules. Tables that exist in '
            .'the app already are never changed here: give them new fields with model_field. List tables a relation points '
            .'to before the tables that point to them. Returns the check result of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['action'],
            'additionalProperties' => false,
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['add', 'replace', 'remove']],
                'table' => AppModelProposal::tableSchema(),
                'name' => ['type' => 'string', 'description' => 'technical name of the table to remove'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $model = AppModelProposal::draft($session);
        $tables = array_values(array_filter((array) ($model['tables'] ?? []), 'is_array'));
        $table = (array) ($input['table'] ?? []);
        $name = (string) ($input['action'] === 'remove' ? ($input['name'] ?? $table['name'] ?? '') : ($table['name'] ?? ''));
        $index = self::tableIndex(['tables' => $tables], $name);

        if ($name === '') {
            throw new BusinessRuleException('"table" with its name is missing.', 'assistant.table_missing');
        }

        if ($context->appId !== null && $index === false && CustomTable::query()->where('app_id', $context->appId)->where('name', $name)->exists()) {
            throw new BusinessRuleException("The table \"{$name}\" exists in the app; add fields to it with model_field.", 'assistant.table_exists');
        }

        match ($input['action']) {
            'add' => $index === false ? $tables[] = $table : throw new BusinessRuleException("The draft has a table \"{$name}\" already; use replace.", 'assistant.table_duplicate'),
            'replace' => $index !== false ? $tables[$index] = $table : throw new BusinessRuleException("The draft has no table \"{$name}\".", 'assistant.table_unknown'),
            default => $index !== false ? array_splice($tables, $index, 1) : throw new BusinessRuleException("The draft has no table \"{$name}\".", 'assistant.table_unknown'),
        };

        $model['tables'] = array_values($tables);

        return new ToolOutcome($this->save($session, $model, $context));
    }
}
