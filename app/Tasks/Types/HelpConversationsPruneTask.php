<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Models\AiHelpConversation;
use App\Models\AssistantSession;
use App\Models\ScheduledTask;
use App\Tasks\TaskResult;
use App\Tasks\TaskType;
use Filament\Forms\Components\TextInput;

/**
 * System-Aufgabe „Hilfe-Unterhaltungen aufräumen“ (B-054), täglich: löscht gespeicherte Unterhaltungen mit dem
 * Hilfe-Assistenten und Sitzungen des Assistenten (B-051 A1a), die seit der eingestellten Zahl von Tagen nicht mehr
 * geändert wurden (Vorgabe 180); die Nachrichten folgen über den Fremdschlüssel. Solange die Aufgabe aktiv ist, nennt der Hilfe-Dialog die Frist.
 */
final readonly class HelpConversationsPruneTask implements TaskType
{
    public const string KEY = 'help_conversations_prune';

    public const int DEFAULT_DAYS = 180;

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.help_conversations_prune');
    }

    public function creatable(): bool
    {
        return false;
    }

    public function parameterFields(): array
    {
        return [
            TextInput::make('days')
                ->label(__('tasks.fields.help_keep_days'))
                ->helperText(__('tasks.fields.help_keep_days_help'))
                ->integer()
                ->minValue(1)
                ->maxValue(3650)
                ->default(self::DEFAULT_DAYS)
                ->required(),
        ];
    }

    public function describe(array $parameters): string
    {
        return __('tasks.describe_type.help_conversations_prune', ['days' => self::days($parameters)]);
    }

    public function run(array $parameters): TaskResult
    {
        $before = now()->subDays(self::days($parameters));
        $deleted = AiHelpConversation::query()->where('updated_at', '<', $before)->delete();
        // Sitzungen des Assistenten (B-051 A1a) mit derselben Frist; eine laufende Runde berührt die Sitzung.
        $sessions = AssistantSession::query()->where('updated_at', '<', $before)->delete();

        return new TaskResult(__('tasks.results.help_conversations_prune', ['deleted' => $deleted, 'sessions' => $sessions]), ['deleted' => $deleted, 'sessions' => $sessions]);
    }

    /** Frist in Tagen, solange die System-Aufgabe aktiv ist; sonst null (für den Hinweis im Hilfe-Dialog). */
    public static function activeDays(): ?int
    {
        $task = ScheduledTask::query()->where('type', self::KEY)->where('is_system', true)->where('is_active', true)->first();

        return $task === null ? null : self::days((array) ($task->parameters ?? []));
    }

    /** @param  array<string, mixed>  $parameters */
    private static function days(array $parameters): int
    {
        $days = $parameters['days'] ?? self::DEFAULT_DAYS;

        return is_numeric($days) ? max(1, (int) $days) : self::DEFAULT_DAYS;
    }
}
