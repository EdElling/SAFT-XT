<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\DynamicData\Schema\FieldType;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Zuordnung einer App-Sicherung zum heutigen Aufbau der App (B-141 W2, BACKUP_RESTORE.md §7): Tabellen und Felder über
 * ihre uuid, nicht über den Namen. Ergebnis je Tabelle der Sicherung ein Eintrag für den Zustand der Arbeit:
 *
 * - id/name: heutige Tabelle (null, wenn sie seither entfernt wurde – dann entfallen ihre Daten)
 * - columns: Spalte der Sicherung => heutige Spalte, heutiger und gesicherter Typ, Feld-ID, Ziel einer Verknüpfung,
 *   ob das Ziel mit eingespielt wird („intra“), Nummernkreis, eindeutig, Länge (Text)
 * - required_new: seither neue Pflichtfelder (Hindernis, sobald Datensätze eingefügt würden)
 *
 * Berechnete Felder gehören nie dazu: Sie werden nach dem Einspielen neu berechnet.
 */
final class RestorePlan
{
    /** So viele Beispiele nennt ein Hindernis. */
    public const int EXAMPLES = 3;

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{tables: list<array<string, mixed>>, notices: list<string>}
     */
    public static function build(App $app, array $manifest): array
    {
        $current = CustomTable::query()->designer()->with('fields')->where('app_id', $app->id)->get()->keyBy('uuid');
        $restored = [];

        foreach ((array) ($manifest['tables'] ?? []) as $entry) {
            if (($table = $current->get((string) $entry['uuid'])) !== null) {
                $restored[(string) $table->name] = true;
            }
        }

        $tables = [];
        $notices = [];

        foreach ((array) ($manifest['tables'] ?? []) as $entry) {
            /** @var CustomTable|null $table */
            $table = $current->get((string) $entry['uuid']);

            if ($table === null) {
                $notices[] = __('apps.restore.notices.table_removed', ['table' => (string) $entry['name'], 'rows' => (int) ($entry['rows'] ?? 0)]);
                $tables[] = ['uuid' => (string) $entry['uuid'], 'id' => null, 'name' => null, 'label' => (string) $entry['name'], 'rows' => (int) ($entry['rows'] ?? 0), 'columns' => [], 'required_new' => []];

                continue;
            }

            $fields = $table->fields->keyBy('uuid');
            $columns = [];
            $seen = [];

            foreach ((array) ($entry['columns'] ?? []) as $column) {
                if ($column['field'] === null) {
                    $columns[$column['name']] = self::column((string) $column['name'], (string) $column['type'], (string) $column['type']);

                    continue;
                }

                /** @var CustomField|null $field */
                $field = $fields->get((string) $column['field']);
                $seen[(string) $column['field']] = true;

                if ($field === null) {
                    $notices[] = __('apps.restore.notices.field_removed', ['table' => (string) $table->label, 'field' => (string) $column['name']]);

                    continue;
                }

                if ($field->type === FieldType::Computed) {
                    continue;
                }

                $target = $field->type === FieldType::Relation ? (string) ($field->optionsArray()['table'] ?? '') : null;
                $columns[$column['name']] = [...self::column((string) $field->name, $field->type->value, (string) $column['type']),
                    'field_id' => (int) $field->id,
                    'label' => (string) $field->label,
                    'relation' => $target,
                    'intra' => $target !== null && isset($restored[$target]),
                    'number' => $field->type === FieldType::Number,
                    'unique' => (bool) $field->is_unique,
                    'length' => in_array($field->type, [FieldType::String, FieldType::Url], true) ? (int) ($field->optionsArray()['length'] ?? 255) : null,
                ];

                if ($field->name !== $column['name']) {
                    $notices[] = __('apps.restore.notices.field_renamed', ['table' => (string) $table->label, 'old' => (string) $column['name'], 'new' => (string) $field->name]);
                }
            }

            $requiredNew = [];

            foreach ($table->fields as $field) {
                /** @var CustomField $field */
                if (isset($seen[(string) $field->uuid]) || $field->type === FieldType::Computed) {
                    continue;
                }

                $notices[] = __('apps.restore.notices.field_new', ['table' => (string) $table->label, 'field' => (string) $field->label]);

                if ($field->is_required && $field->is_active) {
                    $requiredNew[] = (string) $field->label;
                }
            }

            $tables[] = [
                'uuid' => (string) $entry['uuid'],
                'id' => (int) $table->id,
                'name' => (string) $table->name,
                'label' => (string) $table->label,
                'rows' => (int) ($entry['rows'] ?? 0),
                'columns' => $columns,
                'required_new' => $requiredNew,
            ];
        }

        foreach ($current as $table) {
            if (! isset($restored[(string) $table->name])) {
                $notices[] = __('apps.restore.notices.table_new', ['table' => (string) $table->label]);
            }
        }

        return ['tables' => $tables, 'notices' => $notices];
    }

    /**
     * Wert der Sicherung in der Form, die AppBackupFormat::value() für den heutigen Typ liefert (für den Vergleich).
     */
    public static function normalized(mixed $value, string $type): mixed
    {
        return AppBackupFormat::value(is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value, $type);
    }

    /** Gleich nach dem Vergleich in der Form der Sicherung (Arrays über ihr JSON). */
    public static function same(mixed $a, mixed $b): bool
    {
        if (is_array($a) || is_array($b)) {
            return json_encode($a) === json_encode($b);
        }

        return $a === $b;
    }

    /**
     * Passt ein Wert der Sicherung in die heutige Spalte? Geprüft wird, wenn sich der Typ seither geändert hat, und bei
     * Text immer die Länge.
     *
     * @param  array<string, mixed>  $column
     */
    public static function fits(mixed $value, array $column): bool
    {
        if ($value === null) {
            return true;
        }

        if ($column['type'] === $column['backup_type'] && ($column['length'] ?? null) === null) {
            return true;
        }

        return match ($column['type']) {
            FieldType::Integer->value, FieldType::Relation->value, FieldType::User->value => is_int($value) || (is_string($value) && preg_match('/^-?\d{1,18}$/', $value) === 1),
            FieldType::Decimal->value => is_numeric($value),
            FieldType::Boolean->value => in_array($value, [true, false, 0, 1, '0', '1'], true),
            FieldType::Date->value => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1,
            FieldType::DateTime->value => is_string($value) && strtotime(str_replace('T', ' ', $value)) !== false,
            FieldType::File->value => is_array($value) || (is_string($value) && is_array(json_decode($value, true))),
            FieldType::String->value, FieldType::Url->value => is_scalar($value) && mb_strlen((string) $value) <= (int) ($column['length'] ?? 255),
            default => is_scalar($value),
        };
    }

    /** @return array<string, mixed> */
    private static function column(string $name, string $type, string $backupType): array
    {
        return ['column' => $name, 'type' => $type, 'backup_type' => $backupType, 'field_id' => null, 'label' => $name, 'relation' => null, 'intra' => false, 'number' => false, 'unique' => false, 'length' => null];
    }
}
