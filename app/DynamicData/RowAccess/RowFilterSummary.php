<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Support\Translations;

/**
 * Zusammenfassung einer Einschränkung in Worten (B-020 Z2d, ROW_ACCESS.md §8): „Nur Kurse, bei denen ‚Verantwortlich‘
 * die angemeldete Person ist.“ Aus dem gespeicherten Baum (RowFilterTree) mit den Bezeichnungen der Felder in der
 * aktuellen Sprache, Texte in lang/…/row_access.php unter `summary`; nicht gespeichert.
 */
final class RowFilterSummary
{
    /** @var array<int, CustomField> */
    private array $fields = [];

    /** @var array<int, CustomTable> */
    private array $tables = [];

    /** @var array<int, string> */
    private array $roles = [];

    /**
     * Ganzer Satz für die Tabelle: „Nur :Tabelle, bei denen :Bedingung.“
     *
     * @param  array<string, mixed>  $tree
     */
    public function sentence(CustomTable $table, array $tree): string
    {
        return __('row_access.summary.only', ['table' => (string) $table->label, 'condition' => $this->condition($tree)]);
    }

    /**
     * Nur die Bedingung („‚Verantwortlich‘ die angemeldete Person ist“).
     *
     * @param  array<string, mixed>  $tree
     */
    public function condition(array $tree): string
    {
        $this->fields = CustomField::query()->whereKey(RowFilterTree::fieldIds($tree))->get()->keyBy('id')->all();
        $this->tables = CustomTable::query()->whereKey(RowFilterTree::tableIds($tree))->get()->keyBy('id')->all();
        $this->roles = Role::query()->whereKey(RowFilterTree::roleIds($tree))->pluck('name', 'id')->map(static fn (mixed $n): string => (string) $n)->all();

        return $this->node($tree);
    }

    /** @param  array<string, mixed>  $node */
    private function node(array $node): string
    {
        if (isset($node['exists'])) {
            $exists = (array) $node['exists'];
            $table = $this->tables[(int) ($exists['table_id'] ?? 0)] ?? null;

            return __('row_access.summary.'.(($exists['negated'] ?? false) ? 'notexists' : 'exists'), [
                'table' => $table === null ? '#'.(int) ($exists['table_id'] ?? 0) : (string) $table->label,
                'condition' => $this->node((array) ($exists['cond'] ?? [])),
            ]);
        }

        if (isset($node['role_id'])) {
            return __('row_access.summary.has_role', ['role' => $this->quoted($this->roles[(int) $node['role_id']] ?? '#'.(int) $node['role_id'])]);
        }

        if (isset($node['master_id'])) {
            return __('row_access.summary.master', ['field' => $this->quoted($this->fieldLabel((int) $node['master_id']))]);
        }

        if (isset($node['op']) && in_array($node['op'], ['and', 'or'], true)) {
            $side = fn (array $child): string => isset($child['op']) && in_array($child['op'], ['and', 'or'], true) && $child['op'] !== $node['op']
                ? __('row_access.summary.group', ['inner' => $this->node($child)])
                : $this->node($child);

            return __('row_access.summary.'.$node['op'], ['left' => $side((array) $node['left']), 'right' => $side((array) $node['right'])]);
        }

        if (isset($node['op'])) {
            return $this->comparison($node);
        }

        if (isset($node['call']) && $node['call'] === 'isblank') {
            return __('row_access.summary.blank', ['field' => $this->reference((array) ($node['args'][0] ?? []))]);
        }

        if (isset($node['field_id']) || isset($node['system'])) {
            return __('row_access.summary.true', ['field' => $this->reference($node)]);
        }

        return '';
    }

    /** @param  array<string, mixed>  $node */
    private function comparison(array $node): string
    {
        $left = (array) $node['left'];
        $right = (array) $node['right'];
        $field = $this->reference($left);
        $op = (string) $node['op'];

        if (($right['call'] ?? null) === 'user') {
            return __('row_access.summary.'.($op === '=' ? 'is_user' : 'is_not_user'), ['field' => $field]);
        }

        if (isset($right['me'])) {
            $me = (array) $right['me'];
            $table = $this->tables[(int) ($me['table_id'] ?? 0)] ?? null;
            $replace = ['field' => $field, 'table' => $this->quoted($table === null ? '#'.(int) ($me['table_id'] ?? 0) : (string) $table->label)];

            return isset($me['field_id'])
                ? __('row_access.summary.'.($op === '=' ? 'me_field' : 'not_me_field'), [...$replace, 'other' => $this->quoted($this->fieldLabel((int) $me['field_id']))])
                : __('row_access.summary.'.($op === '=' ? 'me_record' : 'not_me_record'), $replace);
        }

        $key = match ($op) {
            '=' => 'equals',
            '<>' => 'not_equals',
            '<' => 'less',
            '<=' => 'less_equal',
            '>' => 'greater',
            default => 'greater_equal',
        };

        return __('row_access.summary.'.$key, ['field' => $field, 'value' => $this->value($left, $right)]);
    }

    /**
     * @param  array<string, mixed>  $ref
     * @param  array<string, mixed>  $value
     */
    private function value(array $ref, array $value): string
    {
        $field = isset($ref['field_id']) ? ($this->fields[(int) $ref['field_id']] ?? null) : null;
        $kind = $field === null ? (isset($ref['system']) ? RowFilterTypes::SYSTEM[(string) $ref['system']] ?? null : null) : RowFilterTypes::kind($field);

        if (isset($value['num']) && $kind === RowFilterTypes::BOOLEAN) {
            return (string) $value['num'] === '1' ? __('common.yes') : __('common.no');
        }

        if (isset($value['num'])) {
            return (string) $value['num'];
        }

        $text = (string) ($value['str'] ?? '');

        if ($field !== null && $kind === RowFilterTypes::SELECT) {
            $option = collect((array) ($field->optionsArray()['options'] ?? []))->first(static fn (mixed $o): bool => is_array($o) && (string) ($o['value'] ?? '') === $text);
            $text = (string) Translations::pick(is_array($option) ? ($option['label'] ?? null) : null, $text);
        }

        return $this->quoted($text);
    }

    /**
     * Feld, Systemspalte oder Pfad („Kurs › Lehrperson › Benutzer“), in Anführungszeichen.
     *
     * @param  array<string, mixed>  $ref
     */
    private function reference(array $ref): string
    {
        $parts = array_map(fn (mixed $id): string => $this->fieldLabel((int) $id), (array) ($ref['path_ids'] ?? []));
        $parts[] = isset($ref['system']) ? __('data.system.'.$ref['system']) : $this->fieldLabel((int) ($ref['field_id'] ?? 0));

        return $this->quoted(implode(__('row_access.summary.path_separator'), $parts));
    }

    private function fieldLabel(int $id): string
    {
        $field = $this->fields[$id] ?? null;

        return $field === null ? '#'.$id : (string) $field->label;
    }

    private function quoted(string $text): string
    {
        return __('row_access.summary.quoted', ['text' => $text]);
    }
}
