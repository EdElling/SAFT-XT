<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Ai\RecordChoices;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\RelationDisplay;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Processes\ParamOptions;
use App\Processes\PersonChoices;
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
 * ist eine Auswahl mit Suche aus den Datensätzen seiner Tabelle, die die Person sieht; eine „Person“ eine Auswahl unter
 * den Mitgliedern der App, die die Datensätze lesen; ein Text mit Auswahlliste eine Auswahl (ParamOptions, B-272 W1).
 */
final class ParamInputs
{
    /**
     * @param  list<array<string, mixed>>  $specs
     * @param  int|null  $appId  App der Definition, für die Parameterart „Person“ (B-272 W1)
     * @param  list<int|string>  $keys  Datensätze des Starts bzw. der Aufgabe, die eine gewählte Person lesen muss
     * @return list<Field>
     */
    public static function fields(array $specs, ?int $appId = null, ?CustomTable $table = null, array $keys = []): array
    {
        return array_map(static function (array $spec) use ($appId, $table, $keys): Field {
            $name = (string) $spec['name'];
            $label = self::label($spec['label'] ?? null) ?? $name;
            $required = (bool) ($spec['required'] ?? false);
            $choices = ParamOptions::choices($spec);

            return match (true) {
                ($spec['type'] ?? null) === 'date' => DatePicker::make($name)->label($label)->required($required),
                ($spec['type'] ?? null) === 'number' => TextInput::make($name)->label($label)->numeric()->required($required),
                ($spec['type'] ?? null) === 'boolean' => Toggle::make($name)->label($label),
                ($spec['type'] ?? null) === ProcessFormat::RECORD_PARAM => self::recordSelect($spec)->label($label)->required(),
                ($spec['type'] ?? null) === ProcessFormat::PERSON_PARAM => self::personSelect($name, $appId, $table, $keys)->label($label)->required($required),
                $choices !== null => Select::make($name)->label($label)->options($choices)->in(array_map('strval', array_keys($choices)))->required($required),
                default => TextInput::make($name)->label($label)->maxLength(255)->required($required),
            };
        }, $specs);
    }

    /**
     * Auswahl einer Person (B-272 W1): aktive Mitglieder der App, die die Datensätze lesen (PersonChoices), mit Suche
     * im Namen. Der Start prüft dasselbe noch einmal.
     *
     * @param  list<int|string>  $keys
     */
    private static function personSelect(string $name, ?int $appId, ?CustomTable $table, array $keys): Select
    {
        if ($appId === null) {
            return Select::make($name)->options([]);
        }

        $choices = static fn (string $search = ''): array => app(PersonChoices::class)->options($appId, $table, $keys, $search);

        return Select::make($name)
            ->searchable()
            ->options(static fn (): array => $choices())
            ->getSearchResultsUsing(static fn (string $search): array => $choices($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => User::query()->find((int) $value)?->name)
            ->helperText(__($table === null ? 'processes.ui.person_help' : 'processes.ui.person_help_record'));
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
