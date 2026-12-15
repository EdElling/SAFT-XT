<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Baustein „Dokument erzeugen“ (`document.generate`, B-142 P5.3a; Befehl seit P1b.2, Nr. 63, Versand seit P4.1, Nr. 91):
 * Vorlage, Datensatz (ohne Angabe der Treffer), im Datensatz ablegen, Sammeldatei (nur in Läufen) und Versand an die
 * Adresse der Vorlage.
 */
final class DocumentPart implements BlockPart
{
    public const string TYPE = 'document';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::DOCUMENT;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        if (! PartValues::only($block, ['id', 'block', 'command', 'template', 'record', 'store', 'collect', 'send'])
            || ! PartValues::texts($block, ['template', 'record', 'collect']) || ! is_bool($block['store'] ?? false) || ! is_bool($block['send'] ?? false)) {
            return null;
        }

        return [
            'template' => (string) ($block['template'] ?? ''),
            'record' => (string) ($block['record'] ?? ''),
            'store' => (bool) ($block['store'] ?? false),
            'collect' => $block['collect'] ?? null,
            'send' => (bool) ($block['send'] ?? false),
        ];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::DOCUMENT,
            'template' => (string) ($state['template'] ?? ''),
            'record' => PartValues::filled($state['record'] ?? null),
            'store' => ($state['store'] ?? false) ? true : null,
            'collect' => PartValues::filled($state['collect'] ?? null),
            'send' => ($state['send'] ?? false) ? true : null,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
