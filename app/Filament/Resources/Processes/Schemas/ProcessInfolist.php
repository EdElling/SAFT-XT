<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\Filament\Resources\ProcessDefinitions\Schemas\ApprovalProblemSection;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionInfolist;
use App\Models\ProcessDefinition;
use App\Processes\Diagram\FlowDiagram;
use App\Processes\ProcessSummary;
use App\Processes\ProcessTriggers;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/** Ansicht eines Prozesses für Personen, die ihn starten: Beschreibung und Zusammenfassung der freigegebenen Version. */
class ProcessInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            ApprovalProblemSection::make(),
            Section::make(__('processes.flow.model'))->columns(2)->schema([
                TextEntry::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName()),
                TextEntry::make('app.name')->label(__('apps.app')),
                TextEntry::make('description')->label(__('processes.ui.fields.description'))
                    ->state(static fn (ProcessDefinition $record): ?string => $record->getTranslation('description', app()->getLocale()) ?: null)
                    ->placeholder('–')->columnSpanFull(),
                IconEntry::make('is_active')->label(__('processes.ui.fields.is_active'))->boolean(),
                TextEntry::make('current_version')->label(__('processes.ui.fields.approved_version'))->placeholder('–'),
                // Zeitplan (B-142 P3.4a): geplante Aufgaben „Prozess starten“, nur bei Prozessen, die von Hand starten.
                TextEntry::make('schedule')->label(__('processes.ui.fields.schedule'))
                    ->state(static fn (ProcessDefinition $record): array => ProcessDefinitionInfolist::schedule($record))
                    ->listWithLineBreaks()
                    ->placeholder(__('processes.ui.schedule.none'))
                    ->visible(static fn (ProcessDefinition $record): bool => ProcessTriggers::table($record->currentVersion()?->document() ?? []) === null)
                    ->columnSpanFull(),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (ProcessDefinition $record): array => [
                    'lines' => app(ProcessSummary::class)->lines($record->currentVersion()?->document() ?? []),
                ]),
            ]),
            Section::make(__('processes.diagram.title'))->description(__('processes.diagram.help'))->collapsible()->collapsed()
                ->extraAttributes(['data-flow-section' => true])
                ->schema([
                    View::make('filament.processes.diagram')->viewData(static fn (ProcessDefinition $record): array => ['diagram' => app(FlowDiagram::class)->forDocument($record->currentVersion()?->document() ?? [])]),
                ]),
        ]);
    }
}
