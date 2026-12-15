<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\Filament\Resources\Processes\Concerns\SyncsProcessDocument;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Filament\Support\ProcessBlocks\FormPart;
use App\Filament\Support\ProcessBlocks\ParamFields;
use App\Filament\Support\ProcessBlocks\StepFields;
use App\Filament\Support\ProcessBlocks\StepPlace;
use App\Filament\Support\ProcessBlocks\TriggerFields;
use App\Processes\Forms\ProcessDocumentForm;
use App\Processes\ProcessFormat;
use Closure;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Formular „Ablauf“ eines Prozesses (B-142 P5.3a, PROCESSES.md §12, ARCHITECTURE Nr. 99) als zweiter Weg neben dem
 * JSON, nach dem Muster der Läufe (RunStepsForm, Nr. 84): Parameter → Auslöser → Schritte in freier Reihenfolge und
 * Verschachtelung, aus den Bausteinen je Blockart (ProcessBlocks). Jede Änderung schreibt das JSON neu
 * (SyncsProcessDocument); gespeichert wird nur das JSON. Was das Formular nicht darstellt, sperrt nur den Schritt bzw.
 * den Teil.
 */
final class ProcessStepsForm
{
    public static function section(): Section
    {
        $host = new ProcessBlockHost;

        return Section::make(__('processes.ui.flow_form.title'))
            ->description(__('processes.ui.flow_form.description'))
            ->collapsible()
            ->collapsed()
            ->visible(static fn (mixed $livewire): bool => is_object($livewire) && in_array(SyncsProcessDocument::class, class_uses_recursive($livewire), true))
            ->extraAttributes(['data-flow-form-section' => true])
            ->schema([
                Callout::make(__('processes.ui.flow_form.locked'))
                    ->warning()
                    ->visible(static fn (Get $get): bool => (bool) $get('flow_locked')),
                Group::make()
                    ->statePath('flow')
                    ->disabled(static fn (Get $get): bool => (bool) $get('../flow_locked'))
                    ->schema([
                        self::part('params', 'heroicon-o-adjustments-horizontal', static fn (Get $get): string => self::paramsSummary($get), [
                            Callout::make(__('processes.ui.flow_form.part_locked'))->warning()->visible(static fn (Get $get): bool => (bool) $get('params_locked')),
                            Text::make(__('processes.ui.flow_form.params_help'))->color('gray'),
                            ParamFields::make($host)->disabled(static fn (Get $get): bool => (bool) $get('params_locked')),
                        ]),
                        self::part('trigger', 'heroicon-o-bolt', static fn (Get $get, mixed $livewire): string => self::triggerSummary($host, $get, $livewire), [
                            Callout::make(__('processes.ui.flow_form.part_locked'))->warning()->visible(static fn (Get $get): bool => (bool) $get('trigger_locked')),
                            TriggerFields::make($host)->disabled(static fn (Get $get): bool => (bool) $get('trigger_locked')),
                        ]),
                        self::part('steps', 'heroicon-o-queue-list', static fn (Get $get): string => trans_choice('processes.ui.run_form.summary.steps', count(array_filter((array) $get('steps'), 'is_array'))), [
                            Text::make(__('processes.ui.flow_form.steps_help'))->color('gray'),
                            StepFields::repeater('steps', $host, self::place()),
                        ]),
                    ]),
            ]);
    }

    /** Arten je Stelle, wie der Prüfer sie erlaubt (ProcessDocumentForm::types()). */
    public static function place(): StepPlace
    {
        $each = new StepPlace(ProcessDocumentForm::types(each: true));
        $repeat = new StepPlace(ProcessDocumentForm::types(repeat: true));

        return new StepPlace(ProcessDocumentForm::types(), each: static fn (): StepPlace => $each, repeat: static fn (): StepPlace => $repeat);
    }

    /**
     * @param  Closure  $summary  Kurzangabe aus dem Zustand (Get, Livewire)
     * @param  list<Component>  $schema
     */
    private static function part(string $key, string $icon, Closure $summary, array $schema): Section
    {
        return FormPart::make(__('processes.ui.flow_form.'.$key), $icon, $summary, $schema, ['data-flow-form-part' => $key]);
    }

    private static function paramsSummary(Get $get): string
    {
        if ($get('params_locked')) {
            return (string) __('processes.ui.flow_form.summary.json_only');
        }

        $names = array_values(array_filter(array_map(static fn (mixed $row): string => is_array($row) ? trim((string) ($row['name'] ?? '')) : '', (array) $get('params')), 'filled'));

        return $names === [] ? (string) __('processes.ui.run_form.summary.params_none') : implode(', ', $names);
    }

    private static function triggerSummary(ProcessBlockHost $host, Get $get, mixed $livewire): string
    {
        if ($get('trigger_locked')) {
            return (string) __('processes.ui.flow_form.summary.json_only');
        }

        if ($get('trigger.on') !== ProcessFormat::ON_RECORD) {
            return (string) __('processes.ui.flow_form.trigger_kinds.manual');
        }

        $table = BlockTables::appTable($host->appId($livewire), $get('trigger.table'));
        $events = array_map(static fn (string $event): string => (string) __('processes.ui.flow_form.trigger_event_options.'.$event), array_values(array_intersect(ProcessFormat::TRIGGER_EVENTS, (array) $get('trigger.events'))));

        return implode(' · ', array_filter([(string) ($table->label ?? __('processes.ui.run_form.summary.select_none')), $events === [] ? (string) __('processes.ui.flow_form.summary.by_rule') : implode(', ', $events)], 'filled'));
    }
}
