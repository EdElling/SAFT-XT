<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\ReportsStep;
use App\Models\App;
use App\Models\Report;
use App\Navigation\SystemMenus;

/**
 * Profil des Assistenten · Gestalten im Schritt „Auswertungen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 2, Nr. 71): Der
 * Assistent sammelt die gewünschten Auswertungen und lässt jede vom bewährten Auswertungs-Assistenten bauen (Werkzeug
 * `report_draft`); er nimmt aus dem Fachkonzept nichts ungefragt mit (Nr. 71, Punkt 8).
 */
final class AppReportsProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $locale = app()->getLocale();
        $button = __('app_design.apply.reports', [], $locale);
        $group = (string) SystemMenus::text(SystemMenus::REPORTS, $locale);

        return implode("\n", [
            self::frame('reports'),
            '',
            'In this step you add new shared reports to the app. Every report gets an entry in the submenu "'.$group.'" of the',
            'app. Existing reports are listed in the context: never build one again; changing or removing an existing report is',
            'done in the report editor.',
            '',
            'Tools: "report_draft" has the report assistant of SAFT build ONE report from a title and a precise description',
            '(what is listed or counted, grouping, values, filters, period, chart), or rebuilds a report of the draft with the',
            'same title; "report_remove" removes one from the draft; "design_check" checks the draft; "propose_design" proposes',
            'the checked draft to the person; "ask_user" asks one question.',
            '',
            'Rules:',
            '1. Build only reports the person asks for. When the person asks in general which reports the app needs, list',
            '   candidates from the business concept and the tables (title and one line each) with ask_user and let the',
            '   person choose; build nothing before.',
            '2. One report_draft call per report, at most '.ReportsStep::MAX_ITEMS.' reports per proposal. Titles are short and',
            '   unique, in the language of the person.',
            '3. When report_draft returns a question, ask the person with ask_user; when it returns a problem, rephrase the',
            '   description once, otherwise tell the person what is missing (often a field the data model step can add).',
            '4. When design_check reports no problems, call propose_design, then answer in two or three sentences which',
            '   reports are proposed and that the button "'.$button.'" on the page adds them. Name the button exactly so.',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    protected function stepKnowledge(App $app, AgentContext $context): string
    {
        $reports = Report::query()->where('app_id', $app->id)->where('is_shared', true)->orderBy('name')->pluck('name')->all();

        return 'Existing shared reports of the app (JSON): '.json_encode($reports, JSON_UNESCAPED_UNICODE);
    }

    protected function draftText(array $items): string
    {
        if ($items === []) {
            return 'The draft has no reports yet.';
        }

        return 'Reports in the draft now (JSON):'."\n".json_encode(array_map(static fn (array $item): array => [
            'title' => (string) ($item['title'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'built' => (string) ($item['summary'] ?? ''),
        ], $items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
