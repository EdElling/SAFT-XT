<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Filament\Resources\ProcessDefinitions\Concerns\SyncsRunDocument;
use App\Filament\Support\ProcessBlocks\FormPart;
use App\Filament\Support\ProcessBlocks\ParamFields;
use App\Filament\Support\ProcessBlocks\PreviewFields;
use App\Filament\Support\ProcessBlocks\SelectFields;
use App\Filament\Support\ProcessBlocks\StepFields;
use App\Filament\Support\ProcessBlocks\StepPlace;
use App\Processes\Forms\RunDocumentForm;
use App\Processes\ProcessFormat;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Formular „Ablauf“ eines Laufs (B-261, PROCESSES.md §12, ARCHITECTURE Nr. 84) als zweiter Weg neben dem JSON, für alle
 * und für persönliche Läufe: Parameter → Zuerst → Auswahl → Vorschau → je Treffer ändern, anlegen, löschen,
 * benachrichtigen, E-Mail, Dateien, optional unter einer Bedingung. „Zuerst“ (B-142 P4.2) läuft einmal vor der Auswahl
 * (Auswertung, E-Mail, Nachricht, Aufgabe, Datei); ohne Auswahl entfallen Vorschau und „Je Treffer“. Zusammengesetzt aus den Bausteinen je Blockart (ProcessBlocks), die auch die Regeln
 * nutzen und die der Blockeditor (P5) weiterverwendet. Jede Änderung schreibt das JSON neu (SyncsRunDocument);
 * gespeichert wird nur das JSON.
 */
final class RunStepsForm
{
    public static function section(): Section
    {
        $host = new RunBlockHost;
        $first = new RunBlockHost(first: true);
        $selected = static fn (Get $get): bool => (bool) ($get('select.enabled') ?? true);

        return Section::make(__('processes.ui.run_form.title'))
            ->description(__('processes.ui.run_form.description'))
            // Eingeklappt wie bei den Regeln (Nutzerentscheid 12.12.2026): Assistent, Prüfung und Zusammenfassung vorn.
            ->collapsible()
            ->collapsed()
            ->visible(static fn (mixed $livewire): bool => is_object($livewire) && in_array(SyncsRunDocument::class, class_uses_recursive($livewire), true))
            ->extraAttributes(['data-run-form-section' => true])
            ->schema([
                Callout::make(__('processes.ui.run_form.locked'))
                    ->warning()
                    ->visible(static fn (Get $get): bool => (bool) $get('run_locked')),
                Group::make()
                    ->statePath('run')
                    ->disabled(static fn (Get $get): bool => (bool) $get('../run_locked'))
                    ->schema([
                        // Je Teil ein eigener, eingeklappter Abschnitt mit Kurzangabe (Nutzerentscheid 12.12.2026): Der
                        // Aufbau des Laufs bleibt auf einen Blick sichtbar, geöffnet wird nur, woran man arbeitet.
                        self::part('params', 'heroicon-o-adjustments-horizontal', static fn (Get $get): string => self::paramsSummary((array) $get('params')), [
                            Text::make(__('processes.ui.run_form.params_help'))->color('gray'),
                            ParamFields::make($host),
                        ]),
                        // „Zuerst“ (B-142 P4.2, Nr. 92): einmal vor der Auswahl, etwa eine Auswertung für eine E-Mail.
                        self::part('first', 'heroicon-o-play', static fn (Get $get): string => trans_choice('processes.ui.run_form.summary.steps', count(array_filter((array) $get('first'), 'is_array'))), [
                            Text::make(__('processes.ui.run_form.first_help'))->color('gray'),
                            StepFields::repeater('first', $first, new StepPlace(RunDocumentForm::first()->types(), branch: static fn (): StepPlace => new StepPlace(RunDocumentForm::firstCommands()->types()))),
                        ]),
                        self::part('selection', 'heroicon-o-funnel', static fn (Get $get, mixed $livewire): string => self::selectionSummary($host, (array) $get('select'), $livewire), [
                            SelectFields::make($host),
                        ]),
                        self::part('preview', 'heroicon-o-eye', static fn (Get $get): string => ($get('preview.enabled') ?? false)
                            ? trans_choice('processes.ui.run_form.summary.preview_on', count((array) $get('preview.show')))
                            : __('processes.ui.run_form.summary.preview_off'), [
                                PreviewFields::make($host),
                            ])->visible($selected),
                        self::part('each', 'heroicon-o-arrow-path', static fn (Get $get): string => trans_choice('processes.ui.run_form.summary.steps', count(array_filter((array) $get('steps'), 'is_array'))), [
                            StepFields::repeater('steps', $host, new StepPlace(RunDocumentForm::each()->types())),
                            Group::make()->statePath('each')->schema([
                                Hidden::make('id'),
                                Grid::make(2)->schema([
                                    Select::make('on_error')
                                        ->label(__('processes.ui.run_form.on_error'))
                                        ->placeholder(__('processes.ui.run_form.on_error_options.continue'))
                                        ->options(collect(ProcessFormat::ON_ERROR)->mapWithKeys(static fn (string $o): array => [$o => __('processes.ui.run_form.on_error_options.'.$o)])->all())
                                        ->live()
                                        ->afterStateUpdated($host->sync()),
                                    TextInput::make('as')
                                        ->label(__('processes.ui.run_form.each_as'))
                                        ->helperText(__('processes.ui.run_form.each_as_help'))
                                        ->maxLength(64)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated($host->sync()),
                                ]),
                            ]),
                        ])->visible($selected),
                    ]),
            ]);
    }

    /**
     * Teil des Ablaufs als eigener, eingeklappter Abschnitt (FormPart).
     *
     * @param  Closure  $summary  Kurzangabe aus dem Zustand (Get, Livewire)
     * @param  list<Component>  $schema
     */
    private static function part(string $key, string $icon, Closure $summary, array $schema): Section
    {
        return FormPart::make(__('processes.ui.run_form.'.$key), $icon, $summary, $schema, ['data-run-form-part' => $key]);
    }

    /** @param  array<mixed>  $params */
    private static function paramsSummary(array $params): string
    {
        $names = array_values(array_filter(array_map(static fn (mixed $row): string => is_array($row) ? trim((string) ($row['name'] ?? '')) : '', $params), 'filled'));

        return $names === [] ? (string) __('processes.ui.run_form.summary.params_none') : implode(', ', $names);
    }

    /** @param  array<mixed>  $select */
    private static function selectionSummary(RunBlockHost $host, array $select, mixed $livewire): string
    {
        if (($select['enabled'] ?? true) === false) {
            return (string) __('processes.ui.run_form.summary.select_off');
        }

        $table = $host->base($livewire);

        if ($table === null) {
            return (string) __('processes.ui.run_form.summary.select_none');
        }

        return $table->label.' · '.__(filled($select['where'] ?? null) ? 'processes.ui.run_form.summary.filtered' : 'processes.ui.run_form.summary.all');
    }
}
