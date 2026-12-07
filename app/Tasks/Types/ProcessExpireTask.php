<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Models\ProcessInstance;
use App\Processes\ProcessExpiry;
use App\Support\AppLocale;
use App\Tasks\TaskResult;
use App\Tasks\TaskType;

/**
 * System-Aufgabe „Abgelaufene Läufe abbrechen“ (B-223, PROCESSES.md §8.4), stündlich: bricht wartende und angehaltene
 * Instanzen ab, deren Wartezeit vorbei ist (ProcessExpiry), mit Protokollzeile und Mitteilung. Ohne Cron und Web-Cron
 * tun es der nächste Start des Laufs und die Instanzseite.
 */
final readonly class ProcessExpireTask implements TaskType
{
    public const string KEY = 'process_expire';

    public function __construct(private ProcessExpiry $expiry) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.process_expire');
    }

    public function creatable(): bool
    {
        return false;
    }

    public function parameterFields(): array
    {
        return [];
    }

    public function describe(array $parameters): string
    {
        return __('tasks.describe_type.process_expire');
    }

    public function run(array $parameters): TaskResult
    {
        $expired = $this->expiry->expireAll();
        $message = trans_choice('tasks.results.process_expire', count($expired), ['count' => count($expired)]);

        // Welche Läufe: Name, wer wann gestartet hat (ohne Parameter oder Treffer), damit der Lauf im Protokoll auffindbar ist.
        if ($expired !== []) {
            $message .= ' '.implode('; ', array_map(self::describeInstance(...), $expired)).'.';
        }

        return new TaskResult($message, [
            'expired' => count($expired),
            'instances' => array_map(static fn (ProcessInstance $instance): string => $instance->uuid, $expired),
        ]);
    }

    private static function describeInstance(ProcessInstance $instance): string
    {
        return __('tasks.results.process_expire_item', [
            'name' => $instance->process_definition?->displayName() ?? '–',
            'user' => $instance->user->name ?? __('processes.ui.by_schedule'),
            'date' => AppLocale::dateTime($instance->started_at) ?? '–',
        ]);
    }
}
