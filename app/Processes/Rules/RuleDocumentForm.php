<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Processes\Forms\BlockIds;
use App\Processes\Forms\BlockParts;
use App\Processes\Forms\ChildrenPart;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\MailPart;
use App\Processes\Forms\NotifyPart;
use App\Processes\Forms\PartValues;
use App\Processes\Forms\RejectPart;
use App\Processes\Forms\SetPart;
use App\Processes\Forms\StartPart;
use App\Processes\Forms\UpdatePart;

/**
 * Formular „Wenn … und … dann“ einer Regel (B-142 P2.3, RULES.md §10.1, ARCHITECTURE Nr. 80) als Ansicht des JSON: Das
 * Dokument `saft-process/1` bleibt die einzige Quelle. state() macht aus einem Dokument den Zustand des Formulars,
 * document() aus dem Zustand wieder das Dokument; Prüfung, Zusammenfassung, Wirkung, Freigabe und Probelauf lesen nur
 * das Dokument. Ein Dokument, das das Formular nicht vollständig darstellen kann (unbekannte Schlüssel, Werte nicht als
 * Text), ergibt null: Dann bleibt es beim JSON.
 *
 * Zustand: `table`, `phase`, `events`, `fields`, `when` und `steps`, je Block `type` (set, reject, create, update,
 * children, notify, start) und `id`, dazu je Art `values` (Liste von Feld und Formel), `message`, `table`, `unless_linked`,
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

    /** Prozess starten (B-142 P3.2). */
    public const string START = 'start';

    /** Aufgabe an … (`task.create`, B-142 P3.3). */
    public const string TASK = 'task';

    /** E-Mail an … (`mail`, B-142 P4.1). */
    public const string MAIL = 'mail';

    /** Arten je Phase, in der Reihenfolge der Auswahl. */
    public const array TYPES = [
        RuleFormat::BEFORE => [self::SET, self::REJECT],
        RuleFormat::AFTER => [self::CREATE, self::UPDATE, self::CHILDREN, self::NOTIFY, self::MAIL, self::TASK, self::START],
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
            || ! PartValues::texts($trigger, ['table', 'when']) || ! PartValues::names($trigger['events'] ?? []) || ! PartValues::names($trigger['fields'] ?? [])
            || ! is_array($document['steps'] ?? []) || ! array_is_list($document['steps'] ?? [])) {
            return null;
        }

        $phase = (string) ($document['phase'] ?? RuleFormat::BEFORE);
        $steps = self::parts($phase)->states($document['steps'] ?? []);

        if ($steps === null) {
            return null;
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

        $steps = self::parts($phase)->blocks($state['steps'] ?? [], (new BlockIds)->reserve($state['steps'] ?? []));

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
     * Bausteine je Zeitpunkt (B-261, Nr. 84): vorher `set` und `reject`, nachher die Befehle, die Regeln mit den Läufen
     * teilen (anlegen, ändern, benachrichtigen), mit den Angaben der Regel.
     */
    public static function parts(string $phase): BlockParts
    {
        // Ein Block ohne Baustein sperrt nur seinen Schritt (B-142 P5.3a, Nr. 99).
        return ($phase === RuleFormat::AFTER
            ? new BlockParts(new CreatePart(unlessLinked: true), new ChildrenPart, new UpdatePart, new NotifyPart(['starter', RuleFormat::OWNER, 'role', 'user']), new MailPart, NotifyPart::task(), new StartPart)
            : new BlockParts(new SetPart, new RejectPart))->withRaw();
    }
}
