<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

use App\DynamicData\Formula\FormulaException;
use App\Models\CustomTable;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter „Auswahl“ der Datenansicht (ARCHITECTURE Nr. 52): beschränkt die Liste auf die Treffer einer Auswahl, die sich
 * ganz in der Datenbank filtern lässt. Gesetzt wird er nur als vorübergehende Ansicht über die Adresse ?where=<Formel>
 * (Sprunglink, DynamicDataPage::urlFor()), nach dem Muster des Filters der Sammeländerung (BulkChangeFilter); er wird
 * nicht im gespeicherten Tabellenzustand abgelegt. Geprüft wird bei jeder Abfrage mit den aktuellen Rechten der
 * Person; eine ungültige oder nicht ganz übersetzbare Auswahl zeigt keine Datensätze.
 */
final class SelectionFilter
{
    /** Name des Filters; mit Unterstrich, damit er nie mit einem Feldnamen zusammenfällt. */
    public const string NAME = '_selection';

    public static function make(CustomTable $table): Filter
    {
        return Filter::make(self::NAME)
            ->schema([Hidden::make('formula')])
            ->query(static function (Builder $query, array $data) use ($table): Builder {
                $formula = (string) ($data['formula'] ?? '');

                if (trim($formula) === '') {
                    return $query;
                }

                try {
                    $selection = self::translatable($table, $formula);
                } catch (FormulaException) {
                    $selection = null;
                }

                return $selection === null
                    ? $query->whereIn($query->getModel()->getQualifiedKeyName(), [])
                    : app(SelectionQuery::class)->constrain($query, $selection);
            })
            ->indicateUsing(static fn (array $data): array => trim((string) ($data['formula'] ?? '')) === ''
                ? []
                : [Indicator::make(__('data.selection.view.indicator', ['formula' => (string) $data['formula']]))]);
    }

    /**
     * Auswahl im Namen der angemeldeten Person; null, wenn sie nicht ganz übersetzbar ist (die Datenansicht filtert nur
     * in der Datenbank).
     *
     * @throws FormulaException wenn die Auswahl ungültig ist
     */
    public static function translatable(CustomTable $table, string $formula): ?Selection
    {
        $selection = app(SelectionAnalyzer::class)->analyze($table, $formula);

        return $selection->class() === SelectionClass::Translatable ? $selection : null;
    }

    /**
     * Filterstand der vorübergehenden Ansicht.
     *
     * @return array<string, mixed>
     */
    public static function state(string $formula): array
    {
        return [self::NAME => ['formula' => $formula]];
    }
}
