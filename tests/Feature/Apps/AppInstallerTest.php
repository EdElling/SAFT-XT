<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\AppDefinitionValidator;
use App\Apps\Definition\AppInstaller;
use App\Apps\Definition\SaftMinimum;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataMenu;
use App\DynamicData\Numbering\NumberCondition;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterTree;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AppManual;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\Report;
use App\Models\ReportLink;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Navigation\SystemMenus;
use App\Reports\DefinitionResolver;
use Illuminate\Support\Str;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** App installieren, auch als Kopie (B-107, Etappe 4b). */
class AppInstallerTest extends DynamicDataTestCase
{
    private App $sales;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->sales = self::ensureTestApp();
        $this->sales->update(['name' => ['de' => 'Verkauf'], 'prefix' => 'vk', 'version' => '1.0', 'sort_order' => 1]);

        $service = $this->service();
        $customers = $service->createTable(['app_id' => $this->sales->id, 'name' => 'vk_kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
        ]);
        $orders = $service->createTable(['app_id' => $this->sales->id, 'name' => 'vk_bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer', 'validation_rules' => ['max' => 3]],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'vk_kunden', 'display_fields' => ['firma']]],
        ]);
        // „Zählen je“ braucht die Verknüpfung – beim Installieren erst nach ihr anlegen.
        $service->addField($orders->refresh(), ['name' => 'position', 'label' => 'Position', 'type' => 'integer', 'options' => ['suggest_next' => true, 'suggest_scope' => 'kunde_id']]);
        $service->addField($customers->refresh(), ['name' => 'stueck', 'label' => 'Stück', 'type' => 'computed', 'options' => ['formula' => 'sum(vk_bestellungen.menge)', 'result' => 'integer']]);

        $group = Menu::create(['app_id' => $this->sales->id, 'label' => ['de' => 'Verkauf'], 'sort_order' => 10]);
        app(DataMenu::class)->create($customers, $group->id);
        app(DataMenu::class)->create($orders, $group->id);
        $report = Report::query()->create(['name' => 'Umsatz', 'owner_id' => $this->admin->id, 'is_shared' => true, 'definition' => ['base' => $orders->id, 'fields' => [['key' => 'f1', 'path' => [$this->fieldId('vk_bestellungen', 'kunde_id')], 'field' => $this->fieldId('vk_kunden', 'firma')]]]]);
        Menu::create(['parent_id' => $group->id, 'label' => ['de' => 'Umsatz'], 'route' => 'filament.admin.resources.reports.view', 'route_parameters' => ['record' => (string) $report->id], 'sort_order' => 90]);
        Menu::create(['parent_id' => $group->id, 'system_key' => SystemMenus::REPORTS, 'label' => ['en' => 'Statistics'], 'sort_order' => 95]);
        ReportLink::query()->create(['label' => ['de' => 'Zur Firma'], 'source_table_id' => $orders->id, 'source_field_id' => $this->fieldId('vk_bestellungen', 'nummer'), 'target_table_id' => $customers->id, 'target_field_id' => $this->fieldId('vk_kunden', 'firma')]);

        $role = Role::query()->create(['name' => 'vertrieb', 'guard_name' => 'web', 'app_id' => $this->sales->id]);
        $role->givePermissionTo(['reports.view', 'data.vk_kunden.view', 'data.vk_bestellungen.view']);
        $role->hiddenMenus()->attach(Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'vk_bestellungen')->value('id'));
        ScheduledTask::query()->create(['name' => 'Aufräumen', 'type' => 'task_runs_prune', 'app_id' => $this->sales->id, 'frequency' => 'daily', 'parameters' => []]);
        AppManual::query()->create(['app_id' => $this->sales->id, 'locale' => 'de', 'content' => "# Verkauf\n"]);
    }

    private function installer(): AppInstaller
    {
        return app(AppInstaller::class);
    }

    /** @return array<string, mixed> */
    private function definition(): array
    {
        return app(AppDefinition::class)->build($this->sales, AppDefinition::PARTS, $this->admin);
    }

    /** Die App samt Inhalt abbauen (wie in einer leeren Zielinstallation). */
    private function wipe(): void
    {
        $this->sales->scheduledTasks()->delete();
        $this->sales->reports()->get()->each->delete();
        $this->sales->reportLinks()->get()->each->delete();
        Menu::query()->where('app_id', $this->sales->id)->whereNotNull('route')->get()->each->delete();
        Menu::query()->where('app_id', $this->sales->id)->get()->each->delete();
        $this->sales->roles()->get()->each->delete();
        $tables = $this->sales->customTables()->get();
        $tables->each(fn (CustomTable $t) => $t->update(['is_active' => false]));
        $this->service()->dropTables($tables->each->refresh());
        $this->sales->manuals()->delete();
        $this->sales->delete();
    }

    public function test_languages_unknown_to_this_installation_survive_export_and_install(): void
    {
        // Spanisch kennt diese Installation nicht (I18N.md 8.2): exportiert, installiert, nichts geht verloren.
        $this->sales->update(['name' => ['de' => 'Verkauf', 'es' => 'Ventas']]);
        $customers = CustomTable::query()->where('name', 'vk_kunden')->sole();
        $this->service()->updateTable($customers, ['label' => ['de' => 'Kunden', 'es' => 'Clientes']]);
        $this->service()->updateField($customers->fields()->where('name', 'firma')->sole(), ['label' => ['de' => 'Firma', 'es' => 'Empresa']]);

        $definition = $this->definition();
        $this->assertSame('Ventas', $definition['app']['name']['es']);
        $this->assertSame('de', $definition['app']['source_locale'], 'Sprache, in der die App geschrieben wurde.');
        $this->wipe();

        $this->assertSame([], $this->installer()->analyze($definition)->blockers);
        $app = $this->installer()->install($definition, null, $this->admin);

        $this->assertSame('Ventas', $app->getTranslation('name', 'es', false));
        $customers = CustomTable::query()->where('name', 'vk_kunden')->sole();
        $this->assertSame('Clientes', $customers->getTranslation('label', 'es', false));
        $this->assertSame('Empresa', $customers->fields()->where('name', 'firma')->sole()->getTranslation('label', 'es', false));
    }

    public function test_installs_a_definition_with_its_stable_keys_as_a_deactivated_app(): void
    {
        $definition = $this->definition();
        $this->wipe();

        $analysis = $this->installer()->analyze($definition);
        $this->assertSame([], $analysis->blockers);
        $this->assertSame(['tables' => 2, 'fields' => 6, 'external_tables' => 0, 'report_links' => 1, 'reports' => 1, 'menus' => 5, 'roles' => 1, 'tasks' => 1, 'documents' => 0, 'automations' => 0, 'manuals' => 1], $analysis->counts);

        $app = $this->installer()->install($definition, null, $this->admin);

        $this->assertFalse($app->is_active, 'Zuerst deaktiviert.');
        $this->assertSame($definition['app']['key'], $app->uuid);
        $this->assertSame(['vk', '1.0'], [$app->prefix, $app->version]);
        $orders = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->assertSame([$definition['tables'][0]['key'], $app->id], [$orders->uuid, $orders->app_id]);
        $this->assertSame(collect($definition['tables'][0]['fields'])->pluck('key', 'name')->sort()->all(), $orders->fields->pluck('uuid', 'name')->sort()->all());
        $this->assertEquals(['max' => 3], $orders->fields->firstWhere('name', 'menge')->validation_rules);
        $this->assertSame('sum(vk_bestellungen.menge)', CustomField::query()->where('name', 'stueck')->sole()->optionsArray()['formula']);
        $this->assertSame('kunde_id', $orders->fields->firstWhere('name', 'position')->optionsArray()['suggest_scope']);

        $report = Report::query()->sole();
        $this->assertSame([$orders->id, $app->id, $this->admin->id], [(int) $report->definition['base'], $report->app_id, $report->owner_id]);
        $menu = Menu::query()->where('route', 'filament.admin.resources.reports.view')->sole();
        $this->assertSame((string) $report->id, $menu->route_parameters['record']);
        // Systemgruppe (E2): Kennung übernommen, von den mitgegebenen Texten bleibt nur die Abweichung vom Text aus lang/.
        $reports = Menu::query()->where('app_id', $app->id)->where('system_key', SystemMenus::REPORTS)->sole();
        $this->assertSame([['en' => 'Statistics'], 'Auswertungen', 'Statistics'], [$reports->getTranslations('label'), $reports->getTranslation('label', 'de'), $reports->getTranslation('label', 'en')]);
        $this->assertSame($app->id, ReportLink::query()->sole()->app_id);

        $role = Role::findByName('vertrieb');
        $this->assertSame($app->id, $role->app_id);
        $this->assertEqualsCanonicalizing(['reports.view', 'data.vk_kunden.view', 'data.vk_bestellungen.view'], $role->permissions->pluck('name')->all());
        $this->assertSame(['vk_bestellungen'], $role->hiddenMenus->map(fn (Menu $m): string => $m->route_parameters['table'])->all());
        $this->assertSame('Aufräumen', ScheduledTask::query()->where('app_id', $app->id)->sole()->name);
        $this->assertSame("# Verkauf\n", AppManual::query()->where('app_id', $app->id)->sole()->content);

        $baseline = $app->baseline();
        $this->assertSame([AppBaseline::INSTALLED, '1.0', $this->admin->id], [$baseline->kind, $baseline->version, $baseline->installed_by]);
        $this->assertSame($definition['app']['key'], $baseline->definition['app']['key']);

        // Ein zweites Mal: abgelehnt, mit Hinweis auf die Kopie.
        $blockers = $this->installer()->analyze($definition)->blockers;
        $this->assertContains(__('apps.install.errors.installed', ['app' => 'Verkauf']), $blockers);
        $this->assertContains(__('apps.install.errors.table_exists', ['table' => 'vk_kunden', 'app' => 'Verkauf']), $blockers);
    }

    public function test_row_restrictions_are_installed_with_the_role_and_checked_against_the_new_tables(): void
    {
        $role = Role::findByName('vertrieb');
        $orders = app(CustomTableLookup::class)->byName('vk_bestellungen');
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $orders->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('menge > 1 and kunde_id.created_by = user()', $orders), 'change_filter' => app(RowFilterAnalyzer::class)->compile('kunde_id.created_by = user()', $orders)]);
        $definition = $this->definition();
        $this->assertSame('0.12.0', $definition['app']['saft_min']);
        $this->wipe();

        $this->installer()->install($definition, null, $this->admin);

        $installed = Role::findByName('vertrieb')->rowRestrictions()->with('custom_table')->sole();
        $this->assertSame('vk_bestellungen', $installed->custom_table?->name);
        $this->assertSame('menge > 1 and kunde_id.created_by = user()', RowFilterTree::print((array) $installed->view_filter));
        $this->assertSame($this->fieldId('vk_bestellungen', 'menge'), $installed->view_filter['left']['left']['field_id'], 'Neue IDs der installierten Felder.');
        // Einschränkung ändern (Z3b) ebenso.
        $this->assertSame('kunde_id.created_by = user()', RowFilterTree::print((array) $installed->change_filter));
        $this->assertSame([$this->fieldId('vk_bestellungen', 'kunde_id')], $installed->change_filter['left']['path_ids']);

        // Als Kopie mit neuen Schlüsseln: die Einschränkung folgt den umbenannten Tabellen.
        $copy = $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'v2'], $this->admin);
        $restriction = Role::query()->where('app_id', $copy->id)->sole()->rowRestrictions()->with('custom_table')->sole();
        $this->assertSame('v2_bestellungen', $restriction->custom_table?->name);
        $this->assertSame('menge > 1 and kunde_id.created_by = user()', RowFilterTree::print((array) $restriction->view_filter));
        $this->assertSame([$this->fieldId('v2_bestellungen', 'kunde_id')], $restriction->change_filter['left']['path_ids'], 'Auch ändern folgt den neuen Feldern.');

        // Ein Baum, der sich nicht übersetzen lässt (Feld entfernt): Abbruch statt stillschweigend offener Rolle.
        $broken = $definition;
        $broken['tables'][0]['fields'] = array_values(array_filter($broken['tables'][0]['fields'], static fn (array $f): bool => $f['name'] !== 'menge'));
        $broken['roles'][0]['row_access'][0]['view'] = ['op' => '=', 'left' => ['field_key' => $broken['tables'][1]['fields'][0]['key']], 'right' => ['str' => 'x']];
        $this->assertSame([], array_filter(app(AppDefinitionValidator::class)->errors($broken), static fn (string $e): bool => str_contains($e, 'row_access')));
        $this->expectException(BusinessRuleException::class);
        $this->installer()->install($broken, ['name' => 'Verkauf 3', 'prefix' => 'v3'], $this->admin);
    }

    public function test_person_tables_and_roles_in_restrictions_travel_as_keys(): void
    {
        $vertrieb = Role::findByName('vertrieb');
        $personal = $this->service()->createTable(['app_id' => $vertrieb->app_id, 'name' => 'vk_personal', 'label' => 'Personal'], [
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
        ]);
        // has_role() auf eine Rolle, die in der Definition nach „vertrieb“ steht (B-020 Z4).
        Role::query()->create(['name' => 'zentrale', 'guard_name' => 'web', 'app_id' => $vertrieb->app_id]);
        $orders = app(CustomTableLookup::class)->byName('vk_bestellungen');
        $formula = "nummer = me('vk_personal').nummer or has_role('zentrale')";
        RowRestriction::query()->create(['role_id' => $vertrieb->id, 'custom_table_id' => $orders->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $orders)]);
        $definition = $this->definition();
        $this->assertSame('0.18.0', $definition['app']['saft_min']);
        $view = collect($definition['roles'])->firstWhere('name', 'vertrieb')['row_access'][0]['view'];
        $this->assertSame($personal->uuid, $view['left']['right']['me']['table_key']);
        $this->assertSame(Role::findByName('zentrale')->uuid, $view['right']['role_key']);
        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition));

        $foreign = $definition;
        $i = array_search('vertrieb', array_column($foreign['roles'], 'name'), true);
        $foreign['roles'][$i]['row_access'][0]['view']['right']['role_key'] = 'fremd';
        $this->assertContains("roles[{$i}].row_access[0].view: ".__('apps.definition.errors.row_access_role', ['table' => $orders->uuid, 'role' => 'fremd']), app(AppDefinitionValidator::class)->errors($foreign));
        $this->wipe();

        $this->installer()->install($definition, null, $this->admin);
        $installed = Role::findByName('vertrieb')->rowRestrictions()->sole();
        $this->assertSame($formula, RowFilterTree::print((array) $installed->view_filter));
        $this->assertSame((int) Role::findByName('zentrale')->id, $installed->view_filter['right']['role_id']);

        // Als Kopie: neue Tabelle, neue Rolle (mit Zusatz zum Namen, weil „zentrale“ vergeben ist).
        $copy = $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'v2'], $this->admin);
        $roles = Role::query()->where('app_id', $copy->id)->get()->keyBy(static fn (Role $r): string => str_starts_with($r->name, 'vertrieb') ? 'vertrieb' : 'zentrale');
        $this->assertSame(
            "nummer = me('v2_personal').nummer or has_role('".$roles['zentrale']->name."')",
            RowFilterTree::print((array) $roles['vertrieb']->rowRestrictions()->sole()->view_filter),
        );
    }

    public function test_number_sequence_settings_travel_without_counters(): void
    {
        $orders = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->service()->addField($orders, ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'number', 'options' => ['pattern' => 'B-{YYYY}-{000}', 'reset' => 'yearly', 'start' => 100]]);
        DynamicRecord::forTable($orders->fresh())->create(['nummer' => 'x']);

        $definition = $this->definition();
        $this->wipe();
        $this->installer()->install($definition, null, $this->admin);

        $installed = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $beleg = $installed->fields->firstWhere('name', 'beleg');
        $this->assertSame(['B-{YYYY}-{000}', 'yearly', 100, true], [$beleg->optionsArray()['pattern'], $beleg->optionsArray()['reset'], $beleg->optionsArray()['start'], $beleg->is_unique]);
        $this->assertSame('B-'.now()->format('Y').'-100', DynamicRecord::forTable($installed)->create(['nummer' => 'y'])->beleg, 'Zähler reisen nicht mit: beginnt beim Startwert.');
    }

    public function test_grouped_number_sequence_installs_after_its_select_field(): void
    {
        $orders = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->service()->addField($orders, ['name' => 'art', 'label' => 'Art', 'type' => 'select', 'is_required' => true, 'options' => ['options' => [['value' => 'Auftrag'], ['value' => 'Gutschrift']]]]);
        $this->service()->addField($orders->fresh(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'number', 'options' => [
            'pattern' => '{GROUP}{#}', 'group_field' => 'art', 'group_codes' => ['Auftrag' => 'A', 'Gutschrift' => 'G'],
        ]]);

        // Im Paket steht der Nummernkreis vor seinem Gruppenfeld.
        $definition = $this->definition();
        $i = array_search('vk_bestellungen', array_column($definition['tables'], 'name'), true);
        usort($definition['tables'][$i]['fields'], static fn (array $a, array $b): int => ($b['name'] === 'beleg') <=> ($a['name'] === 'beleg'));
        $this->wipe();
        $this->installer()->install($definition, null, $this->admin);

        $installed = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->assertEquals(['Auftrag' => 'A', 'Gutschrift' => 'G'], $installed->fields->firstWhere('name', 'beleg')->optionsArray()['group_codes']);
        $this->assertSame('G1', DynamicRecord::forTable($installed)->create(['nummer' => 'x', 'art' => 'Gutschrift'])->beleg);
    }

    public function test_number_sequence_with_condition_installs_after_the_fields_it_reads(): void
    {
        $orders = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->service()->addField($orders, ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'entwurf'], ['value' => 'definitiv']]]]);
        $this->service()->addField($orders->fresh(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'number', 'options' => [
            'pattern' => 'B-{000}', 'reset' => 'never', NumberCondition::OPTION => "status <> 'entwurf'",
        ]]);

        // Im Paket steht der Nummernkreis vor dem Feld seiner Bedingung, ohne Bezugsdatum (FAP-28, B-200).
        $definition = $this->definition();
        $i = array_search('vk_bestellungen', array_column($definition['tables'], 'name'), true);
        usort($definition['tables'][$i]['fields'], static fn (array $a, array $b): int => ($b['name'] === 'beleg') <=> ($a['name'] === 'beleg'));
        $copy = $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk2'], $this->admin);

        $installed = $copy->customTables()->where('name', 'vk2_bestellungen')->sole();
        $this->assertSame("status <> 'entwurf'", $installed->fields->firstWhere('name', 'beleg')->optionsArray()[NumberCondition::OPTION]);
        $this->assertNull(DynamicRecord::forTable($installed)->create(['nummer' => 'x', 'status' => 'entwurf'])->beleg);
        $this->assertSame('B-001', DynamicRecord::forTable($installed)->create(['nummer' => 'y', 'status' => 'definitiv'])->beleg);
    }

    public function test_timeline_report_travels_with_its_settings_b244(): void
    {
        $orders = CustomTable::query()->where('name', 'vk_bestellungen')->sole();
        $this->service()->addField($orders, ['name' => 'beginn', 'label' => 'Beginn', 'type' => 'date']);
        $this->service()->addField($orders->refresh(), ['name' => 'ende', 'label' => 'Ende', 'type' => 'date']);
        $visual = ['type' => 'gantt', 'start' => 'f2', 'end' => 'f3', 'color' => 'f4', 'colors' => ['2' => '#991b1b'], 'scale' => 'week'];
        Report::query()->create(['name' => 'Zeitstrahl', 'owner_id' => $this->admin->id, 'is_shared' => true, 'definition' => [
            'base' => $orders->id,
            'fields' => [
                ['key' => 'f1', 'path' => [], 'field' => $this->fieldId('vk_bestellungen', 'nummer')],
                ['key' => 'f2', 'path' => [], 'field' => $this->fieldId('vk_bestellungen', 'beginn')],
                ['key' => 'f3', 'path' => [], 'field' => $this->fieldId('vk_bestellungen', 'ende')],
                ['key' => 'f4', 'path' => [], 'field' => $this->fieldId('vk_bestellungen', 'menge')],
            ],
            'show' => ['f1'],
            'visual' => $visual,
        ]]);

        $copy = $this->installer()->install($this->definition(), ['name' => 'Verkauf 2', 'prefix' => 'vk2'], $this->admin);

        // Der Zeitstrahl verweist auf Feldschlüssel der Auswertung, nicht auf IDs: er reist unverändert.
        $report = Report::query()->where('app_id', $copy->id)->where('name', 'Zeitstrahl')->sole();
        $this->assertEquals($visual, $report->definition['visual']); // MySQL ordnet JSON-Schlüssel um
        $this->assertSame($this->fieldId('vk2_bestellungen', 'beginn'), (int) $report->definition['fields'][1]['field']);
        $this->assertSame('vk2_bestellungen', app(DefinitionResolver::class)->resolve($report->definitionObject())->field('f2')->table->name);
    }

    public function test_child_list_report_travels_with_its_child_table_b239(): void
    {
        $customers = CustomTable::query()->where('name', 'vk_kunden')->sole();
        Report::query()->create(['name' => 'Kunden mit Bestellungen', 'owner_id' => $this->admin->id, 'is_shared' => true, 'definition' => [
            'base' => $customers->id,
            'fields' => [
                ['key' => 'f1', 'path' => [], 'field' => $this->fieldId('vk_kunden', 'firma')],
                ['key' => 'f2', 'child' => $this->fieldId('vk_bestellungen', 'kunde_id'), 'path' => [], 'field' => $this->fieldId('vk_bestellungen', 'nummer')],
            ],
        ]]);

        $definition = $this->definition();
        $exported = collect($definition['reports'])->firstWhere('name', 'Kunden mit Bestellungen')['definition']['fields'][1];
        $this->assertSame(['vk_bestellungen.kunde_id', 'vk_bestellungen.nummer'], [$exported['child'], $exported['field']]);

        $copy = $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk2'], $this->admin);

        $report = Report::query()->where('app_id', $copy->id)->where('name', 'Kunden mit Bestellungen')->sole();
        $this->assertSame($this->fieldId('vk2_bestellungen', 'kunde_id'), (int) $report->definition['fields'][1]['child']);
        $this->assertSame('vk2_bestellungen', app(DefinitionResolver::class)->resolve($report->definitionObject())->field('f2')->child->table->name);
    }

    /** Ein Paket für eine neuere SAFT-Fassung ist ein Hinderungsgrund (B-293, Nr. 109); die eigene Fassung versteht ihre Bestandteile. */
    public function test_a_package_for_a_newer_saft_is_a_blocker(): void
    {
        $definition = $this->definition();
        $versions = array_values(SaftMinimum::SINCE);
        usort($versions, version_compare(...));
        $definition['app']['saft_min'] = end($versions);
        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition), 'Auch bevor saft.version zum Release nachgeführt ist.');

        $definition['app']['saft_min'] = '99.0.0';
        $this->assertStringContainsString(__('apps.definition.errors.saft_min', ['version' => '99.0.0', 'current' => (string) config('saft.version')]), implode(' ', $this->installer()->analyze($definition)->blockers));
    }

    /** Formular der Ansicht (B-265, Nr. 103): als Feld-Schlüssel, in der Kopie auf die neuen Felder; ohne Einschränkung ohne Schlüssel. */
    public function test_form_of_a_data_view_travels_as_field_keys(): void
    {
        $menu = Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'vk_bestellungen')->sole();
        $menu->update(['view_config' => [...(array) $menu->view_config, 'form' => [$this->fieldId('vk_bestellungen', 'menge'), $this->fieldId('vk_bestellungen', 'kunde_id')], 'read_only' => [$this->fieldId('vk_bestellungen', 'kunde_id')]]]);

        $definition = $this->definition();
        $targets = collect($definition['menus'])->pluck('target')->where('type', 'data')->keyBy('table');
        $this->assertSame(['vk_bestellungen.menge', 'vk_bestellungen.kunde_id'], $targets['vk_bestellungen']['form']);
        $this->assertSame(['vk_bestellungen.kunde_id'], $targets['vk_bestellungen']['read_only']);
        $this->assertArrayNotHasKey('form', $targets['vk_kunden'], 'Ohne Einschränkung bleibt das Ziel wie bisher.');
        // Ältere Fassungen verlören „nur lesen“ (B-293, Nr. 109).
        $this->assertSame('0.19.0', $definition['app']['saft_min']);

        $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk2'], $this->admin);

        $copy = Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'vk2_bestellungen')->sole();
        $this->assertEqualsCanonicalizing([$this->fieldId('vk2_bestellungen', 'menge'), $this->fieldId('vk2_bestellungen', 'kunde_id')], $copy->view_config['form']);
        $this->assertSame([$this->fieldId('vk2_bestellungen', 'kunde_id')], $copy->view_config['read_only']);
        $this->assertArrayNotHasKey('form', (array) Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'vk2_kunden')->sole()->view_config);
    }

    public function test_installs_a_copy_with_renamed_tables_and_new_keys(): void
    {
        $definition = $this->definition();

        $this->assertSame([__('apps.install.errors.copy_same_prefix')], $this->installer()->analyze($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk'])->blockers);
        $this->assertSame([__('apps.install.errors.copy_prefix')], $this->installer()->analyze($definition, ['name' => 'Verkauf 2', 'prefix' => '2x'])->blockers);

        $analysis = $this->installer()->analyze($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk2']);
        $this->assertSame([], $analysis->blockers);
        $this->assertContains(__('apps.install.warnings.role', ['role' => 'vertrieb', 'new' => 'vertrieb-vk2']), $analysis->warnings);

        $copy = $this->installer()->install($definition, ['name' => 'Verkauf 2', 'prefix' => 'vk2'], $this->admin);

        $this->assertSame(['Verkauf 2', 'vk2'], [(string) $copy->name, $copy->prefix]);
        $this->assertNotSame($this->sales->uuid, $copy->uuid);
        $this->assertSame(['vk2_bestellungen', 'vk2_kunden'], $copy->customTables()->orderBy('name')->pluck('name')->all());
        $this->assertSame(2, $this->sales->customTables()->count(), 'Das Original bleibt.');

        $orders = CustomTable::query()->where('name', 'vk2_bestellungen')->sole();
        $this->assertNotSame(CustomTable::query()->where('name', 'vk_bestellungen')->value('uuid'), $orders->uuid);
        $this->assertSame('vk2_kunden', $orders->fields->firstWhere('name', 'kunde_id')->optionsArray()['table']);
        $this->assertSame('sum(vk2_bestellungen.menge)', CustomField::query()->whereHas('custom_table', fn ($q) => $q->where('name', 'vk2_kunden'))->where('name', 'stueck')->sole()->optionsArray()['formula']);

        $report = Report::query()->where('app_id', $copy->id)->sole();
        $this->assertSame($orders->id, (int) $report->definition['base']);
        $this->assertSame((string) $report->id, Menu::query()->where('app_id', $copy->id)->where('route', 'filament.admin.resources.reports.view')->sole()->route_parameters['record'], 'Menü zeigt auf die Auswertung der Kopie.');
        $this->assertSame(1, Menu::query()->where('app_id', $copy->id)->whereNull('parent_id')->whereNull('route')->count(), 'Eigene Gruppe, nicht die des Originals.');

        $role = Role::findByName('vertrieb-vk2');
        $this->assertSame($copy->id, $role->app_id);
        $this->assertEqualsCanonicalizing(['reports.view', 'data.vk2_kunden.view', 'data.vk2_bestellungen.view'], $role->permissions->pluck('name')->all());
        $this->assertSame(['vk2_bestellungen'], $role->hiddenMenus->map(fn (Menu $m): string => $m->route_parameters['table'])->all());
        $this->assertSame(AppBaseline::COPY, $copy->baseline()->kind);
    }

    public function test_missing_plugins_and_connections_only_warn(): void
    {
        $definition = $this->definition();
        $this->wipe();
        $definition['plugins'] = ['gibt-es-nicht' => '1.0'];
        $definition['external_tables'] = [[
            'key' => (string) Str::uuid(), 'name' => 'vk_erp_artikel', 'label' => ['de' => 'ERP-Artikel'], 'description' => null, 'icon' => null,
            'connection' => 'ERP', 'source' => ['schema' => 'dbo', 'table' => 'Artikel', 'kind' => 'table'], 'key_columns' => ['ArtNr'],
            'allow' => ['create' => false, 'update' => false, 'delete' => false], 'export_enabled' => false,
            'fields' => [['key' => (string) Str::uuid(), 'name' => 'ArtNr', 'label' => ['de' => 'Artikelnummer'], 'type' => 'string', 'external_type' => 'varchar', 'is_read_only' => false, 'is_generated' => false,
                'is_required' => false, 'is_unique' => true, 'is_searchable' => true, 'is_sortable' => false, 'show_in_table' => true, 'show_in_form' => true, 'is_active' => true, 'sort_order' => 1, 'options' => null, 'validation_rules' => null]],
        ]];

        $analysis = $this->installer()->analyze($definition);
        $this->assertSame([], $analysis->blockers);
        $this->assertContains(__('apps.install.warnings.plugin', ['plugin' => 'gibt-es-nicht']), $analysis->warnings);
        $this->assertContains(__('apps.install.warnings.external_unconnected', ['table' => 'vk_erp_artikel', 'connection' => 'ERP']), $analysis->warnings);

        $app = $this->installer()->install($definition, null, $this->admin);

        $external = CustomTable::query()->where('name', 'vk_erp_artikel')->sole();
        $this->assertTrue($external->isExternal());
        $this->assertNull($external->database_connection_id);
        $this->assertFalse($external->is_active);
        $this->assertSame([$app->id, ['ArtNr']], [$external->app_id, $external->keyColumns()]);
        $this->assertSame(['ArtNr'], $external->fields->pluck('name')->all());
        $this->assertSame(['gibt-es-nicht'], $app->baseline()->requiredPlugins());
    }

    public function test_system_rights_of_a_package_role_are_dropped_and_named(): void
    {
        // Eine ältere Rolle mit Systemrecht: der Export lässt es weg (B-187 A2).
        Role::findByName('vertrieb')->givePermissionTo('users.update');
        $definition = $this->definition();
        $this->assertNotContains('users.update', $definition['roles'][0]['permissions'], 'Export ohne Systemrechte');

        // Ein Paket von anderswo bringt es dennoch mit: Hinweis in der Analyse, nicht installiert.
        $definition['roles'][0]['permissions'][] = 'users.update';
        $this->wipe();
        $analysis = $this->installer()->analyze($definition);
        $this->assertContains(__('apps.install.warnings.system_rights', ['role' => 'vertrieb', 'rights' => 'users.update']), $analysis->warnings);

        $this->installer()->install($definition, null, $this->admin);

        $role = Role::findByName('vertrieb');
        $this->assertFalse($role->hasPermissionTo('users.update'));
        $this->assertTrue($role->hasPermissionTo('reports.view'));
    }
}
