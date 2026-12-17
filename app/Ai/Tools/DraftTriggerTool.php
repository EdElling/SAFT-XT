<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RunProposal;
use App\Processes\Forms\TriggerForm;
use App\Processes\ProcessFormat;

/**
 * `draft_trigger` im Formular-Assistenten der Prozesse (B-051 P6b.2a, ARCHITECTURE Nr. 100): der Auslöser des Prozesses
 * als eigener Baustein mit Arten (WORKFLOWS.md §9 Nr. 1), dazu Name und Beschreibung. Die Arten und ihre Angaben kommen
 * aus TriggerForm, geprüft wird mit dem Prüfer der Seite; eine weitere Art ist dort ein weiterer Fall, nicht hier.
 */
final class DraftTriggerTool extends DraftTool
{
    public function name(): string
    {
        return 'draft_trigger';
    }

    public function modes(): array
    {
        return [AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && $context->draftKind() === ProcessFormat::PROCESS;
    }

    public function description(): string
    {
        return 'Set how the process starts, optionally with its name and a description. "manual": a person starts it '
            .'(with the parameters of the start dialog), a schedule or another process starts it. "record": it runs for '
            .'one record of "table"; that record is @record, its fields are @record.field, and commands without "table" '
            .'act on it. With "events" (created, updated) it starts by itself when such a record is saved, "fields" '
            .'limits updated to changes of these fields and "when" is a condition on the record (formula language with '
            .'changed() and old()); without "events" only a rule of that table starts it. "manual": true lets a person '
            .'start it by hand on a record (with or without "events"), with the start dialog of its parameters. Fields left out stay as they '
            .'are. Returns the check result and the outline of all blocks.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['on'],
            'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120, 'description' => 'short name of the process in the language of the person'],
                'description' => ['type' => 'string', 'maxLength' => 500, 'description' => 'one or two sentences what the process does'],
                'on' => ['type' => 'string', 'enum' => TriggerForm::KINDS],
                'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'for "record": the table of the record'],
                'events' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ProcessFormat::TRIGGER_EVENTS], 'maxItems' => 2],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'maxItems' => 20],
                'when' => ['type' => 'string', 'maxLength' => 2000],
                'manual' => ['type' => 'boolean', 'description' => 'for "record": can be started by hand on a record'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $definition = RunProposal::draft($session);
        $locale = app()->getLocale();

        if ($definition === []) {
            $definition = ['format' => ProcessFormat::FORMAT, 'kind' => ProcessFormat::PROCESS, 'steps' => []];
        }

        foreach (['name', 'description'] as $text) {
            if (trim((string) ($input[$text] ?? '')) !== '') {
                $definition[$text] = [...(is_array($definition[$text] ?? null) ? $definition[$text] : []), $locale => trim((string) $input[$text])];
            }
        }

        $current = TriggerForm::state($definition['trigger'] ?? null) ?? ['on' => TriggerForm::MANUAL];
        $definition['trigger'] = TriggerForm::trigger([...$current, ...array_intersect_key($input, array_flip(ProcessFormat::TRIGGER_KEYS))]);

        RunProposal::store($session, $definition);

        return new ToolOutcome([...$this->checkedWhileBuilding($definition, $context), 'trigger' => $definition['trigger'], 'outline' => RunProposal::outline($definition), 'blocks' => ProcessFormat::PROCESS_BLOCKS]);
    }
}
