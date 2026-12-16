<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Processes\Rules\RuleChain;
use App\Processes\Rules\RuleExpressions;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleRegistry;
use App\Processes\Rules\RuleScope;
use App\Processes\Rules\RuleTrace;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Start von Prozessen aus dem Schreibweg (B-142 P3.2, ARCHITECTURE Nr. 87, PROCESSES.md §9, RULES.md §6).
 *
 * - **Kurzform:** Ein Prozess mit `trigger.on: record` und `events` startet sich beim Speichern selbst. Die RuleEngine
 *   ruft after() in der Phase nachher, nach den Regeln; Ereignis, `fields` und `when` gelten wie bei einer Regel
 *   (`changed()`, `old()`, `user()`). Ein Fehler in der Bedingung rollt die Änderung zurück und nennt den Prozess.
 * - **Aus einer Regel:** `process.start` (RuleActions) ruft queue().
 * - **Nach dem Commit:** Der Start wird in der Transaktion nur vorgemerkt (WriteContext::afterCommit()); ein
 *   zurückgerollter Schreibvorgang und ein Probelauf starten nichts. Danach legt ProcessService::startForRecord() die
 *   Instanz an und führt das erste Stück aus.
 * - **Starttiefe:** Schreibt ein Stück einer Instanz und löst damit einen Start aus, ist die neue Instanz eine Ebene
 *   tiefer (within()); die Tiefe steht an der Instanz und überdauert Wartepunkte. Über der Höchsttiefe der Regelketten
 *   (`commands.rule_chain_max_depth`) scheitert der auslösende Schreibvorgang wie eine zu tiefe Kette.
 *
 * Als „scoped“ gebunden; gespeicherte Definitionen leeren den Speicher (ProcessDefinition::booted()).
 *
 * @phpstan-type Trigger array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>}
 */
final class ProcessTriggers
{
    /** @var array<int, list<Trigger>> Prozesse, die sich beim Speichern selbst starten */
    private array $byTable = [];

    /** @var array<int, list<Trigger>> alle Prozesse für einen Datensatz der Tabelle */
    private array $processes = [];

    /** @var array<int, list<Trigger>> Prozesse mit Start von Hand */
    private array $manual = [];

    /** Starttiefe der Instanz, deren Stück gerade läuft; null ausserhalb eines Stücks. */
    private ?int $depth = null;

    public function __construct(private readonly RuleExpressions $expressions) {}

    public function flush(): void
    {
        app(TableDefinitions::class)->flush();
        $this->byTable = [];
        $this->processes = [];
        $this->manual = [];
    }

    /**
     * Prozesse der Tabelle, die sich von Hand am Datensatz starten lassen (`trigger.manual`, B-272 W1), ohne
     * Rechteprüfung (ProcessPermissions::canStartForRecord()); aus derselben Abfrage wie Regeln und Auslöser.
     *
     * @return list<Trigger>
     */
    public function manual(int $tableId): array
    {
        return $this->manual[$tableId] ??= array_values(array_filter(
            $this->all($tableId),
            static fn (array $trigger): bool => ($trigger['document']['trigger'][ProcessFormat::MANUAL_START] ?? false) === true,
        ));
    }

    /** Hat die Tabelle Prozesse für einen Datensatz (gleich wie gestartet)? Für den Abschnitt „Workflows“. */
    public function hasRecordProcesses(int $tableId): bool
    {
        return $this->all($tableId) !== [];
    }

    /** Hat die Tabelle Prozesse, die sich beim Speichern selbst starten? */
    public function has(int $tableId): bool
    {
        return $this->forTable($tableId) !== [];
    }

