<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPatterns;

/**
 * `pattern_set`: eine Kopie eines mitgelieferten Musters für eine Tabelle in den Entwurf des Schritts „Automatisierung“
 * setzen (B-051 P6b.3a, #305). Dasselbe Muster für dieselbe Tabelle ersetzt den Eintrag.
 */
final class PatternSetTool extends DesignTool
{
    protected function step(): string
    {
        return AutomationStep::KEY;
    }

    public function name(): string
    {
        return 'pattern_set';
    }

    public function description(): string
    {
        return 'Set one copy of a built-in pattern for a table of the app: pattern key, table, who is responsible (a person '
            .'chosen at start or a role of the app), the default deadline in days and optionally a group by name. The same '
            .'pattern and table replace the entry. Returns the check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['pattern', 'table'],
            'properties' => [
                'pattern' => ['type' => 'string', 'enum' => array_keys(app(ProcessPatterns::class)->all())],
                'table' => ['type' => 'string', 'description' => 'Technical name of the table.'],
                'assignee' => ['type' => 'string', 'enum' => [PatternSettings::PERSON, PatternSettings::ROLE]],
                'role' => ['type' => 'string', 'description' => 'Name of a role of the app, when assignee is "role".'],
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => PatternSettings::MAX_DAYS],
                'group' => ['type' => 'string', 'description' => 'Name of an existing group or of a group in the draft.'],
                'description' => ['type' => 'string', 'maxLength' => 300, 'description' => 'One or two sentences in the language of the person: what the copy is for in this app (e.g. who approves which courses before what). Becomes the description of the process.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $item = array_filter([
            'type' => AutomationStep::PATTERN,
            'pattern' => trim((string) ($input['pattern'] ?? '')),
            'table' => trim((string) ($input['table'] ?? '')),
            'assignee' => trim((string) ($input['assignee'] ?? '')),
            'role' => trim((string) ($input['role'] ?? '')),
            'days' => isset($input['days']) ? (int) $input['days'] : null,
            'group' => trim((string) ($input['group'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
        ], static fn (mixed $v): bool => $v !== '' && $v !== null);

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (self::same($existing, $item)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= AutomationStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.automation.errors.too_many', ['max' => AutomationStep::MAX_ITEMS])]);
        }

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, $items, $context)]);
    }

    /**
     * Derselbe Eintrag: Muster und Tabelle.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public static function same(array $a, array $b): bool
    {
        return ($a['type'] ?? null) === AutomationStep::PATTERN && ($b['type'] ?? null) === AutomationStep::PATTERN
            && ($a['pattern'] ?? null) === ($b['pattern'] ?? null) && ($a['table'] ?? null) === ($b['table'] ?? null);
    }
}
