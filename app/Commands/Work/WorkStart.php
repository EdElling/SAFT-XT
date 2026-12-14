<?php

declare(strict_types=1);

namespace App\Commands\Work;

use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\Schema\SchemaValidator;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessFormat;
use App\Work\DescribesParameters;
use App\Work\OpensItself;
use App\Work\WorkRegistry;
use App\Work\WorkService;
use App\Work\WorkType;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `work.start` (B-142 P4.3, PROCESSES.md §5.2, AI_AGENTS.md V14, ARCHITECTURE Nr. 93): eine Arbeit starten, deren Art
 * ihre Parameter beschreibt (DescribesParameters), aus dem Kern („Datenstand ziehen“) oder aus einem Plugin. Arten ohne
 * Beschreibung lassen sich nicht starten (commands.work_not_startable).
 *
 * - Die Parameter prüft der Befehl gegen parameterSchema() (commands.work_params).
 * - Was die Arbeit bewirkt, sagt `x-effect` im Schema; ohne Angabe „nach aussen“, dann ist der Schritt heikel
 *   (CommandRisk). Rücknehmen lässt sich eine Arbeit nicht; die Rücknahme der Instanz meldet sie.
 * - Akteur Person: authorizeStart() der Art. Akteur deklarierte Wirkung: Eintrag `work.start` mit der Kennung der Art;
 *   die freigebende Person hat authorizeStart() mit den festen Parametern der Definition bestanden (ProcessApproval).
 */
final readonly class WorkStart implements Command
{
    use StartsWork;

    public const string KEY = 'work.start';

    /** Wirkung einer Art ohne Angabe `x-effect`. */
    public const string DEFAULT_EFFECT = 'external';

    public const array EFFECTS = ['read', 'write', 'external'];

    public function __construct(private WorkRegistry $registry, private WorkService $work, private SchemaValidator $validator) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.work.start.label');
    }

    public function describe(array $input): string
    {
        $type = $this->registry->has((string) $input['type']) ? $this->registry->get((string) $input['type']) : null;

        return __('commands.work.start.describe', ['work' => $type === null ? (string) $input['type'] : $this->registry->labelOf($type)]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['type'], 'additionalProperties' => false,
            'properties' => [
                'type' => ['type' => 'string', 'minLength' => 1, 'description' => 'Kennung der Art (WorkType::key())'],
                'params' => ['type' => 'object', 'default' => [], 'description' => 'Parameter nach parameterSchema() der Art'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return self::workOutput([
            'type' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'Kennung der Art'],
        ], records: false);
    }

    public function effect(): Effect
    {
        return Effect::Write;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    /**
     * Startbare Art per Kennung.
     *
     * @throws BusinessRuleException mit Code commands.work_not_startable
     */
    public function startable(string $key): WorkType&DescribesParameters
    {
        $type = $this->registry->startable()[$key] ?? null;

        return $type ?? throw new BusinessRuleException(__('commands.errors.work_not_startable', ['work' => $key]), 'commands.work_not_startable');
    }

    /** Wirkung einer Art nach `x-effect` (read, write, external). */
    public static function effectOf(DescribesParameters $type): string
    {
        $effect = $type->parameterSchema()['x-effect'] ?? self::DEFAULT_EFFECT;

        return in_array($effect, self::EFFECTS, true) ? $effect : self::DEFAULT_EFFECT;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $type = $this->startable((string) $input['type']);
        $parameters = $this->parameters($type, (array) ($input['params'] ?? []));

        if ($context->effect !== null) {
            if (! $context->effect->covers(ProcessFormat::WORK_START, $type->key())) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => self::KEY, 'table' => $type->label()]));
            }

            return;
        }

        if ($context->user === null || $context->appId === null || ! $type->authorizeStart($context->user, $context->appId, $parameters)) {
            throw new AuthorizationException(__('commands.errors.work_forbidden', ['work' => $type->label()]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $type = $this->startable((string) $input['type']);
        $parameters = $this->parameters($type, (array) ($input['params'] ?? []));

        if ($context->trial) {
            return new CommandResult(['type' => $type->key(), ...self::started(null), 'count' => 0, 'file' => null]);
        }

        $item = $type instanceof OpensItself
            ? $type->open($parameters, $context->user, (int) $context->appId)
            : $this->work->open($type->key(), $parameters, $context->user, $context->appId);
        self::kickAfterCommit($item, $context);

        return new CommandResult(['type' => $type->key(), ...self::started($item), 'count' => 0, 'file' => null]);
    }

    /**
     * Parameter mit Vorgaben, geprüft gegen das Schema der Art.
     *
     * @param  array<string, mixed>  $given
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException mit Code commands.work_params
     */
    public function parameters(DescribesParameters&WorkType $type, array $given): array
    {
        $schema = $type->parameterSchema();
        unset($schema['x-effect']);
        $parameters = (array) $this->validator->withDefaults($schema, $given);
        $errors = $this->validator->validate($schema, $parameters);

        if ($errors !== []) {
            throw new BusinessRuleException(__('commands.errors.work_params', ['work' => $type->label(), 'errors' => implode('; ', $errors)]), 'commands.work_params');
        }

        return $parameters;
    }
}
