<?php

declare(strict_types=1);

namespace App\Processes\Rules;

/**
 * Format einer Regel in `saft-process/1` mit `kind: rule` (B-142 P2.1, RULES.md §9, ARCHITECTURE Nr. 78):
 *
 *     { "format": "saft-process/1", "kind": "rule", "key": "kurs-voll",
 *       "trigger": { "on": "record", "table": "anmeldungen", "events": ["created"], "fields": [], "when": "…" },
 *       "phase": "before",
 *       "effect": [ { "command": "record.search", "table": "kurse" } ],
 *       "steps": [ { "id": "voll", "block": "reject", "message": { "de": "Der Kurs ist voll." } } ] }
 *
 * P2.1 baut die Phase vorher mit den Blöcken `reject` und `set`. P2.2 die Phase nachher mit Blöcken `command`
 * (RULES.md §6, ARCHITECTURE Nr. 79):
 *
 *     { "id": "lieferung", "block": "command", "command": "record.create", "table": "lieferungen",
 *       "unless_linked": "auftrag", "values": { "status": "'offen'" } }
 *     { "id": "auftrag", "block": "command", "command": "record.update", "table": "auftraege", "record": "auftrag",
 *       "values": { "status": "'geliefert'" } }                                     – Haupt-Datensatz über die Verknüpfung
 *     { "id": "pos", "block": "command", "command": "record.update", "children": "positionen", "via": "auftrag",
 *       "where": "status = 'offen'", "values": { "status": "'storniert'" } }        – Kind-Datensätze
 *     { "id": "info", "block": "command", "command": "notify", "to": { "role": "Versand" }, "title": "…", "text": "…" }
 */
final class RuleFormat
{
    public const string CREATED = 'created';

    public const string UPDATED = 'updated';

    public const string DELETED = 'deleted';

    /**
     * Knopf in der Datenzeile bzw. Sammelaktion (B-142 P2.4, Nr. 82): eine Regel ohne Speichern, nur nachher, allein.
     */
    public const string MANUAL = 'manual';

    /** Auslöser (RULES.md §4.1); `manual` steht allein (P2.4). */
    public const array EVENTS = [self::CREATED, self::UPDATED, self::DELETED, self::MANUAL];

    /** Auslöser beim Speichern bzw. Löschen eines Datensatzes. */
    public const array RECORD_EVENTS = [self::CREATED, self::UPDATED, self::DELETED];

    /** Auslöser einer persönlichen Benachrichtigung (P2.4, Nr. 51). */
    public const array PERSONAL_EVENTS = [self::CREATED, self::UPDATED];

    /** Empfängerin einer persönlichen Benachrichtigung: `"to": {"owner": true}` (P2.4). */
    public const string OWNER = 'owner';

    /** Empfänger von `notify` in Regeln. */
    public const array NOTIFY_TO = ['starter', 'role', 'user', 'users', self::OWNER];

    public const string BEFORE = 'before';

    public const string AFTER = 'after';

    /** Speichern bzw. Löschen mit Meldung verhindern. */
    public const string REJECT = 'reject';

    /** Felder dieses Datensatzes setzen. */
    public const string SET = 'set';

    public const array BLOCKS = [self::REJECT, self::SET];

    /** Befehl des Katalogs, nur in der Phase nachher. */
    public const string COMMAND = 'command';

    public const string CREATE = 'record.create';

    public const string UPDATE = 'record.update';

    public const string NOTIFY = 'notify';

    /**
     * E-Mail nach aussen (B-142 P4.1, ARCHITECTURE Nr. 91): Empfänger wie `notify` (`user` ein Benutzerfeld) und eine
     * Adresse als Text mit Platzhaltern (`to.address`), Betreff, Text und Antwortadresse; versandt nach dem Commit.
     */
    public const string MAIL = 'mail';

    public const array MAIL_KEYS = ['id', 'block', 'command', 'to', 'subject', 'text', 'reply_to'];

    /**
     * Einen Prozess für den auslösenden Datensatz starten (B-142 P3.2, ARCHITECTURE Nr. 87): nach dem Commit, mit
     * `process` (Schlüssel eines Prozesses derselben Tabelle) und optional `params` (Name => Formel).
     */
    public const string START = 'process.start';

    /**
     * Befehle der Phase nachher (P2.2, dazu P3.2 `process.start`, P4.1 `mail`); `record.delete`, Mengen über Abfragen und
     * Dokumente bewusst nicht (RULES.md §6).
     */
    public const array COMMANDS = [self::CREATE, self::UPDATE, self::NOTIFY, self::MAIL, self::START, self::TASK];

    public const array START_KEYS = ['id', 'block', 'command', 'process', 'params'];

    /**
     * To-do in „Meine Aufgaben“ (B-142 P3.3, Frage 26, ARCHITECTURE Nr. 88): Empfänger und Texte wie `notify`, Bezug
     * zum auslösenden Datensatz, Frist `timeout` als Formel (Datum) oder Dauer; nicht in persönlichen Regeln.
     */
    public const string TASK = 'task.create';

    public const array TASK_KEYS = ['id', 'block', 'command', 'to', 'title', 'text', 'timeout'];

    /** Schlüssel der Blöcke vorher; eine eigene Bedingung je Block gibt es nicht (B-258: sonst wirkte sie unbemerkt nicht). */
    public const array REJECT_KEYS = ['id', 'block', 'message'];

    public const array SET_KEYS = ['id', 'block', 'values'];

    public const array CREATE_KEYS = ['id', 'block', 'command', 'table', 'values', 'unless_linked'];

    public const array UPDATE_KEYS = ['id', 'block', 'command', 'table', 'record', 'children', 'via', 'where', 'values'];

    public const array NOTIFY_KEYS = ['id', 'block', 'command', 'to', 'title', 'text'];

    public const array ROOT_KEYS = ['format', 'kind', 'key', 'name', 'description', 'trigger', 'phase', 'effect', 'steps'];

    public const array TRIGGER_KEYS = ['on', 'table', 'events', 'fields', 'when'];

    /**
     * Funktionen, die es nur in Regeln gibt (FORMULA_SPEC Abschnitt 2, Spalte Regel): Name => [mindestens, höchstens]
     * Argumente. RuleScope setzt sie vor dem Prüfen als feste Werte ein.
     */
    public const array FUNCTIONS = ['changed' => [1, 1], 'old' => [1, 1], 'isblank' => [1, 1], 'user' => [0, 0], 'has_role' => [1, 1]];
}
