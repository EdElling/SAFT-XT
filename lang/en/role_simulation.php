<?php

declare(strict_types=1);

return [
    'menu' => 'View as role …',
    'title' => 'View as role',
    'help' => 'Afterwards you see SAFT exclusively with the permissions of the chosen roles – menu, pages, data permissions, reports and widgets – like another person with exactly these roles: your own reports do not count as yours. End with the bar at the top. Changes the roles are allowed to make are really saved (with you as the causer).',
    'start' => 'Start view',
    'banner' => '{1} Viewing as role :roles.|[2,*] Viewing as roles :roles.',
    'banner_hint' => 'You only have the permissions of these roles; changes are saved.',
    'stop' => 'End',
    'roles' => 'Roles',
    'roles_help' => 'One or more – as a person has them (usually “benutzer” and a functional role).',
    'roles_required' => 'Select at least one role.',
    'person' => 'Person',
    'person_help' => 'Optional: the person who counts as the “signed-in person” in the row-level restrictions (user()). The permissions remain those of the chosen roles. Without a person you only see what is visible without a personal reference.',
    'banner_with_person' => '{1} Viewing as role :roles, as :person.|[2,*] Viewing as roles :roles, as :person.',
    'quoted' => '“:role”',
];
