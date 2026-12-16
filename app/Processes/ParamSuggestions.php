<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Support\Translations;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Feste Werte eines Laufs des Assistenten als Parameter vorschlagen (B-228, Nachtrag zu ARCHITECTURE Nr. 51): ohne KI aus
 * der Definition. Kandidaten sind Vergleiche eines Felds mit einem festen Wert in der Auswahl (`where` von `select`) und in
 * Bedingungen von `if` (`offen > 500`, `coalesce(mahnstufe, 0) < 3`, `faellig_am < '2026-11-09'`, `today()`,
 * `add_days(today(), n)`) sowie Werte von `record.create`/`record.update`, die ganz aus einem Literal bestehen. Nie:
 * Schlüssel, `id`, Verknüpfungen, Benutzer- und Dateifelder, Literale in Rechnungen, Platzhalter, die Bedingungen von
 * `record.update_where` und `record.create_each` (sie gehen als Text an den Befehl). Dasselbe Feld mit demselben Wert wird
 * ein Parameter, auch an mehreren Stellen. Ein festes Datum wird relativ zum Start der Instanz (Nr. 48): aus
 * `'2026-11-09'` bei Start am 09.12.2026 die Vorgabe `add_days(today(), -30)`; nur feste Datumswerte sind vorgewählt.
 * Eingesetzt wird `param(name)` an Ort und Stelle, der Rest der Formel bleibt, wie er ist.
 */
