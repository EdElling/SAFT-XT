<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\DynamicData\Schema\FieldType;
use App\Filament\Support\FieldBlocks;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Filament\Schemas\Components\View;

/**
 * Lesende Anzeige der Felder eines Datensatzes (Kurzanzeige in der Kaskade, Popup) als Blöcke „Name | Wert“.
 */
final class RecordEntries
{
    /**
     * Felder als Blöcke „Name | Wert“ (siehe FieldBlocks).
     *
     * @param  bool  $compact  nur Felder "In Tabelle anzeigen" und Pflichtfelder
     * @param  list<string>|null  $visible  kompakt: die sichtbaren Spalten der Liste (Spaltenauswahl der Person) statt
     *                                      „In Tabelle anzeigen“
     */
    public static function blocks(CustomTable $table, DynamicRecord $record, bool $compact = false, int $maxBlocks = FieldBlocks::MAX_BLOCKS, ?array $visible = null): View
    {
        return FieldBlocks::make($table->fields
            ->filter(fn (CustomField $f): bool => $f->is_active && (! $compact || $f->is_required || ($visible === null ? $f->show_in_table : in_array($f->name, $visible, true))))
            ->map(fn (CustomField $f): array => [
                'label' => (string) $f->label,
                'value' => DynamicValueFormatter::display($f, $record),
                'numeric' => in_array($f->valueType(), [FieldType::Integer, FieldType::Decimal], true),
                // Dateien mit Vorschau und Links (alle, nicht nur drei wie in der Liste).
                'html' => match ($f->type) {
                    FieldType::File => DynamicTableBuilder::fileSummary($record->getAttribute($f->name), limit: null),
                    // Ganze Adresse, auch ohne Tooltip lesbar (Smartphone); unsichere Werte bleiben Text.
                    FieldType::Url => UrlLink::html($f, $record->getAttribute($f->name), limit: null)?->toHtml(),
                    default => null,
                },
            ])
            ->values()
            ->all(), maxBlocks: $maxBlocks);
    }

    /** Kurzbezeichnung, z. B. "Bestellungen: B-2026-0007". */
    public static function title(CustomTable $table, DynamicRecord $record): string
    {
        $first = $table->fields->first(fn (CustomField $f): bool => $f->is_active && $f->show_in_table);
        $value = $first === null ? null : DynamicValueFormatter::display($first, $record);

        return $table->label.': '.($value ?? '#'.$record->getKey());
    }
}
