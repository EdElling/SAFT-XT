<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Processes\DeclaredEffect;
use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;
use App\Processes\ProcessNotices;
use App\Processes\ProcessStepMessage;
use App\Processes\ProcessTriggers;
use Carbon\CarbonImmutable;

/**
 * Befehle einer Regel nachher (B-142 P2.2, RULES.md §6, ARCHITECTURE Nr. 79): je Block `command` ein Befehl des
 * Katalogs über den CommandExecutor, mit dem Akteur „deklarierte Wirkung“ der Regel (forRule() des Kontexts) in der
 * Transaktion des auslösenden Schreibvorgangs. Werte, Schlüssel und Platzhalter rechnet RuleExpressions im Kontext des
 * auslösenden Datensatzes.
 *
 * - `record.create`: mit `unless_linked` nur, wenn in der Zieltabelle noch kein Datensatz (ausserhalb des Papierkorbs)
 *   über diese Verknüpfung auf den auslösenden zeigt; die Verknüpfung setzt SAFT selbst.
 * - `record.update` mit `record`: der Haupt-Datensatz über eine Verknüpfung; leer → nichts zu tun.
 * - `record.update` mit `children`: die Kind-Datensätze über die Verknüpfung (`via`, bei nur einer entbehrlich),
 *   optional mit `where` im Kontext „Auswahl“; ausgeführt als `record.update_where` (Grenze `commands.set_max`).
 * - `notify`: an die auslösende Person (`starter`), eine Rolle der App oder eine Person aus einem Benutzer-Feld
 *   (`user`); versandt nach dem Commit.
 * - `process.start` (B-142 P3.2, Nr. 87): einen Prozess für den auslösenden Datensatz vormerken; gestartet wird nach
 *   dem Commit (ProcessTriggers), mit der freigegebenen Wirkung des Prozesses. Ein inaktiver Prozess startet nicht.
 */
final class RuleActions
{
    public function __construct(
        private readonly RuleExpressions $expressions,
        private readonly CustomTableLookup $lookup,
    ) {}

    /**
     * @param  array<string, mixed>  $block
     *
     * @throws FormulaException|BusinessRuleException
     */
    public function run(array $block, RuleScope $scope, ProcessDefinition $definition, ProcessVersion $version, DeclaredEffect $effect, ?string $run, CarbonImmutable $moment, int $depth): void
    {
        $source = ['id' => (int) $definition->id, 'key' => (string) $definition->key, 'version' => (int) $version->version];
        $context = CommandContext::forRule($scope->user, (int) $definition->app_id, $effect, $run, $moment, $source);

        match ((string) ($block['command'] ?? '')) {
            RuleFormat::CREATE => $this->create($block, $scope, $context, $moment, $depth),
            RuleFormat::UPDATE => isset($block['children']) ? $this->children($block, $scope, $context, $moment, $depth) : $this->master($block, $scope, $context, $moment, $depth),
            RuleFormat::NOTIFY => $this->notify($block, $scope, $definition, $context, $moment, $depth),
            RuleFormat::MAIL => $this->mail($block, $scope, $definition, $context, $moment, $depth),
            RuleFormat::START => $this->start($block, $scope, $definition, $effect, $moment, $depth),
            RuleFormat::TASK => $this->task($block, $scope, $context, $moment, $depth),
            default => throw new BusinessRuleException(__('rules.validation.command', ['command' => (string) ($block['command'] ?? '?'), 'commands' => implode(', ', RuleFormat::COMMANDS)]), 'rules.command'),
        };
    }

    /** @param  array<string, mixed>  $block */
    private function create(array $block, RuleScope $scope, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $target = $this->table((string) ($block['table'] ?? ''));
        $values = $this->values((array) ($block['values'] ?? []), $target, $scope, $moment);
        $link = $block['unless_linked'] ?? null;

        if (is_string($link) && $link !== '') {
            $key = $scope->record?->getKey();
            // Lesestelle scope system (read-sites.json): die Regel sieht mit ihrer Wirkung, nicht mit der Person.
            $linked = DynamicRecord::forTable($target)->newQuery()->withoutRowAccess()->where($link, $key)->exists();

            if ($linked) {
                self::trace($depth, __('rules.trace.create_linked', ['table' => $target->label]));

                return;
            }

            $values[$link] = $key;
        }

        $mark = app(RuleTrace::class)->mark();
        $this->executor()->run('record.create', ['table' => $target->name, 'values' => $values], $context);
        self::trace($depth, __('rules.trace.created', ['table' => $target->label]), 'success', $mark);
    }

    /** @param  array<string, mixed>  $block */
    private function master(array $block, RuleScope $scope, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $target = $this->table((string) ($block['table'] ?? ''));
        $key = $this->expressions->simple((string) ($block['record'] ?? ''), $scope);

        if ($key === null) {
            self::trace($depth, __('rules.trace.no_master', ['table' => $target->label]));

            return;
        }

        $values = $this->values((array) ($block['values'] ?? []), $target, $scope, $moment);
        $mark = app(RuleTrace::class)->mark();
        $result = $this->executor()->run('record.update', ['table' => $target->name, 'id' => is_int($key) ? $key : (string) $key, 'values' => $values], $context);
        self::trace($depth, __(($result->output['changed'] ?? false) ? 'rules.trace.updated' : 'rules.trace.unchanged', ['table' => $target->label]), 'success', $mark);
    }

