<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessTriggers;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Führt die Regeln der Phase vorher aus (B-142 P2.1, RULES.md §4.2, §7, ARCHITECTURE Nr. 78), aufgerufen von
 * WritePhases beim Speichern nach Vorgaben, „Übernehmen aus“, fortlaufenden Nummern und Nummernkreisen, vor den
 * Plugins (RecordSaving) und den Formeln, beim Löschen nach der Löschsperre und vor RecordDeleting.
 *
 * - Hat die Tabelle Regeln, rechnet SAFT die berechneten Felder vorab (PROCESSES.md Frage 28): Bedingungen sehen
 *   aktuelle Werte, `changed()` gilt auch für berechnete Felder. Nach `set` rechnet die Phase ohnehin neu.
 * - Je Regel: Ereignis und `fields` passen, Freigabe gilt (sonst wird die Regel inaktiv und die Verwaltung erfährt es),
 *   Bedingung trifft zu; dann die Blöcke der Reihe nach: `set` setzt Felder (spätere Blöcke und Regeln sehen sie),
 *   `reject` bricht mit Meldung ab. Eine Ablehnung oder ein Fehler rollt die ganze Änderung zurück.
 * - Die Meldung von `reject` trägt den Namen der Regel. Protokoll: `rule_runs` (abgelehnt, Fehler) über RuleLog, mit
 *   „Protokoll ausführlich“ der Regel auch ausgeführt und Bedingung falsch (B-142 P2.3).
 *
 * Phase nachher (B-142 P2.2, Nr. 79): after() läuft beim Speichern nach Zeilenrecht, Summen, Folgefeldern und Dateien,
 * vor RecordSaved, beim Löschen nach den Summen und vor RecordDeleted, in derselben Transaktion. Je Regel die Befehle
 * (RuleActions) eine Ebene tiefer in der Kette (RuleChain: Höchsttiefe, dieselbe Regel je Datensatz einmal); ein Fehler
 * rollt die ganze Änderung zurück und nennt die Regel. Folgeänderungen erben die Kennung `run` des Auslösers.
 *
 * Knopf (B-142 P2.4, Nr. 82): button() führt eine Regel mit dem Ereignis `manual` für einen Datensatz aus, ohne
 * Speichern; RuleButton hält die Transaktion. Persönliche Regel (Nr. 51, 82): Die Bedingung rechnet in der
 * Transaktion mit der Eigentümerin als user(), gemeldet wird nach dem Commit (PersonalRuleNotifier); ein Fehler blockiert
 * das Speichern nie, und Änderungen der Eigentümerin selbst melden nichts.
 */
final class RuleEngine
{
    public function __construct(
        private readonly RuleExpressions $expressions,
        private readonly RecordChecker $checker,
        private readonly RuleActions $actions,
    ) {}

    /** @param  string  $event  RuleFormat::CREATED, UPDATED oder DELETED */
    public function before(DynamicRecord $record, string $event, WriteOptions $options): void
    {
        $table = $this->table($record, $options);

        if ($table === null) {
            return;
        }

        $rules = $this->registry()->forTable((int) $table->id, RuleFormat::BEFORE);

        if ($rules === []) {
            return;
        }

        if ($event !== RuleFormat::DELETED) {
            $record->recalculate();
        }

        $this->chain()->begin($record);
        $moment = CarbonImmutable::now();

        foreach ($rules as $rule) {
            if ($this->applies($rule, $record, $event)) {
                $this->apply($record, $table, $rule['definition'], $rule['version'], $rule['document'], $this->scope($table, $record, $event), $moment);
            }
        }

        if ($event === RuleFormat::CREATED) {
            $this->assertRequiredSet($record, $table);
        }
    }

    /**
     * Pflichtfelder, die eine Regel beim Anlegen setzt, verlangt vorab niemand (RecordChecker::hasDefault()); geprüft
     * wird hier nach den Regeln (B-142 P2.3, Nr. 80), auch wenn die Bedingung nicht zutraf oder die Regel inaktiv wurde.
     *
     * @throws BusinessRuleException rules.required
     */
    private function assertRequiredSet(DynamicRecord $record, CustomTable $table): void
    {
        foreach ($this->registry()->setsOnCreate((int) $table->id) as $name => $rule) {
            $field = $table->fields->firstWhere('name', $name);
            $value = $record->getAttribute($name);

            if ($field instanceof CustomField && $field->is_required && $field->is_active && ($value === null || $value === '')) {
                $message = __('rules.messages.required', ['field' => $field->label, 'rule' => $rule]);
                $this->trace($message, 'danger');

                throw new BusinessRuleException($message, 'rules.required');
            }
        }
    }

