<?php

declare(strict_types=1);

// Diritti sulle righe (B-020): restrizioni per ruolo e tabella come formula (contesto diritti sulle righe).
return [
    'errors' => [
        'condition_expected' => 'Qui è attesa una condizione, p. es. responsabile = user() o stato = \'aperto\'.',
        'unknown_field' => '«:field» non è un campo attivo di «:table».',
        'field_type' => '«:field» non si può usare nelle restrizioni. Sono ammessi scelta, numero intero, numero decimale, data, data/ora, sì/no, collegamento, utente e le colonne di sistema.',
        'operator' => '«:operator» non è possibile con «:field»; ammesso: :allowed.',
        'value_expected' => 'Un confronto ha un campo a sinistra e un valore fisso o user() a destra.',
        'number' => '«:field» si confronta con un numero.',
        'integer' => '«:field» si confronta con un numero intero.',
        'date' => '«:field» si confronta con una data nel formato \'AAAA-MM-GG\'.',
        'datetime' => '«:field» si confronta con \'AAAA-MM-GG\' o \'AAAA-MM-GG HH:MM:SS\'.',
        'choice' => '«:value» non è un valore della scelta «:field» (:values).',
        'boolean' => '«:field» (sì/no) si confronta con 1 o 0.',
        'person' => '«:field» è una persona: confrontabile solo con user(); isblank(:field) verifica il vuoto.',
        'relation' => '«:field» è un collegamento: usi un campo del master tramite un percorso (:field.campo), master(:field) o isblank(:field).',
        'empty_text' => 'isblank(:field) verifica il vuoto, non «= \'\'».',
        'not_relation' => '«:field» in «:path» non è un collegamento.',
        'other_connection' => '«:path» porta in un’altra banca dati; i percorsi restano all’interno di una connessione.',
        'depth' => 'Al massimo :max livelli per percorsi, exists() e master().',
        'unknown_function' => '«:function()» non esiste nelle restrizioni.',
        'reserved' => '«:function()» è riservato e non ancora disponibile.',
        'arguments' => 'Numero di valori errato per :function().',
        'unknown_child' => '«:table» non è una tabella con un collegamento a «:parent».',
        'via_needed' => '«:table» ha più collegamenti a «:parent» (:relations); indicarne uno come terzo valore, p. es. exists(:table, …, collegamento).',
        'unknown_via' => '«:field» non è un collegamento di «:table» verso «:parent».',
        'cycle' => 'master() forma un cerchio: :tables.',
        'user_position' => 'user() è possibile solo come valore di un confronto.',
        'arithmetic' => 'I calcoli non sono possibili nelle restrizioni.',
        'invalid' => 'La restrizione non è più valida.',
    ],
];
