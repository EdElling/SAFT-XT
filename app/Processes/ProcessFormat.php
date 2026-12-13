<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Format `saft-process/1` (ARCHITECTURE Nr. 48, PROCESSES.md §6): Namen, Arten, Blöcke und Parametertypen an einer
 * Stelle. P1a.2 baut die Art `run` mit den Blöcken select, preview, foreach, command und if; die übrigen Arten und
 * Blöcke lehnt der ProcessValidator mit Hinweis auf ihre Etappe ab.
 */
final class ProcessFormat
{
    public const string FORMAT = 'saft-process/1';

    public const string RUN = 'run';

    /** Regel (B-142 P2.1, RULES.md, ARCHITECTURE Nr. 78): sofort beim Speichern, ohne Instanz; Format in Rules\RuleFormat. */
    public const string RULE = 'rule';

    /**
     * Prozess (B-142 P3.1, ARCHITECTURE Nr. 86): Ablauf mit Wartepunkten, in Stücken von Wartepunkt zu Wartepunkt
     * (ProcessFlow); mehrere offene Instanzen je Definition.
     */
    public const string PROCESS = 'process';

    /** Arten nach PROCESSES.md §6.1. */
    public const array KINDS = [self::RULE, self::RUN, self::PROCESS];

    public const string SELECT = 'select';

    public const string PREVIEW = 'preview';

    public const string FOREACH = 'foreach';

    public const string COMMAND = 'command';

    public const string IF = 'if';

    /** Blöcke, die P1a.2 ausführt. */
    public const array BLOCKS = [self::SELECT, self::PREVIEW, self::FOREACH, self::COMMAND, self::IF];

    /** Wartepunkt auf Zeit (`until` oder `for`, B-142 P3.1); nur in der Art „process“. */
    public const string WAIT = 'wait';

    /** Abbruch mit Meldung (`message`): Die Instanz endet „fehlgeschlagen“; was das Stück bis dahin tat, bleibt. */
    public const string FAIL = 'fail';

    /** Vorzeitiges Ende: Die Instanz endet „erledigt“. */
    public const string END = 'end';

    /**
     * Aufgabe für Menschen (B-142 P3.3, ARCHITECTURE Nr. 88): Freigeben oder Eingeben; die Instanz wartet, bis jemand sie
     * erledigt hat. Nur in der Art „process“, nicht in Regeln und Läufen (Frage 26).
     */
    public const string HUMAN = 'human';

    /** Blöcke der Art „process“ (P3.1, dazu P3.3 `human`), in jeder Tiefe. */
    public const array PROCESS_BLOCKS = [self::COMMAND, self::IF, self::WAIT, self::HUMAN, self::FAIL, self::END];

    /** Blöcke, die es nur in der Art „process“ gibt. */
    public const array PROCESS_ONLY = [self::WAIT, self::HUMAN, self::FAIL, self::END];

    /** Blöcke späterer Etappen (Meldung statt „unbekannt“). */
    public const array LATER_BLOCKS = ['repeat', 'call'];

    /** Schlüssel eines Blocks `human`; `kind` ist `approve` oder `input` (dann mit `fields` wie `params`). */
    public const array HUMAN_KEYS = ['id', 'block', 'kind', 'to', 'title', 'text', 'fields', 'timeout', 'on_timeout', 'as'];

    public const array HUMAN_KINDS = ['approve', 'input'];

    /** Ergebnis einer Freigabe als Variable (`@name.approved`, `@name.comment`). */
    public const array APPROVE_RESULT = ['approved' => 'boolean', 'comment' => 'text'];

    /**
     * To-do für Menschen ohne Warten (B-142 P3.3, Frage 26): legt eine Aufgabe in „Meine Aufgaben“ an; in Regeln
     * (nachher), Läufen und Prozessen.
     */
    public const string TASK = 'task.create';

    /** Schlüssel eines Befehlsblocks `task.create`. */
    public const array TASK_KEYS = ['id', 'block', 'command', 'to', 'title', 'text', 'timeout'];

    /** Einheiten von `wait for` mit ihrer Obergrenze (zusammen höchstens ein Jahr). */
    public const array WAIT_UNITS = ['minutes' => 525_600, 'hours' => 8_760, 'days' => 365];

    /** Angaben an `wait`, die es noch nicht gibt: `on` (Ereignis ohne Bedingung); `when` deckt es. */
    public const array WAIT_LATER = ['on'];

    /** Schlüssel eines Blocks `wait` (P3.1: `until`, `for`; P3.2: `when` mit `record`, `timeout`, `on_timeout`). */
    public const array WAIT_KEYS = ['id', 'block', 'until', 'for', 'when', 'record', 'timeout', 'on_timeout'];

    /**
     * Auslöser eines Prozesses mit Datensatz (B-142 P3.2, Nr. 87): Mit `events` startet er sich beim Speichern selbst
     * (Kurzform einer Regel), ohne `events` startet ihn nur `process.start` einer Regel derselben Tabelle.
     */
    public const string ON_RECORD = 'record';

    public const array TRIGGER_KEYS = ['on', 'table', 'events', 'fields', 'when'];

    /** Ereignisse, die einen Prozess starten; „gelöscht“ nicht (der Datensatz läge im Papierkorb). */
    public const array TRIGGER_EVENTS = ['created', 'updated'];

    /** Name der Variablen für den Datensatz des Prozesses (`@record`, `@record.feld`). */
    public const string RECORD_VARIABLE = 'record';

