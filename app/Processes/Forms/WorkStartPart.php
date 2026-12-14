<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\Processes\ProcessFormat;
use App\Processes\WorkParams;
use App\Work\DescribesParameters;
use App\Work\WorkRegistry;

/**
 * Baustein „Arbeit starten“ (`work.start`, B-142 P4.3, Nr. 93): eine startbare Art (DescribesParameters) und ihre
 * Parameter nach dem Schema (WorkParams). Text und Zahl gibt das Formular als festen Wert ein und schreibt ihn als
 * Formel (`'lieferanten'`, `30`); `@name` und `param(x)` bleiben Formeln. Datum und Ja/Nein sind Formeln
 * (`add_days(today(), -30)`), denn die Sprache kennt dafür keinen festen Wert.
 */
final class WorkStartPart implements BlockPart
{
    public const string TYPE = 'work';

    public function type(): string
    {
        return self::TYPE;
    }

    public function matches(array $block): bool
    {
        return ($block['block'] ?? null) === ProcessFormat::COMMAND && ($block['command'] ?? null) === ProcessFormat::WORK_START;
    }

    public function state(array $block, BlockParts $parts): ?array
    {
        $common = WorkPartValues::state($block);
        $params = $block['params'] ?? [];

        if ($common === null || ! PartValues::only($block, ProcessFormat::WORK_KEYS) || ! PartValues::texts($block, ['type'])
            || ! is_array($params) || ($params !== [] && array_is_list($params))) {
            return null;
        }

        $types = self::types((string) ($block['type'] ?? ''));
        $values = [];

        foreach ($params as $name => $formula) {
            if (! is_string($formula)) {
                return null;
            }

            $value = self::input($formula, $types[$name] ?? ProcessFormat::TEXT);

            if ($value === null) {
                return null;
            }

            $values[(string) $name] = $value;
        }

        return ['work' => (string) ($block['type'] ?? ''), 'params' => $values, ...$common];
    }

    public function block(array $state, BlockParts $parts, BlockIds $ids): array
    {
        $type = trim((string) ($state['work'] ?? ''));
        $types = self::types($type);
        $params = [];

        foreach ((array) ($state['params'] ?? []) as $name => $value) {
            if (is_string($name) && isset($types[$name]) && $value !== null && $value !== '') {
                $params[$name] = self::formula((string) $value, $types[$name]);
            }
        }

        return array_filter([
            'block' => ProcessFormat::COMMAND,
            'command' => ProcessFormat::WORK_START,
            'type' => $type,
            'params' => $params === [] ? null : $params,
            ...WorkPartValues::block($state),
        ], static fn (mixed $v): bool => $v !== null);
    }

    /** @return array<string, string> Parameter => Art (ProcessFormat::PARAM_TYPES) */
    public static function types(string $key): array
    {
        $type = app(WorkRegistry::class)->startable()[$key] ?? null;

        return $type instanceof DescribesParameters ? array_column(WorkParams::specs($type), 'type', 'name') : [];
    }

    /** Wert im Formular zu einer Formel: Text und Zahl als fester Wert, Verweise und Formeln unverändert. */
    public static function formula(string $value, string $type): string
    {
        $value = trim($value);

        if (self::isReference($value) || ! in_array($type, [ProcessFormat::TEXT, 'number'], true)) {
            return $value;
        }

        return $type === 'number' && is_numeric($value) ? $value : Printer::print(['str' => $value]);
    }

    /** Formel des Dokuments zum Wert im Formular; null, wenn das Formular sie nicht darstellen kann. */
    private static function input(string $formula, string $type): ?string
    {
        if (! in_array($type, [ProcessFormat::TEXT, 'number'], true) || self::isReference(trim($formula))) {
            return $formula;
        }

        try {
            $node = app(Parser::class)->parse($formula);
        } catch (FormulaException) {
            return null;
        }

        return match (true) {
            isset($node['str']) => (string) $node['str'],
            isset($node['num']) => (string) $node['num'],
            default => null,
        };
    }

    private static function isReference(string $value): bool
    {
        return preg_match('/^(@[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)?|param\(\s*[a-z][a-z0-9_]*\s*\)(\.[a-z][a-z0-9_]*)?)$/', $value) === 1;
    }
}
