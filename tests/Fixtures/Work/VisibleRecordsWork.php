<?php

declare(strict_types=1);

namespace Tests\Fixtures\Work;

use App\Models\DynamicRecord;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;

/**
 * Art nur für Tests (B-020 Z2b): liest in einem Schritt die Datensätze der Tabelle „table“ mit dem Zeilen-Scope und
 * nennt die Werte der Spalte „column“ im Ergebnis – so, wie die startende Person sie sieht.
 */
final class VisibleRecordsWork implements WorkType
{
    public const string KEY = 'test_visible_records';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Sichtbare Datensätze';
    }

    public function describe(array $parameters): string
    {
        return (string) ($parameters['table'] ?? '');
    }

    public function prepare(array $parameters): WorkPlan
    {
        return new WorkPlan([], 1);
    }

    public function step(WorkStep $step): StepOutcome
    {
        $values = DynamicRecord::forTableName((string) $step->parameters['table'])->newQuery()
            ->orderBy('id')
            ->pluck((string) $step->parameters['column'])
            ->map(static fn (mixed $value): string => (string) $value)
            ->all();

        return StepOutcome::finished('gelesen', ['values' => $values], 1);
    }
}
