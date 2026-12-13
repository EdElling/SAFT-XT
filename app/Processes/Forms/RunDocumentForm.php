<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;
use App\Processes\ProcessValidator;

/**
 * Formular „Ablauf“ eines Laufs (B-261, PROCESSES.md §12, ARCHITECTURE Nr. 84) als Ansicht des JSON: Das Dokument
 * `saft-process/1` mit `kind: run` bleibt die einzige Quelle. state() macht aus einem Dokument den Zustand des
 * Formulars, document() aus dem Zustand wieder das Dokument; Prüfung, Zusammenfassung, Wirkung, Freigabe und Assistent
 * lesen nur das Dokument. Ein Dokument, das das Formular nicht vollständig darstellen kann, ergibt null: Dann bleibt
 * es beim JSON.
 *
 * Das Formular zeigt die feste Form Parameter → `select` → `preview` (optional) → `foreach`, je Treffer die Befehle
 * ändern, anlegen, löschen und benachrichtigen, dazu `if` mit Befehlen in „dann“ und „sonst“. `key`, `name`,
 * `description`, `trigger`, `schedule`, `limits` und `effect` reicht es unverändert durch. Gesperrt ist es bei
 * unbekannten Schlüsseln, einer anderen Form, weiteren Befehlen (record.create_each, record.update_where,
 * document.generate, record.restore), einer Bedingung in einer Bedingung und einer Vorschau bzw. Schleife über eine
 * andere Menge als die Auswahl.
 *
 * Zustand: `params` (Zeilen mit `name`, `type`, `label` je Sprache, `default`, `required`, `table`, `display`),
 * `select` (`id`, `table`, `as`, `where`, `order`), `preview` (`enabled`, `id`, `show`), `each` (`id`, `as`,
 * `on_error`) und `steps` (Schritte je Treffer nach BlockParts).
 *
 * @phpstan-type State array{params: array<string, array<string, mixed>>, select: array<string, mixed>, preview: array<string, mixed>, each: array<string, mixed>, steps: array<string, array<string, mixed>>}
 */
final class RunDocumentForm
{
    public const array PARAM_KEYS = ['name', 'type', 'label', 'default', 'required', 'table', 'display'];

    /** Bausteine der Befehle in einem Zweig einer Bedingung. */
    public static function commands(): BlockParts
    {
        return new BlockParts(new UpdatePart(targetOptional: true), new CreatePart(as: true), new DeletePart, new NotifyPart, new MailPart, NotifyPart::task());
    }

    /** Bausteine je Treffer: die Befehle und die Bedingung (eine Ebene). */
    public static function each(): BlockParts
    {
        return new BlockParts(new UpdatePart(targetOptional: true), new CreatePart(as: true), new DeletePart, new NotifyPart, new MailPart, NotifyPart::task(), new IfPart(self::commands()));
    }

    /**
     * Zustand des Formulars; null, wenn das Formular das Dokument nicht vollständig darstellen kann.
     *
     * @param  array<string, mixed>  $document
     * @return State|null
     */
    public static function state(array $document): ?array
    {
        $trigger = $document['trigger'] ?? ['on' => 'manual'];
        $steps = $document['steps'] ?? [];

        if (array_diff(array_keys($document), ProcessValidator::ROOT_KEYS) !== [] || ($document['kind'] ?? null) !== ProcessFormat::RUN
            || $trigger !== ['on' => 'manual'] || ! is_array($steps) || ! array_is_list($steps)) {
            return null;
        }

        $params = self::params($document['params'] ?? []);

        if ($params === null) {
            return null;
        }

        $empty = [
            'params' => $params,
            'select' => ['id' => '', 'table' => '', 'as' => SelectPart::DEFAULT_AS, 'where' => '', 'order' => []],
            'preview' => ['enabled' => true, 'id' => '', 'show' => []],
            'each' => ['id' => '', 'as' => null, 'on_error' => null],
            'steps' => [],
        ];

        if ($steps === []) {
            return $empty;
        }

        $top = new BlockParts(new SelectPart, new PreviewPart, new ForeachPart(self::each()));
        $states = $top->states($steps);
        $types = $states === null ? [] : array_column($states, 'type');

        if ($types !== [SelectPart::TYPE, ForeachPart::TYPE] && $types !== [SelectPart::TYPE, PreviewPart::TYPE, ForeachPart::TYPE]) {
            return null;
        }

        $states = array_values($states);
        $select = $states[0];
        $preview = count($states) === 3 ? $states[1] : null;
        $each = $states[count($states) - 1];
        $as = $select['as'];

        // Vorschau und Schleife gehen über die Auswahl; alles andere lehnt der Prüfer ab, und das Formular zeigt es nicht.
        if ($as === '' || $each['in'] !== $as || ($preview !== null && $preview['of'] !== $as)) {
            return null;
        }

        return [
            'params' => $params,
            'select' => ['id' => $select['id'], 'table' => $select['table'], 'as' => $as, 'where' => $select['where'], 'order' => $select['order']],
            'preview' => ['enabled' => $preview !== null, 'id' => $preview['id'] ?? '', 'show' => $preview['show'] ?? []],
            'each' => ['id' => $each['id'], 'as' => $each['as'], 'on_error' => $each['on_error']],
            'steps' => $each['steps'],
        ];
    }

