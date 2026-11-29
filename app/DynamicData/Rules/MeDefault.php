<?php

declare(strict_types=1);

namespace App\DynamicData\Rules;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;

/**
 * Benutzer-Felder mit „Mit der anlegenden Person vorbelegen“ (B-020 Z1a, Nr. 40): Beim Anlegen setzt der Schreibweg
 * (WritePhases) ein leeres Feld auf die angemeldete Person, gleich für Oberfläche, Import, Kopieren, Plugins und
 * Arbeiten; ohne Person bleibt es leer. Das Formular zeigt die Person schon vor.
 */
final class MeDefault
{
    /** Option am Feld. */
    public const string OPTION = 'prefill_me';

    public static function applies(CustomField $field): bool
    {
        return $field->type === FieldType::User && (bool) ($field->optionsArray()[self::OPTION] ?? false);
    }
}
