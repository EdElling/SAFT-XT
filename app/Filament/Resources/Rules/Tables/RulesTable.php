<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Tables;

use App\Filament\Resources\ProcessDefinitions\Actions\DeactivateProcessAction;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\RuleResource;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Filament\Support\AppFilter;
use App\Filament\Support\RowIcons;
use App\Models\ProcessDefinition;
use App\Processes\Rules\PersonalRules;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Liste „Regeln“: Name, Grundtabelle, Reihenfolge, aktiv, Versionen; Bearbeiten, Löschen. Seit P2.4 mit persönlichen
 * Benachrichtigungen: Abzeichen „Persönlich · Name“, „ruht“ mit Grund, Filter „Persönlich“; wer die App verwaltet, sieht
 * fremde persönliche Regeln an und schaltet sie ab, ändern darf nur die Eigentümerin (Entscheid 5 zu P1b.1).
 */
class RulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(static fn (Builder $query): Builder => $query->orderBy('custom_table_id')->orderBy('sort_order')->orderBy('key'))
            ->recordUrl(static fn (ProcessDefinition $record): ?string => auth()->user()?->can('update', $record) ? RuleResource::getUrl('edit', ['record' => $record]) : null)
            ->columns([
                TextColumn::make('name')
                    ->label(__('processes.ui.fields.name'))
                    ->state(static fn (ProcessDefinition $record): string => $record->displayName())
                    ->description(static fn (ProcessDefinition $record): string => $record->isPersonal()
                        ? __('processes.ui.personal.badge', ['user' => $record->owner->name ?? '–']).(($reason = PersonalRules::dormant($record)) === null ? '' : ' · '.__('rules.personal.dormant.'.$reason))
                        : (string) $record->key)
                    ->searchable(['key'])
                    ->wrap(),
                TextColumn::make('table')
                    ->label(__('rules.ui.fields.table'))
                    ->state(static fn (ProcessDefinition $record): ?string => $record->customTable->label ?? self::draftTable($record))
                    ->placeholder('–'),
                TextColumn::make('sort_order')->label(__('rules.ui.fields.sort_order'))->sortable()->toggleable(),
                IconColumn::make('is_active')->label(__('processes.ui.fields.is_active'))->boolean(),
                TextColumn::make('current_version')
                    ->label(__('processes.ui.fields.approved_version'))
                    ->placeholder('–'),
                TextColumn::make('latest_version')
                    ->label(__('processes.ui.fields.latest_version'))
                    ->state(static function (ProcessDefinition $record): string {
                        $latest = $record->latestVersion();

                        return $latest === null ? '–' : $latest->version.($latest->isApproved() ? '' : ' ('.__('processes.ui.versions.draft_short').')');
                    })
                    ->toggleable(),
                AppFilter::column(),
            ])
            ->filters([
                TernaryFilter::make('personal')
                    ->label(__('rules.personal.filter'))
                    ->trueLabel(__('rules.personal.only'))
                    ->falseLabel(__('rules.personal.shared'))
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereNotNull('owner_id'),
                        false: static fn (Builder $query): Builder => $query->whereNull('owner_id'),
                    ),
            ])
            ->recordActions(RowIcons::of([
                // Fremde persönliche Regel (Verwaltung der App): ansehen, abschalten.
                Action::make('show')
                    ->label(__('rules.personal.show'))
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->tooltip(__('rules.personal.show'))
                    ->visible(static fn (ProcessDefinition $record): bool => $record->isPersonal() && ! (auth()->user()?->can('update', $record) ?? false))
                    ->modalHeading(static fn (ProcessDefinition $record): string => $record->displayName())
                    ->modalDescription(static fn (ProcessDefinition $record): HtmlString => self::summary($record))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('filament-actions::modal.actions.close.label')),
                DeactivateProcessAction::make()->iconButton()->tooltip(__('processes.ui.actions.deactivate'))
                    ->visible(static fn (ProcessDefinition $record): bool => $record->isPersonal() && $record->is_active
                        && $record->owner_id !== auth()->id() && (auth()->user()?->can('deactivate', $record) ?? false)),
                EditAction::make()->iconButton()->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()->iconButton()->tooltip(__('filament-actions::delete.single.label')),
            ]));
    }

    /** Zusammenfassung der neuesten Fassung, ohne KI. */
    private static function summary(ProcessDefinition $record): HtmlString
    {
        $latest = $record->latestVersion();
        $lines = $latest === null ? [] : RuleForm::summary(ProcessDefinitionForm::encode($latest->document()));

        return new HtmlString(implode('<br>', array_map(static fn (array $line): string => str_repeat('&nbsp;&nbsp;&nbsp;', $line['depth']).e($line['text']), $lines)));
    }

    /** Noch nicht freigegeben: der Name der Tabelle aus dem Entwurf. */
    private static function draftTable(ProcessDefinition $record): ?string
    {
        $name = $record->latestVersion()?->document()['trigger']['table'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
