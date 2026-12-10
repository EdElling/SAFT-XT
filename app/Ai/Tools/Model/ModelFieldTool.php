<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;

/**
 * `model_field`: ein Feld anlegen, ersetzen oder entfernen (B-051 P6b.1a) – in einer neuen Tabelle des Entwurfs oder,
 * beim Ergänzen, als neues Feld einer vorhandenen Tabelle der App. Vorhandene Felder bleiben unberührt.
 */
final class ModelFieldTool extends ModelTool
{
    public function name(): string
    {
        return 'model_field';
    }

    public function description(): string
    {
        return 'Add, replace or remove one field: in a new table of the draft, or as a NEW field of a table that exists in the '
            .'app (e.g. a sum over a new child table). Existing fields are never changed or removed. Returns the check '
            .'result of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['action', 'table'],
            'additionalProperties' => false,
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['add', 'replace', 'remove']],
                'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'technical name of the table'],
                'field' => AppModelProposal::fieldSchema(),
                'name' => ['type' => 'string', 'description' => 'technical name of the field to remove'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $model = AppModelProposal::draft($session);
        $tableName = (string) $input['table'];
        $field = (array) ($input['field'] ?? []);
        $name = (string) ($input['action'] === 'remove' ? ($input['name'] ?? $field['name'] ?? '') : ($field['name'] ?? ''));

        if ($name === '') {
            throw new BusinessRuleException('"field" with its name is missing.', 'assistant.field_missing');
        }

        $index = self::tableIndex($model, $tableName);

        if ($index !== false) {
            $model['tables'] = array_values((array) $model['tables']);
            $model['tables'][$index]['fields'] = $this->changed((array) ($model['tables'][$index]['fields'] ?? []), (string) $input['action'], $name, $field, $tableName);
        } elseif ($context->appId !== null && CustomTable::query()->where('app_id', $context->appId)->where('name', $tableName)->exists()) {
            $fields = (array) ($model['fields'] ?? []);
            $fields[$tableName] = $this->changed((array) ($fields[$tableName] ?? []), (string) $input['action'], $name, $field, $tableName);
            $model['fields'] = array_filter($fields);
        } else {
            throw new BusinessRuleException("There is no table \"{$tableName}\" in the draft or the app.", 'assistant.table_unknown');
        }

        return new ToolOutcome($this->save($session, $model, $context));
    }

    /**
     * @param  list<mixed>  $fields
     * @param  array<string, mixed>  $field
     * @return list<array<string, mixed>>
     */
    private function changed(array $fields, string $action, string $name, array $field, string $table): array
    {
        $fields = array_values(array_filter($fields, 'is_array'));
        $index = array_search($name, array_map(static fn (array $f): string => (string) ($f['name'] ?? ''), $fields), true);

        match ($action) {
            'add' => $index === false ? $fields[] = $field : throw new BusinessRuleException("\"{$table}.{$name}\" is in the draft already; use replace.", 'assistant.field_duplicate'),
            'replace' => $index !== false ? $fields[$index] = $field : throw new BusinessRuleException("There is no new field \"{$table}.{$name}\" in the draft.", 'assistant.field_unknown'),
            default => $index !== false ? array_splice($fields, $index, 1) : throw new BusinessRuleException("There is no new field \"{$table}.{$name}\" in the draft.", 'assistant.field_unknown'),
        };

        return array_values($fields);
    }
}
