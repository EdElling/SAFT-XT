<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Models\ProcessDefinition;
use App\Processes\ProcessSummary;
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
            Section::make(__('processes.ui.sections.definition'))->columns(2)->schema([
                TextEntry::make('name')->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName()),
                TextEntry::make('app.name')->label(__('apps.app')),
                TextEntry::make('description')->label(__('processes.ui.fields.description'))
                    ->state(static fn (ProcessDefinition $record): ?string => $record->getTranslation('description', app()->getLocale()) ?: null)
                    ->placeholder('–')->columnSpanFull(),
                TextEntry::make('owner.name')->label(__('processes.ui.fields.owner'))
                    ->visible(static fn (ProcessDefinition $record): bool => $record->isPersonal()),
                IconEntry::make('is_active')->label(__('processes.ui.fields.is_active'))->boolean(),
                TextEntry::make('current_version')->label(__('processes.ui.fields.approved_version'))->placeholder('–'),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (ProcessDefinition $record): array => [
                    'lines' => app(ProcessSummary::class)->lines($record->currentVersion()?->document() ?? []),
                ]),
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
}