    /**
     * Phase nachher: Befehle der Regeln in der Transaktion des Speicherns bzw. Löschens.
     *
     * @param  string  $event  RuleFormat::CREATED, UPDATED oder DELETED
     *
     * @throws BusinessRuleException nicht ausführbar (rules.failed) bzw. Kette zu tief (rules.chain_depth)
     */
    public function after(DynamicRecord $record, string $event, WriteOptions $options): void
    {
        $table = $this->table($record, $options);

        if ($table === null) {
            return;
        }

        $this->afterRules($record, $table, $event, $options);

        // Prozesse, die sich beim Speichern selbst starten (B-142 P3.2, Nr. 87): nach den Regeln, Start nach dem Commit.
        $user = auth()->user();
        app(ProcessTriggers::class)->after($record, $table, $event, $user instanceof User ? $user : null);
    }

    /** Regeln nachher der Tabelle für diesen Datensatz. */
    private function afterRules(DynamicRecord $record, CustomTable $table, string $event, WriteOptions $options): void
    {
        $rules = $this->registry()->forTable((int) $table->id, RuleFormat::AFTER);

        if ($rules === []) {
            return;
        }

        $chain = $this->chain();
        $chain->begin($record);
        $moment = CarbonImmutable::now();
        $key = (string) $record->getKey();

        foreach ($rules as $rule) {
            if (! $this->applies($rule, $record, $event)) {
                continue;
            }

            $definition = $rule['definition'];

            if ($definition->isPersonal()) {
                $this->personal($record, $table, $rule, $event, $moment);

                continue;
            }

            if ($chain->seen((int) $definition->id, $table->name, $key)) {
                $this->trace(__('rules.trace.circle', ['rule' => $definition->displayName()]), 'warning');

                continue;
            }

            $this->commands($record, $table, $rule, $this->scope($table, $record, $event), $moment, $options->run);
        }
    }

    /**
     * Knopf (B-142 P2.4): Befehle einer Regel mit `manual` für einen Datensatz, ohne Speichern, in der Transaktion des
     * Aufrufers (RuleButton). Ausgeführt und übersprungen stehen immer im Protokoll.
     *
     * @param  array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>, effect: DeclaredEffect, trial: bool}  $rule
     * @return string RuleRun::EXECUTED oder RuleRun::SKIPPED (Voraussetzung trifft nicht zu)
     *
     * @throws BusinessRuleException rules.failed bzw. rules.chain_depth
     */
    public function button(DynamicRecord $record, CustomTable $table, array $rule, string $run): string
    {
        $chain = $this->chain();
        $chain->begin($record);
        $chain->seen((int) $rule['definition']->id, $table->name, (string) $record->getKey());

        return $this->commands($record, $table, $rule, $this->scope($table, $record, RuleFormat::MANUAL), CarbonImmutable::now(), $run, always: true);
    }

    /**
     * Persönliche Regel (Nr. 51): Bedingung mit der Eigentümerin als user(), Meldung nach dem Commit. Schreibt
     * nichts, zählt nicht zur Kette; ein Fehler kommt ins Protokoll, das Speichern läuft weiter.
     *
     * @param  array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>, effect: DeclaredEffect, trial: bool}  $rule
     */
    private function personal(DynamicRecord $record, CustomTable $table, array $rule, string $event, CarbonImmutable $moment): void
    {
        $definition = $rule['definition'];
        $owner = $definition->owner;
        $user = auth()->user();

        // Eigene Änderungen melden nichts (Nutzerentscheid 11.12.2026); ohne Eigentümerin ruht sie.
        if (! $owner instanceof User || ($user instanceof User && $user->id === $owner->id) || $record->getKey() === null) {
            return;
        }

        $started = hrtime(true);
        $scope = new RuleScope($table, $record, $event, $owner);
        $when = trim((string) ($rule['document']['trigger']['when'] ?? ''));

        $block = (array) (((array) ($rule['document']['steps'] ?? []))[0] ?? []);
        $render = fn (mixed $text): array|string => is_array($text)
            ? array_map(fn (mixed $one): string => $this->expressions->interpolate((string) $one, $scope, $moment), $text)
            : $this->expressions->interpolate((string) $text, $scope, $moment);

        try {
            if ($when !== '' && ! $this->expressions->condition($when, $scope, $moment)) {
                return;
            }

            // Platzhalter jetzt, solange changed() und old() gelten; gemeldet wird erst nach dem Commit.
            $title = $render($block['title'] ?? '');
            $text = isset($block['text']) ? $render($block['text']) : null;
        } catch (BusinessRuleException) {
            // auch FormulaException: protokollieren, das Speichern der anderen Person nie aufhalten
            $this->protocol($record, $table, $definition, $rule['version'], $scope, RuleRun::ERROR, 'rules.failed', $started);

            return;
        }

        app(PersonalRuleNotifier::class)->queue($definition, $table, (string) $record->getKey(), $title, $text);
    }

