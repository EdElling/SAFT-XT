<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Validation\RecordChecker;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Processes\DeclaredEffect;
use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;
use App\Processes\ProcessTriggers;
use App\Processes\ProcessValidation;
use App\Processes\References\ProcessReferences;
use App\Support\Translations;
use Carbon\CarbonImmutable;

/**
 * Prüft eine Regel (`kind: rule`, B-142 P2.1, RULES.md §9, ARCHITECTURE Nr. 78) gegen das Datenmodell; der
 * ProcessValidator gibt Regeln hierher weiter, damit Freigabe (ProcessApproval) und Oberfläche einen Prüfer haben.
 *
 * - Auslöser `record` auf einer Tabelle des Table-Designers der eigenen App (keine angebundene: dort löst nur SAFT aus,
 *   und Regeln vorher schreiben in den Datensatz), Ereignisse `created`, `updated`, `deleted`, `fields` nur mit `updated`
 * - Phase `before` mit den Blöcken `reject` (Meldung je Sprache) und `set` (beschreibbare Felder, nicht beim Löschen)
 * - Phase `after` (B-142 P2.2, Nr. 79) mit Blöcken `command`: `record.create` (Tabelle der eigenen App, Pflichtfelder,
 *   `unless_linked` als Verknüpfung auf die Grundtabelle), `record.update` auf den Haupt-Datensatz (`record` ist eine
 *   Verknüpfung der Grundtabelle auf `table`) bzw. die Kinder (`children`, `via`, `where` im Kontext „Auswahl“) und
 *   `notify`; dazu der Regelgraph als Warnung (RuleGraph)
 * - Formeln im Kontext Regel (RuleScope, RuleExpressions); Ergebnistyp passt zum Zielfeld
 * - deklarierte Wirkung: `record.update` auf der Grundtabelle bei `set`, je Befehl nachher Befehl und Tabelle (Kinder
 *   zusätzlich `record.search`), `record.search` auf jeder Tabelle, die eine Formel liest (Haupt-Datensätze,
 *   Kind-Tabellen); nur Tabellen der eigenen App
 * - Knopf (`manual`, B-142 P2.4, Nr. 82): allein, ohne `fields`, nur nachher; kein Regelgraph (der Knopf löst sich
 *   nicht über Schreibvorgänge aus)
 * - persönliche Regel ($personal, Nr. 51, 82): angelegt bzw. geändert, nachher, genau ein `notify` an
 *   `{"owner": true}`, ohne Wirkung; Bedingung und Platzhalter lesen nur Felder des Datensatzes selbst
 */
final class RuleValidator
{
    private ProcessValidation $result;

    /** @var array<string, true> */
    private array $ids = [];

    /** Wie ein Pflichtfeld wirkt, das `set` setzt (B-142 P2.3): Warnung `form`, `condition` oder keine (null). */
    private ?string $requiredSet = null;

    /** persönliche Regel (P2.4). */
    private bool $personal = false;

    /** Die Regel läuft (auch) beim Löschen: dann startet sie keinen Prozess (P3.2). */
    private bool $deleting = false;

