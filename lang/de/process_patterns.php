<?php

declare(strict_types=1);

/*
 | Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Name, Beschreibung und Texte der Kopien je Sprache, dazu
 | der Dialog „Muster einschalten“.
 */

return [
    'approval' => [
        'name' => 'Freigabe einholen',
        'description' => 'Eine Person oder Rolle gibt den Datensatz bis zu einer Frist frei oder lehnt ab; das Ergebnis geht an die startende Person.',
        'task' => 'Bitte freigeben: :record',
        'approved' => 'Freigegeben: :record',
        'rejected' => 'Abgelehnt: :record',
    ],
    'input' => [
        'name' => 'Angabe einholen',
        'description' => 'Eine Person oder Rolle beantwortet bis zu einer Frist eine Frage zum Datensatz; die Antwort geht an die startende Person.',
        'task' => 'Bitte Angabe machen: :record',
        'answered' => 'Angabe erhalten: :record',
    ],
    'follow_up' => [
        'name' => 'Wiedervorlage an mich',
        'description' => 'An einem gewählten Datum erinnert SAFT die startende Person an den Datensatz.',
        'remind' => 'Wiedervorlage: :record',
    ],
    'acknowledge' => [
        'name' => 'Zur Kenntnis mit Bestätigung',
        'description' => 'Eine Rolle bestätigt, dass sie den Datensatz zur Kenntnis genommen hat; die startende Person erfährt es.',
        'task' => 'Bitte zur Kenntnis nehmen: :record',
        'confirmed' => 'Zur Kenntnis genommen: :record',
    ],
    'params' => [
        'assignee' => 'Zuständige Person',
        'due' => 'Frist',
        'note' => 'Bemerkung',
        'question' => 'Frage',
        'answer' => 'Antwort',
        'remind_on' => 'Wiedervorlage am',
    ],
    'ui' => [
        'action' => 'Muster einschalten',
        'heading' => 'Muster einschalten',
        'submit' => 'Einschalten',
        'app' => 'App',
        'table' => 'Tabelle',
        'pattern' => 'Muster',
        'assignee' => 'Zuständig',
        'assignee_person' => 'Person, beim Start gewählt',
        'assignee_role' => 'Rolle',
        'role' => 'Rolle',
        'days' => 'Frist in Tagen (Vorgabe)',
        'days_help' => 'Vorgabe im Startdialog: heute plus so viele Tage. Die startende Person kann das Datum ändern.',
        'key' => 'Schlüssel',
        'name' => 'Name',
        'description' => 'Beschreibung',
        'roles' => 'Starten dürfen',
        'roles_help' => 'Rollen der App, die das Recht bekommen, diesen Workflow zu starten. Sie brauchen zusätzlich das Leserecht auf die Tabelle.',
        'approve' => 'Gleich freigeben und aktivieren',
        'approve_help' => 'Sie geben die Kopie mit Ihren Rechten frei. Ohne Häkchen entsteht ein inaktiver Entwurf, den Sie unter „Automatisierung › Prozesse“ prüfen und freigeben.',
        'summary' => 'So läuft es ab',
        'existing' => 'Für diese Tabelle ist das Muster schon eingeschaltet: :names. Eine weitere Kopie braucht einen anderen Namen.',
        'enabled' => 'Muster eingeschaltet',
        'enabled_body' => '„:name“ ist freigegeben und lässt sich am Datensatz unter „Workflows“ mit „Workflow starten“ starten.',
        'draft' => 'Als Entwurf angelegt',
        'draft_body' => '„:name“ ist noch nicht freigegeben.',
        'draft_problem' => '„:name“ ist als Entwurf angelegt, die Freigabe ging nicht: :problem',
        'origin' => 'Muster',
        'origin_value' => ':pattern, Fassung :version',
        'newer' => 'Das Muster „:pattern“ hat eine neuere Fassung (:version). Diese Kopie ändert sich dadurch nicht.',
    ],
    'errors' => [
        'unknown' => 'Unbekanntes Muster.',
        'table' => 'Die Tabelle gehört nicht zur App oder ist nicht aktiv.',
        'role' => 'Bitte eine Rolle der App wählen.',
        'name_taken' => 'Für diese Tabelle gibt es schon einen Prozess mit dem Namen „:name“.',
        'key_taken' => 'Den Schlüssel „:key“ gibt es schon.',
    ],
];
