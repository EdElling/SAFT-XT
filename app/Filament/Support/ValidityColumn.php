<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Processes\Validity;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/** Spalte und Filter „Geltung“ (B-275/E2) für Listen von Instanzen und Definitionen; was gilt, sagt App\Processes\Validity. */
final class ValidityColumn
{
    /** Filterwert für Instanzen ohne bekannte Geltung. */
    public const string DELETED = 'deleted';

    public static function make(): TextColumn
    {
        return TextColumn::make('validity')
            ->label(__('processes.validity.label'))
            ->state(static fn (ProcessInstance|ProcessDefinition $record): string => Validity::text($record))
            ->badge()
            ->color(static fn (ProcessInstance|ProcessDefinition $record): string => Validity::color($record))
            ->toggleable();
    }

    /** Filter einer Liste von Instanzen, auch nach denen, deren Definition gelöscht ist. */
    public static function instances(): SelectFilter
    {
        return self::filter([Validity::Once, Validity::Personal, Validity::Everyone], [self::DELETED => 'processes.validity.deleted'])
            ->query(static fn (Builder $query, array $data): Builder => ($data['value'] ?? null) === self::DELETED
                ? $query->whereNull('definition')->whereNull('process_definition_id')
                : (self::selected($data)?->instances($query) ?? $query));
    }

    /** Filter einer Liste von Definitionen: Einmaliges hat keine. */
    public static function definitions(): SelectFilter
    {
        return self::filter([Validity::Personal, Validity::Everyone])
            ->query(static fn (Builder $query, array $data): Builder => self::selected($data)?->definitions($query) ?? $query);
    }

    /**
     * @param  list<Validity>  $cases
     * @param  array<string, string>  $more  weitere Werte => Sprachschlüssel
     */
    private static function filter(array $cases, array $more = []): SelectFilter
    {
        return SelectFilter::make('validity')
            ->label(__('processes.validity.label'))
            ->options(static fn (): array => collect($cases)->mapWithKeys(static fn (Validity $case): array => [$case->value => $case->label()])->merge(array_map(static fn (string $key): string => (string) __($key), $more))->all());
    }

    /** @param  array<string, mixed>  $data */
    private static function selected(array $data): ?Validity
    {
        return is_string($data['value'] ?? null) ? Validity::tryFrom($data['value']) : null;
    }
}
