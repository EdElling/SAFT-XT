<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Formular „Ablauf“ eines Prozesses (B-142 P5.3a, PROCESSES.md §12, ARCHITECTURE Nr. 99) als Ansicht des JSON, nach dem
 * Muster von RunDocumentForm (Nr. 84): Das Dokument `saft-process/1` mit `kind: process` bleibt die einzige Quelle.
 *
 * Anders als ein Lauf hat ein Prozess keine feste Form: Das Formular zeigt Parameter, Auslöser und eine freie Liste von
 * Schritten in jeder Reihenfolge und Verschachtelung, mit Bausteinen für alle Blöcke von P3 (warten, Aufgabe für
 * Menschen, wiederholen, Unterprozess, abbrechen, beenden, Auswahl, je Treffer, Bedingung) und die Befehle. Was ein
 * Baustein nicht darstellen kann, sperrt nur seinen Schritt (RawPart); Parameter bzw. Auslöser, die das Formular nicht
 * kennt, sperren nur ihren Teil (`params_locked`, `trigger_locked`) und bleiben, wie sie im JSON stehen. Null gibt es
 * nur, wenn das Dokument kein Prozess ist oder `steps` keine Liste.
 *
 * `key`, `name`, `description`, `schedule`, `limits`, `effect` und unbekannte Schlüssel der Wurzel reicht es durch.
 *
 * @phpstan-type State array{params: array<string, array<string, mixed>>, params_locked: bool, trigger: array<string, mixed>, trigger_locked: bool, steps: array<string, array<string, mixed>>}
 */
final class ProcessDocumentForm
{
    /** Schlüssel der Wurzel, die das Formular selbst schreibt. */
    private const array OWN = ['format', 'kind', 'key', 'name', 'description', 'trigger', 'params', 'steps'];

    /** Bausteine eines Prozesses, an jeder Stelle; welche Arten das Formular wo anbietet, sagt types(). */
    public static function parts(): BlockParts
    {
        return (new BlockParts(
            new WaitPart, new HumanPart, new IfPart, new RepeatPart, new CallPart, new SelectPart, new ForeachPart,
            new UpdatePart(targetOptional: true), new CreatePart(as: true), new DeletePart, new NotifyPart, new MailPart, NotifyPart::task(),
            new FileAttachPart, new FileDetachPart, new DocumentPart, new ReportRunPart, new ExportStartPart, new ImportStartPart, new WorkStartPart,
            new ReportCreatePart, new ReportUpdatePart, new ReportDeletePart, new MenuCreatePart, new MenuUpdatePart,
            new FailPart, new EndPart,
        ))->withRaw();
    }

    /**
     * Arten, die das Formular an einer Stelle anbietet, wie der Prüfer sie dort erlaubt (Nr. 89): je Treffer nur Befehle,
     * Bedingung und Unterprozess; in einer Wiederholung keine Auswahl und keine Schleife.
     *
     * @param  bool  $each  in den Schritten je Treffer
     * @param  bool  $repeat  in einer Wiederholung
     * @return list<string>
     */
    public static function types(bool $each = false, bool $repeat = false): array
    {
        $types = self::parts()->types();
        $drop = match (true) {
            $each => [WaitPart::TYPE, HumanPart::TYPE, RepeatPart::TYPE, SelectPart::TYPE, ForeachPart::TYPE, FailPart::TYPE, EndPart::TYPE],
            $repeat => [SelectPart::TYPE, ForeachPart::TYPE],
            default => [],
        };

        return array_values(array_diff($types, $drop));
    }

    /**
     * @param  array<string, mixed>  $document
     * @return State|null
     */
    public static function state(array $document): ?array
    {
        $steps = $document['steps'] ?? [];

        if (($document['kind'] ?? null) !== ProcessFormat::PROCESS || ! is_array($steps) || ! array_is_list($steps)) {
            return null;
        }

        $params = ParamRows::rows($document['params'] ?? []);
        $trigger = TriggerForm::state($document['trigger'] ?? null);

        return [
            'params' => $params ?? [],
            'params_locked' => $params === null,
            'trigger' => $trigger ?? TriggerForm::state(null) ?? [],
            'trigger_locked' => $trigger === null,
            'steps' => self::parts()->states($steps) ?? [],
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
        $document = ['format' => $base['format'] ?? ProcessFormat::FORMAT, 'kind' => ProcessFormat::PROCESS];

        foreach (['key', 'name', 'description'] as $key) {
            if (isset($base[$key])) {
                $document[$key] = $base[$key];
            }
        }

        $document['trigger'] = ($state['trigger_locked'] ?? false)
            ? ($base['trigger'] ?? ['on' => TriggerForm::MANUAL])
            : TriggerForm::trigger(is_array($state['trigger'] ?? null) ? $state['trigger'] : []);
        $params = ($state['params_locked'] ?? false) ? ($base['params'] ?? []) : ParamRows::list($state['params'] ?? []);

        // Ein Dokument ohne `params` bleibt ohne, solange das Formular keine anlegt.
        if ($params !== [] || array_key_exists('params', $base)) {
            $document['params'] = $params;
        }

        foreach (array_diff_key($base, array_flip(self::OWN)) as $key => $value) {
            $document[$key] = $value;
        }

        $steps = $state['steps'] ?? [];
        $document['steps'] = self::parts()->blocks($steps, (new BlockIds)->reserve($steps));

        return $document;
    }
}
