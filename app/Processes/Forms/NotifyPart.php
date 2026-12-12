<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Nachricht an …“ (`notify`), geteilt von Regeln und Läufen: Empfänger (`to`), Titel und Text je Sprache.
 * Welche Empfänger es gibt, sagt die Stelle: `starter`, `role`, `user`, in persönlichen Regeln `owner`. `user` ist in
 * Regeln ein Feld des Datensatzes, in Läufen ein einfacher Wert.
 */
final class NotifyPart implements BlockPart
{
    public const string TYPE = 'notify';

    private const array FLAGS = ['starter', 'owner'];

    /** @param  list<string>  $recipients */
    public function __construct(private readonly array $recipients = ['starter', 'role', 'user']) {}

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === 'notify';
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $to = $block['to'] ?? [];

        if (! PartValues::only($block, ['id', 'block', 'command', 'to', 'title', 'text']) || ! is_array($to) || array_diff(array_keys($to), $this->recipients) !== []
            || ! PartValues::texts($to, ['role', 'user'])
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
            'title' => PartValues::localized($block['title'] ?? ''),
            'text' => PartValues::localized($block['text'] ?? ''),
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

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => 'notify',
            'to' => array_filter($to, static fn (mixed $v): bool => $v !== null),
            'title' => PartValues::cleanTexts($state['title'] ?? []),
            'text' => PartValues::cleanTexts($state['text'] ?? []) ?: null,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
