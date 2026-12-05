<?php

declare(strict_types=1);

return [
    'menu' => 'Afficher en tant que rôle …',
    'title' => 'Afficher en tant que rôle',
    'help' => 'Vous voyez ensuite SAFT uniquement avec les droits des rôles choisis – menu, pages, droits sur les données, rapports et widgets –, comme une autre personne ayant exactement ces rôles : vos propres rapports ne comptent pas comme les vôtres. Terminez via la barre en haut. Les modifications autorisées pour ces rôles sont réellement enregistrées (avec vous comme auteur).',
    'start' => 'Démarrer l’affichage',
    'banner' => '{1} Affichage en tant que rôle :roles.|[2,*] Affichage en tant que rôles :roles.',
    'banner_hint' => 'Vous n’avez que les droits de ces rôles ; les modifications sont enregistrées.',
    'stop' => 'Terminer',
    'roles' => 'Rôles',
    'roles_help' => 'Un ou plusieurs – comme une personne les possède (en général « benutzer » et un rôle métier).',
    'roles_required' => 'Choisissez au moins un rôle.',
    'person' => 'Personne',
    'person_help' => 'Facultatif : la personne qui compte comme « personne connectée » dans les restrictions au niveau des lignes (user()). Les droits restent ceux des rôles choisis. Sans personne, vous ne voyez que ce qui est visible sans référence à une personne.',
    'banner_with_person' => '{1} Affichage en tant que rôle :roles, en tant que :person.|[2,*] Affichage en tant que rôles :roles, en tant que :person.',
    'quoted' => '« :role »',
];
