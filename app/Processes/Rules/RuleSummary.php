<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\CustomTableLookup;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSummary;
use App\Processes\SummaryText;

/**
 * Zusammenfassung einer Regel in Sätzen, ohne KI (RULES.md §10.1, B-142 P2.1): Auslöser, Bedingung (eingeklappt als
 * „Genaue Bedingung“), dann je Block ein Satz. Läuft auch auf ungültigen Entwürfen; was sich nicht lesen lässt, fällt
 * weg. Der Satz „Wenn … und … dann …“ in einem Stück kommt mit dem Formular (P2.3). Phase nachher (P2.2): je Befehl ein
 * Satz; eine Mitteilung ist als nicht zurücknehmbar markiert (PROCESSES.md Frage 27). Werte stehen im Klartext wie bei
 * Läufen und Prozessen (SummaryText, B-142 P5.3b), Feldnamen in Anführungszeichen; die Bedingung an Kind-Datensätzen
 * als „Genaue Bedingung“.
 */
final class RuleSummary
{
    public function __construct(private readonly CustomTableLookup $lookup, private readonly SummaryText $text) {}

    /**
     * @param  array<string, mixed>  $document
     * @return list<array{depth: int, text: string, detail?: string}>
     */
    public function lines(array $document, ?string $description = null): array
    {
        $lines = [];

        if (filled($description)) {
            $lines[] = ['depth' => 0, 'text' => trim((string) $description)];
        }

        $trigger = is_array($document['trigger'] ?? null) ? $document['trigger'] : [];
        $table = is_string($trigger['table'] ?? null) ? $this->lookup->byName($trigger['table']) : null;
        $events = array_values(array_intersect(RuleFormat::EVENTS, (array) ($trigger['events'] ?? [])));

        if ($table === null || $events === []) {
            return $lines;
        }

        $table->loadMissing('fields');
        $fields = array_map(fn (mixed $name): string => SummaryText::quote($this->label($table, (string) $name)), array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string')));
        $when = trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '');
        $manual = in_array(RuleFormat::MANUAL, $events, true);
        $line = $manual
            // Knopf (P2.4): die Bedingung ist die Voraussetzung je gewähltem Datensatz.
            ? ['depth' => 0, 'text' => __('rules.summary.manual', ['table' => (string) $table->label]).($when === '' ? '' : ' '.__('rules.summary.manual_when'))]
            : ['depth' => 0, 'text' => __('rules.summary.trigger', [
                'table' => (string) $table->label,
                'events' => $this->join(array_map(static fn (string $event): string => __('rules.summary.events.'.$event), $events)),
            ]).($fields === [] ? '' : ' '.__('rules.summary.fields', ['fields' => $this->join($fields)]))
            .($when === '' ? '' : ' '.__('rules.summary.when'))];

        if ($when !== '') {
            $line['detail'] = $when;
        }

        $lines[] = $line;
        $after = ($document['phase'] ?? null) === RuleFormat::AFTER;
        $lines[] = ['depth' => 0, 'text' => __($manual ? 'rules.summary.phase_manual' : ($after ? 'rules.summary.phase_after' : 'rules.summary.phase_before'))];

        foreach ((array) ($document['steps'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['block'] ?? null) === RuleFormat::SET) {
                foreach ((array) ($block['values'] ?? []) as $name => $value) {
                    $lines[] = ['depth' => 1, 'text' => __('rules.summary.set', [
                        'field' => SummaryText::quote($this->label($table, (string) $name)),
                        'value' => $this->text->value(is_scalar($value) ? (string) $value : '', $this->text->field($table->name, (string) $name), $table->name),
                    ])];
                }
            } elseif ($after && ($block['block'] ?? null) === RuleFormat::COMMAND) {
                $line = $this->command($block, $table);

                if ($line !== null) {
                    // Bedingung an Kind-Datensätzen im Wortlaut als „Genaue Bedingung“.
                    $where = isset($block['children']) && is_string($block['where'] ?? null) ? trim($block['where']) : '';
                    $lines[] = $where === '' ? ['depth' => 1, 'text' => $line] : ['depth' => 1, 'text' => $line, 'detail' => $where];
                }
            } elseif (($block['block'] ?? null) === RuleFormat::REJECT) {
                $message = $block['message'] ?? null;
                $lines[] = ['depth' => 1, 'text' => __('rules.summary.reject', ['message' => SummaryText::text($message)])];
            }
        }

        return SummaryText::contractLines($lines);
    }

