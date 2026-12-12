<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Models\ProcessDefinition;
use App\Processes\ProcessTriggers;
use App\Support\Translations;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;

/**
 * Baustein „Prozess starten“ (`process.start`, B-142 P3.2, Nr. 87): Auswahl unter den freigegebenen Prozessen der App,
 * die für einen Datensatz der Grundtabelle laufen, und je Parameter des Prozesses eine Formel über dem Datensatz.
 */
final class StartFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function make(BlockHost $host, Closure $visible): Group
    {
        return Group::make([
            Select::make('process')
                ->label($host->text('start_process'))
                ->helperText($host->text('start_process_help'))
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = self::processes($host, $livewire)->mapWithKeys(static fn (ProcessDefinition $p): array => [(string) $p->key => $p->displayName()])->all();

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->live()
                ->afterStateUpdated($host->sync()),
            Repeater::make('params')
                ->label($host->text('start_params'))
                ->addActionLabel($host->text('start_add_param'))
                ->defaultItems(0)
                ->columns(2)
                ->live()
                ->afterStateUpdated($host->sync())
                ->visible(static fn (Get $get, mixed $livewire): bool => self::params($host, $livewire, $get('process')) !== [] || array_filter((array) $get('params')) !== [])
                ->schema([
                    Select::make('field')
                        ->label($host->text('start_param'))
                        ->options(static function (?string $state, Get $get, mixed $livewire) use ($host): array {
                            $options = self::params($host, $livewire, $get('../../process'));

                            return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                        })
                        ->live()
                        ->afterStateUpdated($host->sync()),
                    FormulaEditor::make('formula')
                        ->label($host->text('formula'))
                        ->rows(1)
                        ->context(static fn (mixed $livewire): ?FormulaContext => $host->valueContext($livewire, null))
                        ->live(debounce: ValuesFields::DEBOUNCE_MS)
                        ->afterStateUpdated($host->sync()),
                ]),
            Text::make($host->text('start_help'))->color('gray'),
        ])->visible($visible);
    }

    /** @return Collection<int, ProcessDefinition> freigegebene Prozesse der App für die Grundtabelle */
    private static function processes(BlockHost $host, mixed $livewire): Collection
    {
        $appId = $host->appId($livewire);
        $base = $host->base($livewire);

        if ($appId === null || $base === null) {
            return collect();
        }

        return ProcessDefinition::query()->processes()->where('app_id', $appId)->whereNull('owner_id')->whereNotNull('current_version')->orderBy('key')->get()
            ->filter(static fn (ProcessDefinition $p): bool => ProcessTriggers::table($p->currentVersion()?->document() ?? []) === $base->name)->values();
    }

    /** @return array<string, string> Parameter des gewählten Prozesses: Name => Bezeichnung */
    private static function params(BlockHost $host, mixed $livewire, mixed $key): array
    {
        $process = is_string($key) ? self::processes($host, $livewire)->firstWhere('key', $key) : null;
        $params = [];

        foreach ((array) ($process?->currentVersion()?->document()['params'] ?? []) as $param) {
            if (is_array($param) && is_string($param['name'] ?? null)) {
                $params[$param['name']] = Translations::pick(is_array($param['label'] ?? null) || is_string($param['label'] ?? null) ? $param['label'] : null, $param['name']);
            }
        }

        return $params;
    }
}
