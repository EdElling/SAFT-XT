<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Support\AppLocale;

/**
 * Formular „Wenn … und … dann“ einer Regel (B-142 P2.3, RULES.md §10.1, ARCHITECTURE Nr. 80) als Ansicht des JSON: Das
 * Dokument `saft-process/1` bleibt die einzige Quelle. state() macht aus einem Dokument den Zustand des Formulars,
 * document() aus dem Zustand wieder das Dokument; Prüfung, Zusammenfassung, Wirkung, Freigabe und Probelauf lesen nur
 * das Dokument. Ein Dokument, das das Formular nicht vollständig darstellen kann (unbekannte Schlüssel, Werte nicht als
 * Text), ergibt null: Dann bleibt es beim JSON.
 *
 * Zustand: `table`, `phase`, `events`, `fields`, `when` und `steps`, je Block `type` (set, reject, create, update,
 * children, notify) und `id`, dazu je Art `values` (Liste von Feld und Formel), `message`, `table`, `unless_linked`,
 * `record` (mit `table`, der Tabelle der Verknüpfung), `children`, `via`, `where`, `starter`, `role`, `user`, `title`, `text`. Texte stehen je Sprache; ein Text
 * ohne Sprache gilt als Text der Vorgabesprache. Die Reihenfolge der Ereignisse folgt RuleFormat::EVENTS.
 *
 * Seit P2.4: Das Ereignis `manual` (Knopf) steht allein, ohne `fields`; eine persönliche Regel hat einen
 * Schritt `notify` mit `owner` (an mich).
 *
 * @phpstan-type Value array{field: string, formula: string}
 * @phpstan-type Step array<string, mixed>
 * @phpstan-type State array{table: string, phase: string, events: list<string>, fields: list<string>, when: string, steps: array<string, Step>}
 */
final class RuleDocumentForm
{
    public const string SET = 'set';

    public const string REJECT = 'reject';

    public const string CREATE = 'create';

    public const string UPDATE = 'update';

    public const string CHILDREN = 'children';

    public const string NOTIFY = 'notify';

    /** Arten je Phase, in der Reihenfolge der Auswahl. */
    public const array TYPES = [
        RuleFormat::BEFORE => [self::SET, self::REJECT],
        RuleFormat::AFTER => [self::CREATE, self::UPDATE, self::CHILDREN, self::NOTIFY],
    ];

    /**
     * Zustand des Formulars; null, wenn das Formular das Dokument nicht vollständig darstellen kann.
     *
     * @param  array<string, mixed>  $document
     * @return State|null
     */
    public static function state(array $document): ?array
    {
        $trigger = $document['trigger'] ?? [];

        if (array_diff(array_keys($document), RuleFormat::ROOT_KEYS) !== [] || ! is_array($trigger)
            || array_diff(array_keys($trigger), RuleFormat::TRIGGER_KEYS) !== [] || ($trigger['on'] ?? 'record') !== 'record'
            || ! in_array($document['phase'] ?? RuleFormat::BEFORE, [RuleFormat::BEFORE, RuleFormat::AFTER], true)
            || ! self::texts($trigger, ['table', 'when']) || ! self::names($trigger['events'] ?? []) || ! self::names($trigger['fields'] ?? [])
            || ! is_array($document['steps'] ?? []) || ! array_is_list($document['steps'] ?? [])) {
            return null;
        }

        $phase = (string) ($document['phase'] ?? RuleFormat::BEFORE);
        $steps = [];

        foreach ($document['steps'] ?? [] as $i => $block) {
            $step = is_array($block) ? self::step($block, $phase) : null;

            if ($step === null) {
                return null;
            }

            $steps['b'.$i] = $step;
        }

        return [
            'table' => (string) ($trigger['table'] ?? ''),
            'phase' => $phase,
            'events' => array_values(array_intersect(RuleFormat::EVENTS, (array) ($trigger['events'] ?? []))),
            'fields' => array_values((array) ($trigger['fields'] ?? [])),
            'when' => (string) ($trigger['when'] ?? ''),
            'steps' => $steps,
        ];
    }

