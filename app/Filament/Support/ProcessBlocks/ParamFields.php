<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use App\Processes\ProcessFormat;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Baustein „Parameter“ (`params`, B-261, Nr. 84): Name, Art, Bezeichnung je Sprache, Vorgabe als Formel und Pflicht;
 * bei der Art „Datensatz“ stattdessen Tabelle und Anzeigefelder (er wird immer gewählt und hat keine Vorgabe), bei
 * „Person“ keine Vorgabe, bei „Text“ eine Auswahlliste (B-272 W1).
 */
final class ParamFields
{
    public static function make(RunHost $host, string $name = 'params'): Repeater
    {
        $record = static fn (Get $get): bool => $get('type') === ProcessFormat::RECORD_PARAM;
        $noDefault = static fn (Get $get): bool => in_array($get('type'), [ProcessFormat::RECORD_PARAM, ProcessFormat::PERSON_PARAM], true);
        $text = static fn (Get $get): bool => $get('type') === ProcessFormat::TEXT;

        return Repeater::make($name)
            ->hiddenLabel()
            ->addActionLabel($host->text('add_param'))
            ->itemLabel(static fn (array $state): string => filled($state['name'] ?? null) ? 'param('.$state['name'].')' : $host->text('new_param'))
            // Anfangs eingeklappt (Nutzerentscheid 12.12.2026); ein eben hinzugefügter, noch leerer Eintrag bleibt offen.
            ->collapsed(static fn (?Schema $item): bool => filled($item?->getRawState()['name'] ?? null))
            ->reorderable()
            ->defaultItems(0)
            ->live()
            ->afterStateUpdated($host->sync())
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->label($host->text('param_name'))
                        ->helperText($host->text('param_name_help'))
                        ->maxLength(64)
                        ->live(onBlur: true)
                        ->afterStateUpdated($host->sync()),
                    Select::make('type')
                        ->label($host->text('param_type'))
                        ->options(collect(ProcessFormat::PARAM_TYPES)->mapWithKeys(static fn (string $type): array => [$type => $host->text('param_types.'.$type)])->all())
                        ->default('date')
                        ->selectablePlaceholder(false)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    Select::make('table')
                        ->label($host->text('param_table'))
                        ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                        ->searchable()
                        ->visible($record)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    Select::make('display')
                        ->label($host->text('param_display'))
                        ->multiple()
                        ->options(static fn (Get $get): array => BlockTables::fieldOptions(BlockTables::table($get('table'))))
                        ->visible($record)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    // Auswahlliste eines Texts (B-236, B-272 W1): feste Werte oder die Optionen eines Auswahlfelds.
                    TagsInput::make('options')
                        ->label($host->text('param_options'))
                        ->helperText($host->text('param_options_help'))
                        ->visible($text)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    Grid::make(2)->schema([
                        Select::make('options_table')
                            ->label($host->text('param_options_table'))
                            ->options(static fn (mixed $livewire): array => $host->tables($livewire))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated($host->sync()),
                        Select::make('options_field')
                            ->label($host->text('param_options_field'))
                            ->options(static fn (Get $get): array => self::selectFields($get('options_table')))
                            ->live()
                            ->afterStateUpdated($host->sync()),
                    ])->visible(static fn (Get $get): bool => $text($get) && array_filter((array) $get('options')) === []),
                    FormulaEditor::make('default')
                        ->label($host->text('param_default'))
                        ->rows(1)
                        ->hidden($noDefault)
                        ->context(static fn (Get $get, mixed $livewire): ?FormulaContext => $host->defaultContext($livewire, (string) $get('name'), (string) $get('type')))
                        ->live(debounce: ValuesFields::DEBOUNCE_MS)
                        ->afterStateUpdated($host->sync()),
                    Toggle::make('required')
                        ->label($host->text('param_required'))
                        ->inline(false)
                        ->hidden($record)
                        ->live()
                        ->afterStateUpdated($host->sync()),
                ]),
                TranslatableInputs::make('label', $host->text('param_label'), maxLength: 120, configure: static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())),
            ]);
    }

    /** @return array<string, string> Auswahlfelder der Tabelle: Name => Bezeichnung */
    private static function selectFields(mixed $table): array
    {
        $table = BlockTables::table(is_string($table) ? $table : null);

        return $table === null ? [] : $table->fields
            ->filter(static fn (CustomField $field): bool => $field->is_active && $field->valueType() === FieldType::Select)
            ->mapWithKeys(static fn (CustomField $field): array => [(string) $field->name => (string) ($field->label ?: $field->name)])
            ->all();
    }
}
