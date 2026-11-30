<?php

declare(strict_types=1);

// Zeilenrechte (B-020): Einschränkungen je Rolle und Tabelle als Formel (Kontext Zeilenrecht, FORMULA_SPEC).
return [
    'errors' => [
        'condition_expected' => 'Hier steht eine Bedingung, z. B. verantwortlich = user() oder status = \'offen\'.',
        'unknown_field' => '„:field“ ist kein aktives Feld von „:table“.',
        'field_type' => '„:field“ lässt sich in Einschränkungen nicht verwenden. Erlaubt sind Auswahl, Ganzzahl, Dezimalzahl, Datum, Datum/Zeit, Ja/Nein, Verknüpfung, Benutzer und die Systemspalten.',
        'operator' => '„:operator“ geht bei „:field“ nicht; erlaubt ist :allowed.',
        'value_expected' => 'In einem Vergleich steht links ein Feld und rechts ein fester Wert oder user().',
        'number' => '„:field“ wird mit einer Zahl verglichen.',
        'integer' => '„:field“ wird mit einer ganzen Zahl verglichen.',
        'date' => '„:field“ wird mit einem Datum als \'JJJJ-MM-TT\' verglichen.',
        'datetime' => '„:field“ wird mit \'JJJJ-MM-TT\' oder \'JJJJ-MM-TT HH:MM:SS\' verglichen.',
        'choice' => '„:value“ ist kein Wert der Auswahl „:field“ (:values).',
        'boolean' => '„:field“ (Ja/Nein) wird mit 1 oder 0 verglichen.',
        'person' => '„:field“ ist eine Person: vergleichbar nur mit user(), leer prüft isblank(:field).',
        'relation' => '„:field“ ist eine Verknüpfung: ein Feld des Masters über einen Pfad (:field.feld), master(:field) oder isblank(:field).',
        'empty_text' => 'Leer prüft isblank(:field), nicht „= \'\'“.',
        'not_relation' => '„:field“ in „:path“ ist keine Verknüpfung.',
        'other_connection' => '„:path“ führt in eine andere Datenbank; Pfade bleiben innerhalb einer Verbindung.',
        'depth' => 'Höchstens :max Ebenen für Pfade, exists() und master().',
        'unknown_function' => '„:function()“ gibt es in Einschränkungen nicht.',
        'reserved' => '„:function()“ ist reserviert und noch nicht verfügbar.',
        'arguments' => 'Falsche Anzahl Werte für :function().',
        'unknown_child' => '„:table“ ist keine Tabelle mit einer Verknüpfung auf „:parent“.',
        'via_needed' => '„:table“ hat mehrere Verknüpfungen auf „:parent“ (:relations); bitte als dritten Wert angeben, z. B. exists(:table, …, verknüpfung).',
        'unknown_via' => '„:field“ ist keine Verknüpfung von „:table“ auf „:parent“.',
        'cycle' => 'master() bildet einen Kreis: :tables.',
        'user_position' => 'user() steht nur als Wert in einem Vergleich.',
        'arithmetic' => 'Rechnen gibt es in Einschränkungen nicht.',
        'invalid' => 'Die Einschränkung ist nicht mehr gültig.',
    ],
];
