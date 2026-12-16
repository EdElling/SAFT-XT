<?php

declare(strict_types=1);

return [
    'model' => 'Compito',
    'plural' => 'Compiti',
    'title' => 'I miei compiti',
    'description' => 'Compiti da processi, regole ed esecuzioni assegnati a te o a uno dei tuoi ruoli.',
    'empty' => 'Nessun compito',
    'role' => 'Ruolo «:role»',
    'completed_by' => ':user il :date',
    'fields' => [
        'title' => 'Compito',
        'record' => 'Record',
        'app' => 'App',
        'due' => 'Scadenza',
        'status' => 'Stato',
        'kind' => 'Tipo',
        'text' => 'Descrizione',
        'process' => 'Processo',
        'assigned' => 'Assegnato a',
        'completed' => 'Svolto da',
        'result' => 'Risultato',
        'comment' => 'Osservazione',
    ],
    'kinds' => [
        'approve' => 'Approvazione',
        'input' => 'Inserimento',
        'confirm' => 'Conferma',
        'todo' => 'Da fare',
    ],
    'status' => [
        'open' => 'Aperto',
        'done' => 'Svolto',
        'expired' => 'Scaduto',
        'cancelled' => 'Annullato',
    ],
    'actions' => [
        'approve' => 'Approva',
        'approve_heading' => 'Approva il compito',
        'reject' => 'Respingi',
        'reject_heading' => 'Respingi il compito',
        'confirm' => 'Preso visione',
        'confirm_heading' => 'Confermare la presa visione',
        'input' => 'Compila',
        'input_submit' => 'Invia',
        'done' => 'Svolto',
        'done_heading' => 'Segna il compito come svolto',
        'open_instance' => 'Apri l’istanza',
    ],
    'notifications' => [
        'new' => 'Nuovo compito',
        'reminder' => 'Scadenza raggiunta',
        'open' => 'Apri',
        'completed' => 'Compito svolto',
    ],
    'errors' => [
        'no_assignee' => 'Nessuno può svolgere il compito «:title».',
        'not_allowed' => 'Non puoi svolgere questo compito.',
        'not_open' => 'Il compito non è più aperto.',
    ],
    'result' => [
        'approved' => 'Approvato',
        'rejected' => 'Respinto',
        'confirmed' => 'Preso visione',
    ],
];
