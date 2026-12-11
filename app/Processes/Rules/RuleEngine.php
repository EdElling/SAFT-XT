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
use App\Processes\ProcessApproval;
use Carbon\CarbonImmutable;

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
 * - Die Meldung von `reject` trägt den Namen der Regel. Protokoll: `rule_runs` (abgelehnt, Fehler) über RuleLog.
 */
final class RuleEngine
{
    public function __construct(
        private readonly RuleExpressions $expressions,
        private readonly RecordChecker $checker,
    ) {}

    /** @param  string  $event  RuleFormat::CREATED, UPDATED oder DELETED */
    public function before(DynamicRecord $record, string $event, WriteOptions $options): void
    {
        if (! $options->runsRules() || ! $record->hasSoftDeleteColumn()) {
            return;
        }

        $table = $record->customTable();
        $rules = $table === null ? [] : app(RuleRegistry::class)->forTable((int) $table->id);

        if ($table === null || $rules === []) {
            return;
        }

        $table->loadMissing('fields');

        if ($event !== RuleFormat::DELETED) {
            $record->recalculate();
        }

        $user = auth()->user();
        $moment = CarbonImmutable::now();

        foreach ($rules as ['definition' => $definition, 'version' => $version, 'document' => $document]) {
            $trigger = (array) ($document['trigger'] ?? []);

            if (! in_array($event, (array) ($trigger['events'] ?? []), true)) {
                continue;
            }

            $fields = array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string'));

            if ($event === RuleFormat::UPDATED && $fields !== [] && ! $record->isDirty($fields)) {
                continue;
            }

            if (($problem = app(RuleRegistry::class)->problem($version)) !== null) {
                app(ProcessApproval::class)->invalidate($definition, $problem);
                app(RuleRegistry::class)->flush();

                continue;
            }

            $this->apply($record, $table, $definition, $version, $document, new RuleScope($table, $record, $event, $user instanceof User ? $user : null), $moment);
        }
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
                return;
            }

            $writable = collect($this->checker->fields($table))->keyBy('name');

            foreach ((array) ($document['steps'] ?? []) as $block) {
                if (($block['block'] ?? null) === RuleFormat::SET) {
                    foreach ((array) ($block['values'] ?? []) as $name => $expression) {
                        $field = $writable->get($name);

                        if ($field instanceof CustomField) {
                            $record->setAttribute($field->name, $this->expressions->value((string) $expression, $field, $scope, $moment));
                        }
                    }

                    continue;
                }

                if (($block['block'] ?? null) === RuleFormat::REJECT) {
                    $text = $this->expressions->interpolate($block['message'] ?? null, $scope, $moment);
                    $this->protocol($record, $table, $definition, $version, $scope, RuleRun::REJECTED, 'rules.rejected', $started);

                    throw new BusinessRuleException(__('rules.messages.rejected', ['message' => $text, 'rule' => $definition->displayName()]), 'rules.rejected');
                }
            }
        } catch (FormulaException $e) {
            $this->protocol($record, $table, $definition, $version, $scope, RuleRun::ERROR, 'rules.failed', $started);

            throw new BusinessRuleException(__('rules.messages.failed', ['rule' => $definition->displayName(), 'message' => $e->getMessage()]), 'rules.failed');
        }
    }

    private function protocol(DynamicRecord $record, CustomTable $table, ProcessDefinition $definition, ProcessVersion $version, RuleScope $scope, string $outcome, string $code, int $started): void
    {
        $key = $record->getKey();

        app(RuleLog::class)->add([
            'app_id' => $definition->app_id,
            'process_definition_id' => $definition->id,
            'version' => $version->version,
            'table' => $table->name,
            'record_key' => $key === null ? null : (string) $key,
            'trigger' => $scope->event,
            'outcome' => $outcome,
            'message' => $code,
            'depth' => 0,
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'user_id' => $scope->user?->getKey(),
        ]);
    }
}
