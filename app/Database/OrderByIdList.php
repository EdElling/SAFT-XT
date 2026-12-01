<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\Eloquent\Builder;

/**
 * Sortiert eine Abfrage nach einer in PHP berechneten Reihenfolge von IDs, z. B. nach einem Text, den es nur in
 * `lang/` gibt. `CASE` ist ANSI-SQL und auf allen Datenbanken gleich; IDs, die nicht in der Liste stehen, kommen ans
 * Ende. Nur für kleine Listen (Metadaten), nicht für Datensätze.
 */
final class OrderByIdList
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<int>  $ids  in der gewünschten aufsteigenden Reihenfolge
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, array $ids, string $direction = 'asc', string $column = 'id'): Builder
    {
        if ($ids === []) {
            return $query;
        }

        $ids = strtolower($direction) === 'desc' ? array_reverse($ids) : $ids;
        $cases = [];

        foreach (array_values($ids) as $position => $id) {
            $cases[] = 'WHEN '.(int) $id.' THEN '.$position;
        }

        $wrapped = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($column));

        return $query->orderByRaw("CASE {$wrapped} ".implode(' ', $cases).' ELSE '.count($ids).' END');
    }
}
