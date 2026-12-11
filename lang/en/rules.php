<?php

declare(strict_types=1);

/** Rules (B-142 P2.1, RULES.md, ARCHITECTURE no. 78). Texts shared with other definitions are in processes.php. */
return [
    'messages' => [
        'rejected' => ':message (rule “:rule”)',
        'failed' => 'The rule “:rule” could not be applied: :message',
    ],
    'notifications' => [
        'invalidated' => 'Rule “:name” is no longer approved and has been switched off',
    ],
    'errors' => [
        'arguments' => '“:function()” takes :count argument(s).',
        'own_field' => '“:function()” takes a field of this record, e.g. :function(status).',
        'unknown_role' => 'The role “:role” does not exist in this app. Roles of the app: :roles',
        'simple_value' => 'A simple value goes here: \'text\', a number, a field, link.field, old(field) or user().',
        'unknown_path' => '“:path” is not a field of a linked record.',
        'not_startable' => 'A rule runs on save and cannot be started.',
    ],
    'validation' => [
        'phase' => '“phase” is “before” (before saving).',
        'phase_later' => 'Rules after saving (“after”) will come with a later version.',
        'trigger' => 'The trigger is {"on": "record", "table": …, "events": […]}.',
        'events' => 'Events: a list of :events, each at most once.',
        'external_table' => 'There are no rules on the connected table “:table”.',
        'fields' => '“fields” is a list of field names.',
        'fields_updated' => '“fields” only applies together with the event “updated”.',
        'when' => 'The condition “when” is a formula as text.',
        'set_deleted' => 'On deletion a rule does not set values; “reject” is possible.',
        'block' => 'The block “:block” does not exist in rules before saving; possible are :blocks.',
        'message' => 'A rejection needs a message: text or {"de": "…", "en": "…"}.',
        'effect_command' => 'The effect of a rule only contains “record.update” and “record.search”, not “:command”.',
        'required_set' => '“:field” is a required field: in the form it must be filled in before the rule runs. For a starting value use “Prefill” in the Table Designer.',
    ],
    'summary' => [
        'trigger' => 'When a record in “:table” is :events',
        'events' => [
            'created' => 'created',
            'updated' => 'changed',
            'deleted' => 'deleted',
        ],
        'or' => 'or',
        'fields' => '(only when :fields change)',
        'when' => 'and the condition holds',
        'phase_before' => 'then before saving:',
        'set' => 'set :field to :value',
        'reject' => 'prevent saving with the message “:message”',
    ],
    'ui' => [
        'model' => 'Rule',
        'plural' => 'Rules',
        'description' => 'Rules check and complete records when they are saved, for every person and every path (form, import, runs, plugins). A rule only takes effect once approved.',
        'fields' => [
            'table' => 'Table',
            'sort_order' => 'Order',
            'sort_order_help' => 'Rules of the same table run in ascending order of this number, ties by key.',
            'key_help' => 'Fixed name of the rule (lowercase letters, digits, “_”), cannot be changed later.',
            'is_active_help' => 'Only an approved rule can be switched on; approving switches it on.',
        ],
        'effect_help' => 'What the rule reads and changes. It reads linked records without the row access of the person saving; whoever approves must hold these rights.',
        'approve' => [
            'description' => 'Once approved, the rule applies with this version on every save, for every person, with the declared effect.',
            'done' => 'Version :version is approved and the rule is active.',
        ],
    ],
];
