<?php

declare(strict_types=1);

return [
    'model' => 'Tâche',
    'plural' => 'Tâches',
    'title' => 'Mes tâches',
    'description' => 'Tâches issues de processus, de règles et d’exécutions qui vous sont attribuées, à vous ou à l’un de vos rôles.',
    'empty' => 'Aucune tâche',
    'role' => 'Rôle « :role »',
    'completed_by' => ':user le :date',
    'fields' => [
        'title' => 'Tâche',
        'record' => 'Enregistrement',
        'app' => 'App',
        'due' => 'Échéance',
        'status' => 'État',
        'kind' => 'Type',
        'text' => 'Description',
        'process' => 'Processus',
        'assigned' => 'Attribuée à',
        'completed' => 'Effectuée par',
        'result' => 'Résultat',
        'comment' => 'Remarque',
    ],
    'kinds' => [
        'approve' => 'Approbation',
        'input' => 'Saisie',
        'confirm' => 'Confirmation',
        'todo' => 'À faire',
    ],
    'status' => [
        'open' => 'Ouverte',
        'done' => 'Effectuée',
        'expired' => 'Expirée',
        'cancelled' => 'Annulée',
    ],
    'actions' => [
        'approve' => 'Approuver',
        'approve_heading' => 'Approuver la tâche',
        'reject' => 'Refuser',
        'reject_heading' => 'Refuser la tâche',
        'confirm' => 'Pris connaissance',
        'confirm_heading' => 'Confirmer la prise de connaissance',
        'input' => 'Remplir',
        'input_submit' => 'Envoyer',
        'done' => 'Effectuée',
        'done_heading' => 'Marquer la tâche comme effectuée',
        'open_instance' => 'Ouvrir l’instance',
    ],
    'notifications' => [
        'new' => 'Nouvelle tâche',
        'reminder' => 'Échéance atteinte',
        'open' => 'Ouvrir',
        'completed' => 'Tâche effectuée',
    ],
    'errors' => [
        'no_assignee' => 'Personne ne peut effectuer la tâche « :title ».',
        'not_allowed' => 'Vous ne pouvez pas effectuer cette tâche.',
        'not_open' => 'La tâche n’est plus ouverte.',
    ],
    'result' => [
        'approved' => 'Approuvée',
        'rejected' => 'Refusée',
        'confirmed' => 'Pris connaissance',
    ],
];
