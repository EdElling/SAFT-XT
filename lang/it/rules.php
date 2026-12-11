<?php

declare(strict_types=1);

/** Regole (B-142 P2.1, RULES.md, ARCHITECTURE n. 78). I testi comuni delle definizioni sono in processes.php. */
return [
    'messages' => [
        'rejected' => ':message (regola «:rule»)',
        'failed' => 'Non è stato possibile applicare la regola «:rule»: :message',
    ],
    'notifications' => [
        'invalidated' => 'La regola «:name» non è più approvata ed è stata disattivata',
    ],
    'errors' => [
        'arguments' => '«:function()» richiede :count argomento/i.',
        'own_field' => '«:function()» accetta un campo di questo record, ad es. :function(status).',
        'unknown_role' => 'Il ruolo «:role» non esiste in questa app. Ruoli dell’app: :roles',
        'simple_value' => 'Qui va un valore semplice: \'testo\', un numero, un campo, collegamento.campo, old(campo) o user().',
        'unknown_path' => '«:path» non è un campo di un record collegato.',
        'not_startable' => 'Una regola viene eseguita al salvataggio e non può essere avviata.',
    ],
    'validation' => [
        'phase' => '«phase» è «before» (prima del salvataggio).',
        'phase_later' => 'Le regole dopo il salvataggio («after») arriveranno con una versione successiva.',
        'trigger' => 'L’attivatore è {"on": "record", "table": …, "events": […]}.',
        'events' => 'Eventi: un elenco tra :events, ciascuno al massimo una volta.',
        'external_table' => 'Sulla tabella collegata «:table» non ci sono regole.',
        'fields' => '«fields» è un elenco di nomi di campi.',
        'fields_updated' => '«fields» vale solo insieme all’evento «updated».',
        'when' => 'La condizione «when» è una formula come testo.',
        'set_deleted' => 'All’eliminazione una regola non imposta valori; è possibile «reject».',
        'block' => 'Il blocco «:block» non esiste nelle regole prima del salvataggio; possibili: :blocks.',
        'message' => 'Un rifiuto richiede un messaggio: testo o {"de": "…", "it": "…"}.',
        'effect_command' => 'L’effetto di una regola contiene solo «record.update» e «record.search», non «:command».',
        'required_set' => '«:field» è un campo obbligatorio: nel modulo deve essere compilato prima che la regola si esegua. Per un valore iniziale usare «Precompilare» nel Table-Designer.',
    ],
    'summary' => [
        'trigger' => 'Quando un record di «:table» viene :events',
        'events' => [
            'created' => 'creato',
            'updated' => 'modificato',
            'deleted' => 'eliminato',
        ],
        'or' => 'o',
        'fields' => '(solo se cambia :fields)',
        'when' => 'e la condizione è soddisfatta',
        'phase_before' => 'allora prima del salvataggio:',
        'set' => 'imposta :field a :value',
        'reject' => 'impedisci il salvataggio con il messaggio «:message»',
    ],
    'ui' => [
        'model' => 'Regola',
        'plural' => 'Regole',
        'description' => 'Le regole verificano e completano i record al salvataggio, per ogni persona e ogni via (modulo, importazione, elaborazioni, plugin). Una regola agisce solo dopo l’approvazione.',
        'fields' => [
            'table' => 'Tabella',
            'sort_order' => 'Ordine',
            'sort_order_help' => 'Le regole della stessa tabella vengono eseguite in ordine crescente di questo numero, a parità secondo la chiave.',
            'key_help' => 'Nome fisso della regola (minuscole, cifre, «_»), non modificabile in seguito.',
            'is_active_help' => 'Solo una regola approvata può essere attivata; l’approvazione la attiva.',
        ],
        'effect_help' => 'Ciò che la regola legge e modifica. Legge i record collegati senza i diritti sulle righe della persona che salva; chi approva deve avere questi diritti.',
        'approve' => [
            'description' => 'Dopo l’approvazione la regola si applica con questa versione a ogni salvataggio, per ogni persona, con l’effetto dichiarato.',
            'done' => 'La versione :version è approvata e la regola è attiva.',
        ],
    ],
];