    /** @param  array<string, mixed>  $block */
    private function command(array $block, CustomTable $base): ?string
    {
        $named = fn (mixed $name): ?CustomTable => is_string($name) ? $this->lookup->byName($name)?->loadMissing('fields') : null;
        // Felder mit Werten; Formeln rechnet die Regel am auslösenden Datensatz, bei Kind-Datensätzen am Kind.
        $fields = fn (CustomTable $table, ?string $context): string => $this->text->values((array) ($block['values'] ?? []), $table->name, $context);

        switch ($block['command'] ?? null) {
            case RuleFormat::CREATE:
                $target = $named($block['table'] ?? null);

                return $target === null ? null : __(($block['values'] ?? []) === [] ? 'rules.summary.create' : 'rules.summary.create_values', ['table' => $target->label, 'fields' => $fields($target, $base->name)])
                    .(is_string($block['unless_linked'] ?? null) ? ' '.__('rules.summary.unless_linked') : '');

            case RuleFormat::UPDATE:
                if (isset($block['children'])) {
                    $children = $named($block['children']);

                    return $children === null ? null : __('rules.summary.update_children', ['table' => $children->label, 'fields' => $fields($children, $children->name)])
                        .(is_string($block['where'] ?? null) && trim($block['where']) !== '' ? ' '.__('rules.summary.where_detail') : '');
                }

                $target = $named($block['table'] ?? null);

                return $target === null ? null : __('rules.summary.update_master', ['relation' => $this->label($base, (string) ($block['record'] ?? '')), 'table' => $target->label, 'fields' => $fields($target, $base->name)]);

            case RuleFormat::NOTIFY:
            case RuleFormat::TASK:
            case RuleFormat::MAIL:
                $to = (array) ($block['to'] ?? []);
                $who = array_filter([
                    ($to['starter'] ?? false) ? __('rules.summary.to_starter') : null,
                    ($to[RuleFormat::OWNER] ?? false) ? __('rules.summary.to_owner') : null,
                    isset($to['role']) && is_scalar($to['role']) ? __('rules.summary.to_role', ['role' => (string) $to['role']]) : null,
                    isset($to['user']) && is_string($to['user']) ? __('rules.summary.to_user', ['field' => $this->label($base, $to['user'])]) : null,
                    ProcessSummary::people($to) !== null ? __('rules.summary.to_users', ['people' => ProcessSummary::people($to)]) : null,
                    isset($to['address']) && is_string($to['address']) ? __('rules.summary.to_address', ['address' => $to['address']]) : null,
                ]);
                $title = SummaryText::text($block[$block['command'] === RuleFormat::MAIL ? 'subject' : 'title'] ?? null);
                $text = __(match ($block['command']) {
                    RuleFormat::TASK => 'rules.summary.task',
                    RuleFormat::MAIL => 'rules.summary.mail',
                    default => 'rules.summary.notify',
                }, ['to' => implode(', ', $who), 'title' => $title]);

                // Frist der Aufgabe (B-142 P5.3b): Zeitpunkt oder Dauer.
                if ($block['command'] === RuleFormat::TASK) {
                    $timeout = $block['timeout'] ?? null;

                    if (is_string($timeout)) {
                        $text .= ' '.__('rules.summary.due_until', ['until' => $this->text->term($timeout, $base->name)]);
                    } elseif (is_array($timeout) && is_string($unit = array_key_first($timeout)) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($timeout[$unit])) {
                        $text .= ' '.trans_choice('rules.summary.due_'.$unit, $timeout[$unit], ['count' => $timeout[$unit]]);
                    }
                }

                // E-Mail nach aussen (B-142 P4.1, Nr. 91): heikel, darum mit Hinweis.
                return $block['command'] === RuleFormat::MAIL ? $text.' '.__('processes.summary.sensitive') : $text;

            case RuleFormat::START:
                $key = is_string($block['process'] ?? null) ? $block['process'] : '';
                $process = ProcessDefinition::startTarget($base->app_id, $key);

                $text = __('rules.summary.start', ['process' => $process?->displayName() ?? $key]);
                $params = is_array($block['params'] ?? null) ? $block['params'] : [];

                if ($params === []) {
                    return $text;
                }

                $declared = (array) (($process?->currentVersion() ?? $process?->latestVersion())?->document()['params'] ?? []);

                return $text.' '.__('rules.summary.start_params', ['params' => $this->text->arguments($params, $declared, $base->name)]);
        }

        return null;
    }

    private function label(CustomTable $table, string $name): string
    {
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name);

        return $field === null ? $name : (string) $field->label;
    }

    /** @param  list<string>  $parts */
    private function join(array $parts): string
    {
        if (count($parts) < 2) {
            return implode('', $parts);
        }

        $last = array_pop($parts);

        return implode(', ', $parts).' '.__('rules.summary.or').' '.$last;
    }
}
