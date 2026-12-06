<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

/**
 * Klasse einer Auswahl (ARCHITECTURE Nr. 52, FORMULA_SPEC Abschnitt 16): wie viel davon die Datenbank filtert.
 */
enum SelectionClass: string
{
    /** Alle Glieder gehen als Vorfilter in die Abfrage: Zählen in einer Abfrage, Sprunglink in die Datenansicht. */
    case Translatable = 'translatable';

    /** Vorfilter in der Datenbank, Nachfilter in PHP: sofort „höchstens n“, genau erst nach dem Nachfilter. */
    case Mixed = 'mixed';

    /** Kein Glied ist übersetzbar: PHP rechnet jeden Datensatz der Tabelle. */
    case PhpOnly = 'php';
}
