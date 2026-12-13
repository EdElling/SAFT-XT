<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Cerca record', 'describe' => 'Cerca record in «:table»: :where'],
        'get' => ['label' => 'Leggi record', 'describe' => 'Leggi un record in «:table»'],
        'count' => ['label' => 'Conta record', 'describe' => 'Conta record in «:table»: :where'],
        'statistics' => ['label' => 'Indicatori per campo', 'describe' => 'Indicatori per :fields in «:table»: :where'],
        'create' => ['label' => 'Creare record', 'describe' => 'Creare un record in «:table»: :fields'],
        'update' => ['label' => 'Modificare record', 'describe' => 'Modificare un record in «:table»: :fields'],
        'delete' => ['label' => 'Eliminare record', 'describe' => 'Spostare un record di «:table» nel cestino'],
        'restore' => ['label' => 'Ripristinare record', 'describe' => 'Ripristinare un record di «:table» dal cestino'],
        'update_where' => ['label' => 'Modificare record per condizione', 'describe' => 'Modificare i record di «:table» che soddisfano :where: :fields'],
    ],
    'document' => [
        'generate' => ['label' => 'Generare documento', 'describe' => 'Generare un documento dal modello «:template»'],
    ],
    'notify' => ['label' => 'Inviare notifica', 'describe' => 'Inviare la notifica «:title»'],
    'mail' => ['label' => 'Inviare e-mail', 'describe' => 'Inviare l’e-mail «:subject»'],
    'task_create' => ['label' => 'Creare un compito', 'describe' => 'Creare il compito «:title»'],
    'process' => [
        'status' => ['label' => 'Stato di un’elaborazione', 'describe' => 'Leggere lo stato e i conteggi di un’elaborazione'],
        'pause' => ['label' => 'Sospendere l’elaborazione', 'describe' => 'Sospendere un’elaborazione in corso'],
    ],
    'describe' => [
        'all' => 'tutti',
    ],
    'cards' => [
        'hits' => 'Risultati in «:table»',
        'statistics' => 'Indicatori in «:table»',
        'record' => 'Record in «:table»',
    ],
    'errors' => [
        'forbidden_write' => 'Non hai l’autorizzazione a modificare i record di «:table».',
        'not_declared' => '«:command» su «:table» non fa parte dell’effetto dichiarato.',
        'foreign_table' => 'Questa elaborazione non scrive in «:table» (altra app, collegata o inattiva).',
        'record_not_found' => 'Il record in «:table» non esiste.',
        'field_not_writable' => 'Il campo «:field» in «:table» non esiste o non può essere impostato.',
        'no_trash' => '«:table» non ha un cestino.',
        'unknown_role' => 'Il ruolo «:role» non esiste.',
        'invalid_input' => 'Input non valido per il comando «:command»: :errors',
        'forbidden' => 'Non hai l’autorizzazione a leggere i record di «:table».',
        'unknown_table' => 'La tabella «:table» non esiste.',
        'unknown_instance' => 'Questa elaborazione non esiste o non le è accessibile.',
        'unknown_field' => 'Il campo «:field» non esiste in «:table».',
        'selection_not_translatable' => 'Gli indicatori sono disponibili solo per una selezione che il database può filtrare completamente. Non traducibile: :terms',
        'set_too_many' => 'Più di :max record in «:table» in una volta; gli insiemi più grandi richiedono un\'esecuzione con selezione e «Per ogni risultato».',
        'unknown_template' => 'Il modello di documento «:template» non esiste in questa app o è inattivo.',
        'mail_no_address' => 'L’e-mail non ha un indirizzo valido.',
        'mail_invalid_address' => 'Indirizzo e-mail non valido: :value',
    ],
    'schema' => [
        'type' => 'atteso :type',
        'enum' => 'valori ammessi: :values',
        'min_length' => 'almeno :min caratteri',
        'max_length' => 'al massimo :max caratteri',
        'minimum' => 'almeno :min',
        'maximum' => 'al massimo :max',
        'min_items' => 'almeno :min voci',
        'max_items' => 'al massimo :max voci',
        'required' => 'mancante',
        'unknown' => 'indicazione sconosciuta',
    ],
];
