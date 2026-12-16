<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Tables;

use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\AppFilter;
use App\Filament\Support\ProcessGroupSelect;
use App\Filament\Support\RowIcons;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Support\AppLocale;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Liste „Läufe“: Name, aktiv, Versionen, letzte Instanz; Starten, Bearbeiten (verwalten), Löschen. */
class ProcessDefinitionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('key')
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('process_group'))
            ->recordUrl(static fn (ProcessDefinition $record): string => ProcessDefinitionResource::getUrl(
                auth()->user()?->can('update', $record) ? 'edit' : 'view',
                ['record' => $record],
            ))
            ->columns([
                TextColumn::make('name')
                    ->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName())
                    ->description(static fn (ProcessDefinition $record): string => $record->isPersonal()
                        ? __('processes.ui.personal.badge', ['user' => $record->owner->name ?? '–']).($record->hasOpenRequest() ? ' · '.__('processes.ui.request.open_badge') : '')
                        : (string) $record->key)
                    ->searchable(['key'])
                    ->wrap(),
                self::activeColumn(),
                TextColumn::make('current_version')
                    ->label(__('processes.ui.fields.approved_version'))
                    ->placeholder('–'),
                TextColumn::make('latest_version')
                    ->label(__('processes.ui.fields.latest_version'))
                    ->state(static fn (ProcessDefinition $record): string => self::latest($record))
                    ->toggleable(),
                TextColumn::make('last_instance')
                    ->label(__('processes.ui.fields.last_instance'))
                    ->badge()
                    // Eine abgelaufene, noch nicht abgebrochene Instanz sperrt nicht mehr (B-223): „Verfallen“ statt „Wartet“.
                    ->state(static fn (ProcessDefinition $record): ?string => self::lastInstance($record)?->displayStatus(true))
                    ->formatStateUsing(static fn (string $state): string => __('processes.status.'.$state))
                    ->color(static fn (string $state): string => self::color($state))
                    ->description(static function (ProcessDefinition $record): string {
                        $instance = self::lastInstance($record);

                        if ($instance === null) {
                            return '';
                        }

                        return trim((AppLocale::dateTime($instance->started_at) ?? '').($instance->isOpen() && ! $instance->expired() ? ' · '.($instance->user->name ?? '–') : ''));
                    })
                    ->url(static function (ProcessDefinition $record): ?string {
                        $instance = self::lastInstance($record);

                        return $instance !== null && (auth()->user()?->can('view', $instance) ?? false)
                            ? ProcessInstanceResource::getUrl('view', ['record' => $instance])
                            : null;
                    })
                    ->placeholder('–'),
                ProcessGroupSelect::column(),
                AppFilter::column(),
            ])
            ->filters([
                ProcessGroupSelect::filter(),
                TernaryFilter::make('personal')
                    ->label(__('processes.ui.personal.filter'))
                    ->trueLabel(__('processes.ui.personal.only'))
                    ->falseLabel(__('processes.ui.personal.shared'))
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereNotNull('owner_id'),
                        false: static fn (Builder $query): Builder => $query->whereNull('owner_id'),
                    ),
                // Anträge „für alle“ (Nr. 66) für die Verwaltung der App und die Eigentümerin.
                Filter::make('requests')
                    ->label(__('processes.ui.request.filter'))
                    ->query(static fn (Builder $query): Builder => $query->where('request_status', ProcessDefinition::REQUEST_OPEN)),
            ])
            ->recordActions(RowIcons::of([
                StartProcessAction::make()->iconButton(),
                EditAction::make()->iconButton()->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()->iconButton()->tooltip(__('filament-actions::delete.single.label')),
            ]));
    }

    /**
     * Spalte „Aktiv“ für Läufe und Regeln: Ist die Freigabe ungültig (B-225), ein Warnzeichen mit dem Grund im Tooltip
     * statt des einfachen Kreuzes.
     */
    public static function activeColumn(): IconColumn
    {
        return IconColumn::make('is_active')
            ->label(__('processes.ui.fields.is_active'))
            ->icon(static fn (ProcessDefinition $record): string => match (true) {
                $record->is_active => 'heroicon-o-check-circle',
                $record->approvalInvalid() => 'heroicon-o-exclamation-triangle',
                default => 'heroicon-o-x-circle',
            })
            ->color(static fn (ProcessDefinition $record): string => $record->is_active ? 'success' : 'danger')
            ->tooltip(static fn (ProcessDefinition $record): ?string => $record->approvalInvalid()
                ? __('processes.ui.approval_invalid.badge').': '.__('processes.approval.'.$record->approval_problem)
                : null);
    }

    /** Farbe eines Zustands der Instanz (Liste, Instanzseite). */
    public static function color(string $status): string
    {
        return match ($status) {
            ProcessInstance::DONE => 'success',
            ProcessInstance::FAILED => 'danger',
            ProcessInstance::RUNNING => 'info',
            ProcessInstance::WAITING, ProcessInstance::PAUSED => 'warning',
            // Wartepunkt auf Zeit (B-142 P3.1): nichts zu tun, läuft von selbst weiter.
            ProcessInstance::WAITING_TIME, ProcessInstance::WAITING_RECORD, ProcessInstance::WAITING_TASK, ProcessInstance::WAITING_CALL, ProcessInstance::WAITING_WORK => 'gray',
            // Festgehalten, bis neu freigegeben ist (B-225).
            ProcessInstance::HELD, ProcessInstance::HELD_WAITING, ProcessInstance::HELD_ADHOC => 'danger',
            // Vorschlag des Assistenten (B-051 P6a.1a): wartet auf die Freigabe, in der Akzentfarbe.
            ProcessInstance::PROPOSED => 'primary',
            default => 'gray',
        };
    }

    private static function latest(ProcessDefinition $record): string
    {
        $latest = $record->latestVersion();

        // Persönliche Läufe haben keine Freigabe: Entwurf ist, was (noch) nicht gilt.
        $applies = $record->isPersonal() ? $latest?->version === $record->current_version : $latest?->isApproved();

        return $latest === null ? '–' : $latest->version.($applies ? '' : ' ('.__('processes.ui.versions.draft_short').')');
    }

    /** Letzte Instanz, die die Person sehen darf. */
    /**
     * Letzte Instanz für die Spalte: eine offene sehen alle, die den Lauf starten dürfen, mit Person und Zeit (§8.4);
     * sonst die letzte eigene, mit *verwalten* die letzte überhaupt.
     */
    private static function lastInstance(ProcessDefinition $record): ?ProcessInstance
    {
        $user = auth()->user();

        return $record->openInstance() ?? $record->instances()->latest('id')
            ->when(! ($user?->can('update', $record) ?? false), static fn ($query) => $query->where('user_id', $user?->getAuthIdentifier()))
            ->first();
    }
}
