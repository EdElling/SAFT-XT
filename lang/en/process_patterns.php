<?php

declare(strict_types=1);

/*
 | Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Name, Beschreibung und Texte der Kopien je Sprache, dazu
 | der Dialog „Muster einschalten“.
 */

return [
    'approval' => [
        'name' => 'Request approval',
        'description' => 'A person or role approves or rejects the record by a deadline; the result goes to the person who started it.',
        'task' => 'Please approve: :record',
        'approved' => 'Approved: :record',
        'rejected' => 'Rejected: :record',
    ],
    'input' => [
        'name' => 'Request information',
        'description' => 'A person or role answers a question about the record by a deadline; the answer goes to the person who started it.',
        'task' => 'Please provide information: :record',
        'answered' => 'Information received: :record',
    ],
    'follow_up' => [
        'name' => 'Remind me',
        'description' => 'On a chosen date SAFT reminds the person who started it of the record.',
        'remind' => 'Reminder: :record',
    ],
    'acknowledge' => [
        'name' => 'Acknowledge',
        'description' => 'A role confirms that it has taken note of the record; the person who started it is told.',
        'task' => 'Please take note: :record',
        'confirmed' => 'Noted: :record',
    ],
    'params' => [
        'assignee' => 'Responsible person',
        'due' => 'Deadline',
        'note' => 'Note',
        'question' => 'Question',
        'answer' => 'Answer',
        'remind_on' => 'Remind on',
    ],
    'ui' => [
        'action' => 'Enable pattern',
        'heading' => 'Enable pattern',
        'submit' => 'Enable',
        'app' => 'App',
        'table' => 'Table',
        'pattern' => 'Pattern',
        'assignee' => 'Responsible',
        'assignee_person' => 'Person, chosen at start',
        'assignee_role' => 'Role',
        'role' => 'Role',
        'days' => 'Deadline in days (default)',
        'days_help' => 'Default in the start dialog: today plus this many days. The person starting it can change the date.',
        'key' => 'Key',
        'name' => 'Name',
        'description' => 'Description',
        'roles' => 'May start',
        'roles_help' => 'Roles of the app that get the right to start this workflow. They also need the read right on the table.',
        'approve' => 'Approve and activate right away',
        'approve_help' => 'You approve the copy with your rights. Without the tick an inactive draft is created, which you check and approve under “Automation › Processes”.',
        'summary' => 'How it runs',
        'existing' => 'The pattern is already enabled for this table: :names. Another copy needs a different name.',
        'enabled' => 'Pattern enabled',
        'enabled_body' => '“:name” is approved and can be started on a record under “Workflows” with “Start workflow”.',
        'draft' => 'Created as a draft',
        'draft_body' => '“:name” is not approved yet.',
        'draft_problem' => '“:name” was created as a draft; approval failed: :problem',
        'origin' => 'Pattern',
        'origin_value' => ':pattern, version :version',
        'newer' => 'The pattern “:pattern” has a newer version (:version). This copy does not change.',
    ],
    'errors' => [
        'unknown' => 'Unknown pattern.',
        'table' => 'The table does not belong to the app or is not active.',
        'role' => 'Please choose a role of the app.',
        'name_taken' => 'This table already has a process named “:name”.',
        'key_taken' => 'The key “:key” already exists.',
    ],
];
