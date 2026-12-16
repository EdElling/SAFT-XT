<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Filament\Pages\AutomationPage;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\Menu;
use App\Navigation\SystemMenus;
use Illuminate\Database\Seeder;

/**
 * Systemmenüs (Architekturentscheidung Nr. 36): Einträge mit Kennung (system_key), ohne gespeicherte Texte – die
 * Texte stehen in lang/<sprache>/menus.php unter `system`. Ein erneuter Lauf setzt eigene Bezeichnungen der
 * Systemmenüs zurück (wie bisher auf den Standard).
 */
class MenuSeeder extends Seeder
{
    public const string REPORTS_ROUTE = 'filament.admin.resources.reports.index';

    /** @deprecated Nur noch für Migration 000041 (Nr. 16: alte Migrationen bleiben unverändert); Texte stehen in lang/. */
    public const array REPORTS_LABEL = ['de' => 'Auswertungen', 'en' => 'Reports', 'fr' => 'Rapports', 'it' => 'Report'];

    public const string DOCUMENTATION_ROUTE = 'filament.admin.pages.documentation';

    /** @deprecated Nur noch für Migration 000048 (Nr. 16); Texte stehen in lang/. */
    public const array DOCUMENTATION_LABEL = ['de' => 'Dokumentation', 'en' => 'Documentation', 'fr' => 'Documentation', 'it' => 'Documentazione'];

    /**
     * Administration in vier Untermenüs (B-066), je Eintrag die Seite (Route) als Erkennung, Texte über die Kennung.
     *
     * @var array<string, array{key: string, icon: string, sort_order: int, children: list<array<string, mixed>>}>
     */
    public const array ADMIN_SUBMENUS = [
        'access' => [
            'key' => 'admin.access',
            'icon' => 'heroicon-o-user-group', 'sort_order' => 10,
            'children' => [
                ['system_key' => 'admin.access.users', 'route' => 'filament.admin.resources.users.index', 'icon' => 'heroicon-o-users', 'permission_name' => 'users.view', 'sort_order' => 10],
                ['system_key' => 'admin.access.roles', 'route' => 'filament.admin.resources.roles.index', 'icon' => 'heroicon-o-shield-check', 'permission_name' => 'roles.view', 'sort_order' => 20],
                ['system_key' => 'admin.access.profiles', 'route' => 'filament.admin.resources.profiles.index', 'icon' => 'heroicon-o-identification', 'permission_name' => 'roles.view', 'sort_order' => 25],
                ['system_key' => 'admin.access.authentication', 'route' => 'filament.admin.pages.auth-settings', 'icon' => 'heroicon-o-lock-closed', 'permission_name' => 'settings.auth.view', 'sort_order' => 30],
                ['system_key' => 'admin.access.identity_providers', 'route' => 'filament.admin.resources.identity-providers.index', 'icon' => 'heroicon-o-finger-print', 'permission_name' => 'identity_providers.view', 'sort_order' => 40],
            ],
        ],
        'database' => [
            'key' => 'admin.database',
            'icon' => 'heroicon-o-circle-stack', 'sort_order' => 20,
            'children' => [
                ['system_key' => 'admin.database.table_designer', 'route' => 'filament.admin.resources.table-designer.index', 'icon' => 'heroicon-o-table-cells', 'permission_name' => 'custom_tables.view', 'sort_order' => 10],
                ['system_key' => 'admin.database.report_links', 'route' => 'filament.admin.resources.report-links.index', 'icon' => 'heroicon-o-arrows-right-left', 'permission_name' => 'report_links.view', 'sort_order' => 20],
                ['system_key' => 'admin.database.connections', 'route' => 'filament.admin.resources.database-connections.index', 'icon' => 'heroicon-o-server-stack', 'permission_name' => 'database_connections.view', 'sort_order' => 30],
                ['system_key' => 'admin.database.table_connector', 'route' => 'filament.admin.resources.table-connector.index', 'icon' => 'heroicon-o-link', 'permission_name' => 'table_connector.view', 'sort_order' => 40],
            ],
        ],
        'application' => [
            'key' => 'admin.application',
            'icon' => 'heroicon-o-squares-2x2', 'sort_order' => 30,
            'children' => [
                ['system_key' => 'admin.application.apps', 'route' => 'filament.admin.resources.apps.index', 'icon' => 'heroicon-o-squares-2x2', 'permission_name' => 'apps.view', 'sort_order' => 5],
                ['system_key' => 'admin.application.menus', 'route' => 'filament.admin.resources.menus.index', 'icon' => 'heroicon-o-bars-3', 'permission_name' => 'menus.view', 'sort_order' => 10],
                ['system_key' => 'admin.application.settings', 'route' => 'filament.admin.pages.app-settings', 'icon' => 'heroicon-o-adjustments-horizontal', 'permission_name' => 'settings.app.view', 'sort_order' => 20],
                ['system_key' => 'admin.application.letterhead', 'route' => 'filament.admin.pages.document-settings', 'icon' => 'heroicon-o-document-text', 'permission_name' => 'documents.manage', 'sort_order' => 25],
                ['system_key' => 'admin.application.document_templates', 'route' => 'filament.admin.resources.document-templates.index', 'icon' => 'heroicon-o-document-duplicate', 'permission_name' => 'documents.manage', 'sort_order' => 26],
                ['system_key' => 'admin.application.plugins', 'route' => 'filament.admin.pages.plugins', 'icon' => 'heroicon-o-puzzle-piece', 'permission_name' => 'plugins.view', 'sort_order' => 30],
            ],
        ],
        'operations' => [
            'key' => 'admin.operations',
            'icon' => 'heroicon-o-wrench-screwdriver', 'sort_order' => 40,
            'children' => [
                ['system_key' => 'admin.operations.tasks', 'route' => 'filament.admin.resources.scheduled-tasks.index', 'icon' => 'heroicon-o-calendar-days', 'permission_name' => 'tasks.view', 'sort_order' => 10],
                ['system_key' => 'admin.operations.work', 'route' => 'filament.admin.resources.work-items.index', 'icon' => 'heroicon-o-queue-list', 'permission_name' => 'work.view_any', 'sort_order' => 15],
                ['system_key' => 'admin.operations.activity_log', 'route' => 'filament.admin.resources.activity-log.index', 'icon' => 'heroicon-o-clock', 'permission_name' => 'activity_log.view', 'sort_order' => 20],
                ['system_key' => 'admin.operations.system_log', 'route' => 'filament.admin.pages.system-log', 'icon' => 'heroicon-o-document-text', 'permission_name' => 'system_log.view', 'sort_order' => 30],
            ],
        ],
    ];

