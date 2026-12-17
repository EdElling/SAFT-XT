<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;

/**
 * Baustein „Nachricht an …“ (`notify`), geteilt von Regeln und Läufen: Empfänger (`to`), Titel und Text je Sprache.
 * Welche Empfänger es gibt, sagt die Stelle: `starter`, `role`, `user`, in persönlichen Regeln `owner`. `user` ist in
 * Regeln ein Feld des Datensatzes, in Läufen ein einfacher Wert. Wo es eine Rolle gibt, gibt es auch fest gewählte
 * Personen (`users`, B-262).
 *
 * Derselbe Baustein ist „Aufgabe an …“ (`task.create`, B-142 P3.3, task()): dazu die Frist `timeout` als Formel (eine
 * Dauer als Objekt bleibt beim JSON) und in Läufen und Prozessen der Datensatz `record` (B-298/E1).
 */
final class NotifyPart implements BlockPart
{
    public const string TYPE = 'notify';

    /** Art des Bausteins „Aufgabe an …“. */
    public const string TASK_TYPE = 'task';

    private const array FLAGS = ['starter', 'owner'];

    /** @param  list<string>  $recipients */
    public function __construct(
        private readonly array $recipients = ['starter', 'role', 'user'],
        private readonly string $command = 'notify',
        private readonly string $type = self::TYPE,
    ) {}

    /** Baustein „Aufgabe an …“ (`task.create`). */
    public static function task(): self
    {
        return new self(['starter', 'role', 'user'], ProcessFormat::TASK, self::TASK_TYPE);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === $this->command;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $to = $block['to'] ?? [];
        $task = $this->command === ProcessFormat::TASK;

        if (! PartValues::only($block, $task ? ['id', 'block', 'command', 'to', 'title', 'text', 'record', 'timeout'] : ['id', 'block', 'command', 'to', 'title', 'text'])
            || ($task && ! PartValues::texts($block, ['timeout', 'record']))
            || ! is_array($to) || array_diff(array_keys($to), [...$this->recipients, ...(in_array('role', $this->recipients, true) ? [FixedRecipients::KEY] : [])]) !== []
            || ! PartValues::texts($to, ['role', 'user']) || ! PartValues::users($to)
            || ! PartValues::translatable($block['title'] ?? '') || ! PartValues::translatable($block['text'] ?? '')) {
            return null;
        }

        $state = [];

        foreach ($this->recipients as $recipient) {
            if (in_array($recipient, self::FLAGS, true)) {
                if (! is_bool($to[$recipient] ?? false)) {
                    return null;
                }

                $state[$recipient] = (bool) ($to[$recipient] ?? false);
            }
        }

        return [
            ...$state,
            'role' => $to['role'] ?? null,
            'user' => $to['user'] ?? null,
            'users' => FixedRecipients::ids($to),
            'title' => PartValues::localized($block['title'] ?? ''),
            'text' => PartValues::localized($block['text'] ?? ''),
            ...($task ? ['record' => $block['record'] ?? null, 'timeout' => $block['timeout'] ?? null] : []),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $to = [];

        foreach ($this->recipients as $recipient) {
            $to[$recipient] = in_array($recipient, self::FLAGS, true)
                ? (($state[$recipient] ?? false) ? true : null)
                : PartValues::filled($state[$recipient] ?? null);
        }

        if (in_array('role', $this->recipients, true)) {
            $to[FixedRecipients::KEY] = PartValues::userIds($state[FixedRecipients::KEY] ?? null);
        }

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => $this->command,
            'to' => array_filter($to, static fn (mixed $v): bool => $v !== null),
            'title' => PartValues::cleanTexts($state['title'] ?? []),
            'text' => PartValues::cleanTexts($state['text'] ?? []) ?: null,
            'record' => $this->command === ProcessFormat::TASK ? PartValues::filled($state['record'] ?? null) : null,
            'timeout' => $this->command === ProcessFormat::TASK ? PartValues::filled($state['timeout'] ?? null) : null,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