    public function __construct(
        private readonly CustomTableLookup $lookup,
        private readonly RuleExpressions $expressions,
        private readonly RecordChecker $checker,
        private readonly SelectionAnalyzer $selections,
        private readonly RuleGraph $graph,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     * @param  bool  $personal  persönliche Regel (B-142 P2.4, Nr. 51)
     */
    public function validate(array $document, int $appId, bool $personal = false): ProcessValidation
    {
        $this->result = new ProcessValidation;
        $this->ids = [];
        $this->personal = $personal;
        $moment = CarbonImmutable::now();

        foreach (array_diff(array_keys($document), RuleFormat::ROOT_KEYS) as $unknown) {
            $this->error((string) $unknown, 'unknown_key', ['key' => $unknown], 'processes');
        }

        if (($document['format'] ?? null) !== ProcessFormat::FORMAT) {
            $this->error('format', 'format', ['format' => ProcessFormat::FORMAT], 'processes');
        }

        $phase = $document['phase'] ?? null;

        if (! in_array($phase, [RuleFormat::BEFORE, RuleFormat::AFTER], true)) {
            $this->error('phase', 'phase', []);
            $phase = RuleFormat::BEFORE;
        }

        $trigger = is_array($document['trigger'] ?? null) ? $document['trigger'] : null;
        $table = $trigger === null ? null : $this->trigger($trigger, $appId);

        if ($trigger === null) {
            $this->error('trigger', 'trigger', []);
        }

        $events = $trigger === null ? [] : array_values(array_filter((array) ($trigger['events'] ?? []), 'is_string'));
        $manual = in_array(RuleFormat::MANUAL, $events, true);

        if ($manual && $phase !== RuleFormat::AFTER) {
            $this->error('phase', 'manual_phase', []);
        }

        if ($personal && $phase !== RuleFormat::AFTER) {
            $this->error('phase', 'personal_phase', []);
        }

        $this->requiredSet = match (true) {
            ! in_array(RuleFormat::CREATED, $events, true) => 'form',
            trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '') !== '' => 'condition',
            default => null,
        };

        if ($table !== null) {
            $scope = RuleScope::placeholders($table, $manual ? RuleFormat::MANUAL : (in_array(RuleFormat::UPDATED, $events, true) ? RuleFormat::UPDATED : ($events[0] ?? RuleFormat::UPDATED)));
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

            $this->deleting = in_array(RuleFormat::DELETED, $events, true);
            $this->steps($document['steps'] ?? null, $table, $scope, $moment, $appId, $this->deleting, $phase);
        }

        if ($personal) {
            // Persönlich (Nr. 51): keine deklarierte Wirkung, sie läuft als ihre Eigentümerin und ändert nichts.
            if (($document['effect'] ?? []) !== []) {
                $this->error('effect', 'personal_effect', []);
            }

            return $this->result;
        }

        $this->effect($document['effect'] ?? []);

        if ($table !== null && $phase === RuleFormat::AFTER && ! $manual && $this->result->ok()) {
            $cycle = $this->graph->cycle($document, $appId, Translations::pick((array) ($document['name'] ?? [])) ?: (string) ($document['key'] ?? '?'));

            if ($cycle !== []) {
                $this->result->warning('steps', 'rules.cycle', __('rules.validation.cycle', ['rules' => implode(' → ', [...$cycle, $cycle[0]]), 'max' => RuleChain::maxDepth()]));
            }
        }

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

        $allowed = $this->personal ? RuleFormat::PERSONAL_EVENTS : RuleFormat::EVENTS;

        if (! is_array($events) || ! array_is_list($events) || $events === [] || array_diff($events, $allowed) !== [] || count(array_unique($events)) !== count($events)) {
            $this->error('trigger.events', $this->personal ? 'personal_events' : 'events', ['events' => implode(', ', $allowed)]);
            $events = [];
        } elseif (in_array(RuleFormat::MANUAL, $events, true) && count($events) > 1) {
            $this->error('trigger.events', 'manual_alone', []);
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
                    } else {
                        self::references()->name("trigger.fields[{$i}]", $table, $field);
                    }
                }
            }
        }

        return $table;
    }

    private function steps(mixed $steps, CustomTable $table, RuleScope $scope, CarbonImmutable $moment, int $appId, bool $deleting, string $phase): void
    {
        if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
            $this->error('steps', 'steps', [], 'processes');

            return;
        }

        $writable = collect($this->checker->fields($table))->keyBy('name');

        // Persönlich (Nr. 51): genau eine Aktion, „mich benachrichtigen“.
        if ($this->personal && (count($steps) !== 1 || ! is_array($steps[0]) || ($steps[0]['block'] ?? null) !== RuleFormat::COMMAND
            || ($steps[0]['command'] ?? null) !== RuleFormat::NOTIFY)) {
            $this->error('steps', 'personal_steps', []);

            return;
        }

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

            if ($phase === RuleFormat::AFTER) {
                $block['block'] === RuleFormat::COMMAND
                    ? $this->command($block, $at, $table, $scope, $moment, $appId)
                    : $this->error($at.'.block', 'block_after', ['block' => $block['block']]);

                continue;
            }

            if (! in_array($block['block'], RuleFormat::BLOCKS, true)) {
                $this->error($at.'.block', 'block', ['block' => $block['block'], 'blocks' => implode(', ', RuleFormat::BLOCKS)]);

                continue;
            }

            // Unbekannte Angaben wie eine Bedingung je Block wirkten nicht: ablehnen statt still übergehen (B-258).
            foreach (array_diff(array_keys($block), $block['block'] === RuleFormat::REJECT ? RuleFormat::REJECT_KEYS : RuleFormat::SET_KEYS) as $unknown) {
                $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown], 'processes');
            }

            if ($block['block'] === RuleFormat::REJECT) {
                $this->reject($block, $at, $scope, $moment, $appId);

                continue;
            }

            if ($deleting) {
                $this->error($at, 'set_deleted', []);
            }

            $this->set($block, $at, $table, $writable->all(), $scope, $moment, $appId);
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

            self::references()->name($at.'.values', $table, (string) $name, key: true);

            // Pflichtfeld (P2.3, Nr. 80): Beim Anlegen verlangt es niemand vorab, SAFT prüft es nach den Regeln. Beim
            // Ändern verlangt es das Formular weiter; mit Bedingung kann es leer bleiben, dann wird abgelehnt.
            if ($field->is_required && $this->requiredSet !== null) {
                $code = $this->requiredSet === 'form' ? 'required_set' : 'required_set_condition';
                $this->result->warning("{$at}.values.{$name}", 'rules.'.$code, __('rules.validation.'.$code, ['field' => $field->label]));
            }

            try {
                $this->expressions->value((string) $expression, $field, $scope, $moment);
                $this->reads((string) $expression, $scope, $moment, $appId, "{$at}.values.{$name}");
            } catch (FormulaException $e) {
                $this->error("{$at}.values.{$name}", 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }
        }
    }

    /**
     * Block `command` der Phase nachher (P2.2).
     *
     * @param  array<string, mixed>  $block
     */
    private function command(array $block, string $at, CustomTable $table, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $command = $block['command'] ?? null;

        if (! in_array($command, RuleFormat::COMMANDS, true)) {
            $this->error($at.'.command', 'command', ['command' => is_scalar($command) ? (string) $command : '?', 'commands' => implode(', ', RuleFormat::COMMANDS)]);

            return;
        }

        $keys = match ($command) {
            RuleFormat::CREATE => RuleFormat::CREATE_KEYS,
            RuleFormat::UPDATE => RuleFormat::UPDATE_KEYS,
            RuleFormat::START => RuleFormat::START_KEYS,
            RuleFormat::TASK => RuleFormat::TASK_KEYS,
            RuleFormat::MAIL => RuleFormat::MAIL_KEYS,
            default => RuleFormat::NOTIFY_KEYS,
        };

        foreach (array_diff(array_keys($block), $keys) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown], 'processes');
        }

        match ($command) {
            RuleFormat::CREATE => $this->create($block, $at, $table, $scope, $moment, $appId),
            RuleFormat::UPDATE => isset($block['children']) ? $this->children($block, $at, $table, $scope, $moment, $appId) : $this->master($block, $at, $table, $scope, $moment, $appId),
            RuleFormat::START => $this->start($block, $at, $table, $scope, $moment, $appId),
            RuleFormat::TASK => $this->task($block, $at, $table, $scope, $moment, $appId),
            RuleFormat::MAIL => $this->mail($block, $at, $table, $scope, $moment, $appId),
            default => $this->notify($block, $at, $table, $scope, $moment, $appId),
        };
    }

    /**
     * `process.start` (B-142 P3.2, Nr. 87): ein freigegebener Prozess der App, der an derselben Tabelle hängt
     * (`trigger.on: record`); Parameter als Formeln im Kontext des auslösenden Datensatzes. Gestartet wird nach dem
     * Commit. Nicht beim Löschen (der Datensatz läge im Papierkorb) und nicht in persönlichen Regeln.
     *
     * @param  array<string, mixed>  $block
     */
    private function start(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        if ($this->deleting) {
            $this->error($at, 'start_deleted', []);
        }

        $key = $block['process'] ?? null;
        $process = ProcessDefinition::startTarget($appId, $key);
        $document = $process?->currentVersion()?->document();

        if ($process === null || $document === null) {
            $this->error($at.'.process', 'start_process', ['process' => is_scalar($key) ? (string) $key : '?']);

            return;
        }

        if (ProcessTriggers::table($document) !== $base->name) {
            $this->error($at.'.process', 'start_table', ['process' => $process->displayName(), 'table' => $base->label]);

            return;
        }

        $this->result->derive(RuleFormat::START, $process->key);
        $given = $block['params'] ?? [];

        if (! is_array($given) || ($given !== [] && array_is_list($given))) {
            $this->error($at.'.params', 'start_params', []);

            return;
        }

        $specs = collect((array) ($document['params'] ?? []))->filter(static fn (mixed $spec): bool => is_array($spec) && is_string($spec['name'] ?? null))->keyBy('name');

        foreach ($given as $name => $expression) {
            $spec = $specs->get($name);

            if ($spec === null) {
                $this->error("{$at}.params.{$name}", 'start_param_unknown', ['name' => (string) $name, 'process' => $process->displayName()]);

                continue;
            }

            try {
                $this->expressions->param(is_string($expression) ? $expression : '', (string) ($spec['type'] ?? ''), $scope, $moment);
                $this->reads(is_string($expression) ? $expression : '', $scope, $moment, $appId, "{$at}.params.{$name}");
            } catch (FormulaException $e) {
                $this->error("{$at}.params.{$name}", 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }
        }

        foreach ($specs as $name => $spec) {
            if (($spec['required'] ?? false) && ! isset($spec['default']) && ! array_key_exists($name, $given)) {
                $this->error($at.'.params', 'start_param_required', ['name' => (string) $name, 'process' => $process->displayName()]);
            }
        }
    }

    /** @param  array<string, mixed>  $block */
    private function create(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $target = $this->target($block['table'] ?? null, $at.'.table', $appId);

        if ($target === null) {
            return;
        }

        $this->result->derive(RuleFormat::CREATE, $target->name);
        $link = $block['unless_linked'] ?? null;

        if ($link !== null && ! (is_string($link) && ProcessFormat::childRelation($target, $base, $link) === $link)) {
            $this->error($at.'.unless_linked', 'unless_linked', ['table' => $target->name, 'base' => $base->name]);
            $link = null;
        }

        $this->values($block, $at, $target, $scope, $moment, $appId, creating: true, link: is_string($link) ? $link : null);
    }

    /** @param  array<string, mixed>  $block */
    private function master(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $target = $this->target($block['table'] ?? null, $at.'.table', $appId);
        $relation = $block['record'] ?? null;

        if ($target === null) {
            return;
        }

        $field = is_string($relation) ? $scope->field($relation) : null;

        if ($field !== null) {
            self::references()->name($at.'.record', $scope->table, (string) $relation);
        }

        if ($field === null || $field->valueType() !== FieldType::Relation || ($field->optionsArray()['table'] ?? null) !== $target->name) {
            $this->error($at.'.record', 'record_relation', ['table' => $target->name, 'base' => $base->name]);
        }

        $this->result->derive(RuleFormat::UPDATE, $target->name);
        $this->values($block, $at, $target, $scope, $moment, $appId, creating: false);
    }

    /** @param  array<string, mixed>  $block */
    private function children(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        if (isset($block['table']) || isset($block['record'])) {
            $this->error($at.'.children', 'children_record', []);
        }

        $children = $this->target($block['children'], $at.'.children', $appId);

        if ($children === null) {
            return;
        }

        $via = ProcessFormat::childRelation($children, $base, $block['via'] ?? null);

        if ($via === null) {
            $this->error($at.(isset($block['via']) ? '.via' : '.children'), 'children_relation', ['children' => $children->name, 'table' => $base->name], 'processes');
        }

        $this->result->derive(RuleFormat::UPDATE, $children->name);
        $this->result->derive(ProcessFormat::READ, $children->name);
        $where = $block['where'] ?? null;

        if ($where !== null) {
            if (! is_string($where) || trim($where) === '') {
                $this->error($at.'.where', 'where', []);
            } else {
                try {
                    $selection = $this->selections->analyze($children, $where, false, $moment);

                    foreach ($this->selections->readTables($selection) as $other) {
                        if ($other->app_id !== $appId) {
                            $this->error($at.'.where', 'foreign_table', ['table' => $other->name], 'processes');
                        }

                        $this->result->derive(ProcessFormat::READ, $other->name);
                    }
                } catch (FormulaException $e) {
                    $this->error($at.'.where', 'invalid_condition', ['message' => $e->getMessage()], 'processes');
                }
            }
        }

        $this->values($block, $at, $children, $scope, $moment, $appId, creating: false);
    }

    /**
     * `task.create` (B-142 P3.3): wie `notify`, dazu die Frist als Formel mit Ergebnis Datum oder als Dauer.
     *
     * @param  array<string, mixed>  $block
     */
    private function task(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $this->notify($block, $at, $base, $scope, $moment, $appId, RuleFormat::TASK);

        if (! array_key_exists('timeout', $block)) {
            return;
        }

        $timeout = $block['timeout'];

        if (is_string($timeout)) {
            try {
                $this->expressions->param($timeout, 'date', $scope, $moment);
            } catch (FormulaException $e) {
                $this->error($at.'.timeout', 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }

            return;
        }

        $unit = is_array($timeout) && count($timeout) === 1 ? array_key_first($timeout) : null;
        $maximum = is_string($unit) ? (ProcessFormat::WAIT_UNITS[$unit] ?? null) : null;

        if ($maximum === null || ! is_int($timeout[$unit]) || $timeout[$unit] < 1 || $timeout[$unit] > $maximum) {
            $this->error($at.'.timeout', 'wait_for', [], 'processes');
        }
    }

    /** @param  array<string, mixed>  $block */
    private function notify(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId, string $command = RuleFormat::NOTIFY, string $titleKey = 'title'): void
    {
        $this->result->derive($command, null);
        $to = $block['to'] ?? null;

        if ($this->personal) {
            if ($to !== [RuleFormat::OWNER => true]) {
                $this->error($at.'.to', 'personal_to', []);
            }
        } elseif (! is_array($to) || $to === [] || array_diff(array_keys($to), ['starter', 'role', 'user', FixedRecipients::KEY]) !== []) {
            $this->error($at.'.to', isset($to[RuleFormat::OWNER]) ? 'owner_personal' : 'notify_to', [], isset($to[RuleFormat::OWNER]) ? 'rules' : 'processes');
        } else {
            $this->fixedRecipients($to, $at, $base, $appId);

            // `mail` meldet selbst: Hier fehlt die Adresse, die neben den Personen stehen kann.
            if ($command !== RuleFormat::MAIL) {
                self::references()->people($at, $block, $base);
            }

            if (isset($to['role']) && ! Role::query()->where('name', $to['role'])->where(static fn ($q) => $q->where('app_id', $appId)->orWhereNull('app_id'))->exists()) {
                $this->error($at.'.to.role', 'unknown_role', ['role' => is_scalar($to['role']) ? (string) $to['role'] : '?'], 'processes');
            }

            if (isset($to['user'])) {
                $field = is_string($to['user']) ? $scope->field($to['user']) : null;

                if ($field !== null) {
                    self::references()->name($at.'.to.user', $scope->table, (string) $to['user']);
                }

                if ($field === null || $field->valueType() !== FieldType::User) {
                    $this->error($at.'.to.user', 'to_user', ['table' => $base->name]);
                }
            }
        }

        foreach ([$titleKey => true, 'text' => false] as $key => $required) {
            $text = $block[$key] ?? null;

            if ($text === null && ! $required) {
                continue;
            }

            $texts = is_string($text) && trim($text) !== '' ? [$text] : (is_array($text) && $text !== [] && ! array_is_list($text) ? $text : null);

            if ($texts === null) {
                $this->error("{$at}.{$key}", 'text', [], 'processes');

                continue;
            }

            foreach ($texts as $locale => $one) {
                $path = "{$at}.{$key}".(is_string($locale) ? ".{$locale}" : '');

                try {
                    $this->expressions->interpolate((string) $one, $scope, $moment);
                    preg_match_all('/\{\{\s*(.+?)\s*\}\}/u', (string) $one, $matches);

                    foreach ($matches[1] as $placeholder) {
                        $this->reads($placeholder, $scope, $moment, $appId, $path);
                    }
                } catch (FormulaException $e) {
                    $this->error($path, 'invalid_value', ['message' => $e->getMessage()], 'processes');
                }
            }
        }
    }

    /**
     * `mail` (B-142 P4.1, Nr. 91): Empfänger wie `notify` (`starter`, `role`, `user` als Benutzerfeld) und `address`
     * (Text mit Platzhaltern), Betreff Pflicht, Text, Antwortadresse. Nicht in persönlichen Regeln (Obergrenze nach
     * aussen 0, Nr. 51): Sie kennen nur ein `notify` an sich selbst (`personal_steps`).
     *
     * @param  array<string, mixed>  $block
     */
    private function mail(array $block, string $at, CustomTable $base, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        $to = $block['to'] ?? null;

        $this->result->derive(RuleFormat::MAIL, null);

        if (! is_array($to) || $to === [] || array_diff(array_keys($to), ProcessFormat::MAIL_TO) !== []) {
            $this->error($at.'.to', 'mail_to', [], 'processes');
        } else {
            if (! $this->personal) {
                self::references()->people($at, $block, $base);
            }

            // Empfänger und Texte wie `notify`; nur eine Adresse ist kein Fehler (`starter` steht dann nur für die Prüfung).
            $this->notify([...$block, 'to' => array_diff_key($to, ['address' => true]) ?: ['starter' => true]], $at, $base, $scope, $moment, $appId, RuleFormat::MAIL, 'subject');

            foreach (['address' => $to['address'] ?? null] as $key => $address) {
                if ($address !== null) {
                    $this->placeholders($address, $at.'.to.'.$key, $scope, $moment, $appId);
                }
            }
        }

        if (isset($block['reply_to'])) {
            $this->placeholders($block['reply_to'], $at.'.reply_to', $scope, $moment, $appId);
        }
    }

    /**
     * Fest gewählte Personen (`to.users`, B-262): Form als Fehler, weggefallene Personen als Hinweis (FixedRecipients).
     *
     * @param  array<string, mixed>  $to
     */
    private function fixedRecipients(array $to, string $at, CustomTable $base, int $appId): void
    {
        if (! array_key_exists(FixedRecipients::KEY, $to)) {
            return;
        }

        $users = $to[FixedRecipients::KEY];

        if (! FixedRecipients::wellFormed($users)) {
            $this->error($at.'.to.users', 'users_invalid', [], 'processes');
        } elseif (count($users) > FixedRecipients::MAX) {
            $this->error($at.'.to.users', 'users_max', ['max' => FixedRecipients::MAX], 'processes');
        } elseif (($gone = app(FixedRecipients::class)->gone($users, $appId, $base)) !== []) {
            $this->result->warning($at.'.to.users', 'processes.recipient_gone', __('processes.validation.recipient_gone', ['people' => implode(', ', $gone)]));
        }
    }

    /** Einzelner Text mit Platzhaltern (Adresse), nicht je Sprache. */
    private function placeholders(mixed $text, string $path, RuleScope $scope, CarbonImmutable $moment, int $appId): void
    {
        if (! is_string($text) || trim($text) === '') {
            $this->error($path, 'text', [], 'processes');

            return;
        }

        try {
            $this->expressions->interpolate($text, $scope, $moment);
            preg_match_all('/\{\{\s*(.+?)\s*\}\}/u', $text, $matches);

            foreach ($matches[1] as $placeholder) {
                $this->reads($placeholder, $scope, $moment, $appId, $path);
            }
        } catch (FormulaException $e) {
            $this->error($path, 'invalid_value', ['message' => $e->getMessage()], 'processes');
        }
    }

    /**
     * Werte eines Befehls: beschreibbare Felder der Zieltabelle, Formeln im Kontext des auslösenden Datensatzes; beim
     * Anlegen alle Pflichtfelder (ausser mit Vorgabe und der Verknüpfung aus `unless_linked`).
     *
     * @param  array<string, mixed>  $block
     */
    private function values(array $block, string $at, CustomTable $target, RuleScope $scope, CarbonImmutable $moment, int $appId, bool $creating, ?string $link = null): void
    {
        $values = $block['values'] ?? ($creating ? [] : null);
        $at .= '.values';

        if (! is_array($values) || ($values === [] && ! $creating) || (array_is_list($values) && $values !== [])) {
            $this->error($at, 'values', [], 'processes');

            return;
        }

        $writable = collect($this->checker->fields($target))->keyBy('name');

        foreach ($values as $name => $expression) {
            $field = $writable->get($name);

            if (! $field instanceof CustomField) {
                $this->error("{$at}.{$name}", 'field_not_writable', ['field' => (string) $name, 'table' => $target->name], 'processes');

                continue;
            }

            self::references()->name($at, $target, (string) $name, key: true);

            if ($name === $link) {
                $this->error("{$at}.{$name}", 'unless_linked_value', ['field' => (string) $name]);

                continue;
            }

            try {
                $this->expressions->value((string) $expression, $field, $scope, $moment);
                $this->reads((string) $expression, $scope, $moment, $appId, "{$at}.{$name}");
            } catch (FormulaException $e) {
                $this->error("{$at}.{$name}", 'invalid_value', ['message' => $e->getMessage()], 'processes');
            }
        }

        if ($creating) {
            foreach ($writable as $field) {
                if ($field->is_required && $field->name !== $link && ! array_key_exists($field->name, $values) && ! $this->checker->hasDefault($target, $field)) {
                    $this->error($at, 'required_field', ['field' => $field->name], 'processes');
                }
            }
        }
    }

    /** Zieltabelle eines Befehls: Designer-Tabelle der eigenen App, aktiv. */
    private function target(mixed $name, string $at, int $appId): ?CustomTable
    {
        $table = is_string($name) ? $this->lookup->byName($name) : null;

        if ($table === null) {
            $this->error($at, 'unknown_table', ['table' => is_scalar($name) ? (string) $name : '?'], 'processes');

            return null;
        }

        if ($table->app_id !== $appId || ! $table->is_active) {
            $this->error($at, 'foreign_table', ['table' => $table->name], 'processes');

            return null;
        }

        if ($table->isExternal()) {
            $this->error($at, 'external_target', ['table' => $table->name]);

            return null;
        }

        return $table->loadMissing('fields');
    }

    /** Lesen ableiten; Tabellen anderer Apps liest eine Regel nicht (P2.1). */
    private function reads(string $formula, RuleScope $scope, CarbonImmutable $moment, int $appId, string $path): void
    {
        try {
            $tables = $this->expressions->readTables($formula, $scope, $moment);
        } catch (FormulaException) {
            return;
        }

        // Persönlich (Nr. 51): nur Felder des Datensatzes selbst; was andere Tabellen liest, läse ohne Zeilenrecht.
        if ($this->personal && $tables !== []) {
            $this->error($path, 'personal_reads', []);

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

            if (! in_array($command, [RuleFormat::CREATE, RuleFormat::UPDATE, RuleFormat::NOTIFY, RuleFormat::MAIL, RuleFormat::START, RuleFormat::TASK, ProcessFormat::READ], true)) {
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

    /** Sammler der Verweise (B-142 P5.2, Nr. 98); meldet nur während ProcessReferences::collect(). */
    private static function references(): ProcessReferences
    {
        return app(ProcessReferences::class);
    }
}
