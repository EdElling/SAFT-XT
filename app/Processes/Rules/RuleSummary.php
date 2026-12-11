<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\CustomTableLookup;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Support\Translations;

/**
 * Zusammenfassung einer Regel in Sätzen, ohne KI (RULES.md §10.1, B-142 P2.1): Auslöser, Bedingung (eingeklappt als
 * „Genaue Bedingung“), dann je Block ein Satz. Läuft auch auf ungültigen Entwürfen; was sich nicht lesen lässt, fällt
 * weg. Der Satz „Wenn … und … dann …“ in einem Stück kommt mit dem Formular (P2.3).
 */
final class RuleSummary
{
    public function __construct(private readonly CustomTableLookup $lookup) {}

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
        $fields = array_map(fn (mixed $name): string => $this->label($table, (string) $name), array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string')));
        $when = trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '');
        $line = ['depth' => 0, 'text' => __('rules.summary.trigger', [
            'table' => (string) $table->label,
            'events' => $this->join(array_map(static fn (string $event): string => __('rules.summary.events.'.$event), $events)),
        ]).($fields === [] ? '' : ' '.__('rules.summary.fields', ['fields' => $this->join($fields)]))
            .($when === '' ? '' : ' '.__('rules.summary.when'))];

        if ($when !== '') {
            $line['detail'] = $when;
        }

        $lines[] = $line;
        $lines[] = ['depth' => 0, 'text' => __('rules.summary.phase_before')];

        foreach ((array) ($document['steps'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['block'] ?? null) === RuleFormat::SET) {
                foreach ((array) ($block['values'] ?? []) as $name => $value) {
                    $lines[] = ['depth' => 1, 'text' => __('rules.summary.set', ['field' => $this->label($table, (string) $name), 'value' => is_scalar($value) ? (string) $value : ''])];
                }
            } elseif (($block['block'] ?? null) === RuleFormat::REJECT) {
                $message = $block['message'] ?? null;
                $lines[] = ['depth' => 1, 'text' => __('rules.summary.reject', ['message' => is_array($message) ? Translations::pick($message) : (is_string($message) ? $message : '')])];
            }
        }

        return $lines;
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