    /**
     * Dokument aus dem Zustand; alles, was das Formular nicht bearbeitet, kommt aus $base.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    public static function document(array $state, array $base): array
    {
        $ids = new BlockIds;
        $top = new BlockParts(new SelectPart, new PreviewPart, new ForeachPart(self::each()));
        $select = is_array($state['select'] ?? null) ? $state['select'] : [];
        $preview = is_array($state['preview'] ?? null) ? $state['preview'] : [];
        $each = is_array($state['each'] ?? null) ? $state['each'] : [];
        $as = SelectPart::variable($select);

        $steps = $top->blocks([
            ['type' => SelectPart::TYPE, ...$select, 'as' => $as],
            ...(($preview['enabled'] ?? false) ? [['type' => PreviewPart::TYPE, 'id' => $preview['id'] ?? '', 'of' => $as, 'show' => $preview['show'] ?? []]] : []),
            ['type' => ForeachPart::TYPE, 'id' => $each['id'] ?? '', 'in' => $as, 'as' => $each['as'] ?? null, 'on_error' => $each['on_error'] ?? null, 'steps' => $state['steps'] ?? []],
        ], $ids);

        $document = ['format' => $base['format'] ?? ProcessFormat::FORMAT, 'kind' => ProcessFormat::RUN];

        foreach (['key', 'name', 'description'] as $key) {
            if (isset($base[$key])) {
                $document[$key] = $base[$key];
            }
        }

        $document['trigger'] = ['on' => 'manual'];

        if (isset($base['schedule'])) {
            $document['schedule'] = $base['schedule'];
        }

        $document['params'] = self::paramList($state['params'] ?? []);

        foreach (['effect', 'limits'] as $key) {
            if (array_key_exists($key, $base)) {
                $document[$key] = $base[$key];
            }
        }

        $document['steps'] = $steps;

        return $document;
    }

    /**
     * @return array<string, array<string, mixed>>|null
     */
    private static function params(mixed $params): ?array
    {
        if (! is_array($params) || ! array_is_list($params)) {
            return null;
        }

        $rows = [];

        foreach ($params as $i => $param) {
            $default = is_array($param) ? ($param['default'] ?? '') : null;

            if (! is_array($param) || ! PartValues::only($param, self::PARAM_KEYS) || ! PartValues::texts($param, ['name', 'type', 'table'])
                || ! PartValues::translatable($param['label'] ?? '') || ! (is_string($default) || is_int($default) || is_float($default))
                || ! is_bool($param['required'] ?? false) || ! PartValues::names($param['display'] ?? [])) {
                return null;
            }

            $rows['p'.$i] = [
                'name' => (string) ($param['name'] ?? ''),
                'type' => (string) ($param['type'] ?? ''),
                'label' => PartValues::localized($param['label'] ?? ''),
                'default' => (string) $default,
                'required' => (bool) ($param['required'] ?? false),
                'table' => $param['table'] ?? null,
                'display' => array_values($param['display'] ?? []),
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private static function paramList(mixed $rows): array
    {
        $params = [];

        foreach (is_array($rows) ? array_filter($rows, 'is_array') : [] as $row) {
            $record = ($row['type'] ?? null) === ProcessFormat::RECORD_PARAM;
            $label = PartValues::cleanTexts($row['label'] ?? []);
            $display = array_values(array_filter((array) ($row['display'] ?? []), 'is_string'));

            $params[] = array_filter([
                'name' => trim((string) ($row['name'] ?? '')),
                'type' => (string) ($row['type'] ?? ''),
                'table' => $record ? (string) ($row['table'] ?? '') : null,
                'display' => $record && $display !== [] ? $display : null,
                // Ein Datensatz wird immer gewählt und hat keine Vorgabe (Prüfer).
                'default' => $record ? null : PartValues::filled($row['default'] ?? null),
                'required' => ! $record && ($row['required'] ?? false) ? true : null,
                'label' => $label === [] ? null : $label,
            ], static fn (mixed $v): bool => $v !== null);
        }

        return $params;
    }
}
