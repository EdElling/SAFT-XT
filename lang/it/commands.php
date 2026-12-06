<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Cerca record', 'describe' => 'Cerca record in «:table»: :where'],
        'get' => ['label' => 'Leggi record', 'describe' => 'Leggi un record in «:table»'],
        'count' => ['label' => 'Conta record', 'describe' => 'Conta record in «:table»: :where'],
        'statistics' => ['label' => 'Indicatori per campo', 'describe' => 'Indicatori per :fields in «:table»: :where'],
    ],
    'describe' => [
        'all' => 'tutti',
    ],
    'cards' => [
        'hits' => 'Risultati in «:table»',
        'record' => 'Record in «:table»',
    ],
    'errors' => [
        'invalid_input' => 'Input non valido per il comando «:command»: :errors',
        'forbidden' => 'Non hai l’autorizzazione a leggere i record di «:table».',
        'unknown_table' => 'La tabella «:table» non esiste.',
        'unknown_field' => 'Il campo «:field» non esiste in «:table».',
        'selection_not_translatable' => 'Gli indicatori sono disponibili solo per una selezione che il database può filtrare completamente. Non traducibile: :terms',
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
