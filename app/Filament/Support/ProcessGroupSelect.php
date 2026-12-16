<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Auswahl „Gruppe“ eines Laufs oder Prozesses (B-273 W3, ARCHITECTURE Nr. 107): die Gruppen der gewählten App in ihrer
 * Reihenfolge; leer heisst „Weitere“. Persönliche Läufe haben keine Gruppe (sie stehen unter „Meine
 * Automatisierungen“). Eine Gruppe einer anderen App verwirft das Modell beim Speichern.
 */
final class ProcessGroupSelect
{
    /** @param  \Closure(mixed, ?ProcessDefinition): bool|null  $personal */
    public static function make(?\Closure $personal = null): Select
    {
        return Select::make('process_group_id')
            ->label(__('automation.groups.field'))
            ->helperText(__('automation.groups.field_help'))
            ->placeholder(__('automation.other'))
            ->options(static function (Get $get, ?ProcessDefinition $record): array {
                $appId = $record->app_id ?? $get('app_id');

                return blank($appId) ? [] : ProcessGroup::query()->where('app_id', (int) $appId)->ordered()->get()
                    ->mapWithKeys(static fn (ProcessGroup $group): array => [(int) $group->id => $group->displayName()])->all();
            })
            ->native()
            ->hidden(static fn (mixed $livewire, ?ProcessDefinition $record): bool => $personal !== null && $personal($livewire, $record));
    }

    /** Spalte „Gruppe“ in den Listen „Läufe“ und „Prozesse“ (WORKFLOWS.md §9 Leitplanke 8: nicht nur nach Art gliedern). */
    public static function column(): TextColumn
    {
        return TextColumn::make('process_group_id')
            ->label(__('automation.groups.field'))
            ->state(static fn (ProcessDefinition $record): ?string => $record->process_group?->displayName())
            ->placeholder('–')
            ->toggleable();
    }

    /** Filter „Gruppe“ mit „Weitere“ für Definitionen ohne Gruppe. */
    public static function filter(): SelectFilter
    {
        return SelectFilter::make('process_group_id')
            ->label(__('automation.groups.field'))
            ->options(static fn (): array => ['none' => __('automation.other')] + ProcessGroup::query()->with('app')->ordered()->get()
                ->mapWithKeys(static fn (ProcessGroup $group): array => [(int) $group->id => $group->displayName().' ('.$group->app->displayName().')'])->all())
            ->query(static function (Builder $query, array $data): Builder {
                $value = $data['value'] ?? null;

                return match (true) {
                    blank($value) => $query,
                    $value === 'none' => $query->whereNull($query->qualifyColumn('process_group_id')),
                    default => $query->where($query->qualifyColumn('process_group_id'), (int) $value),
                };
            });
    }
}
