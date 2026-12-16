<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Auslöser eines Prozesses im Formular (B-142 P5.3a, Nr. 99): ein eigener Baustein mit Arten (WORKFLOWS.md §9 Nr. 1).
 * Heute `manual` (von Hand, nach Zeitplan oder als Unterprozess) und `record` (für einen Datensatz: Tabelle, Ereignisse,
 * Felder, Bedingung, Nr. 87); eine weitere Art ist ein weiterer Fall hier und in TriggerFields. Was das Formular nicht
 * kennt, ergibt null: Dann ist nur der Teil „Auslöser“ gesperrt, und der Auslöser bleibt, wie er im JSON steht.
 */
final class TriggerForm
{
    public const string MANUAL = 'manual';

    /** Arten in der Reihenfolge der Auswahl. */
    public const array KINDS = [self::MANUAL, ProcessFormat::ON_RECORD];

    /** @return array{on: string, table: string, events: list<string>, fields: list<string>, when: string, manual: bool}|null */
    public static function state(mixed $trigger): ?array
    {
        $trigger ??= ['on' => self::MANUAL];

        if (! is_array($trigger) || ! in_array($trigger['on'] ?? null, self::KINDS, true) || ! PartValues::only($trigger, ProcessFormat::TRIGGER_KEYS)
            || ! PartValues::texts($trigger, ['table', 'when']) || ! PartValues::names($trigger['events'] ?? []) || ! PartValues::names($trigger['fields'] ?? [])
            || array_diff($trigger['events'] ?? [], ProcessFormat::TRIGGER_EVENTS) !== []
            || ! is_bool($trigger[ProcessFormat::MANUAL_START] ?? false)
            || ($trigger['on'] === self::MANUAL && count($trigger) > 1)) {
            return null;
        }

        return [
            'on' => $trigger['on'],
            'table' => (string) ($trigger['table'] ?? ''),
            'events' => array_values(array_intersect(ProcessFormat::TRIGGER_EVENTS, $trigger['events'] ?? [])),
            'fields' => array_values($trigger['fields'] ?? []),
            'when' => (string) ($trigger['when'] ?? ''),
            // Start von Hand am Datensatz (B-272 W1).
            'manual' => (bool) ($trigger[ProcessFormat::MANUAL_START] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public static function trigger(array $state): array
    {
        if (($state['on'] ?? self::MANUAL) !== ProcessFormat::ON_RECORD) {
            return ['on' => self::MANUAL];
        }

        $events = array_values(array_intersect(ProcessFormat::TRIGGER_EVENTS, (array) ($state['events'] ?? [])));
        // Felder und Bedingung gelten dem Start beim Speichern; ohne Ereignisse startet nur eine Regel.
        $fields = in_array('updated', $events, true) ? array_values(array_filter((array) ($state['fields'] ?? []), 'is_string')) : [];
        $when = $events === [] ? '' : trim((string) ($state['when'] ?? ''));

        return array_filter([
            'on' => ProcessFormat::ON_RECORD,
            'table' => (string) ($state['table'] ?? ''),
            'events' => $events === [] ? null : $events,
            'fields' => $fields === [] ? null : $fields,
            'when' => $when === '' ? null : $when,
            ProcessFormat::MANUAL_START => ($state['manual'] ?? false) ? true : null,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