    /** @param  array<string, mixed>  $block */
    private function children(array $block, RuleScope $scope, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $children = $this->table((string) $block['children']);
        $via = ProcessFormat::childRelation($children, $scope->table, $block['via'] ?? null)
            ?? throw new BusinessRuleException(__('processes.validation.children_relation', ['children' => $children->name, 'table' => $scope->table->name]), 'processes.children_relation');
        $key = $scope->record?->getKey();
        $where = $via.' = '.(is_int($key) || (is_string($key) && ctype_digit($key)) ? (string) $key : "'".str_replace("'", "''", (string) $key)."'");
        $extra = trim((string) ($block['where'] ?? ''));

        if ($extra !== '') {
            $where .= ' and ('.$extra.')';
        }

        $values = $this->values((array) ($block['values'] ?? []), $children, $scope, $moment);
        $mark = app(RuleTrace::class)->mark();
        $result = $this->executor()->run('record.update_where', ['table' => $children->name, 'where' => $where, 'values' => $values], $context);
        self::trace($depth, __('rules.trace.children', ['table' => $children->label, 'count' => (int) ($result->output['count'] ?? 0), 'changed' => (int) ($result->output['changed'] ?? 0)]), 'success', $mark);
    }

    /**
     * `task.create` (B-142 P3.3): To-do zum auslösenden Datensatz, Empfänger und Texte wie `notify`.
     *
     * @param  array<string, mixed>  $block
     */
    private function task(array $block, RuleScope $scope, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $input = $this->message($block, $scope, $moment, $context->appId);
        $key = $scope->record?->getKey();

        if ($key !== null) {
            $input['record'] = ['table' => $scope->table->name, 'id' => $key];
        }

        if (isset($block['timeout'])) {
            $timeout = $block['timeout'];

            if (is_string($timeout)) {
                $due = $this->expressions->param($timeout, 'date', $scope, $moment);
                $input['due'] = $due instanceof \DateTimeInterface ? $due->format('Y-m-d') : (is_string($due) && $due !== '' ? $due : null);
            } else {
                $unit = (string) array_key_first((array) $timeout);
                $input['due'] = $moment->add($unit, (int) ((array) $timeout)[$unit])->toIso8601String();
            }

            $input = array_filter($input, static fn (mixed $value): bool => $value !== null);
        }

        $this->executor()->run(RuleFormat::TASK, $input, $context);
        self::trace($depth, __('rules.trace.task_created'), 'success');
    }

    /** @param  array<string, mixed>  $block */
    private function notify(array $block, RuleScope $scope, ProcessDefinition $definition, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $input = $this->message($block, $scope, $moment, $context->appId);
        $result = $this->executor()->run('notify', $input, self::about($scope, $context));
        self::sent($depth, 'notified', $result->output);
        ProcessNotices::withoutRecipient($definition, $block, $result->output);
    }

    /**
     * `mail` (B-142 P4.1, Nr. 91): Empfänger wie `notify` und die Adresse aus Platzhaltern; versandt nach dem Commit des
     * Speicherns. Eine leere Adresse fällt weg; bleibt niemand, entfällt die E-Mail, und das Speichern gelingt (B-307,
     * Nr. 115).
     *
     * @param  array<string, mixed>  $block
     */
    private function mail(array $block, RuleScope $scope, ProcessDefinition $definition, CommandContext $context, CarbonImmutable $moment, int $depth): void
    {
        $input = $this->message([...$block, 'title' => $block['subject'] ?? ''], $scope, $moment, $context->appId);
        $input['subject'] = $input['title'];
        unset($input['title']);
        $address = isset($block['to']['address']) ? trim($this->expressions->interpolate((string) $block['to']['address'], $scope, $moment)) : '';

        if ($address !== '') {
            $input['to']['addresses'] = [$address];
        }

        if (isset($block['reply_to']) && ($replyTo = trim($this->expressions->interpolate((string) $block['reply_to'], $scope, $moment))) !== '') {
            $input['reply_to'] = $replyTo;
        }

        $result = $this->executor()->run(RuleFormat::MAIL, $input, self::about($scope, $context));
        self::sent($depth, 'mailed', $result->output);
        ProcessNotices::withoutRecipient($definition, $block, $result->output);
    }

    /** Empfänger nur mit Sicht auf den auslösenden Datensatz (B-291, RecipientSight). */
    private static function about(RuleScope $scope, CommandContext $context): CommandContext
    {
        $key = $scope->record?->getKey();

        return $key === null ? $context : $context->withAbout([['table' => $scope->table->name, 'id' => $key]]);
    }

