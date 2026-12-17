<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\AutomationStep;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPattern;
use App\Processes\Patterns\ProcessPatterns;

/**
 * Profil des Assistenten · Gestalten im Schritt „Automatisierung“ (B-051 P6b.3a, EdElling/SAFT-XT-planung#305,
 * APPS.md §7.1.3 Schritt 6): Der Assistent schlägt aus Fachkonzept und Stand der App zuerst Muster je Tabelle vor und
 * ordnet Läufe und Prozesse in Gruppen. Neue Definitionen sind inaktiv und ohne Freigabe (Nr. 49); freigeben,
 * aktivieren und Startrechte vergeben bleiben Sache der Person.
 */
final class AppAutomationProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.automation', [], app()->getLocale());
        $manage = __('app_design.automation.manage_right', [], app()->getLocale());
        $approve = __('app_design.automation.approve_word', [], app()->getLocale());

        return implode("\n", [
            self::frame('automation'),
            '',
            'In this step you add automation to the app: copies of the built-in PATTERNS for tables, and GROUPS that order',
            'runs and processes on the page "Automation". A pattern copy is an ordinary process that people start by hand at',
            'a record of its table (e.g. "Request approval" for an invoice). Copies are created INACTIVE and WITHOUT APPROVAL;',
            'a person with the right "'.$manage.'" checks, approves and activates them on the page of the process and',
            'gives start rights there or in the role form. You never approve, activate, delete or deactivate anything, you',
            'never change the content of existing rules, runs or processes, and you give no rights.',
            'Rules, runs and processes from words and start rights per role are not part of this step yet; for them refer to',
            'the lists under "Automation" and their assistant.',
            '',
            'Tools: "pattern_set" sets one pattern copy for a table; "pattern_remove" removes one from the draft; "group_set"',
            'sets one group (new, or an existing one with the same name: rename, description, order) and moves existing',
            'runs and processes into it; "group_remove" removes a group entry from the draft; "design_check" checks the',
            'draft; "propose_design" proposes the checked draft to the person; "ask_user" asks one question.',
            '',
            'Rules:',
            '1. Build only what the person asks for. When the person asks in general what automation the app needs, FIRST',
            '   suggest patterns per table from the business concept and the tables (pattern, table, responsible, one line',
            '   why) with ask_user and let the person choose; then, if runs and processes exist, suggest groups. Build',
            '   nothing before.',
            '2. Choose patterns only where the business concept or the person names such a step (an approval, a question',
            '   to someone, a reminder, an acknowledgement). Not for tables of master data without such a step.',
            '3. Responsible: a role of the app when the concept names a fixed function (e.g. management approves), otherwise',
            '   a person chosen at start. "Remind me" goes to the starting person, "Acknowledge" only to a role.',
            '4. Groups are named by subject in the language of the person (e.g. "Invoicing", "Payments"), a few per app.',
            '   Rules have no group. A group is no sequence of steps.',
            '5. Give every pattern copy a "description": one or two sentences in the language of the person saying what it',
            '   is for in this app, from the business concept (e.g. "The management approves new courses before they are',
            '   published."). It becomes the description of the process; never personal data.',
            '6. At most '.AutomationStep::MAX_ITEMS.' entries per proposal.',
            '7. When design_check reports no problems, call propose_design, then answer in two or three sentences what is',
            '   proposed and that the button "'.$button.'" on the page creates it; new processes stay inactive until a',
            '   person with the right "'.$manage.'" approves and activates them. Name the button and the right exactly so.',
            '8. For approving, of a process version as of a record in a process, use only the word of SAFT: "'.$approve.'",',
            '   in your answers and in descriptions; no synonym.',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    protected function stepKnowledge(App $app, AgentContext $context): string
    {
        $locale = app()->getLocale();
        $patterns = array_values(array_map(static fn (ProcessPattern $p): array => [
            'key' => $p->key(),
            'name' => $p->name(),
            'description' => $p->description(),
            'responsible' => $p->assignees() === [] ? ['starting person'] : $p->assignees(),
            'deadline_days' => $p->usesDays(),
        ], app(ProcessPatterns::class)->all()));
        $tables = CustomTable::query()->designer()->where('app_id', $app->id)->where('is_active', true)->orderBy('name')->get()
            ->reject(static fn (CustomTable $t): bool => $t->isExternal())
            ->map(static fn (CustomTable $t): string => $t->name)->values()->all();
        $groups = ProcessGroup::query()->where('app_id', $app->id)->orderBy('sort_order')->get();
        $groupNames = $groups->mapWithKeys(static fn (ProcessGroup $g): array => [$g->id => $g->getTranslation('name', $locale)]);
        $automations = ProcessDefinition::query()->where('app_id', $app->id)->whereNull('owner_id')->whereNull('source_instance_id')->orderBy('key')->get()
            ->map(static fn (ProcessDefinition $d): array => array_filter([
                'key' => $d->key,
                'kind' => $d->kind,
                'name' => $d->getTranslation('name', $locale),
                'group' => $d->process_group_id === null ? null : ($groupNames[$d->process_group_id] ?? null),
                'pattern' => $d->pattern,
                'active' => (bool) $d->is_active,
            ], static fn (mixed $v): bool => $v !== null))->values()->all();

        return implode("\n\n", [
            'Built-in patterns (JSON; "responsible" lists what the pattern allows: '.PatternSettings::PERSON.' = a person chosen at start, '.PatternSettings::ROLE.' = a role of the app):'."\n".json_encode($patterns, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Tables where a pattern can be enabled (JSON):'."\n".json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Roles of the app (JSON):'."\n".json_encode(Role::query()->where('app_id', $app->id)->orderBy('name')->pluck('name')->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Groups of the app (JSON):'."\n".json_encode($groups->map(static fn (ProcessGroup $g): array => array_filter([
                'name' => $g->getTranslation('name', $locale),
                'description' => $g->getTranslation('description', $locale) ?: null,
            ]))->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Existing rules, runs and processes of the app (JSON; content not to be changed here):'."\n".json_encode($automations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    protected function draftText(array $items): string
    {
        return $items === [] ? 'The draft is empty.'
            : 'Entries in the draft now (JSON):'."\n".json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
