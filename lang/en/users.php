<?php

declare(strict_types=1);

return [
    'model' => 'user',
    'plural' => 'users',
    'sso' => [
        'title' => 'SSO links',
        'provider' => 'Identity provider',
        'provider_email' => 'Email at the IdP',
        'provider_user_id' => 'IdP user ID',
        'linked_since' => 'Linked since',
        'unlink' => 'Unlink',
        'unlink_heading' => 'Unlink SSO account',
        'unlink_description' => 'The user will be matched again at the next SSO sign-in (if linking by email or auto-provisioning allows it).',
    ],
    'form' => [
        'master_data' => 'Master data',
        'password' => 'Password',
        'password_keep' => 'Leave empty to keep the current password.',
        'password_sso' => 'Optional: in SSO mode the password is only needed for emergency sign-in.',
        'password_confirmation' => 'Confirm password',
        'inactive_help' => 'Inactive users cannot sign in.',
        'other_roles' => 'Other roles (can only be changed centrally): :roles',
    ],
    'table' => [
        'last_login' => 'Last sign-in',
        'without_role' => 'Without role',
        'sso_linked' => 'SSO link',
    ],
    'delete' => [
        'soft' => 'The account is moved to the trash. The person can no longer sign in, not even with single sign-on, and will not get a new account that way. The account can be restored; its name stays visible in the activity log.',
        'force' => 'The account is removed for good, together with its SSO links. If the person later signs in with single sign-on, a new account may be created (auto-provisioning or linking by email). The activity log then shows only the user number instead of the name.',
    ],
    'usages' => [
        'title' => 'Used in',
        'help' => 'Rules, runs and processes that name this person as a recipient under “Specific people”.',
        'app' => 'App',
        'versions' => 'Versions',
        'receives' => 'Receives',
        'state' => 'Note',
        'commands' => ['notify' => 'Notification', 'mail' => 'Email', 'task' => 'Task'],
        'sole' => 'only recipient',
        'gone' => 'receives nothing',
        'empty' => 'This person is not named as a fixed recipient anywhere.',
        'hidden' => '{1} 1 more automation|[2,*] :count more automations',
        'hidden_help' => 'You cannot see the automations of this app. Ask whoever manages its processes.',
        'hint' => [
            'heading' => 'Fixed recipient',
            'leaving' => ':people: will no longer receive anything from :list.',
            'erasing' => ':people: still named as a recipient in :list. After permanent deletion only the user number remains there.',
            'sole' => 'No recipient will be left in :list.',
            'blocks' => 'Caution: records can no longer be saved when this rule applies: :list. Enter someone else there first.',
            'item' => '“:name” (:app)',
            'hidden' => '{1} 1 more automation of the app :app|[2,*] :count more automations of the app :app',
            'more' => '{1} 1 more|[2,*] :count more',
            'lost' => ':name no longer receives anything from automations that name them',
        ],
    ],
    'two_factor' => [
        'reset' => 'Reset two-factor',
        'reset_confirm' => 'The authenticator app and the recovery codes of this account are deleted, e.g. after losing the phone. The person then signs in with the password only and sets up the second factor again.',
        'reset_done' => 'Two-factor authentication reset',
    ],
];
