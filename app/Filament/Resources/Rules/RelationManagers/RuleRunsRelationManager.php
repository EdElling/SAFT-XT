<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\RelationManagers;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\DataMenu;
use App\Filament\Pages\DynamicDataPage;
use App\Models\ProcessDefinition;
use App\Models\RuleRun;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Letzte Ausführungen einer Regel (B-142 P2.3, RULES.md §7.5, §10.1) aus `rule_runs`: Ergebnis, Datensatz, Person, Zeit
 * und Kette, nie Werte eines Datensatzes. Ohne „Protokoll ausführlich“ stehen hier nur Ablehnungen und Fehler. Der
 * Datensatz ist ein Link in die Datenansicht, wenn die Person die Tabelle sieht; das Zeilenrecht gilt dort.
 */
class RuleRunsRelationManager extends RelationManager
{
    protected static string $relationship = 'ruleRuns';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('rules.ui.runs.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('update', $ownerRecord) ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->description(fn (): string => $this->runsDescription())
            ->emptyStateHeading(__('rules.ui.runs.empty'))
            ->columns([
                TextColumn::make('created_at')->label(__('rules.ui.runs.time'))->dateTime('d.m.Y H:i:s'),
                TextColumn::make('outcome')
                    ->label(__('rules.ui.runs.outcome'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('rules.ui.runs.outcomes.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        RuleRun::EXECUTED => 'success',
                        RuleRun::REJECTED => 'warning',
                        RuleRun::ERROR, RuleRun::INVALIDATED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('trigger')->label(__('rules.ui.runs.trigger'))
                    ->formatStateUsing(static fn (string $state): string => __('rules.summary.events.'.$state)),
                TextColumn::make('record_key')
                    ->label(__('rules.ui.runs.record'))
                    ->state(static fn (RuleRun $run): string => $run->record_key === null ? '–' : self::tableLabel($run->table).' #'.$run->record_key)
                    ->url(static fn (RuleRun $run): ?string => self::recordUrl($run)),
                TextColumn::make('user.name')->label(__('rules.ui.runs.user'))->placeholder('–'),
                TextColumn::make('chain_id')
                    ->label(__('rules.ui.runs.chain'))
                    ->state(static fn (RuleRun $run): string => $run->chain_id === null ? '–' : __('rules.ui.runs.chain_value', ['chain' => Str::substr((string) $run->chain_id, 0, 8), 'depth' => (int) $run->depth]))
                    ->tooltip(static fn (RuleRun $run): ?string => $run->chain_id),
                TextColumn::make('version')->label(__('processes.ui.fields.version')),
                TextColumn::make('duration_ms')->label(__('rules.ui.runs.duration'))->suffix(' ms'),
                TextColumn::make('message')
                    ->label(__('rules.ui.runs.message'))
                    ->formatStateUsing(static fn (?string $state): string => self::message($state))
                    ->placeholder('–')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('outcome')
                    ->label(__('rules.ui.runs.outcome'))
                    ->options(collect(RuleRun::OUTCOMES)->mapWithKeys(static fn (string $o): array => [$o => __('rules.ui.runs.outcomes.'.$o)])->all()),
                SelectFilter::make('chain_id')
                    ->label(__('rules.ui.runs.chain'))
                    ->searchable()
                    ->options(fn (): array => RuleRun::query()->where('process_definition_id', $this->getOwnerRecord()->getKey())->whereNotNull('chain_id')->latest('id')->limit(200)
                        ->pluck('chain_id')->unique()->mapWithKeys(static fn (string $id): array => [$id => Str::substr($id, 0, 8)])->all()),
            ]);
    }

    private static function tableLabel(string $name): string
    {
        return (string) (app(CustomTableLookup::class)->byName($name)->label ?? $name);
    }

    /** Link in die Datenansicht mit vorausgewähltem Datensatz; ohne Leserecht auf die Tabelle keiner. */
    private static function recordUrl(RuleRun $run): ?string
    {
        $table = $run->record_key === null ? null : app(CustomTableLookup::class)->byName($run->table);

        if ($table === null || ! $table->is_active || ! $table->hasSingleKey() || ! DataAccess::current($table, 'view')) {
            return null;
        }

        return DynamicDataPage::urlFor($table->name, $run->record_key, DataMenu::firstMenuIdFor($table->name));
    }

    /** Code der Meldung in Worten (rules.ui.runs.codes.…); unbekannte Codes, z. B. aus Prüfregeln, wie sie sind. */
    private static function message(?string $code): string
    {
        if ($code === null || $code === '') {
            return '–';
        }

        $key = 'rules.ui.runs.codes.'.str_replace('.', '_', $code);

        // Grund einer ungültigen Freigabe (B-225): der Code ist der Schlüssel des Texts (processes.approval.…).
        return Lang::has($key) ? __($key) : (str_starts_with($code, 'processes.approval.') && Lang::has($code) ? __($code) : $code);
    }

    /** Persönliche Regeln protokollieren nur Fehler und haben keinen Schalter (B-142 P2.4); sonst sagen, wo er steht. */
    private function runsDescription(): string
    {
        $rule = $this->getOwnerRecord();

        return match (true) {
            $rule instanceof ProcessDefinition && $rule->isPersonal() => __('rules.ui.runs.personal'),
            (bool) $rule->getAttribute('log_verbose') => __('rules.ui.runs.verbose_on'),
            default => __('rules.ui.runs.verbose_off', ['section' => __('rules.ui.model')]),
        };
    }
}
