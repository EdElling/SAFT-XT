<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\TemplatesStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Documents\Templates\TemplateSkeletons;

/**
 * `template_set`: eine neue Vorlage des Entwurfs im Schritt „Dokumentvorlagen“ setzen (B-051 P6b.1b, Nr. 71). Ein
 * zweiter Aufruf mit demselben Namen ersetzt sie.
 */
final class TemplateSetTool extends DesignTool
{
    protected function step(): string
    {
        return TemplatesStep::KEY;
    }

    public function name(): string
    {
        return 'template_set';
    }

    public function description(): string
    {
        return 'Set one new document template of the draft as a shell: name, base table, skeleton, file name and file '
            .'field. The same name replaces it. Returns the check of the whole draft.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name', 'table'],
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 150],
                'table' => ['type' => 'string', 'description' => 'Name of the base table.'],
                'kind' => ['type' => 'string', 'enum' => TemplateSkeletons::KINDS, 'description' => 'Skeleton, default "empty".'],
                'file_name' => ['type' => 'string', 'maxLength' => 200, 'description' => 'File name with placeholders {{field}}; omit for the default.'],
                'file_field' => ['type' => 'string', 'description' => 'File field of the base table where the PDF is stored.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $item = array_filter([
            'name' => trim((string) ($input['name'] ?? '')),
            'table' => trim((string) ($input['table'] ?? '')),
            'kind' => trim((string) ($input['kind'] ?? '')),
            'file_name' => trim((string) ($input['file_name'] ?? '')),
            'file_field' => trim((string) ($input['file_field'] ?? '')),
        ], static fn (string $v): bool => $v !== '');

        if (! isset($item['name'], $item['table'])) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.templates.errors.name', ['template' => $item['name'] ?? '?'])]);
        }

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (RoleSetTool::same($existing, $item)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= TemplatesStep::MAX_ITEMS) {
            return new ToolOutcome(['set' => false, 'problem' => __('app_design.templates.errors.too_many', ['max' => TemplatesStep::MAX_ITEMS])]);
        }

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['set' => true, ...$this->save($session, $items, $context)]);
    }
}
