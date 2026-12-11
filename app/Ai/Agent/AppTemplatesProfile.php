<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\TemplatesStep;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;

/**
 * Profil des Assistenten · Gestalten im Schritt „Dokumentvorlagen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 5, Nr. 71 und
 * 76): Der Assistent sammelt die gewünschten Dokumente und lässt jede Vorlage vom Vorlagen-Assistenten schreiben
 * (Werkzeug `template_draft`, B-245). Neue Vorlagen sind inaktiv; vorhandene ändert er nicht.
 */
final class AppTemplatesProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.templates', [], app()->getLocale());

        return implode("\n", [
            self::frame('document templates'),
            '',
            'In this step you add NEW document templates to the app. One record of the base table is one document (e.g. one',
            'confirmation per registration, one invoice per order with its items). The template assistant of SAFT writes the',
            'content: recipient, text with placeholders, positions from child tables, file name and, if wanted, the e-mail.',
            'New templates are inactive: the person checks them in the template editor with a sample record and activates',
            'them there. You never change or delete existing templates.',
            '',
            'Tools: "template_draft" has the template assistant write ONE template from a name, the base table and a precise',
            'description, or rebuilds a template of the draft with the same name; "template_remove" removes one from the',
            'draft; "design_check" checks the draft; "propose_design" proposes the checked draft to the person; "ask_user"',
            'asks one question.',
            '',
            'Rules:',
            '1. Build only templates the person asks for. When the person asks in general which documents the app needs,',
            '   list candidates from the business concept and the tables (name, base table, one line each) with ask_user and',
            '   let the person choose; build nothing before.',
            '2. The description says everything the template assistant needs from the conversation and the business',
            '   concept: purpose and kind of document (letter, invoice, confirmation, data sheet), who receives it, the text',
            '   in a few sentences, which child table is listed as positions, which values are shown, and whether and to whom',
            '   it is sent by e-mail. Name fields by their technical names. Never put personal data into it.',
            '3. One template_draft call per template, at most '.TemplatesStep::MAX_ITEMS.' templates per proposal. Names are short,',
            '   unique in the app and in the language of the person. Give file_field only when the PDF is to be stored.',
            '4. When template_draft returns a question, ask the person with ask_user; when it returns a problem, rephrase the',
            '   description once, otherwise tell the person what is missing. Pass a "note" of the template assistant on',
            '   briefly (e.g. a missing computed field that the data model step can add).',
            '5. When design_check reports no problems, call propose_design, then answer in two or three sentences which',
            '   templates are proposed and that the button "'.$button.'" on the page creates them inactive; the person checks',
            '   and activates them in the template editor. Name the button exactly so.',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    protected function stepKnowledge(App $app, AgentContext $context): string
    {
        $templates = DocumentTemplate::query()->where('app_id', $app->id)->with('customTable')->orderBy('name')->get()
            ->map(static fn (DocumentTemplate $t): array => ['name' => $t->name, 'table' => (string) $t->customTable?->name, 'active' => (bool) $t->is_active])->values()->all();
        $files = CustomTable::query()->where('app_id', $app->id)->where('is_active', true)->with('fields')->orderBy('name')->get()
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => TemplatesStep::fileFields($t)])
            ->filter(static fn (array $fields): bool => $fields !== [])->all();

        return implode("\n\n", [
            'Existing templates of the app (JSON; not to be changed here):'."\n".json_encode($templates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'File fields per table where a PDF can be stored (JSON):'."\n".json_encode((object) $files, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    protected function draftText(array $items): string
    {
        if ($items === []) {
            return 'The draft has no templates yet.';
        }

        // Nie der Inhalt: nur Beschreibung und Zusammenfassung (Grösse und Kosten jeder Runde).
        return 'Templates in the draft now (JSON):'."\n".json_encode(array_map(static fn (array $item): array => array_filter([
            'name' => (string) ($item['name'] ?? ''),
            'table' => (string) ($item['table'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'file_field' => (string) ($item['file_field'] ?? ''),
            'built' => array_key_exists('body', $item) ? TemplatesStep::contentSummary($item) : 'shell ('.(string) ($item['kind'] ?? 'empty').'), no content yet',
        ], static fn (string $v): bool => $v !== ''), $items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