    /**
     * Befehle einer Regel nachher, eine Ebene tiefer in der Kette.
     *
     * @param  array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>, effect: DeclaredEffect, trial: bool}  $rule
     * @param  bool  $always  ausgeführt und übersprungen immer protokollieren (Knopf)
     * @return string RuleRun::EXECUTED oder RuleRun::SKIPPED
     *
     * @throws BusinessRuleException
     */
    private function commands(DynamicRecord $record, CustomTable $table, array $rule, RuleScope $scope, CarbonImmutable $moment, ?string $run, bool $always = false): string
    {
        ['definition' => $definition, 'version' => $version, 'document' => $document] = $rule;
        $started = hrtime(true);
        $chain = $this->chain();
        $when = trim((string) ($document['trigger']['when'] ?? ''));

        try {
            if ($when !== '' && ! $this->expressions->condition($when, $scope, $moment)) {
                $this->trace(__('rules.trace.condition_false', ['rule' => $definition->displayName()]));
                $this->verbose($record, $table, $definition, $version, $scope, RuleRun::SKIPPED, $started, $always);

                return RuleRun::SKIPPED;
            }

            $this->trace(__('rules.trace.runs', ['rule' => $definition->displayName()]));

            if ($chain->depth() >= RuleChain::maxDepth()) {
                $this->protocol($record, $table, $definition, $version, $scope, RuleRun::ERROR, 'rules.chain_depth', $started);
                $this->trace(__('rules.messages.chain_depth', ['rule' => $definition->displayName(), 'max' => RuleChain::maxDepth()]), 'danger');
            }

            $chain->descend($definition->displayName(), function () use ($document, $scope, $definition, $version, $rule, $run, $moment, $chain): void {
                foreach ((array) ($document['steps'] ?? []) as $block) {
                    if (is_array($block) && ($block['block'] ?? null) === RuleFormat::COMMAND) {
                        $this->actions->run($block, $scope, $definition, $version, $rule['effect'], $run, $moment, $chain->depth());
                    }
                }
            });

            $this->verbose($record, $table, $definition, $version, $scope, RuleRun::EXECUTED, $started, $always);

            return RuleRun::EXECUTED;
        } catch (BusinessRuleException $e) {
            // auch FormulaException. Ablehnung oder Fehler einer Folgeregel trägt schon deren Namen; nur einmal protokollieren.
            if (str_starts_with($e->errorCode, 'rules.')) {
                throw $e;
            }

            $this->fail($record, $table, $definition, $version, $scope, $started, $e->getMessage(), $e->errorCode);
        } catch (AuthorizationException $e) {
            $this->fail($record, $table, $definition, $version, $scope, $started, $e->getMessage(), 'rules.failed');
        }
    }

    /**
     * @throws BusinessRuleException immer, mit Code rules.failed
     */
    private function fail(DynamicRecord $record, CustomTable $table, ProcessDefinition $definition, ProcessVersion $version, RuleScope $scope, int $started, string $message, string $code): never
    {
        $this->protocol($record, $table, $definition, $version, $scope, RuleRun::ERROR, $code, $started);
        $this->trace(__('rules.messages.failed', ['rule' => $definition->displayName(), 'message' => $message]), 'danger');

        throw new BusinessRuleException(__('rules.messages.failed', ['rule' => $definition->displayName(), 'message' => $message]), 'rules.failed');
    }

    /** Grundtabelle, wenn Regeln laufen dürfen (Designer-Tabelle, Optionen), sonst null. */
    private function table(DynamicRecord $record, WriteOptions $options): ?CustomTable
    {
        if (! $options->runsRules() || ! $record->hasSoftDeleteColumn()) {
            return null;
        }

        return $record->customTable()?->loadMissing('fields');
    }

    /**
     * Passen Ereignis und `fields`, und gilt die Freigabe noch (sonst wird die Regel inaktiv)?
     *
     * @param  array{definition: ProcessDefinition, version: ProcessVersion, document: array<string, mixed>, effect: DeclaredEffect, trial: bool}  $rule
     */
    private function applies(array $rule, DynamicRecord $record, string $event): bool
    {
        $trigger = (array) ($rule['document']['trigger'] ?? []);

        if (! in_array($event, (array) ($trigger['events'] ?? []), true)) {
            return false;
        }

        $fields = array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string'));

        if ($event === RuleFormat::UPDATED && $fields !== [] && ! $record->isDirty($fields)) {
            return false;
        }

        // Persönlich (Nr. 51): ohne Freigabe; ob sie ruht, prüft PersonalRuleNotifier nach dem Commit.
        if ($rule['definition']->isPersonal()) {
            return true;
        }

        if (($problem = $this->registry()->problem($rule['version'])) !== null) {
            app(ProcessApproval::class)->invalidate($rule['definition'], $problem);
            $this->registry()->flush();

            return false;
        }

        return true;
    }