    /** Block einer Regel nachher bzw. Eintrag der Wirkung: einen Prozess für den auslösenden Datensatz starten. */
    public const string START = 'process.start';

    /**
     * Je Kind-Datensatz des Treffers ein record.create, danach ein record.update am Kind (`then`); zusammengesetzt im
     * ProcessRunner, kein eigener Befehl im Katalog (PROCESSES.md §8.3, B-142 P1b.2).
     */
    public const string CREATE_EACH = 'record.create_each';

    public const string UPDATE_WHERE = 'record.update_where';

    public const string DOCUMENT = 'document.generate';

    /** Befehle, die ein Lauf nutzen kann (P1a.2, dazu P1b.2: update_where, create_each und document.generate). */
    public const array COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore', self::UPDATE_WHERE, self::CREATE_EACH, self::DOCUMENT, 'notify', self::TASK];

    /**
     * Befehle, die ein Prozess nutzen kann (P3.1): ohne `record.create_each` (nur je Treffer); `document.generate` ohne
     * Sammeldatei.
     */
    public const array PROCESS_COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore', self::UPDATE_WHERE, self::DOCUMENT, 'notify', self::TASK];

    /** Sammeldatei eines Blocks document.generate (`collect`): ein PDF mit allen Dokumenten oder ein ZIP. */
    public const array COLLECT = ['pdf', 'zip'];

    /** Lesen der Auswahl: steht in der deklarierten Wirkung als record.search auf der Tabelle (Nr. 49). */
    public const string READ = 'record.search';

    public const array ON_ERROR = ['continue', 'pause', 'fail'];

    /** Vorschau nach Zeitplan (`schedule.preview`): warten auf Bestätigung oder ohne Bestätigung weiter. */
    public const string PREVIEW_WAIT = 'wait';

    public const string PREVIEW_SKIP = 'skip';

    public const array SCHEDULE_PREVIEW = [self::PREVIEW_WAIT, self::PREVIEW_SKIP];

    /** Arten von Parametern im Startdialog; `record` ist ein Datensatz einer Tabelle der App (`table`, B-142 P1b.2). */
    public const array PARAM_TYPES = ['date', 'number', 'text', 'boolean', self::RECORD_PARAM];

    public const string RECORD_PARAM = 'record';

    /** Typ eines festen Teils, der nur in Vergleichen und Textfeldern steht. */
    public const string TEXT = 'text';

    /** Schlüssel eines Datensatzes (@name): für Verknüpfungsfelder. */
    public const string KEY = 'key';

    /** Name von Parametern, Variablen und Blockschlüsseln. */
    public const string NAME_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    public const string ID_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

    /**
     * Verknüpfung der Kind-Tabelle auf die Tabelle der Treffer (create_each): die genannte (`via`) oder die einzige;
     * null, wenn es keine bzw. mehrere ohne Angabe gibt.
     */
    public static function childRelation(CustomTable $children, CustomTable $parent, mixed $via): ?string
    {
        $relations = $children->fields->filter(static fn (CustomField $field): bool => $field->is_active
            && $field->valueType() === FieldType::Relation
            && ($field->optionsArray()['table'] ?? null) === $parent->name);

        if (is_string($via)) {
            return $relations->firstWhere('name', $via)?->name;
        }

        return $relations->count() === 1 ? (string) $relations->first()?->name : null;
    }

    /**
     * Alle Befehlsblöcke $command in den Schritten, auch in foreach und if.
     *
     * @param  array<mixed>  $steps
     * @return list<array<string, mixed>>
     */
    public static function blocksOf(array $steps, string $command): array
    {
        $found = [];

        foreach ($steps as $block) {
            if (! is_array($block)) {
                continue;
            }

            $nested = match ($block['block'] ?? null) {
                self::FOREACH => [$block['do'] ?? []],
                self::IF => [$block['then'] ?? [], $block['else'] ?? []],
                self::WAIT, self::HUMAN => [$block['on_timeout'] ?? []],
                default => [],
            };

            if (($block['block'] ?? null) === self::COMMAND && ($block['command'] ?? null) === $command) {
                $found[] = $block;
            }

            foreach ($nested as $branch) {
                $found = [...$found, ...self::blocksOf(is_array($branch) ? $branch : [], $command)];
            }
        }

        return $found;
    }

    /** @param  array<mixed>  $steps */
    public static function uses(array $steps, string $command): bool
    {
        return self::blocksOf($steps, $command) !== [];
    }

    /** Typ eines Parameters in Formeln. */
    public static function formulaType(string $paramType): string
    {
        return match ($paramType) {
            'date' => FormulaAnalyzer::DATE,
            'number', 'boolean' => FormulaAnalyzer::NUMBER,
            self::RECORD_PARAM => self::KEY,
            default => self::TEXT,
        };
    }

    /** Kennung im Protokoll und in WriteOptions::$run. */
    public static function run(string $uuid): string
    {
        return 'process:'.$uuid;
    }

    /**
     * Kennung eines Laufs aus dem Assistenten (B-051 P6a.1a, PROCESSES.md §11): `assistant:<uuid>` des ersten Laufs
     * einer Folge (Stufe B); alle Glieder schreiben unter ihr.
     */
    public static function assistantRun(string $uuid): string
    {
        return 'assistant:'.$uuid;
    }

    /** Kennung der Rücknahme einer Instanz im Protokoll (Nr. 50). */
    public static function undoRun(string $uuid): string
    {
        return 'undo:'.$uuid;
    }
}
