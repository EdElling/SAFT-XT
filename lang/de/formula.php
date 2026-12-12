<?php

declare(strict_types=1);

// Formeleditor (B-209): eine Komponente für alle Formeleingaben.
return [
    'editor' => [
        'open' => 'Editor',
        'heading' => 'Formel bearbeiten – :subject',
        'apply' => 'Übernehmen',
        'formula' => 'Formel',
        'search' => 'Felder und Funktionen suchen …',
        'no_match' => 'Nichts gefunden.',
        'operators' => 'Rechenzeichen und Vergleiche',
        'functions' => 'Funktionen',
        'explain' => 'Erklärung',
        'explain_empty' => 'Zeigen Sie mit der Maus auf einen Baustein: Hier steht, was er bedeutet. Ein Klick fügt ihn an der Schreibmarke ein.',
        'result' => 'Ergebnis: :type',
        'subject_field' => 'Feld „:field“',
        'subject_bulk' => 'neuer Wert für „:field“',
        'empty' => 'Noch keine Formel: Bausteine links anklicken oder tippen.',
        'subject_condition' => '„Vergeben, wenn“ für Feld „:field“',
        'subject_row_view' => 'Zeilenrechte „:table“ – sehen',
        'subject_row_change' => 'Zeilenrechte „:table“ – ändern und löschen',
        'help_condition' => 'Hilfe zur Bedingung',
        'sample' => 'Beispiel, Datensatz :key: :before → :after',
        'sample_unchanged' => 'Beispiel, Datensatz :key: Wert bleibt gleich',
        'sample_skipped' => 'Beispiel, Datensatz :key: Ergebnis leer, der Datensatz bleibt unverändert',
        'sample_error' => 'Beispiel, Datensatz :key: :error',
    ],
    // KI-Hilfe im Formeleditor (B-267).
    'ai' => [
        'prompt' => 'Beschreiben Sie, was die Formel tun soll',
        'placeholder' => 'z. B. Preis mal Menge, auf 5 Rappen gerundet',
        'suggest' => 'Vorschlagen',
        'explain' => 'Formel erklären',
        'restore' => 'Vorherige Formel',
        'kinds' => [
            'formula' => 'In Worten (KI)',
            'explanation' => 'Erklärung (KI)',
            'question' => 'Rückfrage der KI',
            'error' => 'KI-Hilfe',
        ],
        'errors' => [
            'prompt_empty' => 'Bitte zuerst beschreiben, was die Formel tun soll.',
            'formula_empty' => 'Es gibt noch keine Formel zum Erklären.',
            'formula_length' => 'Die Formel ist zu lang zum Erklären (höchstens :max Zeichen).',
            'invalid' => 'Die KI hat keine gültige Formel gefunden (:error). Bitte genauer beschreiben oder die Formel von Hand schreiben.',
        ],
    ],
];
