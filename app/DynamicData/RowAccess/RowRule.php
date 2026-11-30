<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Was eine Person in einer Tabelle für eine Aktion sieht bzw. ändern darf (B-020, ARCHITECTURE Nr. 37): alle, keine oder
 * die Datensätze, die eine der Bedingungen erfüllen (Oder über die Rollen). Jede Bedingung ist vorbereitet
 * (RowFilterCompiler::prepare) und gilt für die Spalten unter einem Tabellennamen bzw. Alias.
 */
final readonly class RowRule
{
    /**
     * @param  list<Closure(EloquentBuilder<*>|QueryBuilder, string): void>  $filters
     */
    private function __construct(public bool $all, public array $filters) {}

    public static function all(): self
    {
        return new self(true, []);
    }

    public static function none(): self
    {
        return new self(false, []);
    }

    /**
     * @param  list<Closure(EloquentBuilder<*>|QueryBuilder, string): void>  $filters  Oder-verknüpft; leer = keine
     */
    public static function any(array $filters): self
    {
        return new self(false, array_values($filters));
    }

    public function isAll(): bool
    {
        return $this->all;
    }

    public function isNone(): bool
    {
        return ! $this->all && $this->filters === [];
    }

    /**
     * Die Bedingung an eine Abfrage hängen (in Klammern, mit Und zu den übrigen Bedingungen).
     *
     * @param  EloquentBuilder<*>|QueryBuilder  $query
     * @param  string  $qualifier  Tabellenname bzw. Alias der Tabelle in der Abfrage
     * @param  string  $key  eine Spalte der Tabelle für „keine“ (whereIn(…, []) wird zu 0 = 1): der Schlüssel, bei
     *                       angebundenen Tabellen ohne Schlüssel irgendeine Spalte (Z2b-a′)
     */
    public function apply(EloquentBuilder|QueryBuilder $query, string $qualifier, string $key): void
    {
        if ($this->all) {
            return;
        }

        if ($this->filters === []) {
            $query->whereIn($qualifier.'.'.$key, []);

            return;
        }

        $query->where(function (EloquentBuilder|QueryBuilder $any) use ($qualifier): void {
            foreach ($this->filters as $filter) {
                $any->orWhere(static fn (EloquentBuilder|QueryBuilder $one) => $filter($one, $qualifier));
            }
        });
    }
}
