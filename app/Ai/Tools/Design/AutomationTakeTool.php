<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\ToolOutcome;
use App\Processes\ProcessFormat;
use Illuminate\Support\Str;

/**
 * `automation_take`: das offene Stück geprüft in den Entwurf des Schritts „Automatisierung“ übernehmen (B-051 P6b.3b,
 * #306). Fehler des Prüfers halten an, Hinweise gehen mit; der fachliche Schlüssel entsteht aus dem Namen.
 */
final class AutomationTakeTool extends DesignTool
{
    public function __construct(AppPartProposal $proposal, private readonly RunProposal $runs, private readonly RuleDraft $rules)
    {
        parent::__construct($proposal);
    }

    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'automation_take';
    }

    public function description(): string
    {
        return 'Take the open rule, run or process into the draft when its check has no errors, optionally into a group '
            .'(name of an existing group or of a group in the draft; not for rules). Closes the piece. Returns the key '
            .'of the entry and the check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'group' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Name of a group for a run or process.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $piece = AutomationStep::piece($session);

        if ($piece === null) {
            return new ToolOutcome(['taken' => false, 'problem' => 'No piece is open; open one with automation_open.']);
        }

        $kind = (string) $piece['kind'];
        $definition = (array) ($piece['definition'] ?? []);

        if ($definition === []) {
            return new ToolOutcome(['taken' => false, 'problem' => 'The '.$kind.' is still empty.']);
        }

        $validation = $kind === ProcessFormat::RULE
            ? $this->rules->formCheck($definition, (int) $context->appId)
            : $this->runs->formCheck($definition, (int) $context->appId, false);

        if (! $validation->ok()) {
            return new ToolOutcome(['taken' => false, 'errors' => $validation->errors, 'warnings' => $validation->warnings]);
        }

        $items = AppPartProposal::items($session);
        $entry = is_string($piece['entry'] ?? null) ? $piece['entry'] : null;
        $key = $entry ?? self::key($definition, $kind, $items);
        $group = trim((string) ($input['group'] ?? $piece['group'] ?? ''));
        $item = array_filter(['type' => $kind, 'name' => $key, 'definition' => $definition, 'group' => $group === '' ? null : $group], static fn (mixed $v): bool => $v !== null);
        $index = null;

        foreach ($items as $i => $existing) {
            if ($entry !== null && in_array($existing['type'] ?? null, AutomationStep::PIECE_KINDS, true) && ($existing['name'] ?? null) === $entry) {
                $index = $i;
            }
        }

        if ($index === null) {
            if (count($items) >= AutomationStep::MAX_ITEMS) {
                return new ToolOutcome(['taken' => false, 'problem' => __('app_design.automation.errors.too_many', ['max' => AutomationStep::MAX_ITEMS])]);
            }

            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        AutomationStep::openPiece($session, null);
        $session->refresh();

        return new ToolOutcome(['taken' => true, 'key' => $key, 'warnings' => $validation->warnings, ...$this->save($session, $items, $context)]);
    }

    /**
     * Fachlicher Schlüssel aus dem Namen: klein, mit Unterstrichen, frei in der Installation und im Entwurf.
     *
     * @param  array<string, mixed>  $definition
     * @param  list<array<string, mixed>>  $items
     */
    private static function key(array $definition, string $kind, array $items): string
    {
        $base = substr(Str::slug(AutomationStep::text($definition['name'] ?? null), '_', app()->getLocale()), 0, 60);

        if (preg_match(ProcessFormat::NAME_PATTERN, $base) !== 1) {
            $base = substr($kind.'_'.$base, 0, 60);
        }

        $taken = array_fill_keys(array_map(static fn (array $item): string => (string) ($item['name'] ?? ''), $items), true);

        return AutomationStep::freeKey(rtrim($base, '_'), $taken);
    }
}
