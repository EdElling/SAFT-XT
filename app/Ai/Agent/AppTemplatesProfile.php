<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\TemplatesStep;
use App\Documents\Templates\TemplateSkeletons;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;

/**
 * Profil des Assistenten · Gestalten im Schritt „Dokumentvorlagen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 5, Nr. 71):
 * Der Assistent schlägt neue Vorlagen der App als Hülle vor – Name, Grundtabelle, Grundgerüst, Dateiname, Ablagefeld,
 * inaktiv. Den Inhalt macht die Person im Vorlagen-Editor; vorhandene Vorlagen ändert er nicht.
 */
final class AppTemplatesProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.templates', [], app()->getLocale());

        return implode("\n", [
            self::frame('document templates'),
            '',
            'In this step you propose NEW document templates of the app as empty shells: name, base table (one record of it',
            'is one document), a skeleton ('.implode(', ', TemplateSkeletons::KINDS).'), an optional file name with',
            'placeholders like {{field}}, and an optional file field of the base table where the PDF is stored. New templates',
            'are inactive. You do not write their content, recipient or e-mail: say that the template editor does it, with',
            'its own assistant. You never change or delete existing templates.',
            '',
            'Tools: "template_set" sets ONE template of the draft (the same name replaces it); "template_remove" removes one',
            'from the draft; "design_check" checks the draft; "propose_design" proposes the checked draft to the person;',
            '"ask_user" asks one question.',
            '',
            'Rules:',
            '1. Propose only what the person asks for. When the person asks in general which documents the app needs,',
            '   suggest templates (from the business concept and the tables) with ask_user and let the person choose.',
            '2. Skeleton: "empty" unless the wish or the business concept clearly asks for a letter ("letter"), an invoice',
            '   ("invoice") or a sheet with all fields ("sheet").',
            '3. Names are short, unique in the app and in the language of the person. At most '.TemplatesStep::MAX_ITEMS.' templates',
            '   per proposal.',
            '4. When design_check reports no problems, call propose_design, then answer in two or three sentences what is',
            '   created and that the button "'.$button.'" on the page creates the templates (inactive, content in the',
            '   template editor). Name the button exactly so.',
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

        return 'Templates in the draft now (JSON):'."\n".json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