final readonly class ParamSuggestions
{
    private const string DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}$/';

    public function __construct(private Parser $parser, private CustomTableLookup $lookup, private ProcessExpressions $expressions) {}

    /**
     * @param  array<string, mixed>  $document
     * @return list<array{name: string, type: string, label: array<string, string>, default: string, chosen: bool, places: list<array{kind: string, text: string}>}>
     */
    public function suggest(array $document, CarbonImmutable $reference): array
    {
        return array_map(static fn (array $group): array => [
            'name' => $group['name'],
            'type' => $group['type'],
            'label' => $group['label'],
            'default' => $group['default'],
            'chosen' => $group['chosen'],
            'places' => array_map(static fn (array $o): array => ['kind' => $o['kind'], 'text' => $o['text']], $group['occurrences']),
        ], $this->groups($document, $reference));
    }

    /**
     * Gewählte Vorschläge einsetzen: `param(name)` an jeder Stelle, dazu der Parameter mit Bezeichnung und Vorgabe (Pflicht
     * ausser Ja/Nein). $chosen nennt je Name die Bezeichnung in der Sprache $locale und die Vorgabe als Formel.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, array{label?: string|null, default?: string|null}>  $chosen
     * @return array<string, mixed>
     *
     * @throws FieldRuleException bei einer Vorgabe, die keine gültige Formel ohne Felder ist
     */
    public function apply(array $document, array $chosen, CarbonImmutable $reference, string $locale): array
    {
        $edits = [];
        $params = array_values(array_filter((array) ($document['params'] ?? []), 'is_array'));

        foreach ($this->groups($document, $reference) as $group) {
            if (! array_key_exists($group['name'], $chosen)) {
                continue;
            }

            $input = $chosen[$group['name']];
            $label = trim((string) ($input['label'] ?? ''));
            $label = $label === '' ? $group['label'] : [...$group['label'], $locale => $label];
            $default = trim((string) ($input['default'] ?? ''));
            $default = $default === '' ? $group['default'] : $default;

            try {
                $this->expressions->constant($default, $group['type'], new ProcessScope, $reference);
            } catch (FormulaException $e) {
                throw new FieldRuleException(__('processes.errors.param_default', ['label' => Translations::pick($label, $group['name']), 'message' => $e->getMessage()]),
                    'processes.param_default', 'params');
            }

            foreach ($group['occurrences'] as $occurrence) {
                $edits[implode("\0", $occurrence['path'])][] = [...$occurrence, 'replacement' => 'param('.$group['name'].')'];
            }

            $param = ['name' => $group['name'], 'type' => $group['type'], 'label' => $label, 'default' => $default, 'required' => $group['type'] !== 'boolean'];

            if ($group['options_of'] !== null) {
                $param[ProcessFormat::OPTIONS_OF] = $group['options_of'];
            }

            $params[] = $param;
        }

        foreach ($edits as $list) {
            $path = $list[0]['path'];
            $text = (string) self::get($document, $path);
            usort($list, static fn (array $a, array $b): int => $b['span'][0] <=> $a['span'][0]);

            foreach ($list as $edit) {
                [$start, $length] = $edit['span'];
                $text = mb_substr($text, 0, $start).$edit['replacement'].mb_substr($text, $start + $length);
            }

            self::set($document, $path, $text);
        }

        if ($params !== []) {
            $document['params'] = $params;
        }

        return $document;
    }

    /**
     * Kandidaten, zusammengefasst nach Feld und Wert, mit freien Namen.
     *
     * @param  array<string, mixed>  $document
     * @return list<array{name: string, type: string, label: array<string, string>, default: string, chosen: bool, options_of: array{table: string, field: string}|null, occurrences: list<array{path: list<int|string>, span: array{int, int}, kind: string, text: string}>}>
     */
    private function groups(array $document, CarbonImmutable $reference): array
    {
        $found = [];
        $this->steps((array) ($document['steps'] ?? []), ['steps'], null, null, $reference, $found);

        $groups = [];

        foreach ($found as $occurrence) {
            $key = $occurrence['field']->id.'|'.$occurrence['via']?->id.'|'.$occurrence['type'].'|'.$occurrence['literal'];
            $groups[$key] ??= ['field' => $occurrence['field'], 'via' => $occurrence['via'], 'type' => $occurrence['type'], 'default' => $occurrence['default'], 'chosen' => $occurrence['chosen'], 'occurrences' => []];
            $groups[$key]['occurrences'][] = ['path' => $occurrence['path'], 'span' => $occurrence['span'], 'kind' => $occurrence['kind'], 'text' => $occurrence['text']];
        }

        $taken = array_fill_keys(array_map(static fn (array $p): string => (string) ($p['name'] ?? ''), array_filter((array) ($document['params'] ?? []), 'is_array')), true);
        $perField = [];
        $result = [];

        foreach ($groups as $group) {
            /** @var CustomField $field */
            $field = $group['field'];
            $base = preg_match(ProcessFormat::NAME_PATTERN, $field->name) === 1 ? substr($field->name, 0, 60) : 'wert';

            for ($name = $base, $i = 2; isset($taken[$name]); $i++) {
                $name = $base.'_'.$i;
            }

            $taken[$name] = true;
            $count = $perField[$field->id] = ($perField[$field->id] ?? 0) + 1;
            $label = self::label($field);

            if ($group['via'] instanceof CustomField) {
                $via = self::label($group['via']);
                $label = array_map(static fn (string $text, string $locale): string => ($via[$locale] ?? Translations::pick($via)).' · '.$text, $label, array_keys($label));
                $label = array_combine(array_keys(self::label($field)), $label);
            }

            $result[] = [
                'name' => $name,
                'type' => $group['type'],
                'label' => $count > 1 ? array_map(static fn (string $text): string => $text.' ('.$count.')', $label) : $label,
                'default' => $group['default'],
                'chosen' => $group['chosen'],
                // Ein Text aus einem Vergleich mit einem Auswahlfeld wird eine Auswahlliste mit dessen Optionen (B-236).
                'options_of' => $group['type'] === ProcessFormat::TEXT && $field->valueType() === FieldType::Select && $field->custom_table !== null
                    ? ['table' => (string) $field->custom_table->name, 'field' => (string) $field->name] : null,
                'occurrences' => $group['occurrences'],
            ];
        }

        return $result;
    }

    /**
     * @param  array<mixed>  $steps
     * @param  list<int|string>  $path
     * @param  list<array<string, mixed>>  $found
     */
    private function steps(array $steps, array $path, ?CustomTable $hit, ?CustomTable $selected, CarbonImmutable $reference, array &$found): ?CustomTable
    {
        foreach ($steps as $i => $block) {
            if (! is_array($block)) {
                continue;
            }

            $at = [...$path, $i];

            switch ($block['block'] ?? null) {
                case ProcessFormat::SELECT:
                    $table = $this->table($block['table'] ?? null);

                    if ($table !== null && is_string($block['where'] ?? null)) {
                        $this->condition($block['where'], [...$at, 'where'], $table, 'select', $reference, $found);
                    }

                    $selected ??= $table;
                    break;
                case ProcessFormat::FOREACH:
                    $this->steps((array) ($block['do'] ?? []), [...$at, 'do'], $selected, $selected, $reference, $found);
                    break;
                case ProcessFormat::IF:
                    if ($hit !== null && is_string($block['condition'] ?? null)) {
                        $this->condition($block['condition'], [...$at, 'condition'], $hit, 'if', $reference, $found);
                    }

                    foreach (['then', 'else'] as $branch) {
                        $this->steps((array) ($block[$branch] ?? []), [...$at, $branch], $hit, $selected, $reference, $found);
                    }
                    break;
                case ProcessFormat::COMMAND:
                    $command = $block['command'] ?? null;

                    if (in_array($command, ['record.create', 'record.update'], true) && is_array($block['values'] ?? null)) {
                        $table = isset($block['table']) ? $this->table($block['table']) : ($command === 'record.update' ? $hit : null);

                        foreach ($table === null ? [] : $block['values'] as $name => $expression) {
                            $field = is_string($name) && is_string($expression) ? $this->field($table, $name) : null;

                            if ($field !== null) {
                                $this->value($expression, [...$at, 'values', $name], $field, $reference, $found);
                            }
                        }
                    }
                    break;
            }
        }

        return $selected;
    }

    /**
     * Vergleiche in einer Bedingung, über and/or/not hinweg; nie in anderen Funktionen (exists() meint eine andere Tabelle).
     *
     * @param  list<int|string>  $path
     * @param  list<array<string, mixed>>  $found
     */
    private function condition(string $formula, array $path, CustomTable $table, string $kind, CarbonImmutable $reference, array &$found): void
    {
        try {
            $ast = $this->parser->parse($formula);
        } catch (Throwable) {
            return;
        }

        $walk = function (array $node) use (&$walk, $formula, $path, $table, $kind, $reference, &$found): void {
            if (in_array($node['op'] ?? null, ['and', 'or'], true)) {
                $walk($node['left']);
                $walk($node['right']);

                return;
            }

            if (($node['call'] ?? null) === 'not') {
                foreach ((array) $node['args'] as $arg) {
                    $walk((array) $arg);
                }

                return;
            }

            if (! in_array($node['op'] ?? null, Parser::COMPARISONS, true)) {
                return;
            }

            foreach ([[$node['left'], $node['right']], [$node['right'], $node['left']]] as [$side, $constant]) {
                [$field, $via] = $this->fieldSide((array) $side, $table) ?? [null, null];
                $value = $field === null ? null : $this->constant((array) $constant, $field, $reference);
                $span = $value === null ? null : self::span($formula, (array) $constant);

                if ($field !== null && $value !== null && $span !== null) {
                    $found[] = [...$value, 'field' => $field, 'via' => $via, 'path' => $path, 'span' => $span, 'kind' => $kind, 'text' => Printer::print($node)];

                    return;
                }
            }
        };

        $walk($ast);
    }

    /**
     * Ein Wert, der ganz aus einem Literal besteht (`20`, `'gemahnt'`, `'2026-12-31'`).
     *
     * @param  list<int|string>  $path
     * @param  list<array<string, mixed>>  $found
     */
    private function value(string $expression, array $path, CustomField $field, CarbonImmutable $reference, array &$found): void
    {
        try {
            $ast = $this->parser->parse($expression);
        } catch (Throwable) {
            return;
        }

        $value = isset($ast['call']) ? null : $this->constant($ast, $field, $reference);

        if ($value !== null) {
            $found[] = [...$value, 'field' => $field, 'via' => null, 'path' => $path, 'span' => [0, mb_strlen($expression)], 'kind' => 'value',
                'text' => $field->name.' = '.trim($expression)];
        }
    }

    /**
     * Die Seite eines Vergleichs, die genau ein Feld liest: das Feld, ein Pfad über eine Verknüpfung (`rechnung.status`)
     * oder eine Funktion über genau ein Feld (`coalesce(mahnstufe, 0)`). Variablen, Parameter und Aggregate nie.
     *
     * @param  array<string, mixed>  $node
     * @return array{CustomField, CustomField|null}|null Feld und, bei einem Pfad, die Verknüpfung
     */
    private function fieldSide(array $node, CustomTable $table): ?array
    {
        $refs = [];
        $collect = static function (array $n) use (&$collect, &$refs): void {
            if (isset($n['field']) || isset($n['path']) || isset($n['var']) || isset($n['agg']) || isset($n['master']) || in_array($n['call'] ?? null, ['param', 'user', 'has_role', 'exists', 'notexists'], true)) {
                $refs[] = $n;

                return;
            }

            foreach ([$n['left'] ?? null, $n['right'] ?? null, $n['neg'] ?? null, ...(array) ($n['args'] ?? [])] as $child) {
                if (is_array($child)) {
                    $collect($child);
                }
            }
        };
        $collect($node);

        if (count($refs) !== 1) {
            return null;
        }

        $ref = $refs[0];

        if (isset($ref['field'])) {
            $field = $this->field($table, (string) $ref['field']);

            return $field === null ? null : [$field, null];
        }

        if (isset($ref['path']) && count((array) $ref['path']) === 2) {
            [$relation, $name] = array_values((array) $ref['path']);
            $link = $this->field($table, (string) $relation, true);
            $target = $link === null ? null : $this->table($link->optionsArray()['table'] ?? null);

            $field = $target === null ? null : $this->field($target, (string) $name);

            return $field === null || $link === null ? null : [$field, $link];
        }

        return null;
    }

    /**
     * Ein fester Wert passend zum Feld: Art des Parameters, Vorgabe, Schlüssel zum Zusammenfassen, vorgewählt.
     *
     * @param  array<string, mixed>  $node
     * @return array{type: string, default: string, literal: string, chosen: bool}|null
     */
    private function constant(array $node, CustomField $field, CarbonImmutable $reference): ?array
    {
        $type = $field->valueType();

        if (in_array($type, [FieldType::Date, FieldType::DateTime], true)) {
            if (isset($node['str']) && preg_match(self::DATE_PATTERN, (string) $node['str']) === 1 && self::validDate((string) $node['str'])) {
                $days = (int) $reference->startOfDay()->diffInDays(CarbonImmutable::parse((string) $node['str'])->startOfDay(), false);

                return ['type' => 'date', 'default' => $days === 0 ? 'today()' : 'add_days(today(), '.$days.')', 'literal' => (string) $node['str'], 'chosen' => true];
            }

            $relative = ($node['call'] ?? null) === 'today' && $node['args'] === []
                || ($node['call'] ?? null) === 'add_days' && count((array) $node['args']) === 2
                && (($node['args'][0]['call'] ?? null) === 'today') && self::number((array) $node['args'][1]) !== null;

            return $relative ? ['type' => 'date', 'default' => Printer::print($node), 'literal' => Printer::print($node), 'chosen' => false] : null;
        }

        if (in_array($type, [FieldType::Integer, FieldType::Decimal], true) && ($number = self::number($node)) !== null) {
            return ['type' => 'number', 'default' => $number, 'literal' => $number, 'chosen' => false];
        }

        if ($type === FieldType::Boolean && in_array(self::number($node), ['0', '1'], true)) {
            return ['type' => 'boolean', 'default' => (string) self::number($node), 'literal' => (string) self::number($node), 'chosen' => false];
        }

        if (in_array($type, [FieldType::String, FieldType::Text, FieldType::Select], true) && isset($node['str']) && $node['str'] !== '') {
            return ['type' => 'text', 'default' => Printer::print($node), 'literal' => (string) $node['str'], 'chosen' => false];
        }

        return null;
    }

    /** @return array<string, string> Bezeichnung des Felds in allen Sprachen, sonst sein Name */
    private static function label(CustomField $field): array
    {
        $label = array_filter((array) $field->getTranslations('label'), 'is_string');

        return $label === [] ? [app()->getLocale() => $field->name] : $label;
    }

    /** @param  array<string, mixed>  $node */
    private static function number(array $node): ?string
    {
        return match (true) {
            isset($node['num']) => (string) $node['num'],
            isset($node['neg']['num']) => '-'.$node['neg']['num'],
            default => null,
        };
    }

    private static function validDate(string $text): bool
    {
        [$year, $month, $day] = array_map('intval', explode('-', $text));

        return checkdate($month, $day, $year);
    }

    /**
     * Stelle eines festen Werts in der Formel, in Zeichen ab 0: [Beginn, Länge]. Die Knoten tragen ihre Position (`pos`,
     * ab 1); die Länge folgt aus dem Text an dieser Stelle.
     *
     * @param  array<string, mixed>  $node
     * @return array{int, int}|null
     */
    private static function span(string $formula, array $node): ?array
    {
        if (isset($node['neg'])) {
            $inner = self::span($formula, (array) $node['neg']);
            $start = $inner === null ? -1 : $inner[0] - 1;

            while ($start >= 0 && ctype_space(mb_substr($formula, $start, 1))) {
                $start--;
            }

            return $inner !== null && $start >= 0 && mb_substr($formula, $start, 1) === '-' ? [$start, $inner[0] + $inner[1] - $start] : null;
        }

        $start = (int) ($node['pos'] ?? 0) - 1;

        if ($start < 0) {
            return null;
        }

        $rest = mb_substr($formula, $start);

        if (isset($node['num']) || isset($node['str'])) {
            $pattern = isset($node['num']) ? '/^\d+(?:\.\d+)?/' : "/^'(?:[^']|'')*'/u";

            return preg_match($pattern, $rest, $m) === 1 ? [$start, mb_strlen($m[0])] : null;
        }

        if (! isset($node['call'])) {
            return null;
        }

        $open = mb_strpos($rest, '(');

        for ($i = $open === false ? PHP_INT_MAX : $open, $depth = 0, $quoted = false, $length = mb_strlen($rest); $i < $length; $i++) {
            $char = mb_substr($rest, $i, 1);

            if ($char === "'") {
                $quoted = ! $quoted;
            } elseif (! $quoted && $char === '(') {
                $depth++;
            } elseif (! $quoted && $char === ')' && --$depth === 0) {
                return [$start, $i + 1];
            }
        }

        return null;
    }

    private function table(mixed $name): ?CustomTable
    {
        return is_string($name) ? $this->lookup->byName($name)?->loadMissing('fields') : null;
    }

    /** Ein aktives Feld, das ein Parameter werden kann (bzw. mit $relation die Verknüpfung eines Pfads); nie `id`. */
    private function field(CustomTable $table, string $name, bool $relation = false): ?CustomField
    {
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);

        if (! $field instanceof CustomField || $name === 'id') {
            return null;
        }

        $isRelation = $field->valueType() === FieldType::Relation;

        return $relation === $isRelation ? $field : null;
    }

    /**
     * @param  array<mixed>  $document
     * @param  list<int|string>  $path
     */
    private static function get(array $document, array $path): mixed
    {
        foreach ($path as $key) {
            $document = is_array($document) ? ($document[$key] ?? null) : null;
        }

        return $document;
    }

    /**
     * @param  array<mixed>  $document
     * @param  list<int|string>  $path
     */
    private static function set(array &$document, array $path, string $value): void
    {
        $target = &$document;

        foreach ($path as $key) {
            $target = &$target[$key];
        }

        $target = $value;
    }
}
