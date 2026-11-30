<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Format „saft-appdata/1“ der App-Sicherung (B-141, BACKUP_RESTORE.md §4): welche Spalten einer Designer-Tabelle in
 * die Sicherung gehören und wie ihre Werte unabhängig von der Datenbank geschrieben werden.
 *
 * - Systemspalten und alle Felder, auch inaktive; ohne berechnete Felder (werden nach dem Einspielen neu berechnet)
 *   und ohne Hilfsspalten des Dialekts (es werden nur bekannte Spalten gelesen).
 * - Ja/Nein als true/false, Ganzzahlen und Verknüpfungen als Zahl, Dezimalzahlen als Text (keine Rundung über float),
 *   Datum als JJJJ-MM-TT, Zeitpunkte als ISO 8601 ohne Zeitzone (wie gespeichert), Dateifelder als JSON.
 */
final class AppBackupFormat
{
    public const string FORMAT = 'saft-appdata/1';

    public const string EXTENSION = '.saftapp.zip';

    public const string SIDECAR = '.saftapp.json';

    public const string MANIFEST = 'manifest.json';

    public const string RECORD_FILES = 'record_files.jsonl';

    /** Arten einer Sicherung (Manifest „kind“). */
    public const string SCHEDULED = 'scheduled';

    public const string MANUAL = 'manual';

    public const string BEFORE_UPDATE = 'before_update';

    public const string BEFORE_REMOVAL = 'before_removal';

    public const string BEFORE_RESTORE = 'before_restore';

    public const array KINDS = [self::SCHEDULED, self::MANUAL, self::BEFORE_UPDATE, self::BEFORE_REMOVAL, self::BEFORE_RESTORE];

    /** @var array<string, string> Systemspalte => Art des Werts */
    private const array SYSTEM_COLUMNS = [
        'id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Spalten einer Tabelle in der Sicherung.
     *
     * @return list<array{name: string, field: string|null, type: string}>
     */
    public static function columns(CustomTable $table): array
    {
        $columns = [];

        foreach (self::SYSTEM_COLUMNS as $name => $type) {
            $columns[] = ['name' => $name, 'field' => null, 'type' => $type];
        }

        foreach ($table->fields->sortBy('id') as $field) {
            /** @var CustomField $field */
            if ($field->type !== FieldType::Computed) {
                $columns[] = ['name' => (string) $field->name, 'field' => (string) $field->uuid, 'type' => $field->type->value];
            }
        }

        return $columns;
    }

    /**
     * Eine Zeile, wie der Query Builder sie liefert, in die Form der Sicherung bringen.
     *
     * @param  list<array{name: string, field: string|null, type: string}>  $columns
     * @return array<string, mixed>
     */
    public static function row(object $row, array $columns): array
    {
        $values = [];

        foreach ($columns as $column) {
            $values[$column['name']] = self::value($row->{$column['name']} ?? null, $column['type']);
        }

        return $values;
    }

    public static function value(mixed $raw, string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            FieldType::Boolean->value => (bool) $raw,
            FieldType::Integer->value, FieldType::Relation->value, FieldType::User->value => (int) $raw,
            FieldType::Date->value => substr((string) $raw, 0, 10),
            FieldType::DateTime->value => str_replace(' ', 'T', (string) $raw),
            FieldType::File->value => is_string($raw) ? json_decode($raw, true) : $raw,
            default => (string) $raw,
        };
    }

    /**
     * Wert der Sicherung (Form von value()) für die Datenbank: Dateifelder als JSON, Zeitpunkte mit Leerzeichen. Hat das
     * Feld seither einen anderen Typ, wird zuerst in die Form des heutigen Typs gebracht (Werte sind vorher geprüft).
     */
    public static function decode(mixed $value, string $type): mixed
    {
        $value = self::value(is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value, $type);

        return match (true) {
            $value === null => null,
            $type === FieldType::File->value => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $type === FieldType::DateTime->value => str_replace('T', ' ', (string) $value),
            default => $value,
        };
    }

    /** Name im ZIP für eine Datei aus record_files. */
    public static function fileEntry(string $recordFileId): string
    {
        return 'files/'.$recordFileId;
    }

    public static function tableEntry(string $tableUuid): string
    {
        return 'tables/'.$tableUuid.'.jsonl';
    }
}
