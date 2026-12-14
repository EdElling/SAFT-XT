<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Menüeintrag ändern“ (`menu.update`, B-142 P4.4, Nr. 94) unter „Zuerst“: Bezeichnung je Sprache, Gruppe,
 * Symbol und Position eines Eintrags der App; leer bleibt der Wert, wie er ist.
 */
final class MenuUpdatePart implements BlockPart
{
    public const string TYPE = 'menu_update';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::MENU_UPDATE;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ProcessFormat::MENU_UPDATE_KEYS) || ! PartValues::texts($block, ['menu', 'parent', 'icon'])
            || (isset($block['label']) && ! PartValues::translatable($block['label']))
            || (isset($block['position']) && ! is_int($block['position']))) {
            return null;
        }

        return [
            'menu' => (string) ($block['menu'] ?? ''),
            'label' => PartValues::localized($block['label'] ?? ''),
            'parent' => $block['parent'] ?? null,
            'icon' => $block['icon'] ?? null,
            'position' => $block['position'] ?? null,
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::MENU_UPDATE,
            'menu' => trim((string) ($state['menu'] ?? '')),
            'label' => PartValues::cleanTexts($state['label'] ?? []) ?: null,
            'parent' => PartValues::filled($state['parent'] ?? null),
            'icon' => PartValues::filled($state['icon'] ?? null),
            'position' => self::position($state['position'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);
    }

    /** Position als ganze Zahl ab 1; leer oder anderes: keine. */
    public static function position(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value >= 1 ? (int) $value : null;
    }
}