    /**
     * Automatisierung (B-142 P1a.2, PROCESSES.md §12): Hauptpunkt zwischen Auswertungen und Administration, weil auch
     * Personen, die Läufe nur starten, ihn sehen. Ohne Recht am Eintrag; sichtbar, wenn die Resource es erlaubt.
     *
     * @var list<array<string, mixed>>
     */
    public const array AUTOMATION_ENTRIES = [
        ['system_key' => 'automation.overview', 'route' => AutomationPage::ROUTE, 'icon' => 'heroicon-o-squares-2x2', 'permission_name' => null, 'sort_order' => 1],
        ['system_key' => 'automation.rules', 'route' => RuleResource::INDEX_ROUTE, 'icon' => 'heroicon-o-bolt', 'permission_name' => null, 'sort_order' => 5],
        ['system_key' => 'automation.runs', 'route' => ProcessDefinitionResource::INDEX_ROUTE, 'icon' => 'heroicon-o-play-circle', 'permission_name' => null, 'sort_order' => 10],
        ['system_key' => 'automation.processes', 'route' => ProcessResource::INDEX_ROUTE, 'icon' => 'heroicon-o-arrow-path-rounded-square', 'permission_name' => null, 'sort_order' => 15],
        ['system_key' => 'automation.monitoring', 'route' => ProcessInstanceResource::INDEX_ROUTE, 'icon' => 'heroicon-o-eye', 'permission_name' => null, 'sort_order' => 20],
    ];

    /**
     * Alle Kennungen, die der Seeder vergibt (für den Test der Sprachdateien).
     *
     * @return list<string>
     */
    public static function systemKeys(): array
    {
        $keys = [SystemMenus::DASHBOARD, SystemMenus::MY_TASKS, SystemMenus::DOCUMENTATION, SystemMenus::REPORTS, SystemMenus::ADMIN, SystemMenus::AUTOMATION];

        foreach (self::AUTOMATION_ENTRIES as $entry) {
            $keys[] = (string) $entry['system_key'];
        }

        foreach (self::ADMIN_SUBMENUS as $submenu) {
            $keys[] = $submenu['key'];

            foreach ($submenu['children'] as $child) {
                $keys[] = (string) $child['system_key'];
            }
        }

        return $keys;
    }

    public function run(): void
    {
        Menu::asSystemMenus($this->seedSystemMenus(...));
    }

