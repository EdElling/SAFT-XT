<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Rechercher des enregistrements', 'describe' => 'Rechercher des enregistrements dans « :table » : :where'],
        'get' => ['label' => 'Lire un enregistrement', 'describe' => 'Lire un enregistrement dans « :table »'],
        'count' => ['label' => 'Compter les enregistrements', 'describe' => 'Compter les enregistrements dans « :table » : :where'],
        'statistics' => ['label' => 'Indicateurs par champ', 'describe' => 'Indicateurs pour :fields dans « :table » : :where'],
        'create' => ['label' => 'Créer un enregistrement', 'describe' => 'Créer un enregistrement dans « :table » : :fields'],
        'update' => ['label' => 'Modifier un enregistrement', 'describe' => 'Modifier un enregistrement dans « :table » : :fields'],
        'delete' => ['label' => 'Supprimer un enregistrement', 'describe' => 'Mettre un enregistrement de « :table » à la corbeille'],
        'restore' => ['label' => 'Restaurer un enregistrement', 'describe' => 'Restaurer un enregistrement de « :table » depuis la corbeille'],
        'update_where' => ['label' => 'Modifier des enregistrements selon une condition', 'describe' => 'Modifier les enregistrements de « :table » qui remplissent :where : :fields'],
    ],
    'document' => [
        'generate' => ['label' => 'Générer un document', 'describe' => 'Générer un document à partir du modèle « :template »'],
    ],
    'notify' => ['label' => 'Envoyer une notification', 'describe' => 'Envoyer la notification « :title »'],
    'mail' => ['label' => 'Envoyer un e-mail', 'describe' => 'Envoyer l’e-mail « :subject »'],
    'task_create' => ['label' => 'Créer une tâche', 'describe' => 'Créer la tâche « :title »'],
    'process' => [
        'status' => ['label' => 'État d’un traitement', 'describe' => 'Lire l’état et les comptages d’un traitement'],
        'pause' => ['label' => 'Suspendre le traitement', 'describe' => 'Suspendre un traitement en cours'],
    ],
    'describe' => [
        'all' => 'tous',
    ],
    'cards' => [
        'hits' => 'Résultats dans « :table »',
        'statistics' => 'Chiffres clés dans « :table »',
        'record' => 'Enregistrement dans « :table »',
    ],
    'errors' => [
        'forbidden_write' => 'Vous n’avez pas le droit de modifier les enregistrements de « :table ».',
        'not_declared' => '« :command » sur « :table » ne fait pas partie de l’effet déclaré.',
        'foreign_table' => 'Ce traitement n’écrit pas dans « :table » (autre app, table connectée ou inactive).',
        'record_not_found' => 'L’enregistrement de « :table » n’existe pas.',
        'field_not_writable' => 'Le champ « :field » de « :table » n’existe pas ou ne peut pas être défini.',
        'no_trash' => '« :table » n’a pas de corbeille.',
        'unknown_role' => 'Le rôle « :role » n’existe pas.',
        'invalid_input' => 'Saisie non valide pour la commande « :command » : :errors',
        'forbidden' => 'Vous n’avez pas le droit de lire les enregistrements de « :table ».',
        'unknown_table' => 'La table « :table » n’existe pas.',
        'unknown_instance' => 'Ce traitement n’existe pas ou ne vous est pas accessible.',
        'unknown_field' => 'Le champ « :field » n’existe pas dans « :table ».',
        'selection_not_translatable' => 'Les indicateurs ne sont disponibles que pour une sélection que la base de données peut filtrer entièrement. Non traduisible : :terms',
        'set_too_many' => 'Plus de :max enregistrements dans « :table » à la fois ; les grands ensembles relèvent d’une exécution avec sélection et « Pour chaque résultat ».',
        'unknown_template' => 'Le modèle de document « :template » n’existe pas dans cette app ou est inactif.',
        'mail_no_address' => 'L’e-mail n’a pas d’adresse valide.',
        'mail_invalid_address' => 'Adresse e-mail non valide : :value',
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
