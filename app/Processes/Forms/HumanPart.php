<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;

/**
 * Baustein `human` (B-142 P5.3a; Block seit P3.3, Nr. 88): Aufgabe für Menschen, auf die der Prozess wartet. Freigeben
 * oder Eingeben (`kind`), Empfänger und Texte wie „Nachricht an …“, bei Eingeben die Felder wie Parameter (ParamRows),
 * der Datensatz der Aufgabe (`record`, B-298/E1), Frist und Schritte bei Fristablauf, Ergebnis als Variable (`as`).
 */
final class HumanPart implements BlockPart
{
    public const string TYPE = 'human';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::HUMAN;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $to = $block['to'] ?? [];
        $kind = $block['kind'] ?? 'approve';

        if (! PartValues::only($block, ProcessFormat::HUMAN_KEYS) || ! in_array($kind, ProcessFormat::HUMAN_KINDS, true)
            || ! is_array($to) || array_diff(array_keys($to), ProcessFormat::TO) !== [] || ! is_bool($to['starter'] ?? false) || ! PartValues::users($to)
            || ! PartValues::texts($to, ['role', 'user']) || ! PartValues::texts($block, ['as', 'record'])
            || ! PartValues::translatable($block['title'] ?? '') || ! PartValues::translatable($block['text'] ?? '')
            || ($kind !== 'input' && isset($block['fields']))) {
            return null;
        }

        $fields = ParamRows::rows($block['fields'] ?? []);
        $timeout = Deadline::state('timeout', $block['timeout'] ?? null);
        $onTimeout = isset($block['on_timeout']) ? $parts->inner()?->states($block['on_timeout']) : [];

        if ($fields === null || $timeout === null || $onTimeout === null) {
            return null;
        }

        return [
            'kind' => $kind,
            'starter' => (bool) ($to['starter'] ?? false),
            'role' => $to['role'] ?? null,
            'user' => $to['user'] ?? null,
            'users' => FixedRecipients::ids($to),
            'title' => PartValues::localized($block['title'] ?? ''),
            'text' => PartValues::localized($block['text'] ?? ''),
            'inputs' => $fields,
            'record' => $block['record'] ?? null,
            ...$timeout,
            'on_timeout' => $onTimeout,
            'as' => $block['as'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $kind = in_array($state['kind'] ?? null, ProcessFormat::HUMAN_KINDS, true) ? (string) $state['kind'] : 'approve';
        $timeout = Deadline::value('timeout', $state);
        $onTimeout = $timeout === null ? [] : $parts->writer()->blocks($state['on_timeout'] ?? [], $ids);

        return array_filter([
            'block' => ProcessFormat::HUMAN,
            'kind' => $kind,
            'to' => array_filter([
                'starter' => ($state['starter'] ?? false) ? true : null,
                'role' => PartValues::filled($state['role'] ?? null),
                'user' => PartValues::filled($state['user'] ?? null),
                'users' => PartValues::userIds($state['users'] ?? null),
            ], static fn (mixed $v): bool => $v !== null),
            'title' => PartValues::cleanTexts($state['title'] ?? []),
            'text' => PartValues::cleanTexts($state['text'] ?? []) ?: null,
            'fields' => $kind === 'input' ? ParamRows::list($state['inputs'] ?? []) : null,
            'record' => PartValues::filled($state['record'] ?? null),
            'timeout' => $timeout,
            'on_timeout' => $onTimeout === [] ? null : $onTimeout,
            'as' => PartValues::filled($state['as'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
