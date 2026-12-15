<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Formular „Ablauf“ eines Laufs (B-261, PROCESSES.md §12, ARCHITECTURE Nr. 84) als Ansicht des JSON: Das Dokument
 * `saft-process/1` mit `kind: run` bleibt die einzige Quelle. state() macht aus einem Dokument den Zustand des
 * Formulars, document() aus dem Zustand wieder das Dokument; Prüfung, Zusammenfassung, Wirkung, Freigabe und Assistent
 * lesen nur das Dokument. Ein Dokument, das das Formular nicht vollständig darstellen kann, ergibt null: Dann bleibt
 * es beim JSON.
 *
 * Das Formular zeigt die feste Form Parameter → „Zuerst“ → `select` → `preview` (optional) → `foreach`, je Treffer die
 * Befehle ändern, anlegen, löschen, benachrichtigen, E-Mail, Dateien und Dokument erzeugen, dazu `if` mit Schritten in
 * „dann“ und „sonst“, auch verschachtelt (B-142 P5.3a).
 * „Zuerst“ (B-142 P4.2, Nr. 92) läuft einmal vor der Auswahl: Auswertung, E-Mail, Mitteilung, Aufgabe, Datei anhängen
 * und `if`, seit B-142 P4.3 (Nr. 93) auch Export, Import und Arbeit starten (nicht in `if`, dort kann der Lauf nicht
 * warten), seit B-142 P4.4 (Nr. 94) auch Auswertung anlegen, ändern, löschen und Menüeintrag anlegen, ändern (nicht in
 * `if`); die Auswahl samt Schleife lässt sich abschalten, dann besteht der Lauf nur aus „Zuerst“. `key`, `name`,
 * `description`, `trigger`, `schedule`, `limits`, `effect` und unbekannte Schlüssel der Wurzel reicht es unverändert
 * durch. Seit B-142 P5.3a (Nr. 99) sperrt ein Block, den kein Baustein darstellt (record.create_each,
 * record.update_where, record.restore, unbekannte Schlüssel), nur seinen Schritt (RawPart). Das ganze Formular ist nur
 * noch gesperrt bei einer anderen Form als der festen (der Prüfer verlangt sie), bei Parametern, die es nicht kennt,
 * und einer Vorschau bzw. Schleife über eine andere Menge als die Auswahl.
 *
 * Zustand: `params` (Zeilen mit `name`, `type`, `label` je Sprache, `default`, `required`, `table`, `display`),
 * `first` (Schritte vor der Auswahl), `select` (`enabled`, `id`, `table`, `as`, `where`, `order`), `preview` (`enabled`, `id`, `show`), `each` (`id`, `as`,
 * `on_error`) und `steps` (Schritte je Treffer nach BlockParts).
 *
 * @phpstan-type State array{params: array<string, array<string, mixed>>, first: array<string, array<string, mixed>>, select: array<string, mixed>, preview: array<string, mixed>, each: array<string, mixed>, steps: array<string, array<string, mixed>>}
 */
final class RunDocumentForm
{
    public const array PARAM_KEYS = ParamRows::KEYS;

    /** Bausteine der Befehle in einem Zweig einer Bedingung. */
    public static function commands(): BlockParts
    {
        return (new BlockParts(new UpdatePart(targetOptional: true), new CreatePart(as: true), new DeletePart, new NotifyPart, new MailPart, NotifyPart::task(), new FileAttachPart, new FileDetachPart, new DocumentPart, new IfPart))->withRaw();
    }

    /** Bausteine je Treffer: die Befehle und die Bedingung (eine Ebene). */
    public static function each(): BlockParts
    {
        return self::commands();
    }

    /** Bausteine der Befehle, die einmal vor der Auswahl laufen, in einem Zweig einer Bedingung (B-142 P4.2). */
    public static function firstCommands(): BlockParts
    {
        return (new BlockParts(new ReportRunPart, new MailPart, new NotifyPart, NotifyPart::task(), new FileAttachPart(targetOptional: false), new IfPart))->withRaw();
    }

