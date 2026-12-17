<?php

declare(strict_types=1);

namespace App\Ai\Proposals;

use App\Ai\Design\AutomationStep;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Processes\ProcessFormat;
use App\Processes\ProcessValidation;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleFormat;

/**
 * Entwurf einer Regel im Formular-Assistenten der Regeln (B-258, ARCHITECTURE Nr. 81): die ganze Regel `saft-process/1`
 * mit `kind: rule` aus dem Editor, in `assistant_sessions.draft` mit dem Typ `process.rule`. Die Werkzeuge setzen den
 * Auslöser (`rule_trigger`) und Blöcke über ihre Kennung (`rule_step`); „Übernehmen“ setzt formDocument() ins JSON. Kein
 * Vorschlagstyp: Die KI speichert nie und gibt nie frei.
 */
final readonly class RuleDraft
{
    public const string KEY = 'process.rule';

    public function __construct(private ProcessValidator $validator) {}

    /**
     * Entwurf der Sitzung; leer, solange es keinen gibt.
     *
     * @return array<string, mixed>
     */
    public static function draft(?AssistantSession $session): array
    {
        $draft = self::slot($session);

        return ($draft['type'] ?? null) === self::KEY ? (array) ($draft['definition'] ?? []) : [];
    }

    /**
     * Entwurf speichern; weitere Angaben (Stand des Editors, übernommen) bleiben, $extra ergänzt oder ersetzt sie.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $extra
     */
    public static function store(AssistantSession $session, array $definition, array $extra = []): void
    {
        $draft = self::slot($session);
        $keep = ($draft['type'] ?? null) === self::KEY ? array_diff_key($draft, array_flip(['type', 'definition'])) : [];
        $slot = [...$keep, ...$extra, 'type' => self::KEY, 'definition' => $definition];

        if (AutomationStep::piece($session) !== null) {
            AutomationStep::storePiece($session, $slot);

            return;
        }

        $session->forceFill(['draft' => $slot])->saveQuietly();
    }

    /**
     * Ort des Entwurfs: die Sitzung oder das offene Stück einer Regel im Schritt „Automatisierung“ (B-051 P6b.3b).
     *
     * @return array<string, mixed>
     */
    private static function slot(?AssistantSession $session): array
    {
        $piece = AutomationStep::piece($session);

        if ($piece !== null) {
            return ($piece['kind'] ?? null) === ProcessFormat::RULE ? $piece : [];
        }

        return (array) ($session->draft ?? []);
    }

    /** Weitere Angabe des Entwurfs (`editor`, `seeded`, `applied`); null ohne Entwurf. */
    public static function meta(?AssistantSession $session, string $key): mixed
    {
        $draft = self::slot($session);

        return ($draft['type'] ?? null) === self::KEY ? ($draft[$key] ?? null) : null;
    }

    /** Fingerabdruck wie bei den Läufen. */
    public static function hash(array $definition): string
    {
        return RunProposal::hash($definition);
    }

    /**
     * Auslöser und Phase setzen, dazu Name und Beschreibung. Ohne Entwurf entsteht das Gerüst. Wechselt die Phase,
     * fallen die Blöcke der anderen Phase weg (wie im Formular „Wenn … dann“); ihre Kennungen stehen in `removed`.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $input  Eingabe von `rule_trigger`
     * @return array{definition: array<string, mixed>, removed: list<string>}
     */
    public static function withTrigger(array $current, array $input): array
    {
        $locale = app()->getLocale();
        $trigger = (array) ($current['trigger'] ?? []);
        $trigger = [...$trigger, 'on' => 'record', 'table' => (string) $input['table']];

        if (isset($input['events'])) {
            $trigger['events'] = array_values(array_intersect(RuleFormat::EVENTS, (array) $input['events']));
        }

        $trigger['events'] ??= [RuleFormat::CREATED, RuleFormat::UPDATED];

        if (array_key_exists('fields', $input)) {
            $fields = array_values(array_filter((array) $input['fields'], static fn (mixed $f): bool => is_string($f) && $f !== ''));
            unset($trigger['fields']);

            if ($fields !== []) {
                $trigger['fields'] = $fields;
            }
        }

        if (array_key_exists('when', $input)) {
            $trigger['when'] = trim((string) $input['when']);
        }

        $trigger['when'] ??= '';
        $phase = (string) ($input['phase'] ?? $current['phase'] ?? RuleFormat::BEFORE);
        $steps = array_values(array_filter((array) ($current['steps'] ?? []), 'is_array'));
        $removed = [];

        if (($current['phase'] ?? null) !== null && $current['phase'] !== $phase) {
            $kept = [];

            foreach ($steps as $block) {
                if (self::fits($block, $phase)) {
                    $kept[] = $block;
                } else {
                    $removed[] = (string) ($block['id'] ?? '');
                }
            }

            $steps = $kept;
        }

        $definition = [
            ...$current,
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RULE,
            'trigger' => $trigger,
            'phase' => $phase,
            'effect' => (array) ($current['effect'] ?? []),
            'steps' => $steps,
        ];

        foreach (['name', 'description'] as $key) {
            if (trim((string) ($input[$key] ?? '')) !== '') {
                $definition[$key] = [...(is_array($current[$key] ?? null) ? $current[$key] : []), $locale => trim((string) $input[$key])];
            }
        }

        return ['definition' => $definition, 'removed' => $removed];
    }

    /**
     * Einen Block hinzufügen (am Ende oder vor `before`), ersetzen oder entfernen, jeweils über die Kennung.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $input  Eingabe von `rule_step`
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException mit Code für das Modell
     */
    public static function withStep(array $definition, array $input): array
    {
        if (! is_array($definition['trigger'] ?? null)) {
            throw new BusinessRuleException('Set the trigger with rule_trigger first.', 'assistant.draft_missing');
        }

        $id = (string) $input['id'];
        $steps = array_values(array_filter((array) ($definition['steps'] ?? []), 'is_array'));
        $ids = array_map(static fn (array $b): ?string => isset($b['id']) ? (string) $b['id'] : null, $steps);
        $at = array_search($id, $ids, true);
        $block = isset($input['block']) ? ['id' => $id, ...array_diff_key((array) $input['block'], ['id' => true])] : null;

        if ($input['action'] === 'remove' || $input['action'] === 'replace') {
            if ($at === false) {
                throw new BusinessRuleException("There is no step \"{$id}\".", 'assistant.step_unknown');
            }

            if ($input['action'] === 'remove') {
                array_splice($steps, $at, 1);
            } else {
                $steps[$at] = $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
            }

            return [...$definition, 'steps' => array_values($steps)];
        }

        if ($at !== false) {
            throw new BusinessRuleException("The step \"{$id}\" exists already; use replace.", 'assistant.step_exists');
        }

        $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
        $before = isset($input['before']) ? array_search((string) $input['before'], $ids, true) : false;

        if ($before === false) {
            $steps[] = $block;
        } else {
            array_splice($steps, $before, 0, [$block]);
        }

        return [...$definition, 'steps' => $steps];
    }

    /**
     * Gliederung für das Modell: je Block Kennung, Art und Befehl.
     *
     * @param  array<string, mixed>  $definition
     * @return list<array{id: string, block: string, command?: string}>
     */
    public static function outline(array $definition): array
    {
        $outline = [];

        foreach ((array) ($definition['steps'] ?? []) as $block) {
            if (is_array($block)) {
                $outline[] = ['id' => (string) ($block['id'] ?? ''), 'block' => (string) ($block['block'] ?? ''), ...(isset($block['command']) ? ['command' => (string) $block['command']] : [])];
            }
        }

        return $outline;
    }

    /**
     * Der Entwurf, wie er ins JSON der Seite kommt: ohne Name und Beschreibung (die stehen in den Feldern des Formulars),
     * mit der Wirkung, die der Prüfer ableitet (wie das Formular „Wenn … dann“, Nr. 80).
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    public function formDocument(array $definition, int $appId): array
    {
        unset($definition['name'], $definition['description']);
        $definition['effect'] = $this->validator->validate([...$definition, 'effect' => []], $appId)->derivedEffect()->toDocument();

        return $definition;
    }

    /** Prüfung wie auf der Seite: das Dokument mit abgeleiteter Wirkung. */
    public function formCheck(array $definition, int $appId): ProcessValidation
    {
        return $this->validator->validate($this->formDocument($definition, $appId), $appId);
    }

    /** Passt ein Block zur Phase? Vorher `reject` und `set`, nachher `command`. */
    private static function fits(array $block, string $phase): bool
    {
        $kind = $block['block'] ?? null;

        return $phase === RuleFormat::AFTER ? $kind === RuleFormat::COMMAND : in_array($kind, RuleFormat::BLOCKS, true);
    }
}
