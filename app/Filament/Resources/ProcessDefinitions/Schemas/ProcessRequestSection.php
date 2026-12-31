<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessDefinition;
use App\Support\AppLocale;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

/**
 * Abschnitt „Herkunft und Antrag“ eines persönlichen Laufs (B-051 P6a.1b, ARCHITECTURE Nr. 65, 66): aus welchem Lauf des
 * Assistenten er gespeichert wurde und der Stand des Antrags „für alle“ mit Notiz, Entscheidung und Kopie.
 */
final class ProcessRequestSection
{
    public static function make(): Section
    {
        return Section::make(__('processes.ui.request.section'))->columns(2)
            ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && ($record->source_instance_id !== null || $record->request_status !== null || $record->savedFromGoneInstanceAt() !== null))
            ->schema([
                TextEntry::make('source_instance')->label(__('processes.ui.save.source'))->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && $record->source_instance_id !== null)
                    ->state(static fn (ProcessDefinition $record): string => __('processes.ui.save.source_text', [
                        'name' => $record->sourceInstance?->displayName() ?? '–',
                        'date' => AppLocale::dateTime($record->sourceInstance?->started_at) ?? '–',
                    ]))
                    ->url(static fn (ProcessDefinition $record): ?string => $record->sourceInstance !== null && (auth()->user()?->can('view', $record->sourceInstance) ?? false)
                        ? ProcessInstanceResource::getUrl('view', ['record' => $record->sourceInstance]) : null),
                TextEntry::make('source_gone')->label(__('processes.ui.save.source'))->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => $record?->savedFromGoneInstanceAt() !== null)
                    ->state(static fn (ProcessDefinition $record): string => __('processes.ui.save.source_gone', ['date' => AppLocale::dateTime($record->savedFromGoneInstanceAt()) ?? '–'])),
                TextEntry::make('request_status')->label(__('processes.ui.request.status'))
                    ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && $record->request_status !== null)
                    ->badge()
                    ->color(static fn (ProcessDefinition $record): string => match ($record->request_status) {
                        ProcessDefinition::REQUEST_OPEN => 'warning',
                        ProcessDefinition::REQUEST_ACCEPTED => 'success',
                        ProcessDefinition::REQUEST_DECLINED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(static fn (string $state): string => __('processes.ui.request.states.'.$state)),
                TextEntry::make('requested_at')->label(__('processes.ui.request.requested'))
                    ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && $record->request_status !== null)
                    ->state(static fn (ProcessDefinition $record): string => __('processes.ui.request.requested_text', [
                        'date' => AppLocale::dateTime($record->requested_at) ?? '–',
                        'version' => $record->request_version ?? '–',
                    ])),
                TextEntry::make('request_note')->label(__('processes.ui.request.note'))->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => filled($record?->request_note)),
                TextEntry::make('request_decided')->label(__('processes.ui.request.decided'))
                    ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && $record->request_decided_at !== null)
                    ->state(static fn (ProcessDefinition $record): string => __('processes.ui.request.decided_text', [
                        'date' => AppLocale::dateTime($record->request_decided_at) ?? '–',
                        'user' => $record->requestDecider->name ?? '–',
                    ])),
                TextEntry::make('request_result')->label(__('processes.ui.request.result'))
                    ->visible(static fn (?ProcessDefinition $record): bool => $record !== null && $record->requestResult !== null)
                    ->state(static fn (ProcessDefinition $record): string => $record->requestResult?->displayName() ?? '–')
                    ->url(static fn (ProcessDefinition $record): ?string => $record->requestResult !== null && (auth()->user()?->can('view', $record->requestResult) ?? false)
                        ? ProcessDefinitionResource::getUrl('view', ['record' => $record->requestResult]) : null),
                TextEntry::make('request_reply')->label(__('processes.ui.request.reply'))->columnSpanFull()
                    ->visible(static fn (?ProcessDefinition $record): bool => filled($record?->request_reply)),
            ]);
    }
}
