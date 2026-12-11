<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\TemplatesStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Documents\Assistant\TemplateAssistant;
use App\Documents\Assistant\TemplateAssistantResult;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;

/**
 * `template_draft`: der Vorlagen-Assistent als Werkzeug (B-245, Nr. 76). Aus Name, Grundtabelle und Beschreibung
 * schreibt er Empfänger, Inhalt, Dateiname und, wenn gewünscht, die E-Mail-Teile, geprüft wie im Editor (Fehler und
 * Hinweise einmal zur Korrektur zurück). Gleicher Name im Entwurf: er baut die Vorlage ausgehend vom bisherigen Stand
 * neu. Das Modell bekommt nur eine Zusammenfassung, nie den Inhalt; der Vorlagen-Assistent nur Beschreibung und
 * Platzhalter-Katalog, nie Datensätze.
 */
final class TemplateDraftTool extends DesignTool
{
    protected function step(): string
    {
        return TemplatesStep::KEY;
    }

    public function name(): string
    {
        return 'template_draft';
    }

    public function description(): string
    {
        return 'Have the template assistant of SAFT write one new document template of the app from a name, the base '
            .'table and a precise description (purpose, recipient, text, which child records are listed as positions, '
            .'e-mail if wanted), and put it into the draft. With the name of a template already in the draft it rebuilds '
            .'that one from its current state. Returns built, a summary, a note or question of the template assistant or '
            .'a problem, and the check of the whole draft. Pass a question on with ask_user and its options, if any.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name', 'table', 'description'],
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 150],
                'table' => ['type' => 'string', 'description' => 'Name of the base table; one record of it is one document.'],
                'description' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 1500],
                'file_field' => ['type' => 'string', 'description' => 'File field of the base table where the PDF is stored.'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $name = trim((string) ($input['name'] ?? ''));
        $tableName = trim((string) ($input['table'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $fileField = trim((string) ($input['file_field'] ?? ''));
        $table = CustomTable::query()->where('app_id', $context->appId)->where('name', $tableName)->where('is_active', true)->first();

        if ($table === null) {
            return new ToolOutcome(['built' => false, 'problem' => __('app_design.templates.errors.table', ['template' => $name, 'table' => $tableName])]);
        }

        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $existing) {
            if (RoleSetTool::same($existing, ['name' => $name])) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= TemplatesStep::MAX_ITEMS) {
            return new ToolOutcome(['built' => false, 'problem' => __('app_design.templates.errors.too_many', ['max' => TemplatesStep::MAX_ITEMS])]);
        }

        $current = $index === null || ($items[$index]['table'] ?? null) !== $table->name ? [] : $items[$index];

        try {
            // Das Recht des Schritts (documents.manage, assistant.design) ist geprüft; documents.assistant braucht es nicht.
            $result = app(TemplateAssistant::class)->propose($context->user, $table, 'Name: '.$name."\nDescription: ".$description, $current, checkPermission: false);
        } catch (BusinessRuleException $e) {
            return new ToolOutcome(['built' => false, 'problem' => $e->getMessage()]);
        }

        if ($result->status === TemplateAssistantResult::QUESTION) {
            // Antworten der Rückfrage gibt der Gestalten-Assistent an ask_user weiter (B-252).
            return new ToolOutcome(['built' => false, 'question' => (string) $result->message, ...($result->options === [] ? [] : ['options' => $result->options])]);
        }

        if ($result->status !== TemplateAssistantResult::TEMPLATE || $result->template === null) {
            return new ToolOutcome(['built' => false, 'problem' => (string) ($result->message ?? __('assistant.errors.failed'))]);
        }

        $template = $result->template;

        if (mb_strlen($template['body']) > TemplatesStep::MAX_BODY) {
            return new ToolOutcome(['built' => false, 'problem' => __('app_design.templates.errors.body_size', ['template' => $name, 'max' => TemplatesStep::MAX_BODY])]);
        }

        $item = array_filter([
            'name' => $name,
            'table' => $table->name,
            'description' => $description,
            'file_field' => $fileField,
            'recipient' => $template['recipient'],
            'body' => $template['body'],
            'file_name' => $template['file_name'],
            'email_to' => $template['email_to'],
            'email_subject' => $template['email_subject'],
            'email_body' => $template['email_body'],
            'note' => trim((string) $result->message),
        ], static fn (string $v, string $k): bool => $v !== '' || $k === 'body', ARRAY_FILTER_USE_BOTH);

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['built' => true, 'name' => $name, 'summary' => TemplatesStep::contentSummary($item), 'note' => $item['note'] ?? '', ...$this->save($session, $items, $context)]);
    }
}
