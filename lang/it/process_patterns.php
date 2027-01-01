<?php

declare(strict_types=1);

/*
 | Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Name, Beschreibung und Texte der Kopien je Sprache, dazu
 | der Dialog „Muster einschalten“.
 */

return [
    'approval' => [
        'name' => 'Chiedere un’approvazione',
        'description' => 'Una persona o un ruolo approva o respinge il record entro una scadenza; il risultato va alla persona che l’ha avviato.',
        'task' => 'Si prega di approvare: :record',
        'approved' => 'Approvato: :record',
        'rejected' => 'Respinto: :record',
    ],
    'input' => [
        'name' => 'Chiedere un’informazione',
        'description' => 'Una persona o un ruolo risponde entro una scadenza a una domanda sul record; la risposta va alla persona che l’ha avviato.',
        'task' => 'Si prega di fornire l’informazione: :record',
        'answered' => 'Informazione ricevuta: :record',
    ],
    'follow_up' => [
        'name' => 'Ricordamelo',
        'description' => 'In una data scelta SAFT ricorda il record alla persona che l’ha avviato.',
        'remind' => 'Promemoria: :record',
    ],
    'acknowledge' => [
        'name' => 'Presa visione',
        'description' => 'Un ruolo conferma di aver preso visione del record; la persona che l’ha avviato ne è informata.',
        'task' => 'Si prega di prendere visione: :record',
        'confirmed' => 'Preso visione: :record',
    ],
    'params' => [
        'assignee' => 'Persona responsabile',
        'due' => 'Scadenza',
        'note' => 'Osservazione',
        'question' => 'Domanda',
        'answer' => 'Risposta',
        'remind_on' => 'Promemoria il',
    ],
    'ui' => [
        'action' => 'Attivare un modello',
        'heading' => 'Attivare un modello',
        'submit' => 'Attivare',
        'app' => 'App',
        'table' => 'Tabella',
        'pattern' => 'Modello',
        'assignee' => 'Responsabile',
        'assignee_person' => 'Persona scelta all’avvio',
        'assignee_role' => 'Ruolo',
        'role' => 'Ruolo',
        'days' => 'Scadenza in giorni (predefinita)',
        'days_help' => 'Valore predefinito nel dialogo di avvio: oggi più questo numero di giorni. Chi avvia può cambiare la data.',
        'key' => 'Chiave',
        'name' => 'Nome',
        'description' => 'Descrizione',
        'roles' => 'Possono avviare',
        'roles_help' => 'Ruoli dell’app che ricevono il diritto di avviare questo workflow. Serve loro anche il diritto di lettura sulla tabella.',
        'approve' => 'Approvare e attivare subito',
        'approve_help' => 'Approvate la copia con i vostri diritti. Senza la spunta nasce una bozza inattiva, da verificare e approvare in «Automazione › Processi».',
        'summary' => 'Svolgimento',
        'existing' => 'Il modello è già attivo per questa tabella: :names. Un’altra copia richiede un altro nome.',
        'enabled' => 'Modello attivato',
        'enabled_body' => '«:name» è approvato e si avvia su un record in «Workflow» con «Avvia workflow».',
        'draft' => 'Creato come bozza',
        'draft_body' => '«:name» non è ancora approvato.',
        'draft_problem' => '«:name» è stato creato come bozza; l’approvazione non è riuscita: :problem',
        'origin' => 'Modello',
        'origin_value' => ':pattern, versione :version',
        'newer' => 'Il modello «:pattern» ha una versione più recente (:version). Questa copia non cambia.',
    ],
    'errors' => [
        'unknown' => 'Modello sconosciuto.',
        'table' => 'La tabella non appartiene all’app o non è attiva.',
        'role' => 'Scegliere un ruolo dell’app.',
        'name_taken' => 'Questa tabella ha già un processo chiamato «:name».',
        'key_taken' => 'La chiave «:key» esiste già.',
    ],
];
