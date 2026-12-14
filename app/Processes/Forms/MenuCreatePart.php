<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Menüeintrag anlegen“ (`menu.create`, B-142 P4.4, Nr. 94) unter „Zuerst“: Bezeichnung je Sprache, Ziel
 * (Auswertung, auch eine eben angelegte `@name`, Tabelle oder keins für eine Gruppe), Gruppe, Symbol, Position und
 * Variable. Nur in Läufen für alle (Modus Gestalten über die Freigabe).
 */
final class MenuCreatePart implements BlockPart
{
    public const string TYPE = 'menu_create';

    public const array TARGETS = ['report', 'table', 'group'];

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::MENU_CREATE;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::MENU_CREATE_KEYS) || ! PartValues::texts($block, ['parent', 'report', 'table', 'icon', 'as'])
            || ! PartValues::translatable($block['label'] ?? '') || (isset($block['report'], $block['table']))
            || (isset($block['position']) && ! is_int($block['position']))) {
            return null;
        }

        return [
            'label' => PartValues::localized($block['label'] ?? ''),
            'target' => isset($block['report']) ? 'report' : (isset($block['table']) ? 'table' : 'group'),
            'report' => $block['report'] ?? null,
            'table' => $block['table'] ?? null,
            'parent' => $block['parent'] ?? null,
            'icon' => $block['icon'] ?? null,
            'position' => $block['position'] ?? null,
            'as' => $block['as'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $target = (string) ($state['target'] ?? 'report');

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::MENU_CREATE,
            'label' => PartValues::cleanTexts($state['label'] ?? []),
            'report' => $target === 'report' ? PartValues::filled($state['report'] ?? null) : null,
            'table' => $target === 'table' ? PartValues::filled($state['table'] ?? null) : null,
            'parent' => PartValues::filled($state['parent'] ?? null),
            'icon' => PartValues::filled($state['icon'] ?? null),
            'position' => MenuUpdatePart::position($state['position'] ?? null),
            'as' => PartValues::filled($state['as'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }
}