    private function scope(CustomTable $table, DynamicRecord $record, string $event): RuleScope
    {
        $user = auth()->user();

        return new RuleScope($table, $record, $event, $user instanceof User ? $user : null);
    }

    /**
     * @param  array<string, mixed>  $document
     *
     * @throws BusinessRuleException abgelehnt (rules.rejected) bzw. nicht ausführbar (rules.failed)
     */
    private function apply(DynamicRecord $record, CustomTable $table, ProcessDefinition $definition, ProcessVersion $version, array $document, RuleScope $scope, CarbonImmutable $moment): void
    {
        $started = hrtime(true);
        $when = trim((string) ($document['trigger']['when'] ?? ''));

        try {
            if ($when !== '' && ! $this->expressions->condition($when, $scope, $moment)) {
                $this->trace(__('rules.trace.condition_false', ['rule' => $definition->displayName()]));
                $this->verbose($record, $table, $definition, $version, $scope, RuleRun::SKIPPED, $started);

                return;
            }

            $this->trace(__('rules.trace.runs', ['rule' => $definition->displayName()]));
            $writable = collect($this->checker->fields($table))->keyBy('name');

            foreach ((array) ($document['steps'] ?? []) as $block) {
                if (($block['block'] ?? null) === RuleFormat::SET) {
                    foreach ((array) ($block['values'] ?? []) as $name => $expression) {
                        $field = $writable->get($name);

                        if ($field instanceof CustomField) {
                            $record->setAttribute($field->name, $this->expressions->value((string) $expression, $field, $scope, $moment));
                            $this->trace(__('rules.trace.set', ['field' => $field->label]));
                        }
                    }

                    continue;
                }

                if (($block['block'] ?? null) === RuleFormat::REJECT) {
                    $text = $this->expressions->interpolate($block['message'] ?? null, $scope, $moment);
                    $this->protocol($record, $table, $definition, $version, $scope, RuleRun::REJECTED, 'rules.rejected', $started);
                    $message = __('rules.messages.rejected', ['message' => $text, 'rule' => $definition->displayName()]);
                    $this->trace($message, 'danger');

                    throw new BusinessRuleException($message, 'rules.rejected');
                }
            }

            $this->verbose($record, $table, $definition, $version, $scope, RuleRun::EXECUTED, $started);
        } catch (FormulaException $e) {
            $this->fail($record, $table, $definition, $version, $scope, $started, $e->getMessage(), 'rules.failed');
        }
    }

    /**
     * „Protokoll ausführlich“ (B-142 P2.3): auch ausgeführt und Bedingung falsch, nur wenn die Regel es verlangt bzw.
     * beim Knopf ($always, P2.4) immer.
     */
    private function verbose(DynamicRecord $record, CustomTable $table, ProcessDefinition $definition, ProcessVersion $version, RuleScope $scope, string $outcome, int $started, bool $always = false): void
    {
        if ($always || $definition->log_verbose) {
            $this->protocol($record, $table, $definition, $version, $scope, $outcome, null, $started);
        }
    }

    private function protocol(DynamicRecord $record, CustomTable $table, ProcessDefinition $definition, ProcessVersion $version, RuleScope $scope, string $outcome, ?string $code, int $started): void
    {
        $key = $record->getKey();
        $chain = $this->chain();

        app(RuleLog::class)->add([
            'app_id' => $definition->app_id,
            'process_definition_id' => $definition->id,
            'version' => $version->version,
            'table' => $table->name,
            'record_key' => $key === null ? null : (string) $key,
            'trigger' => $scope->event,
            'outcome' => $outcome,
            'message' => $code,
            'chain_id' => $chain->id(),
            'depth' => $chain->depth(),
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'user_id' => $scope->user?->getKey(),
        ], $record);
    }

    /** @param  'info'|'success'|'warning'|'danger'  $tone */
    private function trace(string $text, string $tone = 'info'): void
    {
        $trace = app(RuleTrace::class);

        if ($trace->active()) {
            $trace->add($this->chain()->depth(), $text, $tone);
        }
    }

    private function registry(): RuleRegistry
    {
        return app(RuleRegistry::class);
    }

    private function chain(): RuleChain
    {
        return app(RuleChain::class);
    }
}
