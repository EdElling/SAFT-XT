<?php

declare(strict_types=1);

namespace Tests\Fixtures\Work;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Work\DescribesParameters;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;

/**
 * Startbare Art nur für Tests (`work.start`, B-142 P4.3): zählt bis „total“ und scheitert mit „fail“. Wer starten
 * darf, entscheidet „total“: mehr als 100 nur für den Super-Admin.
 */
final class StartableWork implements DescribesParameters, WorkType
{
    public const string KEY = 'test_startable';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Zählen auf Abruf';
    }

    public function describe(array $parameters): string
    {
        return 'bis '.($parameters['total'] ?? 0);
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object', 'x-effect' => 'write', 'required' => ['total'], 'additionalProperties' => false,
            'properties' => [
                'total' => ['type' => 'integer', 'minimum' => 1, 'title' => 'Anzahl'],
                'fail' => ['type' => 'boolean', 'default' => false, 'title' => 'Scheitern'],
                'bis' => ['type' => 'string', 'format' => 'date', 'title' => 'Bis'],
            ],
        ];
    }

    public function authorizeStart(User $user, int $appId, array $parameters): bool
    {
        return (int) ($parameters['total'] ?? 0) <= 100 || $user->isSuperAdmin();
    }

    public function prepare(array $parameters): WorkPlan
    {
        return new WorkPlan([], (int) ($parameters['total'] ?? 0));
    }

    public function step(WorkStep $step): StepOutcome
    {
        if (($step->parameters['fail'] ?? false) === true) {
            throw new BusinessRuleException('Absichtlich gescheitert');
        }

        $total = (int) ($step->parameters['total'] ?? 0);

        return StepOutcome::finished('Gezählt bis '.$total, ['parameters' => $step->parameters], $total);
    }
}