    /**
     * Stück einer Instanz mit der Starttiefe $depth ausführen: Starts daraus liegen eine Ebene tiefer.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function within(int $depth, Closure $callback): mixed
    {
        $previous = $this->depth;
        $this->depth = $depth;

        try {
            return $callback();
        } finally {
            $this->depth = $previous;
        }
    }

    /**
     * Kurzform in der Phase nachher: Prozesse der Tabelle, deren Auslöser zutrifft, für diesen Datensatz vormerken.
     *
     * @param  string  $event  RuleFormat::CREATED oder UPDATED
     *
     * @throws BusinessRuleException Bedingung nicht auswertbar (processes.trigger_failed) bzw. zu tief (processes.start_depth)
     */
    public function after(DynamicRecord $record, CustomTable $table, string $event, ?User $user): void
    {
        if (! in_array($event, ProcessFormat::TRIGGER_EVENTS, true)) {
            return;
        }

        $moment = CarbonImmutable::now();

        foreach ($this->forTable((int) $table->id) as $trigger) {
            ['definition' => $definition, 'version' => $version, 'document' => $document] = $trigger;
            $spec = (array) ($document['trigger'] ?? []);

            if (! in_array($event, (array) ($spec['events'] ?? []), true)) {
                continue;
            }

            $fields = array_values(array_filter((array) ($spec['fields'] ?? []), 'is_string'));

            if ($event === RuleFormat::UPDATED && $fields !== [] && ! $record->isDirty($fields)) {
                continue;
            }

            if (($problem = app(RuleRegistry::class)->problem($version)) !== null) {
                app(ProcessApproval::class)->invalidate($definition, $problem);
                $this->flush();

                continue;
            }

            $when = trim((string) ($spec['when'] ?? ''));

            try {
                if ($when !== '' && ! $this->expressions->condition($when, new RuleScope($table, $record, $event, $user), $moment)) {
                    continue;
                }
            } catch (FormulaException $e) {
                throw new BusinessRuleException(__('processes.errors.trigger_failed', ['name' => $definition->displayName(), 'message' => $e->getMessage()]), 'processes.trigger_failed');
            }

            $this->queue($definition, $table, $record->getKey(), [], $user, ProcessInstance::RECORD);
        }
    }

    /**
     * Start für einen Datensatz vormerken; ausgeführt nach dem Commit des äussersten Schreibvorgangs.
     *
     * @param  array<string, mixed>  $input  Werte der Parameter (Name => Wert)
     * @param  string  $origin  ProcessInstance::RULE oder RECORD
     *
     * @throws BusinessRuleException über der Höchsttiefe (processes.start_depth)
     */
    public function queue(ProcessDefinition $definition, CustomTable $table, int|string|null $key, array $input, ?User $user, string $origin): void
    {
        if ($key === null) {
            return;
        }

        $depth = $this->depth === null ? 0 : $this->depth + 1;

        if ($depth > RuleChain::maxDepth()) {
            throw new BusinessRuleException(__('processes.errors.start_depth', ['name' => $definition->displayName(), 'max' => RuleChain::maxDepth()]), 'processes.start_depth');
        }

        $trace = app(RuleTrace::class);

        if ($trace->active()) {
            $trace->add(app(RuleChain::class)->depth(), __('rules.trace.process_start', ['process' => $definition->displayName()]), 'success');
        }

        $definitionId = (int) $definition->id;
        $tableId = (int) $table->id;
        $userId = $user?->id;

        WriteContext::afterCommit(static function () use ($definitionId, $tableId, $key, $input, $userId, $origin, $depth): void {
            app(ProcessService::class)->startForRecord($definitionId, $tableId, $key, $input, $userId, $origin, $depth);
        });
    }

    /**
     * Aktive, freigegebene Prozesse der Tabelle, die sich beim Speichern selbst starten.
     *
     * @return list<Trigger>
     */
    private function forTable(int $tableId): array
    {
        if (isset($this->byTable[$tableId])) {
            return $this->byTable[$tableId];
        }

        return $this->byTable[$tableId] = array_values(array_filter(
            $this->all($tableId),
            static fn (array $trigger): bool => ((array) ($trigger['document']['trigger']['events'] ?? [])) !== [],
        ));
    }

    /**
     * Aktive, freigegebene Prozesse für einen Datensatz der Tabelle, nach Schlüssel.
     *
     * @return list<Trigger>
     */
    private function all(int $tableId): array
    {
        if (isset($this->processes[$tableId])) {
            return $this->processes[$tableId];
        }

        $triggers = [];
        $definitions = app(TableDefinitions::class)->forTable($tableId)
            ->filter(static fn (ProcessDefinition $definition): bool => $definition->isProcess())
            ->sortBy('key')
            ->values();

        foreach ($definitions as $definition) {
            $version = $definition->currentVersion();
            $document = $version?->document() ?? [];

            if ($version !== null && self::table($document) !== null) {
                $triggers[] = ['definition' => $definition, 'version' => $version, 'document' => $document];
            }
        }

        return $this->processes[$tableId] = $triggers;
    }

    /**
     * Tabelle (Name) eines Prozesses mit Datensatz, sonst null.
     *
     * @param  array<string, mixed>  $document
     */
    public static function table(array $document): ?string
    {
        $trigger = $document['trigger'] ?? null;
        $name = is_array($trigger) && ($trigger['on'] ?? null) === ProcessFormat::ON_RECORD ? ($trigger['table'] ?? null) : null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