    private function seedSystemMenus(): void
    {
        // Einträge über ihre Seite erkennen, Gruppen über die Kennung; Texte kommen aus lang/.
        Menu::updateOrCreate(
            ['parent_id' => null, 'route' => 'filament.admin.pages.dashboard'],
            ['system_key' => SystemMenus::DASHBOARD, 'label' => null, 'icon' => 'heroicon-o-home', 'sort_order' => 0, 'is_active' => true],
        );

        // Meine Aufgaben (B-142 P3.3, Migration 157): für alle, gleich nach dem Dashboard.
        Menu::updateOrCreate(
            ['parent_id' => null, 'route' => MyTaskResource::INDEX_ROUTE],
            ['system_key' => SystemMenus::MY_TASKS, 'label' => null, 'icon' => 'heroicon-o-inbox-stack', 'sort_order' => 5, 'is_active' => true],
        );

        // Dokumentation (Online-Hilfe): für alle, direkt unter dem Dashboard.
        Menu::updateOrCreate(
            ['parent_id' => null, 'route' => self::DOCUMENTATION_ROUTE],
            ['system_key' => SystemMenus::DOCUMENTATION, 'label' => null, 'icon' => 'heroicon-o-book-open', 'sort_order' => 10, 'is_active' => true],
        );

        // Auswertungen: eigener Hauptpunkt zwischen den Datengruppen und der Administration.
        Menu::updateOrCreate(
            ['parent_id' => null, 'route' => self::REPORTS_ROUTE],
            ['system_key' => SystemMenus::REPORTS, 'label' => null, 'icon' => 'heroicon-o-presentation-chart-bar', 'permission_name' => 'reports.view', 'sort_order' => 800, 'is_active' => true],
        );

        // Automatisierung (Migration 123): Gruppe ohne Icon, Einträge über ihre Seite erkannt.
        $automation = Menu::query()->whereNull('parent_id')->whereNull('route')->where('system_key', SystemMenus::AUTOMATION)->first() ?? new Menu;
        $automation->fill(['system_key' => SystemMenus::AUTOMATION, 'label' => null, 'icon' => null, 'route' => null, 'url' => null, 'sort_order' => 850, 'is_active' => true])->save();

        foreach (self::AUTOMATION_ENTRIES as $entry) {
            $existing = Menu::query()->where('route', $entry['route'])->first();
            ($existing ?? new Menu)->fill([...$entry, 'parent_id' => $automation->id, 'label' => null, 'is_active' => $existing->is_active ?? true])->save();
        }

        // Gruppe ohne Icon: Filament erlaubt Icons nur an Gruppe ODER Einträgen.
        $admin = Menu::query()->whereNull('parent_id')->whereNull('route')->where('system_key', SystemMenus::ADMIN)->first() ?? new Menu;
        $admin->fill(['system_key' => SystemMenus::ADMIN, 'label' => null, 'icon' => null, 'route' => null, 'url' => null, 'sort_order' => 900, 'is_active' => true])->save();

        self::arrangeAdministration($admin, refresh: true);
    }

    /**
     * Administration in ihre Untermenüs gliedern (Seeder und Migration 000069). Einträge, die noch direkt in der
     * Administration oder schon im Untermenü liegen, kommen ins Untermenü; anderswohin verschobene bleiben, wo sie sind.
     * $refresh = Seeder: Kennung, Icon und Recht der Einträge setzen, eigene Bezeichnungen zurücksetzen, fehlende anlegen.
     * Ohne (Migration) werden vorhandene nur umgehängt – angepasste Bezeichnungen bleiben, gelöschte Einträge kommen
     * nicht zurück.
     */
    public static function arrangeAdministration(Menu $admin, bool $refresh): void
    {
        foreach (self::ADMIN_SUBMENUS as $submenu) {
            $parent = Menu::query()->where('parent_id', $admin->id)->whereNull('route')->whereNull('url')->where('system_key', $submenu['key'])->first() ?? new Menu;
            $values = $refresh || ! $parent->exists ? ['label' => null] : [];
            $parent->fill([...$values, 'parent_id' => $admin->id, 'system_key' => $submenu['key'], 'icon' => $submenu['icon'], 'route' => null, 'url' => null, 'sort_order' => $submenu['sort_order'], 'is_active' => true])->save();

            foreach ($submenu['children'] as $child) {
                $existing = Menu::query()->where('route', $child['route'])->whereIn('parent_id', [$admin->id, $parent->id])->first();

                if ($existing === null && ($refresh === false || Menu::query()->where('route', $child['route'])->exists())) {
                    continue;
                }

                $values = $refresh ? [...$child, 'label' => null, 'is_active' => $existing?->is_active ?? true] : ['system_key' => $child['system_key'], 'sort_order' => $child['sort_order']];
                ($existing ?? new Menu)->fill([...$values, 'parent_id' => $parent->id])->save();
            }
        }
    }
}
