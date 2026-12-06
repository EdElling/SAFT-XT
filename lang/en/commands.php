<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Search records', 'describe' => 'Search records in “:table”: :where'],
        'get' => ['label' => 'Read record', 'describe' => 'Read a record in “:table”'],
        'count' => ['label' => 'Count records', 'describe' => 'Count records in “:table”: :where'],
        'statistics' => ['label' => 'Figures per field', 'describe' => 'Figures for :fields in “:table”: :where'],
    ],
    'describe' => [
        'all' => 'all',
    ],
    'cards' => [
        'hits' => 'Matches in “:table”',
        'record' => 'Record in “:table”',
    ],
    'errors' => [
        'invalid_input' => 'Invalid input for the command “:command”: :errors',
        'forbidden' => 'You are not allowed to read records in “:table”.',
        'unknown_table' => 'The table “:table” does not exist.',
        'unknown_field' => 'The field “:field” does not exist in “:table”.',
        'selection_not_translatable' => 'Figures are only available for a selection the database can filter completely. Not translatable: :terms',
    ],
    'schema' => [
        'type' => 'expected :type',
        'enum' => 'allowed are :values',
        'min_length' => 'at least :min characters',
        'max_length' => 'at most :max characters',
        'minimum' => 'at least :min',
        'maximum' => 'at most :max',
        'min_items' => 'at least :min entries',
        'max_items' => 'at most :max entries',
        'required' => 'missing',
        'unknown' => 'unknown property',
    ],
];
