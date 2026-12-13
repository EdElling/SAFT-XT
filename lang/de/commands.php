<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Datensätze suchen', 'describe' => 'Datensätze in „:table“ suchen: :where'],
        'get' => ['label' => 'Datensatz lesen', 'describe' => 'Einen Datensatz in „:table“ lesen'],
        'count' => ['label' => 'Datensätze zählen', 'describe' => 'Datensätze in „:table“ zählen: :where'],
        'statistics' => ['label' => 'Kennzahlen je Feld', 'describe' => 'Kennzahlen zu :fields in „:table“: :where'],
        'create' => ['label' => 'Datensatz anlegen', 'describe' => 'Datensatz in „:table“ anlegen: :fields'],
        'update' => ['label' => 'Datensatz ändern', 'describe' => 'Datensatz in „:table“ ändern: :fields'],
        'delete' => ['label' => 'Datensatz löschen', 'describe' => 'Datensatz in „:table“ in den Papierkorb legen'],
        'restore' => ['label' => 'Datensatz wiederherstellen', 'describe' => 'Datensatz in „:table“ aus dem Papierkorb holen'],
        'update_where' => ['label' => 'Datensätze nach Bedingung ändern', 'describe' => 'Datensätze in „:table“ ändern, die :where erfüllen: :fields'],
    ],
    'document' => [
        'generate' => ['label' => 'Dokument erzeugen', 'describe' => 'Dokument aus der Vorlage „:template“ erzeugen'],
    ],
    'notify' => ['label' => 'Mitteilung senden', 'describe' => 'Mitteilung „:title“ senden'],
    'mail' => ['label' => 'E-Mail senden', 'describe' => 'E-Mail „:subject“ senden'],
    'task_create' => ['label' => 'Aufgabe anlegen', 'describe' => 'Aufgabe „:title“ anlegen'],
    'process' => [
        'status' => ['label' => 'Zustand eines Laufs', 'describe' => 'Zustand und Zählungen eines Laufs lesen'],
        'pause' => ['label' => 'Lauf anhalten', 'describe' => 'Einen laufenden Lauf anhalten'],
    ],
    'describe' => [
        'all' => 'alle',
    ],
    'cards' => [
        'hits' => 'Treffer in „:table“',
        'statistics' => 'Kennzahlen in „:table“',
        'record' => 'Datensatz in „:table“',
    ],
    'errors' => [
        'forbidden_write' => 'Keine Berechtigung, Datensätze in „:table“ zu ändern.',
        'not_declared' => '„:command“ auf „:table“ steht nicht in der deklarierten Wirkung.',
        'foreign_table' => 'In „:table“ schreibt dieser Lauf nicht (andere App, angebunden oder inaktiv).',
        'record_not_found' => 'Den Datensatz in „:table“ gibt es nicht.',
        'field_not_writable' => 'Das Feld „:field“ in „:table“ gibt es nicht oder es lässt sich nicht setzen.',
        'no_trash' => '„:table“ hat keinen Papierkorb.',
        'unknown_role' => 'Die Rolle „:role“ gibt es nicht.',
        'invalid_input' => 'Ungültige Eingabe für den Befehl „:command“: :errors',
        'forbidden' => 'Keine Berechtigung, Datensätze in „:table“ zu lesen.',
        'unknown_table' => 'Die Tabelle „:table“ gibt es nicht.',
        'unknown_instance' => 'Diesen Lauf gibt es nicht oder er ist für Sie nicht erreichbar.',
        'unknown_field' => 'Das Feld „:field“ gibt es in „:table“ nicht.',
        'selection_not_translatable' => 'Kennzahlen gibt es nur für eine Auswahl, die sich ganz in der Datenbank filtern lässt. Nicht übersetzbar: :terms',
        'set_too_many' => 'Mehr als :max Datensätze in „:table“ auf einmal; grössere Mengen gehören in einen Lauf mit Auswahl und „Je Treffer“.',
        'unknown_template' => 'Die Dokumentvorlage „:template“ gibt es in dieser App nicht oder sie ist inaktiv.',
        'mail_no_address' => 'Die E-Mail hat keine gültige Adresse.',
        'mail_invalid_address' => 'Ungültige E-Mail-Adresse: :value',
    ],
    'schema' => [
        'type' => 'erwartet :type',
        'enum' => 'erlaubt sind :values',
        'min_length' => 'mindestens :min Zeichen',
        'max_length' => 'höchstens :max Zeichen',
        'minimum' => 'mindestens :min',
        'maximum' => 'höchstens :max',
        'min_items' => 'mindestens :min Einträge',
        'max_items' => 'höchstens :max Einträge',
        'required' => 'fehlt',
        'unknown' => 'unbekannte Angabe',
    ],
];
