<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandContext;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Processes\Rules\RuleChain;
use Carbon\CarbonImmutable;

/**
 * Unterprozesse (Block `call`, B-142 P3.4a, PROCESSES.md §6.2): einen anderen Prozess derselben App starten.
 *
 * - **In der Transaktion des Aufrufers** entsteht die Instanz des Unterprozesses (Herkunft `call`, `caller_id`), damit
 *   der Aufrufer an ihr warten kann; rollt das Stück zurück, gibt es sie nicht. Ihr erstes Stück läuft **nach dem
 *   Commit** (WriteContext::afterCommit()), mit der Wirkung des Unterprozesses und derselben handelnden Person wie das
 *   Stück des Aufrufers (Nr. 86 Punkt 5); startende Person bleibt die des Aufrufers (`starter`).
 * - Die freigegebene Wirkung des Aufrufers nennt den Prozess (`process.start`, Nr. 49); der Unterprozess muss aktiv
 *   und gültig freigegeben sein. Starttiefe wie bei Regelketten (höchstens 5).
 * - Hängt der Unterprozess an einem Datensatz und ist für ihn schon eine Instanz offen, startet kein zweiter
 *   (Nr. 87 Punkt 5): Ergebnis „läuft schon“, der Aufrufer wartet nicht.
 */
final readonly class ProcessCalls
{
    /** Code der Protokollzeile, wenn für den Datensatz schon eine Instanz des Unterprozesses offen ist. */
    public const string RUNNING = 'processes.call_running';

    public function __construct(private ProcessExpressions $expressions, private ProcessApproval $approval, private CustomTableLookup $lookup) {}

    /**
     * Unterprozess anlegen (in der laufenden Transaktion) und seinen Start nach dem Commit vormerken.
     *
     * @param  array<string, mixed>  $block
     * @return array{0: 'started'|'running', 1: ProcessInstance|null}
     *
     * @throws BusinessRuleException|FormulaException
     */
    public function start(array $block, ProcessInstance $caller, ProcessScope $scope, CommandContext $context, ?CustomTable $hitTable, ?DynamicRecord $hit): array
    {
        $key = (string) ($block['process'] ?? '');

        if ($context->effect !== null && ! $context->effect->covers(ProcessFormat::START, $key)) {
            throw new BusinessRuleException(__('commands.errors.not_declared', ['command' => ProcessFormat::START, 'table' => $key]), 'commands.not_declared');
        }

        $definition = ProcessDefinition::startTarget($caller->app_id, $key);
        $version = $definition?->currentVersion();

        if ($definition === null || $version === null || ! $definition->is_active) {
            throw new BusinessRuleException(__('processes.errors.call_inactive', ['name' => $definition?->displayName() ?? $key]), 'processes.call_inactive');
        }

        // Ohne deklarierte Wirkung (flüchtige Instanz, B-051 P6a.2a) ruft nur auf, wer den Prozess selbst starten darf.
        if ($context->effect === null && ($context->user === null || ! ProcessPermissions::canStart($context->user, $definition))) {
            throw new BusinessRuleException(__('processes.errors.call_start', ['name' => $definition->displayName()]), 'processes.call_start');
        }

        if (($problem = $this->approval->problem($version)) !== null) {
            throw new BusinessRuleException(__('processes.errors.call_inactive', ['name' => $definition->displayName()]).' '.__('processes.approval.'.$problem), 'processes.call_inactive');
        }

        $depth = (int) $caller->depth + 1;

        if ($depth > RuleChain::maxDepth()) {
            throw new BusinessRuleException(__('processes.errors.start_depth', ['name' => $definition->displayName(), 'max' => RuleChain::maxDepth()]), 'processes.start_depth');
        }

        $document = $version->document();
        [$tableId, $recordKey] = $this->record($block, $document, $scope, $hitTable, $hit, $definition);

        if ($tableId !== null) {
            ProcessDefinition::query()->whereKey($definition->id)->lockForUpdate()->first();
            $open = $definition->instances()->whereIn('status', ProcessInstance::OPEN)->where('record_table_id', $tableId)->where('record_key', (string) $recordKey)->first();

            if ($open !== null) {
                return ['running', $open];
            }
        }

        $types = array_column(array_filter((array) ($document['params'] ?? []), 'is_array'), 'type', 'name');
        $input = [];

        foreach ((array) ($block['params'] ?? []) as $name => $expression) {
            $input[(string) $name] = $this->expressions->param((string) $expression, (string) ($types[$name] ?? ''), $hitTable, $scope, $context->moment, $hit);
        }

        $instance = ProcessInstance::query()->create([
            'process_definition_id' => $definition->id,
            'process_version_id' => $version->id,
            'app_id' => $definition->app_id,
            'caller_id' => $caller->id,
            'record_table_id' => $tableId,
            'record_key' => $recordKey === null ? null : (string) $recordKey,
            'depth' => $depth,
            'user_id' => $caller->user_id,
            'origin' => ProcessInstance::CALL,
            'status' => ProcessInstance::RUNNING,
            'position' => ['path' => [0]],
            'params' => app(ProcessService::class)->params((array) ($document['params'] ?? []), $input, $context->moment, $definition->app_id, $tableId === null ? null : CustomTable::query()->find($tableId), $recordKey === null ? [] : [$recordKey]),
            'limits' => (array) ($document['limits'] ?? []),
            'counters' => [],
            'started_at' => CarbonImmutable::now(),
        ]);

        $id = (int) $instance->id;
        WriteContext::afterCommit(static fn () => app(ProcessService::class)->driveCalled($id));

        return ['started', $instance];
    }

    /**
     * Tabelle (id) und Schlüssel des Datensatzes eines Unterprozesses mit `trigger.on: record`: `record` des Blocks,
     * sonst der Treffer bzw. der Datensatz des Aufrufers.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $document
     * @return array{0: int|null, 1: int|string|null}
     *
     * @throws BusinessRuleException|FormulaException
     */
    private function record(array $block, array $document, ProcessScope $scope, ?CustomTable $hitTable, ?DynamicRecord $hit, ProcessDefinition $definition): array
    {
        $table = ProcessTriggers::table($document);

        if ($table === null) {
            return [null, null];
        }

        [$name, $key] = isset($block['record'])
            ? $this->expressions->recordOf((string) $block['record'], $scope)
            : [$hitTable?->name, $hit?->getKey()];

        if ($name !== $table || $key === null) {
            throw new BusinessRuleException(__('processes.errors.call_record', ['name' => $definition->displayName()]), 'processes.call_record');
        }

        $target = $this->lookup->byName($table);

        if ($target === null) {
            throw new BusinessRuleException(__('processes.errors.call_record', ['name' => $definition->displayName()]), 'processes.call_record');
        }

        return [(int) $target->id, $key];
    }
}
