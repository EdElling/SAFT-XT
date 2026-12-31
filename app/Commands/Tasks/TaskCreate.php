<?php

declare(strict_types=1);

namespace App\Commands\Tasks;

use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\DynamicData\CustomTableLookup;
use App\Models\HumanTask;
use App\Processes\HumanTasks;
use App\Processes\ProcessBudget;
use App\Support\AppLocale;
use App\Support\Translations;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `task.create` (B-142 P3.3, PROCESSES.md Frage 26, ARCHITECTURE Nr. 88): To-do in „Meine Aufgaben“ an die auslösende
 * Person, eine Rolle der App und bzw. oder Personen per ID, optional mit Bezug zu einem Datensatz und einer Frist. Niemand
 * wartet darauf; erledigt heisst nur „erledigt“. Die Glocke meldet sie nach dem Commit, im Probelauf entsteht nichts.
 * Zählt als eine Mitteilung gegen die Grenze einer Instanz; nicht zurücknehmbar.
 */
final class TaskCreate implements Command
{
    public function __construct(
        private readonly HumanTasks $tasks,
        private readonly CustomTableLookup $lookup,
    ) {}

    public function key(): string
    {
        return 'task.create';
    }

    public function label(): string
    {
        return __('commands.task_create.label');
    }

    public function describe(array $input): string
    {
        return __('commands.task_create.describe', ['title' => Translations::pick(is_array($input['title']) || is_string($input['title']) ? $input['title'] : null, '–')]);
    }

    public function inputSchema(): array
    {
        $text = ['type' => ['string', 'object'], 'description' => 'Text oder Sprache => Text'];

        return [
            'type' => 'object', 'required' => ['to', 'title'], 'additionalProperties' => false,
            'properties' => [
                'to' => [
                    'type' => 'object', 'additionalProperties' => false,
                    'properties' => [
                        'starter' => ['type' => 'boolean', 'description' => 'die Person, die gestartet hat'],
                        'role' => ['type' => 'string', 'description' => 'Name einer Rolle der App'],
                        'users' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Personen per ID'],
                    ],
                ],
                'title' => $text,
                'text' => $text,
                'record' => [
                    'type' => 'object', 'required' => ['table', 'id'], 'additionalProperties' => false,
                    'properties' => [
                        'table' => ['type' => 'string', 'description' => 'Tabelle des Datensatzes'],
                        'id' => ['type' => ['integer', 'string'], 'description' => 'Schlüssel des Datensatzes'],
                    ],
                ],
                'due' => ['type' => 'string', 'description' => 'Frist (Datum oder Zeitpunkt, ISO 8601)'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['created'], 'additionalProperties' => false,
            'properties' => [
                'created' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'false im Probelauf'],
                'task' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'UUID der Aufgabe'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::External;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        if ($context->effect !== null ? ! $context->effect->covers($this->key(), null) : $context->user === null) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => '–']));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        if ($context->trial) {
            return new CommandResult(['created' => false]);
        }

        [$roleId, $users] = $this->tasks->resolve((array) $input['to'], $context->appId, $context->user?->id);
        $record = (array) ($input['record'] ?? []);
        $table = isset($record['table']) ? $this->lookup->byName((string) $record['table']) : null;
        $context->budget?->charge(ProcessBudget::NOTIFICATIONS, 1);

        $task = $this->tasks->open([
            'app_id' => $context->appId,
            'kind' => HumanTask::TODO,
            'title' => self::texts($input['title']),
            'text' => isset($input['text']) ? self::texts($input['text']) : null,
            'record_table_id' => $table?->id,
            'record_key' => $table === null ? null : (string) $record['id'],
            'due_at' => isset($input['due']) && is_string($input['due']) ? CarbonImmutable::parse($input['due']) : null,
            'created_by' => $context->user?->id,
        ], $roleId, $users, assigneeRequired: $context->direct());

        return new CommandResult(['created' => true, 'task' => $task->uuid]);
    }

    /** @return array<string, string> Text je Sprache; ein einfacher Text gilt für die aktuelle Sprache */
    private static function texts(mixed $text): array
    {
        if (is_array($text)) {
            return array_map(static fn (mixed $one): string => (string) $one, $text);
        }

        return [AppLocale::default() => (string) $text];
    }
}
