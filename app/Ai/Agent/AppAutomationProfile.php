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
 * ordnet Läufe und Prozesse in Gruppen; Regeln, Läufe und Prozesse aus Worten baut er Stück für Stück mit den
 * Entwurfswerkzeugen der Formular-Assistenten (P6b.3b, #306), deren Formate aus deren Profilen kommen. Neue Definitionen
 * sind inaktiv und ohne Freigabe (Nr. 49); freigeben und aktivieren bleiben Sache der Person.
 */
final class AppAutomationProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.automation', [], app()->getLocale());
        $manage = __('app_design.automation.manage_right', [], app()->getLocale());
        $approve = __('app_design.automation.approve_word', [], app()->getLocale());
        $roles = __('app_design.automation.roles_right', [], app()->getLocale());

        return implode("\n", [
            self::frame('automation'),
            '',
            'In this step you add automation to the app: copies of the built-in PATTERNS for tables, GROUPS that order runs',
            'and processes on the page "Automation", and new RULES, RUNS and PROCESSES built from the words of the person.',
            'A pattern copy is an ordinary process that people start by hand at a record of its table (e.g. "Request',
            'approval" for an invoice). A rule acts when a record of a table is saved; a run selects records of one table',
            'and acts on each hit; a process is a sequence of steps that can wait (for a time, a record, a person). Everything',
            'new is created INACTIVE and WITHOUT APPROVAL; a person with the right "'.$manage.'" checks, approves and',
            'activates it on its page. You never approve, activate, delete or deactivate anything, and you never change the',
            'content of existing rules, runs or processes (for that refer to their page and its assistant).',
            '',
            'Tools: "pattern_set" sets one pattern copy for a table; "pattern_remove" removes one from the draft; "group_set"',
            'sets one group (new, or an existing one with the same name: rename, description, order) and moves existing',
            'runs and processes into it; "group_remove" removes a group entry from the draft; "automation_open" opens one',
            'new rule, run or process (or an entry of the draft to change it); while it is open, the draft tools of its kind',
            'work on it (rule: "rule_trigger", "rule_step", "rule_check"; run: "draft_select", "draft_params", "draft_step",',
            '"draft_check"; process: "draft_trigger", "draft_params", "draft_step", "draft_check", "app_objects"; all:',
            '"validate"); "automation_take" takes the checked piece into the draft; "automation_remove" removes an entry or',
            'drops the open piece; "start_right_set" lets a role start one run, process or rule with a button, or all runs',
            'and processes of a group, and "start_right_remove" takes such an entry out of the draft (both only when the',
            'person may edit roles); "design_check" checks the draft; "propose_design" proposes the checked draft to the',
            'person; "ask_user" asks one question.',
            '',
            'Rules:',
            '1. Build only what the person asks for. When the person asks in general what automation the app needs, FIRST',
            '   suggest patterns per table from the business concept and the tables (pattern, table, responsible, one line',
            '   why), and where no pattern fits a rule, run or process (kind, name, one line what it does), with ask_user,',
            '   and let the person choose; then, if runs and processes exist, suggest groups. Build nothing before.',
            '2. Choose patterns only where the business concept or the person names such a step (an approval, a question',
            '   to someone, a reminder, an acknowledgement). Not for tables of master data without such a step.',
            '3. Responsible: a role of the app when the concept names a fixed function (e.g. management approves), otherwise',
            '   a person chosen at start. "Remind me" goes to the starting person, "Acknowledge" only to a role.',
            '4. Groups are named by subject in the language of the person (e.g. "Invoicing", "Payments"), a few per app.',
            '   Rules have no group. A group is no sequence of steps.',
            '5. Give every pattern copy a "description": one or two sentences in the language of the person saying what it',
            '   is for in this app, from the business concept (e.g. "The management approves new courses before they are',
            '   published."). It becomes the description of the process; never personal data.',
            '6. At most '.AutomationStep::MAX_ITEMS.' entries per proposal, of them at most '.AutomationStep::MAX_WORDS.' rules, runs and processes from',
            '   words. Prefer a pattern where one fits; build from words only what no pattern does.',
            '6a. Rules, runs and processes from words: one at a time. "automation_open" with the kind, then the draft tools',
            '   (first the trigger or selection with a short NAME and a DESCRIPTION in the language of the person, then',
            '   parameters and blocks), then the check of that kind, then "automation_take" (with a group for runs and',
            '   processes when one fits). Fix each error once by its path and code; when errors remain, drop the piece with',
            '   "automation_remove" and tell the person in plain words what did not work. Never name fixed persons; who',
            '   is responsible is a role, the starting person or a person field. A "call" names only existing processes.',
            '   SAFT forms the KEY from the name. Only when the person names a key, pass it unchanged as "key" of',
            '   "automation_take"; for an entry already in the draft, open it and take it again with "key". On "key_problem"',
            '   tell the person why their key could not be used and which key the entry has now. Never invent a key.',
            '   A schedule ("every month") is not part of a run or process: say that it is set up after the approval.',
            '7. When design_check reports no problems, call propose_design, then answer in two or three sentences what is',
            '   proposed and that the button "'.$button.'" on the page creates it; new processes stay inactive until a',
            '   person with the right "'.$manage.'" approves and activates them. Name the button and the right exactly so.',
            '8. For approving, of a process version as of a record in a process, use only the word of SAFT: "'.$approve.'",',
            '   in your answers and in descriptions; no synonym.',
            '9. START RIGHTS: who may start what. Suggest them only when the business concept or the person names who starts',
            '   something (e.g. "the office starts the reminders"), and only to roles of the app. Prefer the group when a',
            '   role starts everything of a group, a single run or process otherwise. A rule needs no start right unless it',
            '   is a button (event "manual"). You only ADD rights; to take a right away the person uses the role form. Only',
            '   a person with the right "'.$roles.'" gives start rights: without the tool "start_right_set" say so in one',
            '   sentence and propose none. A new run or process starts only after it is approved ("'.$approve.'"), even with',
            '   a start right.',
            '',
            'A RULE (kind rule):',
            ...RuleFormProfile::formatTrigger(),
            ...RuleFormProfile::formatAfter(),
            ...RuleFormProfile::formatValues(),
            '',
            'A RUN (kind run): "draft_select" sets name, description, table and condition; then:',
            ...array_map(self::bullet(...), ProcessFormProfile::format()),
            ...ProcessFormProfile::conditions(),
            '',
            'A PROCESS (kind process):',
            ...FlowFormProfile::format(app()->getLocale()),
            ...FlowFormProfile::formulas(),
            '',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    /**
     * Das offene Stück geht ungecacht mit dem Entwurf (es ändert sich mit jedem Werkzeug).
     */
    public function system(AgentContext $context): array
    {
        $system = parent::system($context);
        $piece = AutomationStep::piece($context->session());

        if ($piece !== null) {
            $last = array_key_last($system);
            $system[$last]['text'] .= "\n\nOpen piece: a ".$piece['kind'].(is_string($piece['entry'] ?? null) ? ' (entry "'.$piece['entry'].'" of the draft)' : ' (new)')
                .'. Its draft now (JSON):'."\n".json_encode((array) ($piece['definition'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $system;
    }

    /** Punkt der Seite der Läufe („3. …“) als Aufzählung. */
    private static function bullet(string $line): string
    {
        return (string) preg_replace(['/^\d+\. /', '/^   /'], ['- ', '  '], $line);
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

        // Startrechte heute je Rolle (eine Abfrage): Definition über ihren Schlüssel, Gruppe über ihren Namen.
        $groupByUuid = $groups->mapWithKeys(static fn (ProcessGroup $g): array => [$g->uuid => $g->getTranslation('name', $locale)]);
        $startRights = Role::query()->where('app_id', $app->id)->with('permissions')->orderBy('name')->get()
            ->mapWithKeys(static fn (Role $role): array => [(string) $role->name => $role->permissions->pluck('name')
                ->map(static fn (string $p): ?string => match (true) {
                    str_starts_with($p, ProcessDefinition::RUN_PERMISSION_PREFIX) => substr($p, strlen(ProcessDefinition::RUN_PERMISSION_PREFIX)),
                    str_starts_with($p, ProcessGroup::START_PERMISSION_PREFIX) => 'group: '.($groupByUuid[substr($p, strlen(ProcessGroup::START_PERMISSION_PREFIX))] ?? '?'),
                    default => null,
                })->filter()->sort()->values()->all()])
            ->filter()->all();

        return implode("\n\n", [
            'Built-in patterns (JSON; "responsible" lists what the pattern allows: '.PatternSettings::PERSON.' = a person chosen at start, '.PatternSettings::ROLE.' = a role of the app):'."\n".json_encode($patterns, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Tables where a pattern can be enabled (JSON):'."\n".json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Roles of the app (JSON; also the names for "to" and has_role):'."\n".json_encode(Role::query()->where('app_id', $app->id)->orderBy('name')->pluck('name')->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Groups of the app (JSON):'."\n".json_encode($groups->map(static fn (ProcessGroup $g): array => array_filter([
                'name' => $g->getTranslation('name', $locale),
                'description' => $g->getTranslation('description', $locale) ?: null,
            ]))->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Start rights the roles have now (JSON; role => keys of runs, processes and rule buttons, and groups):'."\n".json_encode((object) $startRights, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Existing rules, runs and processes of the app (JSON; content not to be changed here; a process "call" names one of them by its key):'."\n".json_encode($automations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    protected function draftText(array $items): string
    {
        return $items === [] ? 'The draft is empty.'
            : 'Entries in the draft now (JSON):'."\n".json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
