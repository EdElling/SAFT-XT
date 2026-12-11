<?php

declare(strict_types=1);

/** Règles (B-142 P2.1, RULES.md, ARCHITECTURE n° 78). Les textes communs des définitions sont dans processes.php. */
return [
    'messages' => [
        'rejected' => ':message (règle « :rule »)',
        'failed' => 'La règle « :rule » n’a pas pu être appliquée : :message',
    ],
    'notifications' => [
        'invalidated' => 'La règle « :name » n’est plus approuvée et a été désactivée',
    ],
    'errors' => [
        'arguments' => '« :function() » prend :count argument(s).',
        'own_field' => '« :function() » prend un champ de cet enregistrement, p. ex. :function(status).',
        'unknown_role' => 'Le rôle « :role » n’existe pas dans cette application. Rôles de l’application : :roles',
        'simple_value' => 'Une valeur simple est attendue ici : \'texte\', un nombre, un champ, lien.champ, old(champ) ou user().',
        'unknown_path' => '« :path » n’est pas un champ d’un enregistrement lié.',
        'not_startable' => 'Une règle s’exécute à l’enregistrement et ne peut pas être lancée.',
    ],
    'validation' => [
        'phase' => '« phase » vaut « before » (avant l’enregistrement).',
        'phase_later' => 'Les règles après l’enregistrement (« after ») viendront avec une version ultérieure.',
        'trigger' => 'Le déclencheur est {"on": "record", "table": …, "events": […]}.',
        'events' => 'Événements : une liste parmi :events, chacun au plus une fois.',
        'external_table' => 'Il n’y a pas de règles sur la table connectée « :table ».',
        'fields' => '« fields » est une liste de noms de champs.',
        'fields_updated' => '« fields » ne s’applique qu’avec l’événement « updated ».',
        'when' => 'La condition « when » est une formule sous forme de texte.',
        'set_deleted' => 'À la suppression, une règle ne définit pas de valeurs ; « reject » est possible.',
        'block' => 'Le bloc « :block » n’existe pas dans les règles avant l’enregistrement ; possibles : :blocks.',
        'message' => 'Un refus nécessite un message : texte ou {"de": "…", "fr": "…"}.',
        'effect_command' => 'L’effet d’une règle ne contient que « record.update » et « record.search », pas « :command ».',
        'required_set' => '« :field » est un champ obligatoire : dans le formulaire, il doit être rempli avant que la règle s’exécute. Pour une valeur de départ, utilisez « Préremplir » dans le Table-Designer.',
    ],
    'summary' => [
        'trigger' => 'Quand un enregistrement de « :table » est :events',
        'events' => [
            'created' => 'créé',
            'updated' => 'modifié',
            'deleted' => 'supprimé',
        ],
        'or' => 'ou',
        'fields' => '(seulement si :fields change)',
        'when' => 'et que la condition est remplie',
        'phase_before' => 'alors avant l’enregistrement :',
        'set' => 'mettre :field à :value',
        'reject' => 'empêcher l’enregistrement avec le message « :message »',
    ],
    'ui' => [
        'model' => 'Règle',
        'plural' => 'Règles',
        'description' => 'Les règles vérifient et complètent les enregistrements lors de l’enregistrement, pour chaque personne et chaque voie (formulaire, import, traitements, plugins). Une règle n’agit qu’après approbation.',
        'fields' => [
            'table' => 'Table',
            'sort_order' => 'Ordre',
            'sort_order_help' => 'Les règles d’une même table s’exécutent par ordre croissant de ce nombre, à égalité selon la clé.',
            'key_help' => 'Nom fixe de la règle (minuscules, chiffres, « _ »), non modifiable ensuite.',
            'is_active_help' => 'Seule une règle approuvée peut être activée ; l’approbation l’active.',
        ],
        'effect_help' => 'Ce que la règle lit et modifie. Elle lit les enregistrements liés sans les droits sur les lignes de la personne qui enregistre ; qui approuve doit détenir ces droits.',
        'approve' => [
            'description' => 'Une fois approuvée, la règle s’applique avec cette version à chaque enregistrement, pour chaque personne, avec l’effet déclaré.',
            'done' => 'La version :version est approuvée et la règle active.',
        ],
    ],
];
