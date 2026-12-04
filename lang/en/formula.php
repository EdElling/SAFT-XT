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
];
