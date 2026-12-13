<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\GrantablePermissions;
use App\Apps\PluginApps;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterKeys;
use App\DynamicData\RowAccess\RowFilterSummary;
use App\DynamicData\RowAccess\RowFilterTree;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Plugins\PluginRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/**
 * Schritt „Rollen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 3, Nr. 71): neue Rollen der App mit Rechten je Tabelle,
 * Fachrechten, ausgeblendeten Menüs und Zeilenrechten. Nur neue Rollen und nie Mitglieder: vorhandene Rollen ändert das
 * Rollenformular, Personen weist die Mitgliederverwaltung zu.
 *
 * Ein Eintrag des Entwurfs ist `{name, tables: {tabelle: [aktion, …]}, permissions: [recht, …], hidden_menus: [pfad, …],
 * row_access: [{table, view, change}]}`. Funktionsrechte nur aus der Positivliste der Fachrechte (FUNCTIONAL, Rechte je
 * Lauf und Rechte von Plugins der App); alles geht zusätzlich durch GrantablePermissions – beim Prüfen und beim Anwenden.
 */
final readonly class RolesStep implements DesignStep
{
    public const string KEY = 'roles';

    /** Höchstens so viele Rollen je Vorschlag. */
    public const int MAX_ITEMS = 5;

    /** Fachrechte, die der Assistent vergeben darf; Rechte zum Gestalten und Verwalten bleiben dem Rollenformular. */
    public const array FUNCTIONAL = [
        'reports.view',
        'report_links.view',
        'documents.generate',
        'documents.send',
        'mail.send',
        'processes.own',
        'widgets.reports',
        'help.assistant',
        'assistant.data',
    ];

    /** Aktionen, für die die Bedingung *ändern* gilt (wie RowRestrictionFields). */
    private const array CHANGING = ['create', 'update', 'delete'];

    public function __construct(
        private RowFilterAnalyzer $analyzer,
        private PluginRegistry $plugins,
        private PluginApps $pluginApps,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function permission(): string
    {
        return 'roles.create';
    }

    public function merge(array $definition, array $items, App $app, User $user): array
    {
        if ($items === []) {
            return ['definition' => $definition, 'problems' => [__('app_design.roles.errors.empty')]];
        }

        $problems = [];

        if (count($items) > self::MAX_ITEMS) {
            $problems[] = __('app_design.roles.errors.too_many', ['max' => self::MAX_ITEMS]);
        }

        $tables = self::tables($app);
        $grantable = self::functional($app, $user);
        $hideable = self::hideableMenus($definition);
        $central = GrantablePermissions::isCentral($user, 'create');
        $seen = [];
        $taken = Role::query()->pluck('name')->map(static fn (mixed $n): string => mb_strtolower((string) $n))->flip()->all();

        app(CustomTableLookup::class)->forget();

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $label = $name === '' ? '?' : $name;

            if ($name === '' || mb_strlen($name) > 100) {
                $problems[] = __('app_design.roles.errors.name', ['role' => $label]);

                continue;
            }

            if (isset($seen[mb_strtolower($name)]) || isset($taken[mb_strtolower($name)])) {
                $problems[] = __('app_design.roles.errors.name_taken', ['role' => $name]);

                continue;
            }

            $seen[mb_strtolower($name)] = true;
            $permissions = [];
            $granted = [];

            foreach ((array) ($item['tables'] ?? []) as $tableName => $actions) {
                $table = $tables->get((string) $tableName);

                if ($table === null) {
                    $problems[] = __('app_design.roles.errors.table', ['role' => $name, 'table' => (string) $tableName]);

                    continue;
                }

                foreach (array_unique(array_map(strval(...), (array) $actions)) as $action) {
                    if (! in_array($action, DataPermissions::ACTIONS, true)) {
                        $problems[] = __('app_design.roles.errors.action', ['role' => $name, 'action' => $action]);

                        continue;
                    }

                    if ($table->app_id !== $app->id && $action !== 'view') {
                        $problems[] = __('app_design.roles.errors.shared', ['role' => $name, 'table' => $table->name]);

                        continue;
                    }

                    $permissions[] = DataPermissions::name($table->name, $action);
                    $granted[$table->name][] = $action;

                    if ($table->app_id !== $app->id) {
                        $definition = self::requireTable($definition, $table);
                    }
                }
            }

            foreach (array_unique(array_map(strval(...), (array) ($item['permissions'] ?? []))) as $permission) {
                if (! isset($grantable[$permission])) {
                    $problems[] = __('app_design.roles.errors.permission', ['role' => $name, 'permission' => $permission]);

                    continue;
                }

                $permissions[] = $permission;
            }

            if ($permissions === []) {
                $problems[] = __('app_design.roles.errors.no_rights', ['role' => $name]);

                continue;
            }

            // Zweite Sicherung: was die Person dieser Rolle geben darf (Nr. 60), wie im Rollenformular.
            if (count(GrantablePermissions::filter($permissions, $app->id, $central)) !== count($permissions)) {
                $problems[] = __('app_design.roles.errors.not_grantable', ['role' => $name]);

                continue;
            }

            $hidden = [];

            foreach (array_unique(array_map(strval(...), (array) ($item['hidden_menus'] ?? []))) as $path) {
                if (! in_array($path, $hideable, true)) {
                    $problems[] = __('app_design.roles.errors.menu', ['role' => $name, 'menu' => $path]);

                    continue;
                }

                $hidden[] = $path;
            }

            $rowAccess = [];

            foreach ((array) ($item['row_access'] ?? []) as $restriction) {
                $restriction = (array) $restriction;
                $table = $tables->get((string) ($restriction['table'] ?? ''));

                if ($table === null || $table->app_id !== $app->id || ! isset($granted[$table->name])) {
                    $problems[] = __('app_design.roles.errors.row_table', ['role' => $name, 'table' => (string) ($restriction['table'] ?? '?')]);

                    continue;
                }

                $entry = ['table' => (string) $table->uuid];

                foreach (['view' => 'formula', 'change' => 'change_formula'] as $kind => $text) {
                    $formula = trim((string) ($restriction[$kind] ?? ''));

                    if ($formula === '') {
                        continue;
                    }

                    if ($kind === 'change' && array_intersect($granted[$table->name], self::CHANGING) === []) {
                        $problems[] = __('app_design.roles.errors.change_without_right', ['role' => $name, 'table' => $table->name]);

                        continue;
                    }

                    try {
                        $tree = $this->analyzer->compile($formula, $table);
                    } catch (FormulaException $e) {
                        $problems[] = __('app_design.roles.errors.formula', ['role' => $name, 'table' => $table->name, 'message' => $e->getMessage()]);

                        continue;
                    }

                    $entry[$kind] = RowFilterKeys::toKeys($tree);
                    $entry[$text] = RowFilterTree::print($tree);
                }

                if (count($entry) > 1) {
                    $rowAccess[] = $entry;
                }
            }

            $definition['roles'][] = [
                'key' => (string) Str::uuid(),
                'name' => $name,
                'permissions' => array_values(array_unique($permissions)),
                'hidden_menus' => $hidden,
                ...($rowAccess === [] ? [] : ['row_access' => $rowAccess]),
            ];
        }

        return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
    }

    /**
     * Leserecht auf eine freigegebene Tabelle einer anderen App: Die Definition nennt sie unter `requires` (wie
     * AppDefinition::requires()), sonst lehnt die Prüfung der Definition das Recht ab.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private static function requireTable(array $definition, CustomTable $table): array
    {
        $owner = App::query()->find($table->app_id);
        $key = (string) $owner?->uuid;
        $requires = (array) ($definition['requires'] ?? []);
        $index = collect($requires)->search(static fn (array $entry): bool => ($entry['app']['key'] ?? null) === $key);

        if ($index === false) {
            $requires[] = ['app' => [
                'key' => $key,
                'name' => $owner?->getTranslations('name') ?? [],
                'prefix' => $owner?->prefix,
                'interface_version' => (int) ($owner === null ? 1 : $owner->interface_version),
            ], 'tables' => []];
            $index = array_key_last($requires);
        }

        if (! in_array($table->name, array_column($requires[$index]['tables'], 'name'), true)) {
            $requires[$index]['tables'][] = ['key' => (string) $table->uuid, 'name' => $table->name, 'fields' => []];
        }

        $definition['requires'] = $requires;

        return $definition;
    }

    public function allows(ChangeStep $step): bool
    {
        return $step->kind === 'role' && $step->action === ChangeStep::CREATE;
    }

    /**
     * Beim Anwenden noch einmal (Nr. 60): Jedes Recht jeder neuen Rolle muss die Person in dieser App vergeben dürfen.
     *
     * @throws BusinessRuleException
     */
    public function authorize(ChangePlan $plan, App $app, User $user): void
    {
        $central = GrantablePermissions::isCentral($user, 'create');

        foreach ($plan->steps as $step) {
            if ($step->kind !== 'role') {
                continue;
            }

            $permissions = array_map(strval(...), (array) ($step->target['permissions'] ?? []));

            if (count(GrantablePermissions::filter($permissions, $app->id, $central)) !== count($permissions)) {
                throw new BusinessRuleException(__('app_design.roles.errors.not_grantable', ['role' => $step->label]));
            }
        }
    }

    public function summary(array $items): string
    {
        return trans_choice('app_design.lines.roles', count($items), ['count' => count($items)]);
    }

    /**
     * Tabellen, auf die eine Rolle der App Rechte bekommen kann: eigene aktive Tabellen, freigegebene anderer Apps.
     *
     * @return Collection<string, CustomTable>
     */
    public static function tables(App $app): Collection
    {
        return CustomTable::query()
            ->where('is_active', true)
            ->where(static fn ($q) => $q->where('app_id', $app->id)->orWhere(static fn ($q) => $q->where('is_shared', true)->whereNotNull('app_id')))
            ->with('fields')
            ->orderBy('name')
            ->get()
            ->keyBy('name');
    }

    /**
     * Fachrechte, die die Person einer Rolle dieser App geben darf, mit Bezeichnung.
     *
     * @return array<string, string>
     */
    public static function functional(App $app, User $user): array
    {
        $step = app(self::class);
        $runs = ProcessDefinition::query()->runs()->where('app_id', $app->id)->pluck('key')
            ->map(static fn (mixed $key): string => ProcessDefinition::RUN_PERMISSION_PREFIX.$key)->all();
        $plugins = array_values(array_filter($step->plugins->permissionNames(), static function (string $permission) use ($step, $app): bool {
            $plugin = $step->plugins->forPermission($permission);

            return $plugin !== null && $step->pluginApps->appIdFor($plugin) === $app->id;
        }));

        $candidates = Permission::query()->where('guard_name', 'web')
            ->whereIn('name', [...self::FUNCTIONAL, ...$runs, ...$plugins])->pluck('name')->all();
        $allowed = GrantablePermissions::filter($candidates, $app->id, GrantablePermissions::isCentral($user, 'create'));
        sort($allowed);

        return array_combine($allowed, array_map(RoleForm::label(...), $allowed));
    }

    /**
     * Pfade der Menüeinträge der App, die eine Rolle ausblenden kann: Einträge mit eigenem Ziel, keine Gruppen.
     *
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    public static function hideableMenus(array $definition): array
    {
        return array_values(array_map(
            static fn (array $menu): string => (string) $menu['path'],
            array_filter((array) ($definition['menus'] ?? []), static fn (array $menu): bool => (($menu['target'] ?? [])['type'] ?? 'group') !== 'group'),
        ));
    }

    /**
     * Rollen des Entwurfs für die Vorschau der Seite: Tabellen mit Aktionen, Fachrechte, ausgeblendete Menüs und
     * Zeilenrechte als Satz (oder als Formel, wenn sie nicht gilt).
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{name: string, tables: list<array{label: string, actions: list<string>}>, permissions: list<string>, hidden: list<string>, row_access: list<string>}>
     */
    public static function preview(array $items, App $app): array
    {
        $tables = self::tables($app);
        $analyzer = app(RowFilterAnalyzer::class);
        $summary = app(RowFilterSummary::class);

        return array_map(static function (array $item) use ($tables, $analyzer, $summary): array {
            $rows = [];

            foreach ((array) ($item['tables'] ?? []) as $name => $actions) {
                $table = $tables->get((string) $name);
                $rows[] = ['label' => $table === null ? (string) $name : (string) $table->label, 'actions' => array_values(array_intersect(DataPermissions::ACTIONS, (array) $actions))];
            }

            $sentences = [];

            foreach ((array) ($item['row_access'] ?? []) as $restriction) {
                $restriction = (array) $restriction;
                $table = $tables->get((string) ($restriction['table'] ?? ''));

                foreach (['view', 'change'] as $kind) {
                    $formula = trim((string) ($restriction[$kind] ?? ''));

                    if ($formula === '') {
                        continue;
                    }

                    try {
                        $tree = $table === null ? null : $analyzer->compile($formula, $table);
                    } catch (FormulaException) {
                        $tree = null;
                    }

                    $sentences[] = match (true) {
                        $table === null => (string) ($restriction['table'] ?? '').': '.$formula,
                        $tree === null => (string) $table->label.': '.$formula,
                        $kind === 'view' => $summary->sentence($table, $tree),
                        default => (string) $table->label.': '.__('row_access.form.summary_change', ['condition' => $summary->condition($tree)]),
                    };
                }
            }

            return [
                'name' => (string) ($item['name'] ?? ''),
                'tables' => $rows,
                'permissions' => array_map(RoleForm::label(...), array_map(strval(...), (array) ($item['permissions'] ?? []))),
                'hidden' => array_map(strval(...), (array) ($item['hidden_menus'] ?? [])),
                'row_access' => $sentences,
            ];
        }, $items);
    }
}