    /** Bausteine „Zuerst“ (B-142 P4.2, Nr. 92): einmal vor der Auswahl, etwa eine Auswertung, die je Treffer oder per E-Mail weitergeht. */
    public static function first(): BlockParts
    {
        return (new BlockParts(new ReportRunPart, new ExportStartPart, new ImportStartPart, new WorkStartPart, new MailPart, new NotifyPart, NotifyPart::task(), new FileAttachPart(targetOptional: false), new ReportCreatePart, new ReportUpdatePart, new ReportDeletePart, new MenuCreatePart, new MenuUpdatePart, new IfPart(self::firstCommands())))->withRaw();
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

        if (($document['kind'] ?? null) !== ProcessFormat::RUN
            || $trigger !== ['on' => 'manual'] || ! is_array($steps) || ! array_is_list($steps)) {
            return null;
        }

        $params = ParamRows::rows($document['params'] ?? []);

        if ($params === null) {
            return null;
        }

        $empty = [
            'params' => $params,
            'first' => [],
            'select' => ['enabled' => true, 'id' => '', 'table' => '', 'as' => SelectPart::DEFAULT_AS, 'where' => '', 'order' => []],
            'preview' => ['enabled' => true, 'id' => '', 'show' => []],
            'each' => ['id' => '', 'as' => null, 'on_error' => null],
            'steps' => [],
        ];

        if ($steps === []) {
            return $empty;
        }

        // „Zuerst“ (B-142 P4.2): Befehle vor der Auswahl; ein Lauf ohne Auswahl besteht nur aus ihnen.
        $count = 0;

        while ($count < count($steps) && is_array($steps[$count]) && ($steps[$count]['block'] ?? null) !== ProcessFormat::SELECT) {
            $count++;
        }

        $first = self::first()->states(array_slice($steps, 0, $count));
        $steps = array_slice($steps, $count);

        if ($first === null) {
            return null;
        }

        if ($steps === []) {
            return [...$empty, 'first' => $first, 'select' => [...$empty['select'], 'enabled' => false]];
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
            'first' => $first,
            'select' => ['enabled' => true, 'id' => $select['id'], 'table' => $select['table'], 'as' => $as, 'where' => $select['where'], 'order' => $select['order']],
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
        $ids = (new BlockIds)->reserve([$state['first'] ?? [], $state['steps'] ?? []]);
        $top = new BlockParts(new SelectPart, new PreviewPart, new ForeachPart(self::each()));
        $select = is_array($state['select'] ?? null) ? $state['select'] : [];
        $preview = is_array($state['preview'] ?? null) ? $state['preview'] : [];
        $each = is_array($state['each'] ?? null) ? $state['each'] : [];
        $as = SelectPart::variable($select);

        $steps = self::first()->blocks($state['first'] ?? [], $ids);

        if ($select['enabled'] ?? true) {
            $steps = [...$steps, ...$top->blocks([
                ['type' => SelectPart::TYPE, ...array_diff_key($select, ['enabled' => true]), 'as' => $as],
                ...(($preview['enabled'] ?? false) ? [['type' => PreviewPart::TYPE, 'id' => $preview['id'] ?? '', 'of' => $as, 'show' => $preview['show'] ?? []]] : []),
                ['type' => ForeachPart::TYPE, 'id' => $each['id'] ?? '', 'in' => $as, 'as' => $each['as'] ?? null, 'on_error' => $each['on_error'] ?? null, 'steps' => $state['steps'] ?? []],
            ], $ids)];
        }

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

        $document['params'] = ParamRows::list($state['params'] ?? []);

        // Wirkung, Grenzen und alles, was das Formular nicht kennt (der Prüfer meldet Unbekanntes), bleiben.
        foreach (array_diff_key($base, array_flip(['format', 'kind', 'key', 'name', 'description', 'trigger', 'schedule', 'params', 'steps'])) as $key => $value) {
            $document[$key] = $value;
        }

        $document['steps'] = $steps;

        return $document;
    }
}
