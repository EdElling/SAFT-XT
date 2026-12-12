<?php

declare(strict_types=1);

// Editor di formule (B-209): un componente per tutti gli inserimenti di formule.
return [
    'editor' => [
        'open' => 'Editor',
        'heading' => 'Modifica formula – :subject',
        'apply' => 'Applica',
        'formula' => 'Formula',
        'search' => 'Cerca campi e funzioni …',
        'no_match' => 'Nessun risultato.',
        'operators' => 'Operatori e confronti',
        'functions' => 'Funzioni',
        'explain' => 'Spiegazione',
        'explain_empty' => 'Punta un elemento con il mouse per vedere cosa significa. Un clic lo inserisce alla posizione del cursore.',
        'result' => 'Risultato: :type',
        'subject_field' => 'campo «:field»',
        'subject_bulk' => 'nuovo valore per «:field»',
        'empty' => 'Ancora nessuna formula: fare clic sugli elementi a sinistra o digitare.',
        'subject_condition' => '«Assegna se» per il campo «:field»',
        'subject_row_view' => 'Diritti sulle righe «:table» – vedere',
        'subject_row_change' => 'Diritti sulle righe «:table» – modificare ed eliminare',
        'help_condition' => 'Aiuto sulla condizione',
        'sample' => 'Esempio, record :key: :before → :after',
        'sample_unchanged' => 'Esempio, record :key: il valore resta uguale',
        'sample_skipped' => 'Esempio, record :key: risultato vuoto, il record resta invariato',
        'sample_error' => 'Esempio, record :key: :error',
    ],
    // KI-Hilfe im Formeleditor (B-267).
    'ai' => [
        'prompt' => 'Descriva che cosa deve fare la formula',
        'placeholder' => 'ad es. prezzo per quantità, arrotondato a 5 centesimi',
        'suggest' => 'Proponi',
        'explain' => 'Spiega la formula',
        'restore' => 'Formula precedente',
        'kinds' => [
            'formula' => 'In parole (IA)',
            'explanation' => 'Spiegazione (IA)',
            'question' => 'Domanda dell’IA',
            'error' => 'Aiuto IA',
        ],
        'errors' => [
            'prompt_empty' => 'Descriva prima che cosa deve fare la formula.',
            'formula_empty' => 'Non c’è ancora una formula da spiegare.',
            'formula_length' => 'La formula è troppo lunga per essere spiegata (al massimo :max caratteri).',
            'invalid' => 'L’IA non ha trovato una formula valida (:error). Descriva più precisamente o scriva la formula a mano.',
        ],
    ],
];
