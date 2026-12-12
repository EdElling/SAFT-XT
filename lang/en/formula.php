<?php

declare(strict_types=1);

// Formula editor (B-209): one component for all formula inputs.
return [
    'editor' => [
        'open' => 'Editor',
        'heading' => 'Edit formula – :subject',
        'apply' => 'Apply',
        'formula' => 'Formula',
        'search' => 'Search fields and functions …',
        'no_match' => 'Nothing found.',
        'operators' => 'Operators and comparisons',
        'functions' => 'Functions',
        'explain' => 'Explanation',
        'explain_empty' => 'Point at a building block with the mouse to see what it means. A click inserts it at the cursor.',
        'result' => 'Result: :type',
        'subject_field' => 'field “:field”',
        'subject_bulk' => 'new value for “:field”',
        'empty' => 'No formula yet: click building blocks on the left or type.',
        'subject_condition' => '“Assign when” for field “:field”',
        'subject_row_view' => 'Row permissions “:table” – view',
        'subject_row_change' => 'Row permissions “:table” – edit and delete',
        'help_condition' => 'Help on the condition',
        'sample' => 'Example, record :key: :before → :after',
        'sample_unchanged' => 'Example, record :key: value stays the same',
        'sample_skipped' => 'Example, record :key: empty result, the record stays unchanged',
        'sample_error' => 'Example, record :key: :error',
    ],
    // KI-Hilfe im Formeleditor (B-267).
    'ai' => [
        'prompt' => 'Describe what the formula should do',
        'placeholder' => 'e.g. price times quantity, rounded to 5 cents',
        'suggest' => 'Suggest',
        'explain' => 'Explain formula',
        'restore' => 'Previous formula',
        'kinds' => [
            'formula' => 'In words (AI)',
            'explanation' => 'Explanation (AI)',
            'question' => 'Question from the AI',
            'error' => 'AI help',
        ],
        'errors' => [
            'prompt_empty' => 'Please describe first what the formula should do.',
            'formula_empty' => 'There is no formula to explain yet.',
            'formula_length' => 'The formula is too long to explain (at most :max characters).',
            'invalid' => 'The AI found no valid formula (:error). Please describe it more precisely or write the formula by hand.',
        ],
    ],
];
