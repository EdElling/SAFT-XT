<?php

declare(strict_types=1);

return [
    'model' => 'utilisateur',
    'plural' => 'utilisateurs',
    'sso' => [
        'title' => 'Liaisons SSO',
        'provider' => 'Fournisseur d’identité',
        'provider_email' => 'E-mail auprès de l’IdP',
        'provider_user_id' => 'ID utilisateur IdP',
        'linked_since' => 'Lié depuis',
        'unlink' => 'Dissocier',
        'unlink_heading' => 'Dissocier le compte SSO',
        'unlink_description' => 'L’utilisateur sera de nouveau associé lors de la prochaine connexion SSO (si l’association par e-mail ou la création automatique le permet).',
    ],
    'form' => [
        'master_data' => 'Données de base',
        'password' => 'Mot de passe',
        'password_keep' => 'Laisser vide pour conserver le mot de passe actuel.',
        'password_sso' => 'Facultatif : en mode SSO, le mot de passe ne sert qu’à la connexion d’urgence.',
        'password_confirmation' => 'Confirmer le mot de passe',
        'inactive_help' => 'Les utilisateurs inactifs ne peuvent pas se connecter.',
        'other_roles' => 'Autres rôles (modifiables uniquement par l’administration centrale) : :roles',
    ],
    'table' => [
        'last_login' => 'Dernière connexion',
        'without_role' => 'Sans rôle',
        'sso_linked' => 'Liaison SSO',
    ],
    'delete' => [
        'soft' => 'Le compte est placé dans la corbeille. La personne ne peut plus se connecter, pas même par authentification unique, et n’obtient pas de nouveau compte de cette manière. Le compte peut être restauré ; son nom reste visible dans le journal des modifications.',
        'force' => 'Le compte est supprimé définitivement, ainsi que ses liaisons SSO. Si la personne se connecte plus tard par authentification unique, un nouveau compte peut être créé (provisionnement automatique ou liaison par e-mail). Le journal des modifications n’affiche alors plus que le numéro de l’utilisateur au lieu du nom.',
    ],
    'usages' => [
        'title' => 'Utilisé dans',
        'help' => 'Règles, traitements et processus qui désignent cette personne comme destinataire sous « Personnes désignées ».',
        'app' => 'Application',
        'versions' => 'Versions',
        'receives' => 'Reçoit',
        'state' => 'Remarque',
        'commands' => ['notify' => 'Notification', 'mail' => 'E-mail', 'task' => 'Tâche'],
        'sole' => 'seul destinataire',
        'gone' => 'ne reçoit rien',
        'empty' => 'Cette personne n’est désignée nulle part comme destinataire fixe.',
        'hidden' => '{1} 1 autre automatisation|[2,*] :count autres automatisations',
        'hidden_help' => 'Vous ne voyez pas les automatisations de cette application. Adressez-vous à la personne qui gère ses processus.',
        'hint' => [
            'heading' => 'Destinataire fixe',
            'leaving' => ':people : ne recevra ensuite plus rien de :list.',
            'erasing' => ':people : encore désigné comme destinataire dans :list. Après la suppression définitive, seul le numéro d’utilisateur y reste.',
            'sole' => 'Il ne restera aucun destinataire dans :list.',
            'blocks' => 'Attention : les enregistrements ne pourront plus être sauvegardés lorsque cette règle s’applique : :list. Indiquez-y d’abord quelqu’un d’autre.',
            'item' => '« :name » (:app)',
            'hidden' => '{1} 1 autre automatisation de l’application :app|[2,*] :count autres automatisations de l’application :app',
            'more' => '{1} 1 autre|[2,*] :count autres',
            'lost' => ':name ne reçoit plus rien des automatisations qui désignent cette personne',
        ],
    ],
    'two_factor' => [
        'reset' => 'Réinitialiser les deux facteurs',
        'reset_confirm' => 'L’application d’authentification et les codes de récupération de ce compte sont supprimés, p. ex. après la perte du téléphone. La personne se connecte ensuite avec le seul mot de passe et configure à nouveau le second facteur.',
        'reset_done' => 'Authentification à deux facteurs réinitialisée',
    ],
];
