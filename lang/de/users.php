<?php

declare(strict_types=1);

return [
    'model' => 'Benutzer',
    'plural' => 'Benutzer',
    'sso' => [
        'title' => 'SSO-Verknüpfungen',
        'provider' => 'Identity Provider',
        'provider_email' => 'E-Mail beim IdP',
        'provider_user_id' => 'IdP-Benutzer-ID',
        'linked_since' => 'Verknüpft seit',
        'unlink' => 'Trennen',
        'unlink_heading' => 'Soll die SSO-Verknüpfung getrennt werden?',
        'unlink_description' => 'Der Benutzer wird bei der nächsten SSO-Anmeldung erneut zugeordnet (sofern per E-Mail-Verknüpfung oder Auto-Provisionierung möglich).',
    ],
    'form' => [
        'master_data' => 'Stammdaten',
        'password' => 'Passwort',
        'password_keep' => 'Leer lassen, um das Passwort nicht zu ändern.',
        'password_sso' => 'Optional: Im SSO-Modus wird das Passwort nur für die Notfall-Anmeldung benötigt.',
        'password_confirmation' => 'Passwort bestätigen',
        'inactive_help' => 'Inaktive Benutzer können sich nicht anmelden.',
        'other_roles' => 'Weitere Rollen (nur zentral änderbar): :roles',
    ],
    'table' => [
        'last_login' => 'Letzter Login',
        'without_role' => 'Ohne Rolle',
        'sso_linked' => 'SSO-Verknüpfung',
    ],
    'delete' => [
        'soft' => 'Das Konto wird in den Papierkorb verschoben. Die Person kann sich nicht mehr anmelden, auch nicht per Single Sign-On, und erhält dabei auch kein neues Konto. Das Konto lässt sich wiederherstellen; sein Name bleibt im Änderungsprotokoll sichtbar.',
        'force' => 'Das Konto wird unwiderruflich entfernt, ebenso seine SSO-Verknüpfungen. Meldet sich die Person später per Single Sign-On an, kann ein neues Konto entstehen (Auto-Provisionierung oder E-Mail-Verknüpfung). Im Änderungsprotokoll erscheint statt des Namens nur noch die Benutzer-Nummer.',
    ],
    // Persönliche Regeln und Läufe beim Löschen und Wiederherstellen (B-308)
    'personal' => [
        'heading' => 'Persönliche Automatisierungen',
        'rules' => '{1} 1 Regel|[2,*] :count Regeln',
        'runs' => '{1} 1 Lauf|[2,*] :count Läufe',
        'trashing' => 'Persönlich angelegt: :list. Alles davon ruht, bis das Konto wiederhergestellt wird. Offene Instanzen halten an und verfallen nach ihrer Wartezeit.',
        'restoring' => 'Persönlich angelegt: :list. Alles davon gilt danach wieder, sofern das Konto aktiv ist. Angehaltene Instanzen setzt die Person selbst fort.',
        'erasing' => 'Persönlich angelegt: :list. Alles davon wird mitgelöscht, auch die Zeitpläne. Kopien für alle bleiben.',
        'open' => '{1} 1 offene Instanz wird abgebrochen.|[2,*] :count offene Instanzen werden abgebrochen.',
        'requests' => '{1} 1 offener Antrag „für alle“ entfällt.|[2,*] :count offene Anträge „für alle“ entfallen.',
    ],
    'usages' => [
        'title' => 'Verwendet in',
        'help' => 'Regeln, Läufe und Prozesse, die diese Person unter „Bestimmte Personen“ als Empfänger nennen.',
        'app' => 'App',
        'versions' => 'Versionen',
        'receives' => 'Bekommt',
        'state' => 'Hinweis',
        'commands' => ['notify' => 'Nachricht', 'mail' => 'E-Mail', 'task' => 'Aufgabe'],
        'sole' => 'einziger Empfänger',
        'gone' => 'bekommt nichts',
        'empty' => 'Diese Person ist nirgends fest als Empfänger genannt.',
        'hidden' => '{1} 1 weiterer Ablauf|[2,*] :count weitere Abläufe',
        'hidden_help' => 'Sie sehen die Abläufe dieser App nicht. Auskunft gibt, wer ihre Prozesse verwaltet.',
        'hint' => [
            'heading' => 'Fest gewählter Empfänger',
            'leaving' => ':people: bekommt danach nichts mehr aus :list.',
            'erasing' => ':people: ist noch als Empfänger genannt in :list. Nach dem endgültigen Löschen steht dort nur noch die Benutzer-Nummer.',
            'sole' => 'Danach bleibt kein Empfänger in :list. Nachrichten und E-Mails daraus entfallen, Aufgaben gehen an die Verwaltung der Prozesse. Tragen Sie dort zuerst jemand anderen ein.',
            'item' => '„:name“ (:app)',
            'hidden' => '{1} 1 weiterem Ablauf der App :app|[2,*] :count weiteren Abläufen der App :app',
            'more' => '{1} 1 weiteren|[2,*] :count weiteren',
            'lost' => ':name bekommt keine Nachrichten mehr aus fest eingetragenen Abläufen',
        ],
    ],
    'two_factor' => [
        'reset' => 'Zwei-Faktor zurücksetzen',
        'reset_heading' => 'Soll der zweite Faktor zurückgesetzt werden?',
        'reset_confirm' => 'Die Authenticator-App und die Wiederherstellungscodes dieses Kontos werden gelöscht, etwa nach dem Verlust des Handys. Die Person meldet sich danach nur mit dem Passwort an und richtet den zweiten Faktor neu ein.',
        'reset_done' => 'Zwei-Faktor-Anmeldung zurückgesetzt',
    ],
];
