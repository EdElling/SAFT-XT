<?php

declare(strict_types=1);

/*
 | Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Name, Beschreibung und Texte der Kopien je Sprache, dazu
 | der Dialog „Muster einschalten“.
 */

return [
    'approval' => [
        'name' => 'Demander une approbation',
        'description' => 'Une personne ou un rôle approuve ou refuse l’enregistrement avant une échéance ; le résultat est envoyé à la personne qui l’a lancé.',
        'task' => 'Veuillez approuver : :record',
        'approved' => 'Approuvé : :record',
        'rejected' => 'Refusé : :record',
    ],
    'input' => [
        'name' => 'Demander une information',
        'description' => 'Une personne ou un rôle répond avant une échéance à une question sur l’enregistrement ; la réponse est envoyée à la personne qui l’a lancé.',
        'task' => 'Veuillez fournir l’information : :record',
        'answered' => 'Information reçue : :record',
    ],
    'follow_up' => [
        'name' => 'Me le rappeler',
        'description' => 'À une date choisie, SAFT rappelle l’enregistrement à la personne qui l’a lancé.',
        'remind' => 'Rappel : :record',
    ],
    'acknowledge' => [
        'name' => 'Prise de connaissance',
        'description' => 'Un rôle confirme avoir pris connaissance de l’enregistrement ; la personne qui l’a lancé en est informée.',
        'task' => 'Veuillez prendre connaissance : :record',
        'confirmed' => 'Pris connaissance : :record',
    ],
    'params' => [
        'assignee' => 'Personne responsable',
        'due' => 'Échéance',
        'note' => 'Remarque',
        'question' => 'Question',
        'answer' => 'Réponse',
        'remind_on' => 'Rappel le',
    ],
    'ui' => [
        'action' => 'Activer un modèle',
        'heading' => 'Activer un modèle',
        'submit' => 'Activer',
        'app' => 'App',
        'table' => 'Table',
        'pattern' => 'Modèle',
        'assignee' => 'Responsable',
        'assignee_person' => 'Personne choisie au lancement',
        'assignee_role' => 'Rôle',
        'role' => 'Rôle',
        'days' => 'Échéance en jours (par défaut)',
        'days_help' => 'Valeur par défaut dans le dialogue de lancement : aujourd’hui plus ce nombre de jours. La personne qui lance peut changer la date.',
        'key' => 'Clé',
        'name' => 'Nom',
        'description' => 'Description',
        'roles' => 'Peuvent lancer',
        'roles_help' => 'Rôles de l’app qui reçoivent le droit de lancer ce workflow. Il leur faut aussi le droit de lecture sur la table.',
        'approve' => 'Approuver et activer tout de suite',
        'approve_help' => 'Vous approuvez la copie avec vos droits. Sans la coche, un brouillon inactif est créé, que vous vérifiez et approuvez sous « Automatisation › Processus ».',
        'summary' => 'Déroulement',
        'existing' => 'Le modèle est déjà activé pour cette table : :names. Une autre copie doit avoir un autre nom.',
        'enabled' => 'Modèle activé',
        'enabled_body' => '« :name » est approuvé et se lance sur un enregistrement sous « Workflows » avec « Démarrer un workflow ».',
        'draft' => 'Créé comme brouillon',
        'draft_body' => '« :name » n’est pas encore approuvé.',
        'draft_problem' => '« :name » a été créé comme brouillon ; l’approbation a échoué : :problem',
        'origin' => 'Modèle',
        'origin_value' => ':pattern, version :version',
        'newer' => 'Le modèle « :pattern » a une version plus récente (:version). Cette copie ne change pas.',
    ],
    'errors' => [
        'unknown' => 'Modèle inconnu.',
        'table' => 'La table n’appartient pas à l’app ou n’est pas active.',
        'role' => 'Veuillez choisir un rôle de l’app.',
        'name_taken' => 'Cette table a déjà un processus nommé « :name ».',
        'key_taken' => 'La clé « :key » existe déjà.',
    ],
];
