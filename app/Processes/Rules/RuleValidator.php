<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Validation\RecordChecker;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessFormat;
use App\Processes\ProcessValidation;
use Carbon\CarbonImmutable;

/**
 * Prüft eine Regel (`kind: rule`, B-142 P2.1, RULES.md §9, ARCHITECTURE Nr. 78) gegen das Datenmodell; der
 * ProcessValidator gibt Regeln hierher weiter, damit Freigabe (ProcessApproval) und Oberfläche einen Prüfer haben.
 *
 * - Auslöser `record` auf einer Tabelle des Table-Designers der eigenen App (keine angebundene: dort löst nur SAFT aus,
 *   und Regeln vorher schreiben in den Datensatz), Ereignisse `created`, `updated`, `deleted`, `fields` nur mit `updated`
 * - Phase `before` (die Phase nachher kommt mit P2.2) mit den Blöcken `reject` (Meldung je Sprache) und `set`
 *   (beschreibbare Felder, nicht beim Löschen)
 * - Formeln im Kontext Regel (RuleScope, RuleExpressions); Ergebnistyp passt zum Zielfeld
 * - deklarierte Wirkung: `record.update` auf der Grundtabelle bei `set`, `record.search` auf jeder Tabelle, die eine
 *   Formel liest (Haupt-Datensätze, Kind-Tabellen); nur Tabellen der eigenen App
 */
final class RuleValidator
{
    private ProcessValidation $result;

    /** @var array<string, true> */
    private array $ids = [];

    public function __construct(
        private readonly CustomTableLookup $lookup,
        private readonly RuleExpressions $expressions,
        private readonly RecordChecker $checker,
    ) {}

    /** @param  array<string, mixed>  $document */
    public function validate(array $document, int $appId): ProcessValidation
    {
        $this->result = new ProcessValidation;
        $this->ids = [];
        $moment = CarbonImmutable::now();

        foreach (array_diff(array_keys($document), RuleFormat::ROOT_KEYS) as $unknown) {
            $this->error((string) $unknown, 'unknown_key', ['key' => $unknown], 'processes');
        }

        if (($document['format'] ?? null) !== ProcessFormat::FORMAT) {
            $this->error('format', 'format', ['format' => ProcessFormat::FORMAT], 'processes');
        }

        $phase = $document['phase'] ?? null;

        if ($phase !== RuleFormat::BEFORE) {
            $this->error('phase', $phase === RuleFormat::AFTER ? 'phase_later' : 'phase', []);
        }

        $trigger = is_array($document['trigger'] ?? null) ? $document['trigger'] : null;
        $table = $trigger === null ? null : $this->trigger($trigger, $appId);

        if ($trigger === null) {
            $this->error('trigger', 'trigger', []);
        }

        $events = $trigger === null ? [] : array_values(array_filter((array) ($trigger['events'] ?? []), 'is_string'));

        if ($table !== null) {
            $scope = RuleScope::placeholders($table, in_array(RuleFormat::UPDATED, $events, true) ? RuleFormat::UPDATED : ($events[0] ?? RuleFormat::UPDATED));
            $when = trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '');

            if (isset($trigger['when']) && ! is_string($trigger['when'])) {
                $this->error('trigger.when', 'when', []);
            } elseif ($when !== '') {
                try {
                    $this->expressions->condition($when, $scope, $moment);
                    $this->reads($when, $scope, $moment, $appId, 'trigger.when');
                } catch (FormulaException $e) {
                    $this->error('trigger.when', 'invalid_condition', ['message' => $e->getMessage()], 'processes');
                }
            }

            $this->steps($document['steps'] ?? null, $table, $scope, $moment, $appId, in_array(RuleFormat::DELETED, $events, true));
        }

        $this->effect($document['effect'] ?? []);

