<?php

declare(strict_types=1);

// Row access (B-020): restrictions per role and table as a formula (row access context, FORMULA_SPEC).
return [
    'errors' => [
        'condition_expected' => 'A condition is expected here, e.g. owner = user() or status = \'open\'.',
        'unknown_field' => '“:field” is not an active field of “:table”.',
        'field_type' => '“:field” cannot be used in restrictions. Allowed are choice, integer, decimal, date, date/time, yes/no, relation, user and the system columns.',
        'operator' => '“:operator” is not possible with “:field”; allowed is :allowed.',
        'value_expected' => 'A comparison has a field on the left and a fixed value or user() on the right.',
        'number' => '“:field” is compared with a number.',
        'integer' => '“:field” is compared with a whole number.',
        'date' => '“:field” is compared with a date as \'YYYY-MM-DD\'.',
        'datetime' => '“:field” is compared with \'YYYY-MM-DD\' or \'YYYY-MM-DD HH:MM:SS\'.',
        'choice' => '“:value” is not a value of the choice “:field” (:values).',
        'boolean' => '“:field” (yes/no) is compared with 1 or 0.',
        'person' => '“:field” is a person: it can only be compared with user(); isblank(:field) checks for empty.',
        'relation' => '“:field” is a relation: use a field of the master via a path (:field.field), master(:field) or isblank(:field).',
        'empty_text' => 'isblank(:field) checks for empty, not “= \'\'”.',
        'not_relation' => '“:field” in “:path” is not a relation.',
        'other_connection' => '“:path” leads into another database; paths stay within one connection.',
        'depth' => 'At most :max levels for paths, exists() and master().',
        'unknown_function' => '“:function()” does not exist in restrictions.',
        'reserved' => '“:function()” is reserved and not available yet.',
        'arguments' => 'Wrong number of values for :function().',
        'unknown_child' => '“:table” is not a table with a relation to “:parent”.',
        'via_needed' => '“:table” has several relations to “:parent” (:relations); please give one as third value, e.g. exists(:table, …, relation).',
        'unknown_via' => '“:field” is not a relation from “:table” to “:parent”.',
        'cycle' => 'master() forms a cycle: :tables.',
        'user_position' => 'user() is only possible as the value of a comparison.',
        'arithmetic' => 'Calculations are not possible in restrictions.',
        'invalid' => 'The restriction is no longer valid.',
    ],
];
