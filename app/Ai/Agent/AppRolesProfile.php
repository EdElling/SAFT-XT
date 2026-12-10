<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\RolesStep;
use App\Apps\Definition\AppDefinition;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Models\App;
use App\Models\Role;

/**
 * Profil des Assistenten · Gestalten im Schritt „Rollen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 3, Nr. 71): Der
 * Assistent schlägt neue Rollen der App vor, mit Rechten je Tabelle, Fachrechten, ausgeblendeten Menüs und Zeilenrechten.
 * Er ändert keine vorhandene Rolle und weist nie Personen zu; die vorhandenen Rollen kennt er nur mit Namen, Rechten
 * und der Zahl der Mitglieder.
 */
final class AppRolesProfile extends DesignStepProfile
{
    protected function instructions(AgentContext $context, App $app, string $language): string
    {
        $button = __('app_design.apply.roles', [], app()->getLocale());

        return implode("\n", [
            self::frame('roles'),
            '',
            'In this step you propose NEW roles of the app: rights per table (actions '.implode(', ', DataPermissions::ACTIONS).'),',
            'business rights from the list in the context, menu entries the role hides, and row access (which records the',
            'role sees and may change). You never change or delete existing roles and never assign people to roles; for',
            'these say that the role form and the member list of the app do it. Rights to design or administer the app',
            '(tables, menus, roles, reports, tasks, the app itself) are not on the list; for them say the role form does it.',
            '',
            'Tools: "role_set" sets ONE new role of the draft, completely: "name", "tables" (table name → list of actions),',
            '"permissions" (business rights from the list), "hidden_menus" (paths from the context), "row_access" (list of',
            '{"table", "view", "change"} with formulas). Calling role_set again with the same name replaces the role.',
            '"role_remove" removes a role from the draft; "design_check" checks the draft; "propose_design" proposes the',
            'checked draft to the person; "ask_user" asks one question.',
            '',
            'Row access formulas (a small part of the formula language, evaluated per record of the table):',
            '- conditions: comparisons (=, <>, <, <=, >, >=), and, or, parentheses, isblank(field), a yes/no field alone;',
            '- left a field of the table, a path over relation fields (course.teacher.user) or a system column, right a',
            '  fixed value or user() (the person signed in); person fields only with user(), e.g. responsible = user();',
            '- exists(child_table, condition[, relation_field]): there is a child record with the condition;',
            '- master(relation_field): the same rows as the role sees in the table the relation points to;',
            '- at most '.RowFilterAnalyzer::MAX_DEPTH.' levels. "view" limits what the role sees; "change" limits what it may',
            '  change and delete and needs create, update or delete on the table. Without row access the role sees all records.',
            '',
            'Rules:',
            '1. Propose only what the person asks for. When the person asks in general which roles the app needs, suggest',
            '   roles (from the business concept and the tables) with ask_user and let the person choose; change nothing before.',
            '2. Role names are short, unique in the whole installation (also not the name of an existing role) and in the',
            '   language of the person. A role needs at least one right; give only the rights the role needs.',
            '3. At most '.RolesStep::MAX_ITEMS.' roles per proposal. New roles have no members; say that the person assigns',
            '   them in the member list of the app.',
            '4. When design_check reports no problems, call propose_design, then answer in two or three sentences what the',
            '   roles may do and that the button "'.$button.'" on the page creates them. Name the button exactly so.',
            "Answer in {$language}. Use short Markdown, no HTML, no tables.",
        ]);
    }

    protected function stepKnowledge(App $app, AgentContext $context): string
    {
        $user = $context->user;
        $tables = RolesStep::tables($app)->map(static fn ($table): array => [
            'name' => $table->name,
            'label' => $table->getTranslation('label', app()->getLocale()),
            'actions' => $table->app_id === $app->id ? DataPermissions::ACTIONS : ['view'],
        ])->values()->all();
        $definition = app(AppDefinition::class)->build($app, ['roles'], $user);

        return implode("\n\n", [
            'Existing roles of the app (JSON; not to be changed here):'."\n".json_encode(self::roles($app), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Tables a role can get rights on (JSON; tables of other apps only "view"):'."\n".json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Business rights (JSON, name → label):'."\n".json_encode(RolesStep::functional($app, $user), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Menu entries a role can hide (paths):'."\n".json_encode(RolesStep::hideableMenus($definition), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    protected function draftText(array $items): string
    {
        if ($items === []) {
            return 'The draft has no roles yet.';
        }

        return 'Roles in the draft now (JSON):'."\n".json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return list<array{name: string, members: int, permissions: list<string>}> Rollen der App ohne Personen, nur gezählt */
    public static function roles(App $app): array
    {
        return Role::query()->where('app_id', $app->id)->with('permissions')->withCount('users')->orderBy('name')->get()
            ->map(static fn (Role $role): array => [
                'name' => (string) $role->name,
                'members' => (int) $role->users_count,
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            ])->values()->all();
    }
}
