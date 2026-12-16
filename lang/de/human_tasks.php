<?php

declare(strict_types=1);

return [
    'model' => 'Aufgabe',
    'plural' => 'Aufgaben',
    'title' => 'Meine Aufgaben',
    'description' => 'Aufgaben aus Prozessen, Regeln und Läufen, die Ihnen oder einer Ihrer Rollen zugewiesen sind.',
    'empty' => 'Keine Aufgaben',
    'role' => 'Rolle „:role“',
    'completed_by' => ':user am :date',
    'fields' => [
        'title' => 'Aufgabe',
        'record' => 'Datensatz',
        'app' => 'App',
        'due' => 'Frist',
        'status' => 'Zustand',
        'kind' => 'Art',
        'text' => 'Beschreibung',
        'process' => 'Prozess',
        'assigned' => 'Zugewiesen an',
        'completed' => 'Erledigt von',
        'result' => 'Ergebnis',
        'comment' => 'Bemerkung',
    ],
    'kinds' => [
        'approve' => 'Freigabe',
        'input' => 'Eingabe',
        'confirm' => 'Bestätigen',
        'todo' => 'Erledigen',
    ],
    'status' => [
        'open' => 'Offen',
        'done' => 'Erledigt',
        'expired' => 'Abgelaufen',
        'cancelled' => 'Abgebrochen',
    ],
    'actions' => [
        'approve' => 'Freigeben',
        'approve_heading' => 'Aufgabe freigeben',
        'reject' => 'Ablehnen',
        'reject_heading' => 'Aufgabe ablehnen',
        'confirm' => 'Zur Kenntnis genommen',
        'confirm_heading' => 'Zur Kenntnis nehmen',
        'input' => 'Ausfüllen',
        'input_submit' => 'Absenden',
        'done' => 'Erledigt',
        'done_heading' => 'Aufgabe als erledigt markieren',
        'open_instance' => 'Zur Instanz',
    ],
    'notifications' => [
        'new' => 'Neue Aufgabe',
        'reminder' => 'Frist erreicht',
        'open' => 'Öffnen',
        'completed' => 'Aufgabe erledigt',
    ],
    'errors' => [
        'no_assignee' => 'Für die Aufgabe „:title“ gibt es niemanden, der sie erledigen kann.',
        'not_allowed' => 'Sie dürfen diese Aufgabe nicht erledigen.',
        'not_open' => 'Die Aufgabe ist nicht mehr offen.',
    ],
    'result' => [
        'approved' => 'Freigegeben',
        'rejected' => 'Abgelehnt',
        'confirmed' => 'Zur Kenntnis genommen',
    ],
];
