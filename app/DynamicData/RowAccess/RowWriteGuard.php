<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\Schema\FieldType;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;

/**
 * Phase „Zeilenrecht“ im Schreibweg (B-020 Z3a, ARCHITECTURE Nr. 39, ROW_ACCESS.md §6.1):
 *
 * - **vorher** (Ändern, Löschen, Wiederherstellen): Der gespeicherte Stand erfüllt die Regel der Aktion, sonst
 *   `row_access.denied`.
 * - **nachher** (Anlegen, Ändern): Der neue Stand erfüllt sie weiter, sonst `row_access.left_view` – man schiebt keinen
 *   Datensatz aus der eigenen Sicht (Frage 2).
 * - **Verknüpfungsziel:** je geändertem Verknüpfungsfeld ist das Ziel für die Person sichtbar, sonst
 *   `row_access.target_hidden`.
 *
 * Die Regel kommt aus RowAccess::forWrite() (Klammerung *sehen* ∧ *ändern* je Rolle mit dem Recht der Aktion; ohne
 * das Recht prüft die Einstiegsstelle, nicht der Writer); ist sie „alle“, gibt es keine Abfrage. Geprüft wird in der Transaktion des Writers, also gegen den Stand dieses Schreibvorgangs. Beide Abfragen
 * lesen ohne den Scope (`system` in read-sites.json) und hängen die Regel selbst an.
 */
final class RowWriteGuard
{
    public function __construct(private readonly RowAccess $access) {}

    /**
     * Vorher: der gespeicherte Stand.
     *
     * @param  'update'|'delete'  $action
     */
    public function assertStored(DynamicRecord $record, string $action, WriteOptions $options): void
    {
        if (! $this->applies($record, $options) || $this->matches($record, $action, original: true)) {
            return;
        }

        throw new BusinessRuleException(__('row_access.write.denied_'.$action), 'row_access.denied');
    }

    /** Nachher: der neue Stand und die Ziele geänderter Verknüpfungen. */
    public function assertWritten(DynamicRecord $record, bool $creating, WriteOptions $options): void
    {
        if (! $this->applies($record, $options)) {
            return;
        }

        $action = $creating ? 'create' : 'update';

        if (! $this->matches($record, $action, original: false)) {
            throw new BusinessRuleException(__('row_access.write.left_view_'.$action), 'row_access.left_view');
        }

        // Kopieren übernimmt die Verknüpfungen des Originals (Z3a-c), wie die Prüfung im RecordChecker (Z1b).
        if ($options->origin !== WriteOptions::COPY) {
            $this->assertTargetsVisible($record);
        }
    }

    private function applies(DynamicRecord $record, WriteOptions $options): bool
    {
        return $options->checksRowAccess() && auth()->check() && $record->customTable() !== null;
    }

    private function matches(DynamicRecord $record, string $action, bool $original): bool
    {
        /** @var CustomTable $table */
        $table = $record->customTable();
        $rule = $this->access->forWrite($table, $action);

        if ($rule->isAll()) {
            return true;
        }

        // Ohne eindeutigen Schlüssel lässt sich der Datensatz nicht prüfen: zu (Z3a-d).
        if ($rule->isNone() || ! $record->hasUniqueKey()) {
            return false;
        }

        $query = DynamicRecord::forTableName($record->definitionName())->newQuery()->withoutRowAccess()->withTrashed();
        $columns = $record->compositeKey() === [] ? [$record->getKeyName()] : $record->compositeKey();

        foreach ($columns as $column) {
            $query->where($record->qualifyColumn($column), $original ? $record->getOriginal($column) : $record->getAttribute($column));
        }

        $rule->apply($query, $record->getTable(), $record->getKeyName());

        return $query->exists();
    }

    private function assertTargetsVisible(DynamicRecord $record): void
    {
        /** @var CustomTable $table */
        $table = $record->customTable();

        foreach ($table->fields as $field) {
            if (! $field instanceof CustomField || $field->type !== FieldType::Relation || ! $field->is_active
                || ! $record->isDirty($field->name) || blank($value = $record->getAttribute($field->name))) {
                continue;
            }

            $target = DynamicRecord::forTableName((string) ($field->optionsArray()['table'] ?? ''));
            $targetTable = $target->customTable();

            // Sichtbar wie in der Auswahl der Verknüpfung: ohne Recht *sehen* auf die Zieltabelle ungefiltert (Z2b-i).
            $rule = $targetTable === null ? RowRule::all() : $this->access->forScope($targetTable);

            if ($rule->isAll()) {
                continue;
            }

            $query = $target->newQuery()->withoutRowAccess()->whereKey($value);
            $rule->apply($query, $target->getTable(), $target->getKeyName());

            if (! $query->exists()) {
                throw new BusinessRuleException(__('row_access.write.target_hidden', ['field' => $field->label]), 'row_access.target_hidden');
            }
        }
    }
}