    /**
     * Dokument aus dem Zustand; Format, Art, Schlüssel, Name, Beschreibung und Wirkung kommen aus $base.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    public static function document(array $state, array $base): array
    {
        $phase = ($state['phase'] ?? null) === RuleFormat::AFTER ? RuleFormat::AFTER : RuleFormat::BEFORE;
        $events = array_values(array_intersect(RuleFormat::EVENTS, (array) ($state['events'] ?? [])));
        // Der Knopf steht allein (P2.4).
        $events = in_array(RuleFormat::MANUAL, $events, true) ? [RuleFormat::MANUAL] : $events;
        $fields = in_array(RuleFormat::UPDATED, $events, true) ? array_values(array_filter((array) ($state['fields'] ?? []), 'is_string')) : [];
        $when = trim((string) ($state['when'] ?? ''));

        $trigger = ['on' => 'record', 'table' => (string) ($state['table'] ?? ''), 'events' => $events];

        if ($fields !== []) {
            $trigger['fields'] = $fields;
        }

        if ($when !== '') {
            $trigger['when'] = $when;
        }

        $steps = [];
        $ids = [];

        foreach (array_values(array_filter((array) ($state['steps'] ?? []), 'is_array')) as $step) {
            if (! in_array($step['type'] ?? null, self::TYPES[$phase], true)) {
                continue;
            }

            $id = self::id($step, $ids);
            $steps[] = ['id' => $id, ...self::block($step)];
        }

        return array_filter([
            'format' => $base['format'] ?? 'saft-process/1',
            'kind' => $base['kind'] ?? 'rule',
            'key' => $base['key'] ?? null,
            'name' => $base['name'] ?? null,
            'description' => $base['description'] ?? null,
            'trigger' => $trigger,
            'phase' => $phase,
            'effect' => $base['effect'] ?? [],
            'steps' => $steps,
        ], static fn (mixed $value, string $key): bool => $value !== null || ! in_array($key, ['key', 'name', 'description'], true), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Bedingung der Vorlage „Feld wechselt auf Wert“ (RULES.md §4.1): `changed(feld) and feld = 'wert'`; Ja/Nein als 1
     * bzw. 0 (FORMULA_SPEC Abschnitt 7).
     */
    public static function switchesTo(string $field, string|bool $value): string
    {
        $literal = is_bool($value) ? ($value ? '1' : '0') : "'".str_replace("'", "''", $value)."'";

        return "changed({$field}) and {$field} = {$literal}";
    }

    /**
     * @param  array<string, mixed>  $block
     * @return Step|null
     */
    private static function step(array $block, string $phase): ?array
    {
        $id = $block['id'] ?? '';
        $kind = $block['block'] ?? null;

        if (! is_string($id)) {
            return null;
        }

        $step = match (true) {
            $phase === RuleFormat::BEFORE && $kind === RuleFormat::SET => self::only($block, RuleFormat::SET_KEYS) && self::values($block['values'] ?? [])
                ? ['type' => self::SET, 'values' => self::valueRows($block['values'] ?? [])] : null,
            $phase === RuleFormat::BEFORE && $kind === RuleFormat::REJECT => self::only($block, RuleFormat::REJECT_KEYS) && self::translatable($block['message'] ?? '')
                ? ['type' => self::REJECT, 'message' => self::localized($block['message'] ?? '')] : null,
            $phase === RuleFormat::AFTER && $kind === RuleFormat::COMMAND => self::command($block),
            default => null,
        };

        return $step === null ? null : ['id' => $id, ...$step];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return Step|null
     */
    private static function command(array $block): ?array
    {
        $command = $block['command'] ?? null;

        if ($command === RuleFormat::CREATE) {
            return self::only($block, RuleFormat::CREATE_KEYS) && self::texts($block, ['table', 'unless_linked']) && self::values($block['values'] ?? [])
                ? ['type' => self::CREATE, 'table' => (string) ($block['table'] ?? ''), 'unless_linked' => $block['unless_linked'] ?? null, 'values' => self::valueRows($block['values'] ?? [])]
                : null;
        }

        if ($command === RuleFormat::UPDATE) {
            if (! self::only($block, RuleFormat::UPDATE_KEYS) || ! self::texts($block, ['table', 'record', 'children', 'via', 'where']) || ! self::values($block['values'] ?? [])) {
                return null;
            }

            return isset($block['children'])
                ? (isset($block['table']) || isset($block['record']) ? null : ['type' => self::CHILDREN, 'children' => (string) $block['children'], 'via' => $block['via'] ?? null, 'where' => (string) ($block['where'] ?? ''), 'values' => self::valueRows($block['values'] ?? [])])
                : (isset($block['via']) || isset($block['where']) ? null : ['type' => self::UPDATE, 'record' => (string) ($block['record'] ?? ''), 'table' => (string) ($block['table'] ?? ''), 'values' => self::valueRows($block['values'] ?? [])]);
        }

        if ($command === RuleFormat::NOTIFY) {
            $to = $block['to'] ?? [];

            if (! self::only($block, RuleFormat::NOTIFY_KEYS) || ! is_array($to) || array_diff(array_keys($to), RuleFormat::NOTIFY_TO) !== []
                || ! is_bool($to['starter'] ?? false) || ! is_bool($to[RuleFormat::OWNER] ?? false) || ! self::texts($to, ['role', 'user'])
                || ! self::translatable($block['title'] ?? '') || ! self::translatable($block['text'] ?? '')) {
                return null;
            }

            return [
                'type' => self::NOTIFY,
                'starter' => (bool) ($to['starter'] ?? false),
                'owner' => (bool) ($to[RuleFormat::OWNER] ?? false),
                'role' => $to['role'] ?? null,
                'user' => $to['user'] ?? null,
                'title' => self::localized($block['title'] ?? ''),
                'text' => self::localized($block['text'] ?? ''),
            ];
        }

        return null;
    }

    /**
     * Block des Dokuments aus einem Schritt des Formulars (ohne `id`).
     *
     * @param  Step  $step
     * @return array<string, mixed>
     */
    private static function block(array $step): array
    {
        $values = self::valueMap($step['values'] ?? []);

        return match ($step['type']) {
            self::SET => ['block' => RuleFormat::SET, 'values' => $values],
            self::REJECT => ['block' => RuleFormat::REJECT, 'message' => self::cleanTexts($step['message'] ?? [])],
            self::CREATE => array_filter([
                'block' => RuleFormat::COMMAND, 'command' => RuleFormat::CREATE, 'table' => (string) ($step['table'] ?? ''),
                'unless_linked' => filled($step['unless_linked'] ?? null) ? (string) $step['unless_linked'] : null,
                'values' => $values,
            ], static fn (mixed $v): bool => $v !== null),
            self::UPDATE => [
                'block' => RuleFormat::COMMAND, 'command' => RuleFormat::UPDATE,
                'table' => (string) ($step['table'] ?? ''), 'record' => (string) ($step['record'] ?? ''), 'values' => $values,
            ],
            self::CHILDREN => array_filter([
                'block' => RuleFormat::COMMAND, 'command' => RuleFormat::UPDATE, 'children' => (string) ($step['children'] ?? ''),
                'via' => filled($step['via'] ?? null) ? (string) $step['via'] : null,
                'where' => filled($step['where'] ?? null) ? trim((string) $step['where']) : null,
                'values' => $values,
            ], static fn (mixed $v): bool => $v !== null),
            default => array_filter([
                'block' => RuleFormat::COMMAND, 'command' => RuleFormat::NOTIFY,
                'to' => array_filter([
                    'starter' => ($step['starter'] ?? false) ? true : null,
                    RuleFormat::OWNER => ($step['owner'] ?? false) ? true : null,
                    'role' => filled($step['role'] ?? null) ? (string) $step['role'] : null,
                    'user' => filled($step['user'] ?? null) ? (string) $step['user'] : null,
                ], static fn (mixed $v): bool => $v !== null),
                'title' => self::cleanTexts($step['title'] ?? []),
                'text' => self::cleanTexts($step['text'] ?? []) ?: null,
            ], static fn (mixed $v): bool => $v !== null),
        };
    }

    /**
     * Stabile Kennung: die vorhandene oder Art mit laufender Nummer.
     *
     * @param  Step  $step
     * @param  array<string, true>  $ids
     */
    private static function id(array $step, array &$ids): string
    {
        $id = is_string($step['id'] ?? null) ? trim($step['id']) : '';

        if ($id === '' || isset($ids[$id]) || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) !== 1) {
            $base = (string) $step['type'];
            $n = 1;
            $id = $base;

            while (isset($ids[$id])) {
                $id = $base.'_'.(++$n);
            }
        }

        $ids[$id] = true;

        return $id;
    }

