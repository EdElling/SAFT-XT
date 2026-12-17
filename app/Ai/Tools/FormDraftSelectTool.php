<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RunProposal;
use App\Processes\ProcessFormat;

/**
 * `draft_select` im Formular-Assistenten der Läufe (B-233): setzt die Auswahl des Laufs im Editor, ohne Auswahlkarte und
 * ohne Zahlen (Modus Gestalten, Stufe 0). Die übrigen Blöcke und die Parameter bleiben; Parameter setzt `draft_params`.
 */
final class FormDraftSelectTool extends DraftTool
{
    public function name(): string
    {
        return 'draft_select';
    }

    public function modes(): array
    {
        return [AgentMode::Design];
    }

    /** Nur auf der Seite eines Laufs; ein Prozess hat keine Auswahl vorne (`draft_trigger`). */
    public function available(AgentContext $context): bool
    {
        return $context->sessionId !== null && $context->draftKind() === ProcessFormat::RUN;
    }

    public function description(): string
    {
        return 'Set the selection of the run: the table, the selection condition (formula language, as for "validate"), '
            .'optional sort fields ("-field" descending) and what happens after an error on a hit (continue, pause, fail); '
            .'optionally the name and a description of the run. Without a selection it starts the run with a selection '
            .'and a foreach block for the steps per hit. Changing the table removes the steps per hit; all other blocks and '
            .'the parameters stay. Returns the check result and the outline of all blocks.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['table'],
            'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120, 'description' => 'short name of the run in the language of the person'],
                'description' => ['type' => 'string', 'maxLength' => 500, 'description' => 'one or two sentences what the run does'],
                'table' => ['type' => 'string', 'minLength' => 1],
                'where' => ['type' => 'string', 'maxLength' => 2000],
                'order' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'maxItems' => 3],
                'on_error' => ['type' => 'string', 'enum' => ['continue', 'pause', 'fail']],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $definition = RunProposal::withSelection(RunProposal::draft($session), $input, null);
        RunProposal::store($session, $definition);

        return new ToolOutcome([...$this->checked($definition, $context), 'outline' => RunProposal::outline($definition)]);
    }
}
