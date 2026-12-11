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
 * P2.1 baut die Phase vorher mit den Blöcken `reject` und `set`; die Phase nachher mit Befehlen kommt mit P2.2.
 */
final class RuleFormat
{
    public const string CREATED = 'created';

    public const string UPDATED = 'updated';

    public const string DELETED = 'deleted';

    /** Auslöser am Datensatz (RULES.md §4.1); `manual` kommt mit P2.4. */
    public const array EVENTS = [self::CREATED, self::UPDATED, self::DELETED];

    public const string BEFORE = 'before';

    public const string AFTER = 'after';

    /** Speichern bzw. Löschen mit Meldung verhindern. */
    public const string REJECT = 'reject';

    /** Felder dieses Datensatzes setzen. */
    public const string SET = 'set';

    public const array BLOCKS = [self::REJECT, self::SET];

    public const array ROOT_KEYS = ['format', 'kind', 'key', 'name', 'description', 'trigger', 'phase', 'effect', 'steps'];

    public const array TRIGGER_KEYS = ['on', 'table', 'events', 'fields', 'when'];

    /**
     * Funktionen, die es nur in Regeln gibt (FORMULA_SPEC Abschnitt 2, Spalte Regel): Name => [mindestens, höchstens]
     * Argumente. RuleScope setzt sie vor dem Prüfen als feste Werte ein.
     */
    public const array FUNCTIONS = ['changed' => [1, 1], 'old' => [1, 1], 'isblank' => [1, 1], 'user' => [0, 0], 'has_role' => [1, 1]];
}
