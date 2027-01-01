<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Models\ProcessDefinition;
use App\Models\ScheduledTask;
use App\Processes\Diagram\FlowDiagram;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessSummary;
use App\Support\AppLocale;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/**
 * Ansicht eines Laufs für Personen, die ihn starten: Beschreibung und Zusammenfassung der freigegebenen Version; bei
 * einem persönlichen Lauf dazu, wem er gehört, und das JSON.
 */
class ProcessDefinitionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            // Prüf-Assistent für einen Antrag als Andockfenster (B-051 P6b.2b; Zustand in der Seite, ReviewsProcessRequest).
            View::make('filament.assistant.dock')
                ->visible(static fn (mixed $livewire): bool => is_object($livewire) && method_exists($livewire, 'assistantView'))
                ->viewData(static fn (mixed $livewire): array => ['assistant' => $livewire->assistantView()]),
            ApprovalProblemSection::make(),
            Section::make(__('processes.ui.sections.definition'))->columns(2)->schema([
                TextEntry::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName()),
                TextEntry::make('app.name')->label(__('apps.app')),
                TextEntry::make('description')->label(__('processes.ui.fields.description'))
                    ->state(static fn (ProcessDefinition $record): ?string => $record->getTranslation('description', app()->getLocale()) ?: null)
                    ->placeholder('–')->columnSpanFull(),
                TextEntry::make('owner')->label(__('processes.ui.fields.owner'))
                    ->state(static fn (ProcessDefinition $record): string => $record->ownerName())
                    ->visible(static fn (ProcessDefinition $record): bool => $record->isPersonal()),
                IconEntry::make('is_active')->label(__('processes.ui.fields.is_active'))->boolean(),
                TextEntry::make('current_version')->label(__('processes.ui.fields.approved_version'))->placeholder('–'),
                // Zeitplan (B-142 P1b.1): Aufgaben „Prozess starten“ mit Intervall und nächstem Termin bzw. „ruht“.
                TextEntry::make('schedule')->label(__('processes.ui.fields.schedule'))
                    ->state(static fn (ProcessDefinition $record): array => self::schedule($record))
                    ->listWithLineBreaks()
                    ->placeholder(__('processes.ui.schedule.none'))
                    ->columnSpanFull(),
            ]),
            ProcessRequestSection::make(),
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
            // Persönlicher Lauf: das JSON für die Eigentümerin und für den Support der App (Entscheid 5 zu P1b.1).
            Section::make(__('processes.ui.sections.json'))->collapsed()
                ->visible(static fn (ProcessDefinition $record): bool => $record->isPersonal())
                ->schema([
                    Text::make(static fn (ProcessDefinition $record): string => ProcessDefinitionForm::versionsText($record))->color('gray'),
                    TextEntry::make('document')->hiddenLabel()->fontFamily(FontFamily::Mono)
                        ->state(static fn (ProcessDefinition $record): string => ProcessDefinitionForm::encode($record->latestVersion()?->document() ?? []))
                        ->extraAttributes(['style' => 'white-space: pre-wrap;', 'data-process-json' => true]),
                ]),
        ]);
    }

    /** @return list<string> Zeitplan einer Definition (auch Prozesse, B-142 P3.4a) */
    public static function schedule(ProcessDefinition $definition): array
    {
        return app(ProcessSchedule::class)->tasksOf($definition)->map(static fn (ScheduledTask $task): string => $task->is_active
            ? __('processes.ui.schedule.line', ['schedule' => $task->schedule()->describe(), 'next' => AppLocale::dateTime($task->next_run_at) ?? '–'])
            : __('processes.ui.schedule.line_paused', ['schedule' => $task->schedule()->describe()]))->all();
    }
}
