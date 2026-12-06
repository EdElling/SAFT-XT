<?php

declare(strict_types=1);

return [
    'panel_title' => 'Help and assistant',
    'tab_help' => 'Help',
    'tab_data' => 'Assistant · Data',
    'intro' => 'Ask about the data of this app, e.g. “How do I find bookings without a receipt?”. The assistant knows the data model and your menu, but no records. It explains, checks conditions and gives steps with links.',
    'placeholder' => 'Your question about the data …',
    'send' => 'Ask',
    'new' => 'New session',
    'sessions' => 'Sessions',
    'working' => 'The assistant is working …',
    'disclaimer' => 'AI answers may contain errors. The assistant sees no records.',
    'unavailable' => 'The assistant is not available to you in this app.',
    'step_count' => ':step (:count×)',
    'tools' => [
        'schema' => 'Read the data model',
        'pages' => 'Read the menu',
        'validate' => 'Checked a condition',
    ],
    'work' => [
        'answer' => 'Answer written',
        'question' => 'Question asked',
    ],
    'errors' => [
        'limit' => 'The assistant reached the limit for this question. Please ask more precisely or split the question.',
        'busy' => 'The assistant is still working on the last question.',
    ],
];
