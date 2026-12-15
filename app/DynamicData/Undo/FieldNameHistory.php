<?php

declare(strict_types=1);

namespace App\DynamicData\Undo;

use App\Models\Activity;
use App\Models\CustomField;
use App\Models\CustomTable;
use DateTimeInterface;

/**
 * Welches Feld hiess so, als ein Eintrag des Änderungsprotokolls geschrieben wurde (B-284, ARCHITECTURE Nr. 102)?
 *
 * Das Protokoll eines Datensatzes nennt Felder beim Namen, den sie beim Schreiben hatten. Anlegen, Umbenennen und Löschen
 * eines Felds stehen ebenfalls im Protokoll (CustomField, HasAuditLog), und die laufende Nummer der Einträge ordnet beide
 * genau. Vom heutigen Stand aus werden die Feld-Einträge rückwärts abgespult; so ergibt sich je Zeitpunkt, welches Feld
 * (ID) welchen Namen trug. Zugeordnet wird über die ID, nie über den Namen allein.
 *
 * Fehlt ein Feld-Eintrag (Protokoll ausgeschaltet oder gekürzt), gilt: Ein Feld, das jünger ist als der Eintrag des
 * Datensatzes, ist nie das gemeinte.
 */
final readonly class FieldNameHistory
{
    /** Das Feld gibt es nicht mehr (gelöscht, oder nicht zuzuordnen). */
    public const string GONE = 'gone';

    /** Das Feld ist inaktiv. */
    public const string INACTIVE = 'inactive';

    /**
     * @param  array<int, CustomField>  $fields  heutige Felder der Tabelle nach ID
     * @param  list<int>  $marks  Nummern der Feld-Einträge, die jüngsten zuerst
     * @param  list<array<int, string>>  $states  Namen nach Feld-ID: [0] heute, [k] vor dem k-ten Eintrag in $marks
     */
    private function __construct(private array $fields, private array $marks, private array $states) {}

    /** Feldgeschichte der Tabelle seit dem Protokolleintrag $since (dem ältesten, der zugeordnet werden soll). */
    public static function since(CustomTable $table, int $since): self
    {
        $fields = [];
        $names = [];

        foreach ($table->fields as $field) {
            $fields[(int) $field->id] = $field;
            $names[(int) $field->id] = (string) $field->name;
        }

        $entries = Activity::query()
            ->select(['id', 'subject_id', 'event', 'attribute_changes'])
            ->where('subject_type', (new CustomField)->getMorphClass())
            ->where('id', '>', $since)
            ->whereIn('event', ['created', 'updated', 'deleted'])
            ->orderByDesc('id')
            ->get();
        $ours = array_fill_keys(array_keys($fields), true);
        $marks = [];
        $states = [$names];

        foreach ($entries as $entry) {
            $id = (int) $entry->subject_id;
            $changes = collect($entry->attribute_changes ?? []);
            $old = (array) $changes->get('old', []);
            $new = (array) $changes->get('attributes', []);

            // Ein gelöschtes Feld gehört zur Tabelle, wenn sein letzter Eintrag sie nennt; seine älteren folgen dann.
            if ($entry->event === 'deleted' && (int) ($old['custom_table_id'] ?? 0) === (int) $table->id) {
                $ours[$id] = true;
            }

            if (! isset($ours[$id])) {
                continue;
            }

            if ($entry->event === 'deleted' && is_string($old['name'] ?? null)) {
                $names[$id] = $old['name'];
            } elseif ($entry->event === 'created') {
                unset($names[$id]);
            } elseif ($entry->event === 'updated' && is_string($old['name'] ?? null) && array_key_exists('name', $new)) {
                $names[$id] = $old['name'];
            } else {
                continue;
            }

            $marks[] = (int) $entry->id;
            $states[] = $names;
        }

        return new self($fields, $marks, $states);
    }

    /**
     * Heutiger Name des Felds, das im Protokolleintrag $entry `$name` hiess, oder der Grund, warum es nicht zurückgeht.
     *
     * @return array{0: string|null, 1: string|null} heutiger Name (auch bei „inaktiv“), Grund (GONE, INACTIVE) oder null
     */
    public function resolve(string $name, int $entry, ?DateTimeInterface $loggedAt = null): array
    {
        $state = 0;

        while ($state < count($this->marks) && $this->marks[$state] > $entry) {
            $state++;
        }

        $id = array_search($name, $this->states[$state], true);
        $field = $id === false ? null : ($this->fields[$id] ?? null);

        if ($field === null || ($loggedAt !== null && $field->created_at !== null && $field->created_at->greaterThan($loggedAt))) {
            return [null, self::GONE];
        }

        return [(string) $field->name, $field->is_active ? null : self::INACTIVE];
    }
}
