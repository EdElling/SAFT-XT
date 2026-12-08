<?php

declare(strict_types=1);

return [
    'panel_title' => 'Aide et assistant',
    'tab_help' => 'Aide',
    'tab_data' => 'Assistant · Données',
    'intro' => 'Posez une question sur les données de cette app, p. ex. « Comment trouver les écritures sans justificatif ? ». L’assistant connaît le modèle de données et votre menu, mais aucun enregistrement. Il explique, vérifie des conditions et donne des étapes avec liens.',
    'placeholder' => 'Votre question sur les données …',
    'send' => 'Demander',
    'new' => 'Nouvelle session',
    'sessions' => 'Sessions',
    'working' => 'L’assistant travaille …',
    'disclaimer' => 'Les réponses de l’IA peuvent contenir des erreurs. L’assistant ne voit aucun enregistrement.',
    'unavailable' => 'L’assistant n’est pas disponible pour vous dans cette app.',
    'step_count' => ':step (:count×)',
    'tools' => [
        'schema' => 'Modèle de données lu',
        'pages' => 'Menu lu',
        'validate' => 'Condition vérifiée',
        'record_count' => 'Enregistrements comptés',
        'record_statistics' => 'Indicateurs déterminés',
        'draft_select' => 'Sélection définie',
        'draft_step' => 'Étape définie',
        'draft_check' => 'Brouillon vérifié',
        'propose_process' => 'Traitement proposé',
        'process_status' => 'État du traitement lu',
        'process_pause' => 'Traitement suspendu',
    ],
    'work' => [
        'answer' => 'Réponse rédigée',
        'question' => 'Question posée',
    ],
    'errors' => [
        'app_changed_unknown' => 'L’app actuelle a changé (p. ex. dans une autre fenêtre). Veuillez recharger la page.',
        'app_changed' => 'Cette page appartient à l’app « :page », mais « :current » a été choisie entre-temps (p. ex. dans une autre fenêtre). Veuillez recharger la page.',
        'choice_closed' => 'Il n’est plus possible de choisir sur cette carte.',
        'choice_invalid' => 'Cet enregistrement ne figure pas (plus) sur la carte.',
        'limit' => 'L’assistant a atteint la limite pour cette question. Ce qui a été produit jusque-là figure ci-dessous ; continuez dans la même conversation.',
        'busy' => 'L’assistant travaille encore sur la dernière question.',
        'budget' => 'Cette conversation a atteint son budget. Veuillez commencer une nouvelle conversation.',
    ],
    'choice' => [
        'chosen' => 'Choisi : :label',
        'not_visible' => '(plus visible)',
        'unavailable' => 'Les enregistrements ne peuvent pas être affichés.',
        'empty' => 'Aucun enregistrement dans « :table ».',
        'closed' => 'Non choisi.',
        'more' => 'Il y a plus de :count enregistrements. Décrivez plus précisément celui que vous voulez.',
    ],
    'cards' => [
        'at_most' => 'au plus :count',
        'open' => 'Ouvrir dans la vue des données',
        'no_link' => 'Cette condition ne peut pas être ouverte comme filtre.',
        'review' => 'Examiner et approuver',
        'open_run' => 'Ouvrir le traitement',
    ],
];
