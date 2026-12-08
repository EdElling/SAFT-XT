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
        'record_count' => 'Records counted',
        'record_statistics' => 'Figures determined',
        'draft_select' => 'Selection set',
        'draft_step' => 'Step set',
        'draft_check' => 'Draft checked',
        'propose_process' => 'Run proposed',
        'process_status' => 'Read the state of the run',
        'process_pause' => 'Run paused',
    ],
    'work' => [
        'answer' => 'Answer written',
        'question' => 'Question asked',
    ],
    'errors' => [
        'app_changed_unknown' => 'The current app has changed (e.g. in another window). Please reload the page.',
        'app_changed' => 'This page belongs to the app “:page”, but “:current” has been selected since (e.g. in another window). Please reload the page.',
        'choice_closed' => 'You can no longer choose on this card.',
        'choice_invalid' => 'This record is not (or no longer) on the card.',
        'limit' => 'The assistant reached the limit for this question. What it produced so far is shown below; continue in the same conversation.',
        'busy' => 'The assistant is still working on the last question.',
        'budget' => 'This conversation has reached its budget. Please start a new conversation.',
    ],
    'choice' => [
        'chosen' => 'Chosen: :label',
        'not_visible' => '(no longer visible)',
        'unavailable' => 'The records cannot be shown.',
        'empty' => 'No records in “:table”.',
        'closed' => 'Not chosen.',
        'more' => 'There are more than :count records. Describe more precisely which one you mean.',
    ],
    'cards' => [
        'at_most' => 'at most :count',
        'open' => 'Open in the data view',
        'no_link' => 'This condition cannot be opened as a filter.',
        'review' => 'Review and approve',
        'open_run' => 'Open run',
    ],
];
