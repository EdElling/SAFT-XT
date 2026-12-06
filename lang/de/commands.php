<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Datensätze suchen', 'describe' => 'Datensätze in „:table“ suchen: :where'],
        'get' => ['label' => 'Datensatz lesen', 'describe' => 'Einen Datensatz in „:table“ lesen'],
        'count' => ['label' => 'Datensätze zählen', 'describe' => 'Datensätze in „:table“ zählen: :where'],
        'statistics' => ['label' => 'Kennzahlen je Feld', 'describe' => 'Kennzahlen zu :fields in „:table“: :where'],
    ],
    'describe' => [
        'all' => 'alle',
    ],
    'cards' => [
        'hits' => 'Treffer in „:table“',
        'record' => 'Datensatz in „:table“',
    ],
    'errors' => [
        'invalid_input' => 'Ungültige Eingabe für den Befehl „:command“: :errors',
        'forbidden' => 'Keine Berechtigung, Datensätze in „:table“ zu lesen.',
        'unknown_table' => 'Die Tabelle „:table“ gibt es nicht.',
        'unknown_field' => 'Das Feld „:field“ gibt es in „:table“ nicht.',
        'selection_not_translatable' => 'Kennzahlen gibt es nur für eine Auswahl, die sich ganz in der Datenbank filtern lässt. Nicht übersetzbar: :terms',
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
