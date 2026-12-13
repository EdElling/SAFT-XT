<?php

declare(strict_types=1);

return [
    'record' => [
        'search' => ['label' => 'Search records', 'describe' => 'Search records in “:table”: :where'],
        'get' => ['label' => 'Read record', 'describe' => 'Read a record in “:table”'],
        'count' => ['label' => 'Count records', 'describe' => 'Count records in “:table”: :where'],
        'statistics' => ['label' => 'Figures per field', 'describe' => 'Figures for :fields in “:table”: :where'],
        'create' => ['label' => 'Create record', 'describe' => 'Create a record in “:table”: :fields'],
        'update' => ['label' => 'Update record', 'describe' => 'Update a record in “:table”: :fields'],
        'delete' => ['label' => 'Delete record', 'describe' => 'Move a record in “:table” to the trash'],
        'restore' => ['label' => 'Restore record', 'describe' => 'Restore a record in “:table” from the trash'],
        'update_where' => ['label' => 'Change records by condition', 'describe' => 'Change records in “:table” that meet :where: :fields'],
    ],
    'document' => [
        'generate' => ['label' => 'Generate document', 'describe' => 'Generate a document from the template “:template”'],
    ],
    'notify' => ['label' => 'Send notification', 'describe' => 'Send notification “:title”'],
    'mail' => ['label' => 'Send email', 'describe' => 'Send email “:subject”'],
    'task_create' => ['label' => 'Create task', 'describe' => 'Create task “:title”'],
    'process' => [
        'status' => ['label' => 'State of a run', 'describe' => 'Read the state and counts of a run'],
        'pause' => ['label' => 'Pause run', 'describe' => 'Pause a running run'],
    ],
    'describe' => [
        'all' => 'all',
    ],
    'cards' => [
        'hits' => 'Matches in “:table”',
        'statistics' => 'Figures in “:table”',
        'record' => 'Record in “:table”',
    ],
    'errors' => [
        'forbidden_write' => 'You are not allowed to change records in “:table”.',
        'not_declared' => '“:command” on “:table” is not part of the declared effect.',
        'foreign_table' => 'This run does not write to “:table” (other app, connected or inactive).',
        'record_not_found' => 'The record in “:table” does not exist.',
        'field_not_writable' => 'The field “:field” in “:table” does not exist or cannot be set.',
        'no_trash' => '“:table” has no trash.',
        'unknown_role' => 'There is no role “:role”.',
        'invalid_input' => 'Invalid input for the command “:command”: :errors',
        'forbidden' => 'You are not allowed to read records in “:table”.',
        'unknown_table' => 'The table “:table” does not exist.',
        'unknown_instance' => 'This run does not exist or is not available to you.',
        'unknown_field' => 'The field “:field” does not exist in “:table”.',
        'selection_not_translatable' => 'Figures are only available for a selection the database can filter completely. Not translatable: :terms',
        'set_too_many' => 'More than :max records in “:table” at once; larger sets belong in a run with a selection and “For each hit”.',
        'unknown_template' => 'The document template “:template” does not exist in this app or is inactive.',
        'mail_no_address' => 'The email has no valid address.',
        'mail_invalid_address' => 'Invalid email address: :value',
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
