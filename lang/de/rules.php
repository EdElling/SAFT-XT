<?php

declare(strict_types=1);

/** Regeln (B-142 P2.1, RULES.md, ARCHITECTURE Nr. 78). Gemeinsame Texte der Definitionen stehen in processes.php. */
return [
    'messages' => [
        'rejected' => ':message (Regel „:rule“)',
        'failed' => 'Die Regel „:rule“ liess sich nicht ausführen: :message',
    ],
    'notifications' => [
        'invalidated' => 'Regel „:name“ ist nicht mehr freigegeben und wurde abgeschaltet',
    ],
    'errors' => [
        'arguments' => '„:function()“ braucht :count Angabe(n).',
        'own_field' => '„:function()“ nimmt ein Feld dieses Datensatzes, z. B. :function(status).',
        'unknown_role' => 'Die Rolle „:role“ gibt es in dieser App nicht. Rollen der App: :roles',
        'simple_value' => 'Hier steht ein einfacher Wert: \'Text\', eine Zahl, ein Feld, verknüpfung.feld, old(feld) oder user().',
        'unknown_path' => '„:path“ ist kein Feld eines verknüpften Datensatzes.',
        'not_startable' => 'Eine Regel läuft beim Speichern und lässt sich nicht starten.',
    ],
    'validation' => [
        'phase' => '„phase“ ist „before“ (vor dem Speichern).',
        'phase_later' => 'Regeln nach dem Speichern („after“) kommen mit einer späteren Version.',
        'trigger' => 'Der Auslöser ist {"on": "record", "table": …, "events": […]}.',
        'events' => 'Ereignisse: eine Liste aus :events, jedes höchstens einmal.',
        'external_table' => 'Auf der angebundenen Tabelle „:table“ gibt es keine Regeln.',
        'fields' => '„fields“ ist eine Liste von Feldnamen.',
        'fields_updated' => '„fields“ gilt nur zusammen mit dem Ereignis „updated“.',
        'when' => 'Die Bedingung „when“ ist eine Formel als Text.',
        'set_deleted' => 'Beim Löschen setzt eine Regel keine Werte; möglich ist „reject“.',
        'block' => 'Den Block „:block“ gibt es in Regeln vor dem Speichern nicht; möglich sind :blocks.',
        'message' => 'Eine Ablehnung braucht eine Meldung: Text oder {"de": "…", "en": "…"}.',
        'effect_command' => 'In der Wirkung einer Regel stehen nur „record.update“ und „record.search“, nicht „:command“.',
        'required_set' => '„:field“ ist ein Pflichtfeld: Im Formular muss es ausgefüllt sein, bevor die Regel läuft. Für einen Startwert „Vorbelegen“ im Table-Designer nutzen.',
    ],
    'summary' => [
        'trigger' => 'Wenn in „:table“ ein Datensatz :events wird',
        'events' => [
            'created' => 'angelegt',
            'updated' => 'geändert',
            'deleted' => 'gelöscht',
        ],
        'or' => 'oder',
        'fields' => '(nur bei Änderung von :fields)',
        'when' => 'und die Bedingung zutrifft',
        'phase_before' => 'dann vor dem Speichern:',
        'set' => 'setze :field auf :value',
        'reject' => 'verhindere das Speichern mit der Meldung „:message“',
    ],
    'ui' => [
        'model' => 'Regel',
        'plural' => 'Regeln',
        'description' => 'Regeln prüfen und ergänzen Datensätze beim Speichern, für jede Person und jeden Weg (Formular, Import, Läufe, Plugins). Eine Regel wirkt erst nach der Freigabe.',
        'fields' => [
            'table' => 'Tabelle',
            'sort_order' => 'Reihenfolge',
            'sort_order_help' => 'Regeln derselben Tabelle laufen aufsteigend nach dieser Zahl, bei Gleichstand nach dem Schlüssel.',
            'key_help' => 'Fester Name der Regel (Kleinbuchstaben, Ziffern, „_“), später nicht änderbar.',
            'is_active_help' => 'Nur eine freigegebene Regel lässt sich einschalten; die Freigabe schaltet sie ein.',
        ],
        'effect_help' => 'Was die Regel liest und ändert. Sie liest verknüpfte Datensätze ohne die Zeilenrechte der Person, die speichert; wer freigibt, muss diese Rechte selbst haben.',
        'approve' => [
            'description' => 'Nach der Freigabe wirkt die Regel mit dieser Version bei jedem Speichern, für jede Person, mit der deklarierten Wirkung.',
            'done' => 'Version :version ist freigegeben und die Regel aktiv.',
        ],
    ],
];
