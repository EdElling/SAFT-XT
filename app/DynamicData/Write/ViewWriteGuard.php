<?php

declare(strict_types=1);

namespace App\DynamicData\Write;

use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\DynamicRecord;

/**
 * „Nur lesen“ und „nicht gezeigt“ einer Ansicht im Schreibweg (B-265, ARCHITECTURE Nr. 103): Schreibt eine Person aus
 * einer eingeschränkten Ansicht (WriteOptions::$view), darf sie nur Felder setzen, die die Ansicht änderbar zeigt.
 * Geprüft wird zu Beginn der Vorher-Phase, was der Aufrufer gesetzt hat (beim Anlegen: nicht leere Werte, beim Ändern:
 * geänderte Werte); was SAFT danach setzt (Vorgaben, Übernahmen, Nummernkreise, Regeln, Plugins, Formeln), bleibt
 * unberührt.
 */
final class ViewWriteGuard
{
    public const string CODE = 'dynamic.view_read_only';

    /** @throws BusinessRuleException */
    public function assert(DynamicRecord $record, bool $creating, WriteOptions $options): void
    {
        $view = $options->view;
        $table = $view === null ? null : $record->customTable();

        if ($view === null || $table === null) {
            return;
        }

        $set = $creating
            ? array_keys(array_filter($record->getAttributes(), static fn (mixed $value): bool => $value !== null))
            : array_keys($record->getDirty());
        $blocked = $view->blocked($table, array_map('strval', $set), $creating);

        if ($blocked === []) {
            return;
        }

        throw new BusinessRuleException(__('errors.rules.view_read_only', [
            'view' => $view->label ?? (string) $table->label,
            'fields' => implode(', ', array_map(static fn (CustomField $field): string => '„'.$field->label.'“', $blocked)),
        ]), self::CODE);
    }
}
