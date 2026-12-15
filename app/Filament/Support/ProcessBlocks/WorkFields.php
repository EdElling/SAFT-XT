<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Export\ExportFormat;
use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Models\CustomTable;
use App\Processes\Forms\WorkStartPart;
use App\Processes\ProcessFormat;
use App\Processes\WorkParams;
use App\Work\DescribesParameters;
use App\Work\WorkRegistry;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Bausteine „Daten exportieren“, „Daten importieren“ und „Arbeit starten“ (`export.start`, `import.start`,
 * `work.start`, B-142 P4.3, Nr. 93) unter „Zuerst“: die Angaben der Arbeit, darunter für alle drei „Auf das Ende
 * warten“, der Name des Ergebnisses (`@name.done`, `@name.status`, `@name.count`, `@name.file`) und was bei einem
 * Fehlschlag geschieht. Ein Wert, den die Stelle nicht anbietet (aus dem JSON), bleibt wählbar.
 */
final class WorkFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function export(RunHost $host, Closure $visible): Group
    {
        $table = static fn (Get $get, mixed $livewire): ?CustomTable => BlockTables::appTable($host->appId($livewire), $get('table'));

        return Group::make([
            Grid::make(3)->schema([
                self::table($host, 'export_table', static fn (CustomTable $t): bool => (bool) $t->export_enabled)->columnSpan(2),
                Select::make('format')
                    ->label($host->text('export_format'))
                    ->options(collect(ExportFormat::cases())->mapWithKeys(static fn (ExportFormat $f): array => [$f->value => $f->label()])->all())
                    ->default(ExportFormat::Xlsx->value)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated($host->sync()),
            ]),
            FormulaEditor::make('where')
                ->label($host->text('export_where'))
                ->helperText($host->text('export_where_help'))
                ->rows(2)
                ->context(static fn (Get $get, mixed $livewire, Component $component): ?FormulaContext => $host->tableSelectionContext($livewire, $table($get, $livewire), $component))
                ->live(debounce: ValuesFields::DEBOUNCE_MS)
                ->afterStateUpdated($host->sync()),
            Select::make('fields')
                ->label($host->text('export_fields'))
                ->helperText($host->text('export_fields_help'))
                ->multiple()
                ->options(static fn (Get $get, mixed $livewire): array => BlockTables::fieldOptions($table($get, $livewire)))
                ->live()
                ->afterStateUpdated($host->sync()),
            ...self::common($host, 'export'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function import(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            self::table($host, 'import_table', static fn (CustomTable $t): bool => (bool) $t->import_enabled),
            Grid::make(2)->schema([
                Hidden::make('from_table'),
                Select::make('from_record')
                    ->label($host->text('import_from_record'))
                    ->helperText($host->text('import_from_record_help'))
                    ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                        $options = $host->recordTargets($livewire, $component);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                    })
                    ->required()
                    ->live()
                    ->afterStateUpdated(static function (?string $state, Set $set, mixed $livewire, Component $component) use ($host): void {
                        $set('from_table', $host->recordTable($livewire, $state, $component));
                        $host->sync()($livewire);
                    }),
                FileFields::field($host, 'from_field', 'from_table'),
                TextInput::make('from_name')
                    ->label($host->text('file_name'))
                    ->helperText($host->text('import_from_name_help'))
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            ...self::common($host, 'import'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function work(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Select::make('work')
                ->label($host->text('work_type'))
                ->helperText($host->text('work_type_help'))
                ->options(static function (?string $state): array {
                    $registry = app(WorkRegistry::class);
                    $options = collect($registry->startable())->map(static fn (DescribesParameters $type): string => $registry->labelOf($type))->all();

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->required()
                ->live()
                ->afterStateUpdated($host->sync()),
            Group::make(static fn (Get $get): array => self::params($host, (string) $get('work')))->statePath('params'),
            ...self::common($host, 'work'),
        ])->visible($visible);
    }

    /**
     * Ein Eingabefeld je Parameter der Art: Text und Zahl als fester Wert (oder `@name`, `param(x)`), Datum und Ja/Nein
     * als Formel; eine Auswahl, wenn das Schema Werte vorgibt.
     *
     * @return list<Component>
     */
    private static function params(RunHost $host, string $key): array
    {
        $type = app(WorkRegistry::class)->startable()[$key] ?? null;

        if (! $type instanceof DescribesParameters) {
            return [];
        }

        $specs = WorkParams::specs($type);

        if ($specs === []) {
            return [Text::make($host->text('work_params_none'))->color('gray')];
        }

        return array_map(static function (array $spec) use ($host): Component {
            $label = $spec['label'].($spec['required'] ? ' *' : '');
            $help = $host->text('work_param_help.'.(in_array($spec['type'], ['date', 'boolean', 'number'], true) ? $spec['type'] : ProcessFormat::TEXT));

            if (isset($spec['enum'])) {
                return Select::make($spec['name'])
                    ->label($label)
                    ->options(collect($spec['enum'])->mapWithKeys(static fn (mixed $v): array => [(string) $v => (string) $v])->all())
                    ->live()
                    ->afterStateUpdated($host->sync());
            }

            return TextInput::make($spec['name'])
                ->label($label)
                ->helperText($help)
                ->placeholder(array_key_exists('default', $spec) && is_scalar($spec['default']) ? WorkStartPart::formula((string) $spec['default'], $spec['type']) : null)
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync());
        }, $specs);
    }

    /**
     * Tabelle der App, auf die der Baustein passt (Export bzw. Import in den Stammdaten freigegeben).
     *
     * @param  Closure(CustomTable): bool  $filter
     */
    private static function table(RunHost $host, string $label, Closure $filter): Select
    {
        return Select::make('table')
            ->label($host->text($label))
            ->helperText($host->text($label.'_help'))
            ->options(static function (?string $state, mixed $livewire) use ($host, $filter): array {
                $appId = $host->appId($livewire);
                $options = $appId === null ? [] : BlockTables::designerTables($appId)->filter($filter)
                    ->filter(static fn (CustomTable $t): bool => isset($host->tables($livewire)[$t->name]))
                    ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();

                return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
            })
            ->searchable()
            ->required()
            ->live()
            ->afterStateUpdated($host->sync());
    }

    /** @return list<Component> „Auf das Ende warten“, Name des Ergebnisses, bei einem Fehlschlag */
    private static function common(RunHost $host, string $kind): array
    {
        return [
            Toggle::make('wait')
                ->label($host->text('work_wait'))
                ->helperText($host->text('work_wait_help'))
                ->default(true)
                ->live()
                ->afterStateUpdated($host->sync()),
            TextInput::make('as')
                ->label($host->text('work_as'))
                ->helperText($host->text($kind === 'export' ? 'work_as_help_export' : 'work_as_help'))
                ->maxLength(64)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            Radio::make('on_error')
                ->label($host->text('work_on_error'))
                ->options(collect(ProcessFormat::WORK_ON_ERROR)->mapWithKeys(static fn (string $o): array => [$o => $host->text('work_on_error_options.'.$o)])->all())
                ->default(ProcessFormat::WORK_ON_ERROR[0])
                ->inline()
                ->visible(static fn (Get $get): bool => (bool) $get('wait'))
                ->live()
                ->afterStateUpdated($host->sync()),
        ];
    }
}
