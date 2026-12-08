<?php

declare(strict_types=1);

return [
    'panel_title' => 'Hilfe und Assistent',
    'tab_help' => 'Hilfe',
    'tab_data' => 'Assistent · Daten',
    'intro' => 'Fragen Sie zu den Daten dieser App, z. B. „Wie finde ich Buchungen ohne Beleg?“. Der Assistent kennt das Datenmodell und Ihr Menü, aber keine Datensätze. Er erklärt, prüft Bedingungen und gibt Schritte mit Links.',
    'placeholder' => 'Ihre Frage zu den Daten …',
    'send' => 'Fragen',
    'new' => 'Neue Sitzung',
    'sessions' => 'Sitzungen',
    'working' => 'Der Assistent arbeitet …',
    'disclaimer' => 'KI-Antworten können Fehler enthalten. Der Assistent sieht keine Datensätze.',
    'unavailable' => 'Der Assistent steht Ihnen in dieser App nicht zur Verfügung.',
    'step_count' => ':step (:count×)',
    'tools' => [
        'schema' => 'Datenmodell gelesen',
        'pages' => 'Menü gelesen',
        'validate' => 'Bedingung geprüft',
        'record_count' => 'Datensätze gezählt',
        'record_statistics' => 'Kennzahlen ermittelt',
        'draft_select' => 'Auswahl gesetzt',
        'draft_step' => 'Schritt gesetzt',
        'draft_check' => 'Entwurf geprüft',
        'propose_process' => 'Lauf vorgeschlagen',
        'process_status' => 'Zustand des Laufs gelesen',
        'process_pause' => 'Lauf angehalten',
    ],
    'work' => [
        'answer' => 'Antwort erstellt',
        'question' => 'Rückfrage gestellt',
    ],
    'errors' => [
        'app_changed_unknown' => 'Die aktuelle App hat sich geändert (z. B. in einem anderen Fenster). Bitte die Seite neu laden.',
        'app_changed' => 'Diese Seite gehört zur App „:page“, inzwischen ist „:current“ gewählt (z. B. in einem anderen Fenster). Bitte die Seite neu laden.',
        'choice_closed' => 'Auf dieser Karte lässt sich nicht mehr wählen.',
        'choice_invalid' => 'Diesen Datensatz gibt es auf der Karte nicht (mehr).',
        'limit' => 'Der Assistent hat die Grenze für diese Frage erreicht. Was bis dahin entstanden ist, sehen Sie unten; fragen Sie im selben Gespräch weiter.',
        'busy' => 'Der Assistent arbeitet noch an der letzten Frage.',
        'budget' => 'Diese Unterhaltung hat ihr Budget erreicht. Bitte ein neues Gespräch beginnen.',
    ],
    'choice' => [
        'chosen' => 'Gewählt: :label',
        'not_visible' => '(nicht mehr sichtbar)',
        'unavailable' => 'Die Treffer lassen sich nicht anzeigen.',
        'empty' => 'Keine Treffer in „:table“.',
        'closed' => 'Nicht gewählt.',
        'more' => 'Es gibt mehr als :count Treffer. Beschreiben Sie genauer, welchen Sie meinen.',
    ],
    'cards' => [
        'at_most' => 'höchstens :count',
        'open' => 'In der Datenansicht öffnen',
        'no_link' => 'Diese Bedingung lässt sich nicht als Filter öffnen.',
        'review' => 'Ansehen und freigeben',
        'open_run' => 'Lauf öffnen',
    ],
];
