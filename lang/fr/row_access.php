<?php

declare(strict_types=1);

// Droits sur les lignes (B-020) : restrictions par rôle et table sous forme de formule (contexte droits sur les lignes).
return [
    'errors' => [
        'condition_expected' => 'Une condition est attendue ici, p. ex. responsable = user() ou statut = \'ouvert\'.',
        'unknown_field' => '« :field » n’est pas un champ actif de « :table ».',
        'field_type' => '« :field » ne peut pas être utilisé dans les restrictions. Sont autorisés : choix, nombre entier, nombre décimal, date, date/heure, oui/non, liaison, utilisateur et les colonnes système.',
        'operator' => '« :operator » n’est pas possible avec « :field » ; autorisé : :allowed.',
        'value_expected' => 'Une comparaison a un champ à gauche et une valeur fixe ou user() à droite.',
        'number' => '« :field » est comparé à un nombre.',
        'integer' => '« :field » est comparé à un nombre entier.',
        'date' => '« :field » est comparé à une date au format \'AAAA-MM-JJ\'.',
        'datetime' => '« :field » est comparé à \'AAAA-MM-JJ\' ou \'AAAA-MM-JJ HH:MM:SS\'.',
        'choice' => '« :value » n’est pas une valeur du choix « :field » (:values).',
        'boolean' => '« :field » (oui/non) est comparé à 1 ou 0.',
        'person' => '« :field » est une personne : comparable seulement avec user() ; isblank(:field) teste le vide.',
        'relation' => '« :field » est une liaison : utilisez un champ du maître par un chemin (:field.champ), master(:field) ou isblank(:field).',
        'empty_text' => 'isblank(:field) teste le vide, pas « = \'\' ».',
        'not_relation' => '« :field » dans « :path » n’est pas une liaison.',
        'other_connection' => '« :path » mène vers une autre base de données ; les chemins restent dans une seule connexion.',
        'depth' => 'Au plus :max niveaux pour les chemins, exists() et master().',
        'unknown_function' => '« :function() » n’existe pas dans les restrictions.',
        'reserved' => '« :function() » est réservé et pas encore disponible.',
        'arguments' => 'Nombre de valeurs incorrect pour :function().',
        'unknown_child' => '« :table » n’est pas une table liée à « :parent ».',
        'via_needed' => '« :table » a plusieurs liaisons vers « :parent » (:relations) ; veuillez en indiquer une comme troisième valeur, p. ex. exists(:table, …, liaison).',
        'unknown_via' => '« :field » n’est pas une liaison de « :table » vers « :parent ».',
        'cycle' => 'master() forme un cercle : :tables.',
        'user_position' => 'user() n’est possible que comme valeur d’une comparaison.',
        'arithmetic' => 'Les calculs ne sont pas possibles dans les restrictions.',
        'invalid' => 'La restriction n’est plus valable.',
    ],
];
