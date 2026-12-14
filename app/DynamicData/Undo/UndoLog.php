<?php

declare(strict_types=1);

namespace App\DynamicData\Undo;

use App\DynamicData\Schema\FieldType;
use App\DynamicData\Write\LoggedValue;
use App\DynamicData\Write\WriteOptions;
use App\Models\Activity;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;

/**
 * Liest die Einträge einer Kennung aus dem Änderungsprotokoll (Nr. 28: über den Index auf subject_type/subject_id, dann
 * nach `run` gefiltert) und ordnet Datensätze ein, die eine Kennung über mehrere Ereignisse hinweg geändert hat (Lauf,
 * Nr. 50). Je Datensatz gilt der alte Wert aus dem ersten und der neue aus dem letzten Eintrag.
 */
final class UndoLog
{
    /**
     * @param  list<int|string>  $ids
     * @param  string|list<string>  $run  eine Kennung oder mehrere (Prozess samt Unterprozessen, B-142 P3.4b)
     * @return array<string, array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}>
     */
    public static function logged(CustomTable $table, array $ids, string|array $run): array
    {
        $entries = Activity::query()
            ->select(['id', 'subject_id', 'event', 'attribute_changes'])
            ->where('subject_type', DynamicRecord::MORPH_PREFIX.$table->name)
            ->whereIn('subject_id', $ids)
            ->whereIn('properties->run', (array) $run)
            ->orderBy('id')
            ->get();
        $logged = [];

        foreach ($entries as $entry) {
            $key = (string) $entry->subject_id;
            $changes = collect($entry->attribute_changes ?? []);
            $logged[$key] ??= ['old' => [], 'new' => [], 'events' => []];
            $logged[$key]['old'] += (array) $changes->get('old', []);
            $logged[$key]['new'] = [...$logged[$key]['new'], ...(array) $changes->get('attributes', [])];
            $logged[$key]['events'][] = (string) $entry->event;
        }

        return $logged;
    }

    /**
     * Datensätze, die Regeln nachher unter der Kennung $run schrieben (B-142 P2.2, PROCESSES.md Frage 27), als Paare aus
     * Tabelle und Schlüssel, die zuletzt geschriebenen zuerst. Nur Tabellen des Table-Designers (Präfix der Morph-Art).
     *
     * @param  string|list<string>  $run
     * @return array<string, array{0: string, 1: int|string}>
     */
    public static function ruleFollowUps(string|array $run): array
    {
        $found = [];
        $entries = Activity::query()
            ->select(['id', 'subject_type', 'subject_id'])
            ->whereIn('properties->run', (array) $run)
            ->whereNotNull('properties->rule')
            ->where('subject_type', 'like', DynamicRecord::MORPH_PREFIX.'%')
            ->orderByDesc('id')
            ->get();

        foreach ($entries as $entry) {
            $table = substr((string) $entry->subject_type, strlen(DynamicRecord::MORPH_PREFIX));
            $id = is_numeric($entry->subject_id) ? (int) $entry->subject_id : (string) $entry->subject_id;
            $found[$table."\0".$id] ??= [$table, $id];
        }

        return $found;
    }

    /**
     * Datensätze, die ein Import unter der Kennung $run angelegt hat (`import.start` in einem Lauf oder Prozess, B-142
     * P4.3, Nr. 93), als Paare aus Tabelle und Schlüssel, die zuletzt angelegten zuerst.
     *
     * @param  string|list<string>  $run
     * @return array<string, array{0: string, 1: int|string}>
     */
    public static function imported(string|array $run): array
    {
        $found = [];
        $entries = Activity::query()
            ->select(['id', 'subject_type', 'subject_id'])
            ->whereIn('properties->run', (array) $run)
            ->where('properties->via', WriteOptions::IMPORT)
            ->where('event', 'created')
            ->where('subject_type', 'like', DynamicRecord::MORPH_PREFIX.'%')
            ->orderByDesc('id')
            ->get();

        foreach ($entries as $entry) {
            $table = substr((string) $entry->subject_type, strlen(DynamicRecord::MORPH_PREFIX));
            $id = is_numeric($entry->subject_id) ? (int) $entry->subject_id : (string) $entry->subject_id;
            $found[$table."\0".$id] ??= [$table, $id];
        }

        return $found;
    }

