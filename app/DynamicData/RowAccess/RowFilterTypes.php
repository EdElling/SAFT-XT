<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;

/**
 * Was ein Feld in einer Einschränkung ist (B-020 Z2a-a, Z2a-a′, Z3c): Auswahl, Ganzzahl, Dezimalzahl, Datum,
 * Datum/Zeit, Ja/Nein, Verknüpfung, Person (Benutzer-Feld, angelegt/geändert von) und Text (einzeiliger Text und
 * Nummernkreis). Text vergleicht ohne Gross-/Kleinschreibung und sonst genau, auf allen Datenbanken gleich
 * (QueryDialect::whereTextEquals(), ARCHITECTURE Nr. 41). Kein mehrzeiliger Text, keine berechneten Felder und Dateien.
 */
final class RowFilterTypes
{
    public const string SELECT = 'select';

    public const string INTEGER = 'integer';

    public const string DECIMAL = 'decimal';

    public const string DATE = 'date';

    public const string DATETIME = 'datetime';

    public const string BOOLEAN = 'boolean';

    public const string RELATION = 'relation';

    public const string PERSON = 'person';

    public const string TEXT = 'text';

    /** Datei (nur Kontext Auswahl, B-226): nur mit isblank() – leere Dateifelder speichert SAFT als NULL. */
    public const string FILE = 'file';

    /** Systemspalten der Designer-Tabellen (SystemFields::DATES, SystemFields::PERSONS) => Art. */
    public const array SYSTEM = [
        'created_by' => self::PERSON,
        'updated_by' => self::PERSON,
        'created_at' => self::DATETIME,
        'updated_at' => self::DATETIME,
    ];

    /** Vergleichszeichen je Art (Z2a-b): `<`/`>` nur bei Zahl und Datum. */
    public const array OPERATORS = [
        self::SELECT => ['=', '<>'],
        self::INTEGER => ['=', '<>', '<', '<=', '>', '>='],
        self::DECIMAL => ['=', '<>', '<', '<=', '>', '>='],
        self::DATE => ['=', '<>', '<', '<=', '>', '>='],
        self::DATETIME => ['=', '<>', '<', '<=', '>', '>='],
        self::BOOLEAN => ['=', '<>'],
        self::PERSON => ['=', '<>'],
        self::TEXT => ['=', '<>'],
        self::RELATION => [],
        self::FILE => [],
    ];

    /**
     * Art eines Felds oder null, wenn es in Einschränkungen nicht erlaubt ist. Mit $computed (Kontext Auswahl, ARCHITECTURE
     * Nr. 52) gilt ein berechnetes Feld als gespeicherte Spalte seines Ergebnistyps, und ein Dateifeld ist erlaubt
     * (nur mit isblank(), B-226).
     */
    public static function kind(CustomField $field, bool $computed = false): ?string
    {
        $type = $computed && $field->type === FieldType::Computed ? $field->type->valueType($field->optionsArray()) : $field->type;

        return match ($type) {
            FieldType::Select => self::SELECT,
            FieldType::Integer => self::INTEGER,
            FieldType::Decimal => self::DECIMAL,
            FieldType::Date => self::DATE,
            FieldType::DateTime => self::DATETIME,
            FieldType::Boolean => self::BOOLEAN,
            FieldType::Relation => self::RELATION,
            FieldType::User => self::PERSON,
            FieldType::String, FieldType::Number, FieldType::Url => self::TEXT,
            FieldType::File => $computed ? self::FILE : null,
            default => null,
        };
    }

    public static function isSystem(string $name): bool
    {
        return isset(self::SYSTEM[$name]);
    }
}
