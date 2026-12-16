<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;

/**
 * Baustein „E-Mail an …“ (`mail`, B-142 P4.1, Nr. 91), geteilt von Regeln und Läufen nach dem Muster von NotifyPart:
 * Empfänger (`starter`, `role`, `user`, `address`), Betreff und Text je Sprache, Antwortadresse. `user` ist in Regeln ein
 * Feld des Datensatzes, in Läufen ein einfacher Wert; `address` ein Text mit Platzhaltern, z. B. `{{email}}`. In Läufen
 * und Prozessen hängt `attach` Dateien von Auswertungen an (`@name`, B-142 P4.2).
 */
final class MailPart implements BlockPart
{
    public const string TYPE = 'mail';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::MAIL;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $to = $block['to'] ?? [];

        if (! PartValues::only($block, ProcessFormat::MAIL_KEYS)
            || ! PartValues::texts($block, ['reply_to'])
            || ! is_array($to) || array_diff(array_keys($to), ProcessFormat::MAIL_TO) !== []
            || ! PartValues::texts($to, ['role', 'user', 'address']) || ! is_bool($to['starter'] ?? false) || ! PartValues::users($to)
            || ! PartValues::translatable($block['subject'] ?? '') || ! PartValues::translatable($block['text'] ?? '')
            || ! PartValues::names($block['attach'] ?? [])) {
            return null;
        }

        return [
            'starter' => (bool) ($to['starter'] ?? false),
            'role' => $to['role'] ?? null,
            'user' => $to['user'] ?? null,
            'users' => FixedRecipients::ids($to),
            'address' => $to['address'] ?? null,
            'subject' => PartValues::localized($block['subject'] ?? ''),
            'text' => PartValues::localized($block['text'] ?? ''),
            'reply_to' => $block['reply_to'] ?? null,
            'attach' => array_map(static fn (string $name): string => ltrim($name, '@'), $block['attach'] ?? []),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $to = array_filter([
            'starter' => ($state['starter'] ?? false) ? true : null,
            'role' => PartValues::filled($state['role'] ?? null),
            'user' => PartValues::filled($state['user'] ?? null),
            'users' => PartValues::userIds($state['users'] ?? null),
            'address' => PartValues::filled($state['address'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::MAIL,
            'to' => $to,
            'subject' => PartValues::cleanTexts($state['subject'] ?? []),
            'text' => PartValues::cleanTexts($state['text'] ?? []) ?: null,
            'reply_to' => PartValues::filled($state['reply_to'] ?? null),
            'attach' => self::attach($state['attach'] ?? []) ?: null,
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * Anhänge als Variablen von Auswertungen (`@name`, B-142 P4.2).
     *
     * @return list<string>
     */
    private static function attach(mixed $names): array
    {
        $names = array_filter(array_map(static fn (mixed $n): string => ltrim(trim((string) $n), '@'), is_array($names) ? $names : []), static fn (string $n): bool => $n !== '');

        return array_values(array_map(static fn (string $n): string => '@'.$n, array_unique($names)));
    }
}
