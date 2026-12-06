<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Rechercher des enregistrements', 'describe' => 'Rechercher des enregistrements dans « :table » : :where'],
        'get' => ['label' => 'Lire un enregistrement', 'describe' => 'Lire un enregistrement dans « :table »'],
        'count' => ['label' => 'Compter les enregistrements', 'describe' => 'Compter les enregistrements dans « :table » : :where'],
        'statistics' => ['label' => 'Indicateurs par champ', 'describe' => 'Indicateurs pour :fields dans « :table » : :where'],
    ],
    'describe' => [
        'all' => 'tous',
    ],
    'cards' => [
        'hits' => 'Résultats dans « :table »',
        'record' => 'Enregistrement dans « :table »',
    ],
    'errors' => [
        'invalid_input' => 'Saisie non valide pour la commande « :command » : :errors',
        'forbidden' => 'Vous n’avez pas le droit de lire les enregistrements de « :table ».',
        'unknown_table' => 'La table « :table » n’existe pas.',
        'unknown_field' => 'Le champ « :field » n’existe pas dans « :table ».',
        'selection_not_translatable' => 'Les indicateurs ne sont disponibles que pour une sélection que la base de données peut filtrer entièrement. Non traduisible : :terms',
    ],
    'schema' => [
        'type' => ':type attendu',
        'enum' => 'valeurs autorisées : :values',
        'min_length' => 'au moins :min caractères',
        'max_length' => 'au plus :max caractères',
        'minimum' => 'au moins :min',
        'maximum' => 'au plus :max',
        'min_items' => 'au moins :min entrées',
        'max_items' => 'au plus :max entrées',
        'required' => 'manquant',
        'unknown' => 'indication inconnue',
    ],
];