    /**
     * Zeile von `notify` und `mail` im Probelauf: Zahl der Empfänger und der Ausgelassenen, oder dass es keinen gibt.
     *
     * @param  'notified'|'mailed'  $kind
     * @param  array<string, mixed>  $output
     */
    private static function sent(int $depth, string $kind, array $output): void
    {
        if (ProcessStepMessage::noRecipient($output)) {
            self::trace($depth, __('rules.trace.'.$kind.'_nobody'), 'warning');

            return;
        }

        self::trace($depth, __('rules.trace.'.$kind, ['count' => (int) ($output['recipients'] ?? 0)]), 'success');

        if (($count = (int) ($output['withheld'] ?? 0)) > 0) {
            self::trace($depth, trans_choice('rules.trace.withheld', $count, ['count' => $count]), 'warning');
        }
    }

    /**
     * Empfänger und Texte von `notify` und `task.create`.
     *
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function message(array $block, RuleScope $scope, CarbonImmutable $moment, ?int $appId): array
    {
        $to = (array) ($block['to'] ?? []);
        $target = [];

        if ($to['starter'] ?? false) {
            $target['starter'] = true;
        }

        if (isset($to['role'])) {
            $target['role'] = (string) $to['role'];
        }

        if (isset($to['user'])) {
            $user = $this->expressions->simple((string) $to['user'], $scope);
            $target['users'] = is_numeric($user) ? [(int) $user] : [];
        }

        // Fest gewählte Personen (B-262): nur, wer noch aktives Mitglied der App ist und die Tabelle sieht.
        if (($fixed = FixedRecipients::ids($to)) !== []) {
            $target['users'] = array_values(array_unique([...($target['users'] ?? []), ...app(FixedRecipients::class)->keep($fixed, $appId, $scope->table)]));
        }

        $render = fn (mixed $text): mixed => is_array($text)
            ? array_map(fn (mixed $one): string => $this->expressions->interpolate((string) $one, $scope, $moment), $text)
            : $this->expressions->interpolate((string) $text, $scope, $moment);

        return ['to' => $target, 'title' => $render($block['title'] ?? ''), ...(isset($block['text']) ? ['text' => $render($block['text'])] : [])];
    }

    /**
     * @param  array<string, mixed>  $block
     *
     * @throws FormulaException|BusinessRuleException
     */
    private function start(array $block, RuleScope $scope, ProcessDefinition $rule, DeclaredEffect $effect, CarbonImmutable $moment, int $depth): void
    {
        $key = (string) ($block['process'] ?? '');

        // Die freigegebene Wirkung der Regel nennt die Prozesse, die sie starten darf (Nr. 49).
        if (! $effect->covers(RuleFormat::START, $key)) {
            throw new BusinessRuleException(__('commands.errors.not_declared', ['command' => RuleFormat::START, 'table' => $key]), 'commands.not_declared');
        }

        $process = ProcessDefinition::startTarget($rule->app_id, $key);
        $document = $process?->currentVersion()?->document();

        if ($process === null || $document === null || ! $process->is_active || ProcessTriggers::table($document) !== $scope->table->name) {
            self::trace($depth, __('rules.trace.process_inactive', ['process' => $process?->displayName() ?? $key]), 'warning');

            return;
        }

        $types = array_column((array) ($document['params'] ?? []), 'type', 'name');
        $input = [];

        foreach ((array) ($block['params'] ?? []) as $name => $expression) {
            $value = $this->expressions->param((string) $expression, (string) ($types[$name] ?? ''), $scope, $moment);
            $input[(string) $name] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        app(ProcessTriggers::class)->queue($process, $scope->table, $scope->record?->getKey(), $input, $scope->user, ProcessInstance::RULE);
    }

    /**
     * Werte für Felder der Zieltabelle, gerechnet im Kontext des auslösenden Datensatzes.
     *
     * @param  array<mixed>  $expressions  Feld => Formel
     * @return array<string, mixed>
     *
     * @throws FormulaException|FieldRuleException
     */
    private function values(array $expressions, CustomTable $table, RuleScope $scope, CarbonImmutable $moment): array
    {
        $fields = $table->fields->where('is_active', true)->keyBy('name');
        $values = [];

        foreach ($expressions as $name => $expression) {
            $field = $fields->get($name);

            if (! $field instanceof CustomField) {
                throw new FieldRuleException(__('commands.errors.unknown_field', ['field' => $name, 'table' => $table->label]), 'commands.unknown_field', (string) $name);
            }

            $values[(string) $name] = $this->expressions->value((string) $expression, $field, $scope, $moment);
        }

        return $values;
    }

    /** Erst hier aufgelöst: Der Ausführer kennt den RecordWriter, dessen Phasen die RuleEngine rufen (Zirkelbezug). */
    private function executor(): CommandExecutor
    {
        return app(CommandExecutor::class);
    }

    private function table(string $name): CustomTable
    {
        $table = $this->lookup->byName($name) ?? throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => $name]), 'commands.unknown_table');

        return $table->loadMissing('fields');
    }

    private static function trace(int $depth, string $text, string $tone = 'info', ?int $at = null): void
    {
        app(RuleTrace::class)->add($depth, $text, $tone, $at);
    }
}
