<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RunProposal;
use App\Processes\AdHocActor;
use App\Processes\ProcessFormat;

/**
 * `draft_process` (B-051 P6a.2a, PROCESSES.md §11, AI_AGENTS.md §13.5): beginnt bzw. benennt den Entwurf eines
 * **Prozesses** (Art `process`) im Assistenten · Daten: Name, Beschreibung und Parameter „Datensatz“ aus Auswahlkarten,
 * ohne Gerüst aus Auswahl und „Je Treffer“. Die Blöcke setzt danach `draft_step` auf der obersten Ebene. War der
 * Entwurf schon ein Prozess, bleiben seine Blöcke; ein Lauf wird verworfen. Antwort: Prüfergebnis und Gliederung.
 */
final class DraftProcessTool extends DraftTool
{
    public function name(): string
    {
        return 'draft_process';
    }

    /** Nur Assistent · Daten; auf der Seite eines Prozesses setzt `draft_trigger` den Rahmen (B-051 P6b.2a). */
    public function modes(): array
    {
        return [AgentMode::Data];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && $context->mode === AgentMode::Data;
    }

    public function description(): string
    {
        return 'Start or rename the draft of a process: a sequence of blocks that can wait (for a time, for a record to '
            .'meet a condition, for a subprocess) and ask the person for a decision, over days or weeks. Use it instead '
            .'of draft_select when something should happen later ("in two weeks", "when the invoice is paid", "ask me '
            .'first"). Sets name, description and "params": records the person chose on a selection card (choose_record), '
            .'each {"name", "ref"}; refer to them as param(name) and param(name).field. Blocks already in a process draft '
            .'are kept; a run draft is discarded. Then add the blocks with draft_step (they go to the top level). The '
            .'process runs at most '.AdHocActor::MAX_DAYS.' days after the approval.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['name'],
            'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120, 'description' => 'short name of the process in the language of the person'],
                'description' => ['type' => 'string', 'maxLength' => 500, 'description' => 'one or two sentences what the process does'],
                'params' => ['type' => 'array', 'maxItems' => 3, 'items' => [
                    'type' => 'object', 'required' => ['name', 'ref'], 'additionalProperties' => false,
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 40, 'description' => 'parameter name, lower case, e.g. rechnung'],
                        'label' => ['type' => 'string', 'maxLength' => 80, 'description' => 'label in the language of the person'],
                        'ref' => RecordReference::schema(),
                    ],
                ]],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $current = RunProposal::draft($session);
        $locale = app()->getLocale();
        $params = [];
        $bindings = [];

        foreach ((array) ($input['params'] ?? []) as $param) {
            $choice = RecordReference::resolve($context, (string) $param['ref']);
            $label = trim((string) ($param['label'] ?? ''));
            $params[] = ['name' => (string) $param['name'], 'type' => ProcessFormat::RECORD_PARAM, 'table' => $choice['table'], 'required' => true,
                ...($label === '' ? [] : ['label' => [$locale => $label]])];
            $bindings[(string) $param['name']] = $choice['ref'];
        }

        $definition = [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'name' => [$locale => trim((string) $input['name'])],
            ...(trim((string) ($input['description'] ?? '')) === '' ? [] : ['description' => [$locale => trim((string) $input['description'])]]),
            ...($params === [] ? [] : ['params' => $params]),
            'steps' => ($current['kind'] ?? null) === ProcessFormat::PROCESS ? array_values((array) ($current['steps'] ?? [])) : [],
        ];

        RunProposal::store($session, $definition, $bindings);
        $checked = $this->checked($definition, $context);

        // Eben begonnen, noch ohne Schritte: Das ist kein Fehler, die Schritte folgen mit draft_step (Live-Probe P6a.2a).
        if ($definition['steps'] === []) {
            $checked['errors'] = array_values(array_filter($checked['errors'], static fn (array $error): bool => ($error['path'] ?? null) !== 'steps' || ($error['code'] ?? null) !== 'processes.steps'));
            $checked['valid'] = $checked['errors'] === [];
        }

        return new ToolOutcome([
            ...$checked,
            'outline' => RunProposal::outline($definition),
            'blocks' => ProcessFormat::PROCESS_BLOCKS,
        ]);
    }
}
