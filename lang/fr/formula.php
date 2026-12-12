<?php

declare(strict_types=1);

// Éditeur de formules (B-209) : un composant pour toutes les saisies de formules.
return [
    'editor' => [
        'open' => 'Éditeur',
        'heading' => 'Modifier la formule – :subject',
        'apply' => 'Appliquer',
        'formula' => 'Formule',
        'search' => 'Rechercher des champs et des fonctions …',
        'no_match' => 'Rien trouvé.',
        'operators' => 'Opérateurs et comparaisons',
        'functions' => 'Fonctions',
        'explain' => 'Explication',
        'explain_empty' => 'Pointez un élément avec la souris pour voir ce qu’il signifie. Un clic l’insère à la position du curseur.',
        'result' => 'Résultat : :type',
        'subject_field' => 'champ « :field »',
        'subject_bulk' => 'nouvelle valeur pour « :field »',
        'empty' => 'Pas encore de formule : cliquez sur les éléments à gauche ou saisissez-la.',
        'subject_condition' => '« Attribuer si » pour le champ « :field »',
        'subject_row_view' => 'Droits sur les lignes « :table » – voir',
        'subject_row_change' => 'Droits sur les lignes « :table » – modifier et supprimer',
        'help_condition' => 'Aide sur la condition',
        'sample' => 'Exemple, enregistrement :key : :before → :after',
        'sample_unchanged' => 'Exemple, enregistrement :key : la valeur reste la même',
        'sample_skipped' => 'Exemple, enregistrement :key : résultat vide, l’enregistrement reste inchangé',
        'sample_error' => 'Exemple, enregistrement :key : :error',
    ],
    // KI-Hilfe im Formeleditor (B-267).
    'ai' => [
        'prompt' => 'Décrivez ce que la formule doit faire',
        'placeholder' => 'p. ex. prix fois quantité, arrondi à 5 centimes',
        'suggest' => 'Proposer',
        'explain' => 'Expliquer la formule',
        'restore' => 'Formule précédente',
        'kinds' => [
            'formula' => 'En mots (IA)',
            'explanation' => 'Explication (IA)',
            'question' => 'Question de l’IA',
            'error' => 'Aide IA',
        ],
        'errors' => [
            'prompt_empty' => 'Veuillez d’abord décrire ce que la formule doit faire.',
            'formula_empty' => 'Il n’y a pas encore de formule à expliquer.',
            'formula_length' => 'La formule est trop longue pour être expliquée (au plus :max caractères).',
            'invalid' => 'L’IA n’a pas trouvé de formule valide (:error). Veuillez décrire plus précisément ou écrire la formule à la main.',
        ],
    ],
];
