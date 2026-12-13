<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Ai\RecordChoices;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\RelationDisplay;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Processes\ProcessFormat;
use App\Support\AppLocale;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Eingabefelder aus einer Parameterbeschreibung (`params` bzw. `fields` eines Blocks `human`, MASKS.md §11
 * Leitplanke 4): Startdialog eines Laufs oder Prozesses und Aufgabe „Eingeben“ (B-142 P3.3) bauen ihre Felder hier, ohne
 * Kenntnis des Ablaufs. Bezeichnung aus `label` (Text oder {Sprache: Text}), sonst der Name. Ein Parameter „Datensatz“
 * ist eine Auswahl mit Suche aus den Datensätzen seiner Tabelle, die die Person sieht.
 */
final class ParamInputs
{
    /**
     * @param  list<array<string, mixed>>  $specs
     * @return list<Field>
     */
    public static function fields(array $specs): array
    {
        return array_map(static function (array $spec): Field {
            $name = (string) $spec['name'];
            $label = self::label($spec['label'] ?? null) ?? $name;
            $required = (bool) ($spec['required'] ?? false);

            return match ($spec['type'] ?? null) {
                'date' => DatePicker::make($name)->label($label)->required($required),
                'number' => TextInput::make($name)->label($label)->numeric()->required($required),
                'boolean' => Toggle::make($name)->label($label),
                ProcessFormat::RECORD_PARAM => self::recordSelect($spec)->label($label)->required(),
                default => TextInput::make($name)->label($label)->maxLength(255)->required($required),
            };
        }, $specs);
    }

    /**
     * Auswahl eines Datensatzes der Tabelle des Parameters: angezeigt mit den Feldern aus `display`, sonst dem ersten
     * Textfeld der Tabelle; nur Datensätze, die die Person sieht.
     *
     * @param  array<string, mixed>  $spec
     */
    private static function recordSelect(array $spec): Select
    {
        $name = (string) $spec['name'];
        $table = app(CustomTableLookup::class)->byName((string) ($spec['table'] ?? ''));

        if (! $table instanceof CustomTable) {
            return Select::make($name)->options([]);
        }

        $display = array_values(array_filter((array) ($spec['display'] ?? []), 'is_string'));
        $display = $display !== [] ? $display : RecordChoices::displayFields($table);
        $options = ['table' => $table->name, 'display_fields' => $display, 'separator' => ' '];
        $query = static fn () => DynamicRecord::forTable($table)->newQuery();

        return Select::make($name)
            ->searchable()
            ->options(static fn (): array => RelationDisplay::options($query(), $options, 50))
            ->getSearchResultsUsing(static fn (string $search): array => RelationDisplay::options(RelationDisplay::search($query(), $options, $search), $options, 50));
    }

    private static function label(mixed $label): ?string
    {
        if (is_string($label) && $label !== '') {
            return $label;
        }

        return is_array($label) && $label !== [] ? (string) AppLocale::pick($label) : null;
    }
}