        return $this->result;
    }

    /**
     * Auslöser prüfen; liefert die Grundtabelle.
     *
     * @param  array<string, mixed>  $trigger
     */
    private function trigger(array $trigger, int $appId): ?CustomTable
    {
        foreach (array_diff(array_keys($trigger), RuleFormat::TRIGGER_KEYS) as $unknown) {
            $this->error('trigger.'.$unknown, 'unknown_key', ['key' => $unknown], 'processes');
        }

        if (($trigger['on'] ?? null) !== 'record') {
            $this->error('trigger.on', 'trigger', []);
        }

        $events = $trigger['events'] ?? null;

        if (! is_array($events) || ! array_is_list($events) || $events === [] || array_diff($events, RuleFormat::EVENTS) !== [] || count(array_unique($events)) !== count($events)) {
            $this->error('trigger.events', 'events', ['events' => implode(', ', RuleFormat::EVENTS)]);
            $events = [];
        }

        $name = $trigger['table'] ?? null;
        $table = is_string($name) ? $this->lookup->byName($name) : null;

        if ($table === null) {
            $this->error('trigger.table', 'unknown_table', ['table' => is_scalar($name) ? (string) $name : '?'], 'processes');

            return null;
        }

        if ($table->app_id !== $appId || ! $table->is_active) {
            $this->error('trigger.table', 'foreign_table', ['table' => $table->name], 'processes');

            return null;
        }

        if ($table->isExternal()) {
            $this->error('trigger.table', 'external_table', ['table' => $table->name]);

            return null;
        }

        $table->loadMissing('fields');

        if (isset($trigger['fields'])) {
            $fields = $trigger['fields'];

            if (! is_array($fields) || ! array_is_list($fields)) {
                $this->error('trigger.fields', 'fields', []);
            } else {
                if ($fields !== [] && ! in_array(RuleFormat::UPDATED, $events, true)) {
                    $this->error('trigger.fields', 'fields_updated', []);
                }

                foreach ($fields as $i => $field) {
                    if (! is_string($field) || ! $table->fields->contains(static fn (CustomField $f): bool => $f->name === $field && $f->is_active)) {
                        $this->error("trigger.fields[{$i}]", 'unknown_field', ['field' => is_scalar($field) ? (string) $field : '?', 'table' => $table->name], 'processes');
                    }
                }
            }
        }

        return $table;
    }

    private function steps(mixed $steps, CustomTable $table, RuleScope $scope, CarbonImmutable $moment, int $appId, bool $deleting): void
    {
        if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
            $this->error('steps', 'steps', [], 'processes');

            return;
        }

        $writable = collect($this->checker->fields($table))->keyBy('name');

        foreach ($steps as $i => $block) {
            $at = "steps[{$i}]";

            if (! is_array($block) || ! is_string($block['block'] ?? null)) {
                $this->error($at, 'block_invalid', [], 'processes');

                continue;
            }

            $id = $block['id'] ?? null;

            if (! is_string($id) || preg_match(ProcessFormat::ID_PATTERN, $id) !== 1) {
                $this->error($at.'.id', 'block_id', [], 'processes');
            } elseif (isset($this->ids[$id])) {
                $this->error($at.'.id', 'block_id_duplicate', ['id' => $id], 'processes');
            } else {
                $this->ids[$id] = true;
            }

            if ($block['block'] === RuleFormat::REJECT) {
                $this->reject($block, $at, $scope, $moment, $appId);
            } elseif ($block['block'] === RuleFormat::SET) {
                if ($deleting) {
                    $this->error($at, 'set_deleted', []);
                }

                $this->set($block, $at, $table, $writable->all(), $scope, $moment, $appId);
            } else {
                $this->error($at.'.block', 'block', ['block' => $block['block'], 'blocks' => implode(', ', RuleFormat::BLOCKS)]);
            }
        }
    }

    /** @param  array<string, mixed>  $block */
    private function reject(array $block, string $at, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $message = $block['message'] ?? null;
        $texts = is_string($message) && trim($message) !== '' ? [$message] : (is_array($message) && $message !== [] && ! array_is_list($message) ? $message : null);

        if ($texts === null) {
            $this->error($at.'.message', 'message', []);

            return;
        }

        foreach ($texts as $locale => $text) {
            try {
                $this->expressions->interpolate((string) $text, $scope, $moment);
                preg_match_all('/\{\{\s*(.+?)\s*\}\}/u', (string) $text, $matches);

                foreach ($matches[1] as $placeholder) {
                    $this->reads($placeholder, $scope, $moment, $appId, $at.'.message');
                }
            } catch (FormulaException $e) {
                $this->error($at.'.message'.(is_string($locale) ? ".{$locale}" : ''), 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, CustomField>  $writable
     */
    private function set(array $block, string $at, CustomTable $table, array $writable, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $values = $block['values'] ?? null;

        if (! is_array($values) || $values === [] || array_is_list($values)) {
            $this->error($at.'.values', 'values', [], 'processes');

            return;
        }

        $this->result->derive('record.update', $table->name);

        foreach ($values as $name => $expression) {
            $field = $writable[$name] ?? null;

            if (! $field instanceof CustomField) {
                $this->error("{$at}.values.{$name}", 'field_not_writable', ['field' => (string) $name, 'table' => $table->name], 'processes');

                continue;
            }

            // Pflichtfeld: Das Formular verlangt es vor dem Speichern, die Regel kommt dort nicht zum Zug (P2.3).
            if ($field->is_required) {
                $this->result->warning("{$at}.values.{$name}", 'rules.required_set', __('rules.validation.required_set', ['field' => $field->label]));
            }

            try {
                $this->expressions->value((string) $expression, $field, $scope, $moment);
                $this->reads((string) $expression, $scope, $moment, $appId, "{$at}.values.{$name}");
            } catch (FormulaException $e) {
                $this->error("{$at}.values.{$name}", 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }
        }
    }

    /** Lesen ableiten; Tabellen anderer Apps liest eine Regel nicht (P2.1). */
    private function reads(string $formula, RuleScope $scope, CarbonImmutable $moment, int $appId, string $path): void
    {
        try {
            $tables = $this->expressions->readTables($formula, $scope, $moment);
        } catch (FormulaException) {
            return;
        }

        foreach ($tables as $name) {
            $other = $this->lookup->byName($name);

            if ($other !== null && $other->app_id !== $appId) {
                $this->error($path, 'foreign_table', ['table' => $name], 'processes');
            }

            $this->result->derive(ProcessFormat::READ, $name);
        }
    }

    private function effect(mixed $declared): void
    {
        if (! is_array($declared) || ! array_is_list($declared)) {
            $this->error('effect', 'effect', [], 'processes');

            return;
        }

        foreach ($declared as $i => $entry) {
            $command = is_array($entry) ? ($entry['command'] ?? null) : null;

            if (! in_array($command, ['record.update', ProcessFormat::READ], true)) {
                $this->error("effect[{$i}].command", 'effect_command', ['command' => is_string($command) ? $command : '?']);
            }
        }

        $effect = DeclaredEffect::fromArray($declared);
        $derived = $this->result->derivedEffect();

        foreach ($derived->missingIn($effect)->toArray() as $entry) {
            $this->error('effect', 'effect_missing', ['command' => $entry['command'], 'table' => $entry['table'] ?? '–'], 'processes');
        }

        foreach ($effect->missingIn($derived)->toArray() as $entry) {
            $this->result->warning('effect', 'processes.effect_unused', __('processes.validation.effect_unused', ['command' => $entry['command'], 'table' => $entry['table'] ?? '–']));
        }
    }

    /**
     * @param  array<string, scalar>  $parameters
     * @param  'rules'|'processes'  $file  Meldungen der Regeln bzw. die gemeinsamen der Prozesse
     */
    private function error(string $path, string $code, array $parameters, string $file = 'rules'): void
    {
        $this->result->error($path, $file.'.'.$code, __($file.'.validation.'.$code, $parameters));
    }
}
