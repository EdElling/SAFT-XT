<?php

declare(strict_types=1);

return [
    'model' => 'utente',
    'plural' => 'utenti',
    'sso' => [
        'title' => 'Collegamenti SSO',
        'provider' => 'Provider di identità',
        'provider_email' => 'E-mail presso l’IdP',
        'provider_user_id' => 'ID utente IdP',
        'linked_since' => 'Collegato dal',
        'unlink' => 'Scollega',
        'unlink_heading' => 'Vuole scollegare l’account SSO?',
        'unlink_description' => 'L’utente verrà nuovamente associato al prossimo accesso SSO (se il collegamento tramite e-mail o la creazione automatica lo consentono).',
    ],
    'form' => [
        'master_data' => 'Dati principali',
        'password' => 'Password',
        'password_keep' => 'Lasciare vuoto per mantenere la password attuale.',
        'password_sso' => 'Facoltativo: in modalità SSO la password serve solo per l’accesso di emergenza.',
        'password_confirmation' => 'Conferma password',
        'inactive_help' => 'Gli utenti inattivi non possono accedere.',
        'other_roles' => 'Altri ruoli (modificabili solo dall’amministrazione centrale): :roles',
    ],
    'table' => [
        'last_login' => 'Ultimo accesso',
        'without_role' => 'Senza ruolo',
        'sso_linked' => 'Collegamento SSO',
    ],
    'delete' => [
        'soft' => 'L’account viene spostato nel cestino. La persona non può più accedere, nemmeno con il single sign-on, e in questo modo non ottiene un nuovo account. L’account può essere ripristinato; il suo nome resta visibile nel registro delle modifiche.',
        'force' => 'L’account viene rimosso definitivamente, insieme ai suoi collegamenti SSO. Se in seguito la persona accede con il single sign-on, può essere creato un nuovo account (provisioning automatico o collegamento tramite e-mail). Il registro delle modifiche mostra quindi solo il numero dell’utente invece del nome.',
    ],
    // Persönliche Regeln und Läufe beim Löschen und Wiederherstellen (B-308)
    'personal' => [
        'heading' => 'Automazioni personali',
        'rules' => '{1} 1 regola|[2,*] :count regole',
        'runs' => '{1} 1 elaborazione|[2,*] :count elaborazioni',
        'trashing' => 'Creato a titolo personale: :list. Tutto resta sospeso fino al ripristino dell’account. Le istanze aperte si sospendono e scadono dopo il loro tempo di attesa.',
        'restoring' => 'Creato a titolo personale: :list. Tutto vale di nuovo in seguito, purché l’account sia attivo. La persona riprende da sé le istanze sospese.',
        'erasing' => 'Creato a titolo personale: :list. Viene eliminato anche tutto questo, comprese le pianificazioni. Le copie per tutti restano.',
        'open' => '{1} 1 istanza aperta viene annullata.|[2,*] :count istanze aperte vengono annullate.',
        'requests' => '{1} 1 richiesta aperta «per tutti» decade.|[2,*] :count richieste aperte «per tutti» decadono.',
    ],
    'usages' => [
        'title' => 'Utilizzato in',
        'help' => 'Regole, elaborazioni e processi che indicano questa persona come destinatario in «Persone specifiche».',
        'app' => 'App',
        'versions' => 'Versioni',
        'receives' => 'Riceve',
        'state' => 'Nota',
        'commands' => ['notify' => 'Notifica', 'mail' => 'E-mail', 'task' => 'Attività'],
        'sole' => 'unico destinatario',
        'gone' => 'non riceve nulla',
        'empty' => 'Questa persona non è indicata da nessuna parte come destinatario fisso.',
        'hidden' => '{1} 1 altra automazione|[2,*] :count altre automazioni',
        'hidden_help' => 'Non può vedere le automazioni di questa app. Si rivolga a chi ne gestisce i processi.',
        'hint' => [
            'heading' => 'Destinatario fisso',
            'leaving' => ':people: in seguito non riceverà più nulla da :list.',
            'erasing' => ':people: ancora indicato come destinatario in :list. Dopo l’eliminazione definitiva vi resta solo il numero utente.',
            'sole' => 'Non resterà alcun destinatario in :list. Le notifiche e le e-mail corrispondenti non saranno inviate, i compiti andranno a chi gestisce i processi. Indichi prima qualcun altro.',
            'item' => '«:name» (:app)',
            'hidden' => '{1} 1 altra automazione dell’app :app|[2,*] :count altre automazioni dell’app :app',
            'more' => '{1} 1 altra|[2,*] :count altre',
            'lost' => ':name non riceve più nulla dalle automazioni che indicano questa persona',
        ],
    ],
    'two_factor' => [
        'reset' => 'Reimpostare i due fattori',
        'reset_heading' => 'Vuole reimpostare il secondo fattore?',
        'reset_confirm' => 'L’app di autenticazione e i codici di recupero di questo account vengono eliminati, ad es. dopo la perdita del telefono. La persona accede poi solo con la password e configura di nuovo il secondo fattore.',
        'reset_done' => 'Autenticazione a due fattori reimpostata',
    ],
];