    /** @param  array<string, mixed>  $block  @param  list<string>  $keys */
    private static function only(array $block, array $keys): bool
    {
        return array_diff(array_keys($block), $keys) === [];
    }

    /**
     * Sind die genannten Schlüssel Text oder fehlen sie?
     *
     * @param  array<string, mixed>  $array
     * @param  list<string>  $keys
     */
    private static function texts(array $array, array $keys): bool
    {
        foreach ($keys as $key) {
            if (isset($array[$key]) && ! is_string($array[$key])) {
                return false;
            }
        }

        return true;
    }

    private static function names(mixed $list): bool
    {
        return is_array($list) && array_is_list($list) && array_filter($list, 'is_string') === $list;
    }

    private static function values(mixed $values): bool
    {
        return is_array($values) && ($values === [] || ! array_is_list($values)) && array_filter($values, 'is_string') === $values;
    }

    private static function translatable(mixed $text): bool
    {
        return is_string($text) || (is_array($text) && ($text === [] || ! array_is_list($text)) && array_filter($text, 'is_string') === $text);
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, Value>
     */
    private static function valueRows(array $values): array
    {
        $rows = [];

        foreach ($values as $field => $formula) {
            $rows['v-'.$field] = ['field' => (string) $field, 'formula' => $formula];
        }

        return $rows;
    }

    /** @return array<string, string> */
    private static function valueMap(mixed $rows): array
    {
        $values = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && filled($row['field'] ?? null)) {
                $values[(string) $row['field']] = trim((string) ($row['formula'] ?? ''));
            }
        }

        return $values;
    }

    /**
     * Text je Sprache; ein Text ohne Sprache gilt für die Vorgabesprache.
     *
     * @return array<string, string>
     */
    private static function localized(string|array $text): array
    {
        return is_string($text) ? ($text === '' ? [] : [AppLocale::default() => $text]) : $text;
    }

    /**
     * Texte je Sprache ohne leere.
     *
     * @return array<string, string>
     */
    private static function cleanTexts(mixed $texts): array
    {
        return array_filter(array_map(static fn (mixed $t): string => trim((string) $t), is_array($texts) ? $texts : []), static fn (string $t): bool => $t !== '');
    }
}