    /**
     * Aktive Felder der Tabelle ohne berechnete (B-142 P1b.2): Diese leiten sich ab, z. B. die Summe einer Rechnung aus
     * Positionen, die derselbe Lauf danach angelegt hat; sie zählen nicht als Änderung und werden nicht zurückgesetzt.
     *
     * @return list<string>
     */
    public static function activeFields(CustomTable $table): array
    {
        return $table->fields->filter(static fn (CustomField $f): bool => $f->is_active && $f->type !== FieldType::Computed)->pluck('name')->values()->all();
    }

    /**
     * Datensatz, den eine Kennung mit mehreren Ereignissen berührt hat (Lauf): nach dem ersten und letzten Ereignis.
     *
     * - angelegt → in den Papierkorb, solange noch die geschriebenen Werte drinstehen
     * - zuletzt gelöscht → wiederherstellen (und geänderte Felder zurück)
     * - zuletzt wiederhergestellt → wieder löschen
     * - geändert → alte Werte zurück, solange in allen geänderten Feldern noch die geschriebenen Werte stehen
     *
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}|null  $logged
     * @return array{0: string, 1: string|null, 2: array<string, mixed>}
     */
    public static function classify(CustomTable $table, ?DynamicRecord $record, ?array $logged): array
    {
        if ($record === null) {
            return [UndoSource::GONE, null, []];
        }

        if ($logged === null || $logged['events'] === []) {
            return [UndoSource::NOT_LOGGED, null, []];
        }

        $first = $logged['events'][0];
        $last = $logged['events'][count($logged['events']) - 1];
        $fields = array_values(array_intersect(array_keys($logged['new']), self::activeFields($table)));

        if ($first === 'created') {
            if ($record->trashed()) {
                return [UndoSource::ALREADY, null, []];
            }

            return self::unchanged($record, $fields, $logged) ? [UndoSource::REVERT, UndoSource::DELETE, []] : [UndoSource::CHANGED, null, []];
        }

        [$written, $reverted, $old] = self::compare($record, $fields, $logged);

        if ($last === 'deleted') {
            return $record->trashed() ? [UndoSource::REVERT, UndoSource::RESTORE, $written ? $old : []] : [UndoSource::ALREADY, null, []];
        }

        if ($last === 'restored') {
            return $record->trashed() ? [UndoSource::ALREADY, null, []] : [UndoSource::REVERT, UndoSource::DELETE, []];
        }

        if ($fields === []) {
            return [UndoSource::NOT_LOGGED, null, []];
        }

        return match (true) {
            $record->trashed() => [UndoSource::CHANGED, null, []],
            $written => [UndoSource::REVERT, UndoSource::UPDATE, $old],
            $reverted => [UndoSource::ALREADY, null, []],
            default => [UndoSource::CHANGED, null, []],
        };
    }

    /**
     * Stehen in allen Feldern noch die geschriebenen Werte, schon die alten, und welches sind die alten?
     *
     * @param  list<string>  $fields
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}  $logged
     * @return array{0: bool, 1: bool, 2: array<string, mixed>}
     */
    public static function compare(DynamicRecord $record, array $fields, array $logged): array
    {
        $current = $record->getAttributes();
        $written = true;
        $reverted = true;
        $old = [];

        foreach ($fields as $field) {
            $before = $logged['old'][$field] ?? null;
            $written = $written && LoggedValue::same($record, $field, $current[$field] ?? null, $logged['new'][$field] ?? null);
            $reverted = $reverted && LoggedValue::same($record, $field, $current[$field] ?? null, $before);
            $old[$field] = LoggedValue::writable($record, $field, $before);
        }

        return [$written, $reverted, $old];
    }

    /**
     * @param  list<string>  $fields
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}  $logged
     */
    private static function unchanged(DynamicRecord $record, array $fields, array $logged): bool
    {
        return self::compare($record, $fields, $logged)[0];
    }
}
