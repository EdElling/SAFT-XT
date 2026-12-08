<?php

declare(strict_types=1);

return [
    'panel_title' => 'Aiuto e assistente',
    'tab_help' => 'Aiuto',
    'tab_data' => 'Assistente · Dati',
    'intro' => 'Fate una domanda sui dati di questa app, p. es. «Come trovo le registrazioni senza giustificativo?». L’assistente conosce il modello dei dati e il vostro menu, ma nessun record. Spiega, verifica condizioni e indica passi con link.',
    'placeholder' => 'La vostra domanda sui dati …',
    'send' => 'Chiedere',
    'new' => 'Nuova sessione',
    'sessions' => 'Sessioni',
    'working' => 'L’assistente sta lavorando …',
    'disclaimer' => 'Le risposte dell’IA possono contenere errori. L’assistente non vede alcun record.',
    'unavailable' => 'L’assistente non è disponibile per voi in questa app.',
    'step_count' => ':step (:count×)',
    'tools' => [
        'schema' => 'Modello dei dati letto',
        'pages' => 'Menu letto',
        'validate' => 'Condizione verificata',
        'record_count' => 'Record contati',
        'record_statistics' => 'Indicatori determinati',
        'draft_select' => 'Selezione impostata',
        'draft_step' => 'Passo impostato',
        'draft_check' => 'Bozza verificata',
        'propose_process' => 'Elaborazione proposta',
        'process_status' => 'Stato dell’elaborazione letto',
        'process_pause' => 'Elaborazione sospesa',
    ],
    'work' => [
        'answer' => 'Risposta scritta',
        'question' => 'Domanda posta',
    ],
    'errors' => [
        'app_changed_unknown' => 'L’app attuale è cambiata (p. es. in un’altra finestra). Ricaricate la pagina.',
        'app_changed' => 'Questa pagina appartiene all’app «:page», ma nel frattempo è stata scelta «:current» (p. es. in un’altra finestra). Ricaricate la pagina.',
        'choice_closed' => 'Su questa scheda non si può più scegliere.',
        'choice_invalid' => 'Questo record non è (più) sulla scheda.',
        'limit' => 'L’assistente ha raggiunto il limite per questa domanda. Quanto prodotto finora è riportato sotto; si può continuare nella stessa conversazione.',
        'busy' => 'L’assistente sta ancora lavorando all’ultima domanda.',
        'budget' => 'Questa conversazione ha raggiunto il suo budget. Iniziare una nuova conversazione.',
    ],
    'choice' => [
        'chosen' => 'Scelto: :label',
        'not_visible' => '(non più visibile)',
        'unavailable' => 'I record non si possono mostrare.',
        'empty' => 'Nessun record in «:table».',
        'closed' => 'Non scelto.',
        'more' => 'Ci sono più di :count record. Descriva più precisamente quale intende.',
    ],
    'cards' => [
        'at_most' => 'al massimo :count',
        'open' => 'Apri nella vista dati',
        'no_link' => 'Questa condizione non può essere aperta come filtro.',
        'review' => 'Esamina e approva',
        'open_run' => 'Apri elaborazione',
    ],
];
