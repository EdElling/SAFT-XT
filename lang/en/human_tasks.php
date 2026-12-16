<?php

declare(strict_types=1);

return [
    'model' => 'Task',
    'plural' => 'Tasks',
    'title' => 'My tasks',
    'description' => 'Tasks from processes, rules and runs that are assigned to you or one of your roles.',
    'empty' => 'No tasks',
    'role' => 'Role “:role”',
    'completed_by' => ':user on :date',
    'fields' => [
        'title' => 'Task',
        'record' => 'Record',
        'app' => 'App',
        'due' => 'Deadline',
        'status' => 'Status',
        'kind' => 'Kind',
        'text' => 'Description',
        'process' => 'Process',
        'assigned' => 'Assigned to',
        'completed' => 'Completed by',
        'result' => 'Result',
        'comment' => 'Comment',
    ],
    'kinds' => [
        'approve' => 'Approval',
        'input' => 'Input',
        'confirm' => 'Confirm',
        'todo' => 'To do',
    ],
    'status' => [
        'open' => 'Open',
        'done' => 'Done',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ],
    'actions' => [
        'approve' => 'Approve',
        'approve_heading' => 'Approve task',
        'reject' => 'Reject',
        'reject_heading' => 'Reject task',
        'confirm' => 'Noted',
        'confirm_heading' => 'Confirm you have taken note',
        'input' => 'Fill in',
        'input_submit' => 'Submit',
        'done' => 'Done',
        'done_heading' => 'Mark task as done',
        'open_instance' => 'Open instance',
    ],
    'notifications' => [
        'new' => 'New task',
        'reminder' => 'Deadline reached',
        'open' => 'Open',
        'completed' => 'Task completed',
    ],
    'errors' => [
        'no_assignee' => 'There is nobody who can complete the task “:title”.',
        'not_allowed' => 'You may not complete this task.',
        'not_open' => 'The task is no longer open.',
    ],
    'result' => [
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'confirmed' => 'Noted',
    ],
];
