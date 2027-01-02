# SAFT XT – Developer guide for plugins and core

**English** · [Deutsch](DEVELOPER_GUIDE.de.md)

**Version:** 0.1 · **Audience:** programmers who extend SAFT with their own pages and functions or work on the core (chapter 19)

**Other guides:** [Administrator guide](ADMIN_GUIDE.md) · [System administration](SYSADMIN_GUIDE.md) · [Installation on a development machine](INSTALL_DEVELOPMENT.md)

---

## Contents

- [1. Overview](#1-overview)
- [2. Developing your own applications on SAFT](#2-developing-your-own-applications-on-saft)
- [3. Getting started](#3-getting-started)
- [4. Structure of a plugin](#4-structure-of-a-plugin)
- [5. The plugin class](#5-the-plugin-class)
- [6. Pages, resources and widgets](#6-pages-resources-and-widgets)
- [7. Permissions and menu](#7-permissions-and-menu)
- [8. Translations, views and own tables](#8-translations-views-and-own-tables)
- [9. Accessing data](#9-accessing-data)
- [10. Reacting to changes (events)](#10-reacting-to-changes-events)
- [11. Actions in data views](#11-actions-in-data-views)
- [12. Formula functions and validation rules](#12-formula-functions-and-validation-rules)
- [13. Installing, updating, removing](#13-installing-updating-removing)
- [14. Testing](#14-testing)
- [15. Context for external development and AI agents](#15-context-for-external-development-and-ai-agents)
- [16. Security](#16-security)
- [17. Examples: stock transfer, stock board, Swiss checks and music school planning](#17-examples-stock-transfer-stock-board-swiss-checks-and-music-school-planning)
- [18. API versions and change log](#18-api-versions-and-change-log)
- [19. Developing the core](#19-developing-the-core)
- [Appendix A – Step-by-step guides](#appendix-a--step-by-step-guides)

---

## 1. Overview

SAFT covers the common tasks of a business application through configuration: tables in the table designer,
permissions, menus, reports, import and export. Anything beyond that – a specialised entry form, a process spanning
several tables, business rules on saving – is added as a **plugin**, without changing the core of SAFT. SAFT updates
therefore remain free of conflicts.

A plugin is an ordinary **Composer package** with a plugin class and a service provider. It can bring:

| What | How |
|---|---|
| Pages, resources, widgets | Filament classes under `src/Pages`, `src/Resources`, `src/Widgets` – discovered automatically |
| Permissions | in the plugin class; SAFT creates them after every `migrate`, they appear in role management |
| Menu entries | as suggestions; the administration adopts them on the **Plugins** page with one click |
| Access to table designer tables | `Saft::table(…)` – with permissions, validation rules and activity log |
| Business rules on saving and deleting | listeners for events; they can reject changes |
| Buttons in data views | above the table or per row |
| Dashboard tiles | widgets under `src/Widgets`, labelled through `DashboardWidget` |
| Formula functions | additional functions for computed fields, e.g. `rappen(amount)` |
| Validation rules for fields | selectable in the table designer under “Further checks”, e.g. IBAN |
| Translations, views | under `lang/` and `resources/views/`, in the namespace of the plugin id |
| Own tables | migrations under `database/migrations/` |
| Kinds of scheduled tasks | classes implementing `App\Tasks\TaskType` |

**What is guaranteed:** the programming interface for plugins (plugin API) has its **own version number**,
independent of SAFT – currently **1.23**. Guaranteed are the classes `App\Plugins\SaftPlugin`,
`App\Plugins\PluginServiceProvider`, `App\Plugins\MenuSuggestion`, all classes under `App\Plugins\Api` (except
`ApiManifest`), the test base `App\Plugins\Testing\PluginTestCase`, for kinds of scheduled tasks
`App\Tasks\TaskType`, `App\Tasks\TaskResult` and `App\Tasks\TaskSkipped`, for kinds of jobs `App\Work\WorkType`,
`App\Work\WorkPlan`, `App\Work\WorkStep`, `App\Work\StepOutcome`, `App\Work\WritesRecords`, `App\Work\CleansUp`,
`App\Work\LongSteps` and `App\Work\DescribesParameters`, and the trait
`App\Filament\Concerns\LimitsFormWidth`; of `App\Models\DynamicRecord` (records) and
`App\Models\User` only the class as a type with its Eloquent behaviour. Everything stays compatible within an API major
version. All other SAFT classes are internal – plugins do not use them (a test checks this). Details:
[chapter 18](#18-api-versions-and-change-log).

**Step by step:** [Appendix A](#appendix-a--step-by-step-guides) takes the most common tasks – custom table view,
custom form, widget, button in a data view, listener, validation rule, menu suggestion, scheduled task – from an empty
file to the
test, using the example plugin *Lager-Tafel*.

## 2. Developing your own applications on SAFT

A business application on SAFT is built mostly through **configuration**; program code in the form of **plugins** is
only needed for what cannot be configured. This overview shows the way from the requirements to operation and links to
the chapters with the details. Work happens in two installations: the application is built and tried out in the
**test system** and runs in the **production system**.

1. **Set up a development and test system.** For plugins a development installation (Git clone with dev packages, see
   [Installation on a development machine](INSTALL_DEVELOPMENT.md)); for acceptance by the business department a test
   system set up like the later production system ([Installation on a production server](INSTALL_PRODUCTION.md)).

2. **Define the table structure.** The requirements analysis turns into tables in the
   [table designer](ADMIN_GUIDE.md#4-table-designer): fields ([field types](USER_GUIDE.md#appendix-a--field-types)),
   relations and detail tables, required fields and validation rules, table rules, computed fields and defaults when
   creating. Existing lists can be [imported from a file](ADMIN_GUIDE.md#import-a-table-from-a-file) as a table.
   Existing databases are not rebuilt but connected: [database connections](ADMIN_GUIDE.md#9-database-connections) and
   [table connector](ADMIN_GUIDE.md#10-table-connector).

3. **Set up roles, data permissions and menus.** Roles get data permissions per table (view, create, update, delete,
   export, import) and general permissions ([roles and permissions](ADMIN_GUIDE.md#2-roles-and-permissions)); the
   [menu](ADMIN_GUIDE.md#3-menus) arranges tables and pages in groups.

4. **Configure reports and the dashboard.** Reports are built in the report designer ([reports](USER_GUIDE.md#49-reports)),
   across several tables with [table links](ADMIN_GUIDE.md#11-table-links); pinned, they appear as a tile on the
   [dashboard](USER_GUIDE.md#3-interface-and-dashboard). For connected tables,
   [data snapshots](ADMIN_GUIDE.md#data-snapshots-for-reports) keep reports fast, refreshed by
   [scheduled tasks](ADMIN_GUIDE.md#12-scheduled-tasks). This too is configuration, not a plugin.

5. **Plugins for what configuration does not cover.** Business rules across tables (listeners), custom table views and
   entry forms, buttons in data views, tiles, validation rules, formula functions and kinds of scheduled tasks. Start:
   [getting started](#3-getting-started); every building block step by step in
   [appendix A](#appendix-a--step-by-step-guides). External developers and AI agents receive the installation's rules and
   schema as [developer context](#15-context-for-external-development-and-ai-agents).

6. **Test and refine in the test system.** With sample or existing data ([importing data](USER_GUIDE.md#48-importing-data))
   and with people in the later roles. Plugins are also checked automatically: [tests](#14-testing) on PostgreSQL, MySQL
   and MariaDB as well as `php artisan saft:plugins --check`.

7. **Production system: install plugins, then import the configuration.** The order matters:
   1. Install the plugins ([installing, updating, removing](#13-installing-updating-removing),
      [system administration, chapter 7](SYSADMIN_GUIDE.md#7-plugins)) – with a backup and in maintenance mode.
      Afterwards they are switched on; their permissions exist from now on.
   2. In the test system [export the app](ADMIN_GUIDE.md#15-apps-business-applications) and install it in the production
      system: tables, reports, menus, roles and tasks of the app. The preview warns about missing plugins; the app is
      created deactivated and activated after checking. (Updating an app that is already installed follows in a later
      version.)
   3. On the [Plugins](ADMIN_GUIDE.md#14-plugins) page check that all are *active*, and adopt menu suggestions that did
      not come with the package.

8. **Production system: set up what is not in the package.** Database connections with their credentials, scheduled
   tasks and global settings; create [users](ADMIN_GUIDE.md#1-users) or set up single sign-on
   ([authentication](ADMIN_GUIDE.md#5-authentication),
   [identity providers](ADMIN_GUIDE.md#6-identity-providers-single-sign-on)); import existing data. For operation: the
   scheduler via cron ([scheduled tasks and cron](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) and
   [backups](INSTALL_PRODUCTION.md#8-backups).

9. **Develop further.** Changes are again made in the test system. The configuration transfer imports **only what is
   new**: entries that already exist in the production system and differ are skipped. Apply changes to existing tables,
   reports or roles in the production system by hand. Plugins are updated with a new version
   ([chapter 13](#13-installing-updating-removing)); whether they fit a new SAFT is shown by the
   [plugin API version](#18-api-versions-and-change-log).

## 3. Getting started

**Requirements:** a development installation of SAFT (Git clone with `composer install` including dev packages, see
[Installation on a development machine](INSTALL_DEVELOPMENT.md)) with a test database, plus knowledge of Laravel,
Filament and Livewire. This guide only describes what SAFT contributes.

**1. Create the scaffold** – in SAFT's main folder:

```bash
php artisan saft:make-plugin customer-portal --label="Customer portal" --vendor=acme --namespace="Acme\CustomerPortal"
```

This creates `plugins/customer-portal/`: `composer.json` with the current plugin API, plugin class, service provider, a
start page with permission and menu suggestion, translations (German, English), a test and a `README.md`. Without
options, label, vendor (`saft`) and namespace are derived from the ID.

**2. Install and try it:**

```bash
composer require acme/customer-portal             # includes plugins/customer-portal (symbolic link)
php artisan saft:plugins                          # creates the permissions
```

Then adopt the menu suggestion under **Administration › Application › Plugins** and grant the permission *Use Customer portal* to a
role (super admins have it anyway). Code changes take effect immediately; run `composer require` again only after
changing the plugin's `composer.json`.

**3. Test and check:**

```bash
vendor/bin/phpunit --testsuite Plugins --filter CustomerPortalTest
php artisan saft:plugins --check customer-portal
```

The check reports invalid settings, missing routes and permissions, unmet dependencies and SAFT classes that are not
part of the plugin API. On errors it ends with a non-zero exit code, so it also fits the plugin's CI.

**4. Own repository:** the `plugins/` folder is ignored in SAFT's repository (except the example plugins). Keep the
plugin in its own Git repository:

```bash
cd plugins/customer-portal && git init && git add . && git commit -m "First version"
```

`composer require` adds the plugin to SAFT's `composer.json` and `composer.lock`. In your development installation that
is intended – but do not commit these two changes to SAFT's repository. For delivery see
[chapter 13](#13-installing-updating-removing).

## 4. Structure of a plugin

```
plugins/lager-umbuchung/
  composer.json
  src/
    LagerUmbuchungPlugin.php            plugin class
    LagerUmbuchungServiceProvider.php   registers the plugin
    Pages/Umbuchung.php                 Filament page
  lang/{de,en,fr,it}/umbuchung.php      translations
  tests/LagerUmbuchungTest.php          tests (test suite "Plugins")
  resources/views/                      (optional)
  database/migrations/                  (optional)
```

The `composer.json` names the service provider (Laravel discovers it automatically) and the required plugin API version:

```json
{
    "name": "saft/lager-umbuchung",
    "description": "Example plugin for SAFT: transfer between storage locations",
    "type": "library",
    "version": "1.2.0",
    "require": { "php": "^8.4", "filament/filament": "^5.0" },
    "autoload": { "psr-4": { "Saft\\LagerUmbuchung\\": "src/" } },
    "autoload-dev": { "psr-4": { "Saft\\LagerUmbuchung\\Tests\\": "tests/" } },
    "extra": {
        "laravel": { "providers": ["Saft\\LagerUmbuchung\\LagerUmbuchungServiceProvider"] },
        "saft": { "api": "^1.0" }
    }
}
```

- `extra.saft.api` is a Composer version constraint for the plugin API (see [chapter 18](#18-api-versions-and-change-log)).
  The **Plugins** page shows whether the plugin fits this installation. Only if a plugin relies on behaviour of a
  specific SAFT version, also state `"requires"` with the SAFT version.
- `filament/filament` in `require`: pages, resources and widgets are Filament classes. With the Filament major version,
  Composer prevents installing the plugin on a SAFT with another Filament major version – the plugin API does not cover
  that.
- `version` appears on the **Plugins** page; for packages from a Git repository it otherwise comes from the tag.
- `autoload-dev` names the namespace of the tests; SAFT loads it when testing (see [chapter 14](#14-testing)).
- You do not need to add SAFT's own packages to `require` – the plugin runs inside SAFT. **Other plugins** whose
  classes you use do belong there, e.g. `"saft/lager-umbuchung": "^1.3"` in the plugin Lager-Tafel. SAFT also reads
  from it which plugins your plugin requires: if one of them is switched off or resting, your plugin rests as well (see
  [chapter 13](#13-installing-updating-removing)).

The service provider is a single method:

```php
final class LagerUmbuchungServiceProvider extends PluginServiceProvider
{
    protected function plugin(): string
    {
        return LagerUmbuchungPlugin::class;
    }
}
```

## 5. The plugin class

```php
final class LagerUmbuchungPlugin extends SaftPlugin
{
    public const string ID = 'lager-umbuchung';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('lager-umbuchung::umbuchung.plugin');
    }

    public function permissions(): array
    {
        return ['execute' => __('lager-umbuchung::umbuchung.permission')];
    }

    public function menuSuggestions(): array
    {
        return [new MenuSuggestion(
            route: Umbuchung::ROUTE,
            label: ['de' => 'Umbuchung', 'en' => 'Transfer', 'fr' => 'Transfert', 'it' => 'Trasferimento'],
            icon: 'heroicon-o-arrows-right-left',
            permission: $this->permissionName('execute'),
            group: ['de' => 'Lager (Demo)', 'en' => 'Warehouse (demo)', 'fr' => 'Entrepôt (démo)', 'it' => 'Magazzino (demo)'],
            sortOrder: 30,
            subgroup: ['de' => 'Lager führen', 'en' => 'Warehouse operations', 'fr' => 'Gestion de l’entrepôt', 'it' => 'Gestione del magazzino'],
        )];
    }
}
```

| Method | Required | Meaning |
|---|---|---|
| `id()` | yes | Unique identifier of lowercase letters, digits and hyphens, e.g. `lager-umbuchung`. Prefix for permissions, translations and views; do not change it after the first installation |
| `label()` | yes | Name in the current language |
| `description()` | no | Short description; taken from `composer.json` if omitted |
| `permissions()` | no | action => label; the permission is named `<id>.<action>` (`permissionName('execute')`) |
| `menuSuggestions()` | no | list of `MenuSuggestion`, see [chapter 7](#7-permissions-and-menu) |
| `taskTypes()` | no | classes of additional kinds of scheduled tasks, see [appendix A.8](#a8-scheduled-tasks) |
| `workTypes()` | no | classes of additional kinds of jobs (long jobs in steps, since API 1.10), see [appendix A.8](#a8-scheduled-tasks) |
| `requiredTables()` | no | tables and fields of the table designer the plugin needs, see [chapter 9](#9-accessing-data) |
| `recordListeners()` | no | listeners for changes to tables, see [chapter 10](#10-reacting-to-changes-events) |
| `dataActions()` | no | buttons in data views, see [chapter 11](#11-actions-in-data-views) |
| `formulaFunctions()` | no | formula functions for computed fields, see [chapter 12](#12-formula-functions-and-validation-rules) |
| `fieldRules()` | no | validation rules for fields, see [chapter 12](#12-formula-functions-and-validation-rules) |
| `manuals()` | no | manuals for online help and help assistant, see [appendix A.9](#a9-shipping-a-manual) |
| `register(Panel)` | no | Default: pages, resources and widgets from the subfolders; override only for special cases and then call `parent::register($panel)` |

## 6. Pages, resources and widgets

Pages, resources and widgets are ordinary Filament classes (Filament 5). Three rules apply to plugins:

1. **Start the address with the id** so that it does not collide with SAFT or other plugins:
   `protected static ?string $slug = 'lager-umbuchung';` (route `filament.admin.pages.lager-umbuchung`) or
   `lager-umbuchung/transfers` for further pages.
2. **Do not add yourself to the navigation:** `protected static bool $shouldRegisterNavigation = false;`. SAFT's menu
   comes from the database; your page gets there through a menu suggestion.
3. **Check access:** `canAccess()` asks for the plugin's permission, e.g.
   `auth()->user()?->can('lager-umbuchung.execute') ?? false`. Check permissions again in every action that changes
   something – Livewire calls can also be triggered without the user interface.

For form pages there is the trait `App\Filament\Concerns\LimitsFormWidth` (1280 px, left-aligned, like SAFT's forms).
Show messages with `Filament\Notifications\Notification`.

**Signing out after inactivity:** Livewire requests only count as use when a click, key press, scroll or touch
preceded them in the browser (SAFT then sets the header `X-Saft-Activity`). `wire:poll` and `->poll()` in a plugin
therefore do not keep a session alive, and there is nothing else to do. Your own `fetch` calls outside Livewire, on
the other hand, always count as use; do not fire them automatically at short intervals.

Style views of your own with Filament components and a `<style>` block: Tailwind classes from a plugin's views are not
included in SAFT's CSS. Step by step: custom table view in [appendix A.1](#a1-custom-table-view), custom form with drag
and drop in [appendix A.2](#a2-custom-edit-form).

### Widgets

A widget under `src/Widgets` appears as a tile on the **dashboard** – next to SAFT's tiles, movable and hideable. So
that the tile has a label when customising the dashboard, the widget implements `App\Plugins\Api\DashboardWidget`:

```php
final class MinimumStockWidget extends StatsOverviewWidget implements DashboardWidget
{
    protected int|string|array $columnSpan = 1;   // half width; 'full' = wide area below

    public static function dashboardLabel(): string
    {
        return __('lager-umbuchung::umbuchung.widget.label');
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('lager-umbuchung.execute') ?? false;
    }

    protected function getStats(): array { /* data through Saft::table(…) */ }
}
```

- **Who sees the tile** is decided by `canView()`: the plugin's permission, the data permissions if needed
  (`Saft::table('…')->can('view')`) and whether the required tables exist. Read data with permission checks.
- **Width:** `$columnSpan = 1` for one column, `'full'` for the wide area.
- **Only on your own page instead of the dashboard:** `protected static bool $isDiscovered = false;` in the widget and
  `getHeaderWidgets()` or `getFooterWidgets()` on the page.
- Step by step with a chart: [appendix A.3](#a3-widget).


## 7. Permissions and menu

**Permissions** are named `<id>.<action>`. SAFT creates them after every `php artisan migrate` and with
`php artisan saft:plugins` and never deletes them automatically. In role management they appear as
“<plugin name>: <label>”. Roles receive them there like any other permission; the super admin has them automatically.

**Apps (B-107):** if the plugin belongs to an app (all tables from `requiredTables()` in one app), role management
offers its permissions only to roles of that app; roles of other apps see existing permissions only for removal. If the
app is **deactivated**, data permissions on its tables only apply to the super admin (`->can()` otherwise returns
`false`), and scheduled tasks of the app are skipped. An app whose tables an installed plugin needs cannot be removed –
uninstall the plugin first.

**Permissions end at the app (B-187, ARCHITECTURE no. 60):** SAFT assigns every permission to a class
(`App\Apps\PermissionScopes`: app, system, personal); plugin permissions are app permissions. SAFT's own
administration permissions (table designer, menus, tasks …) are checked by the core through `AppPermissions` against
the app of the object, so that a role of the app *Lager* takes effect only there. Nothing changes for plugins: the
plugin API stays the same, you keep checking your permissions with `$user->can('<id>.<action>')`; since role
management offers them only to roles of the plugin's app, they take effect there. System permissions (e.g. `users.*`,
`settings.*`) take effect only through a profile. What a person may give a role is decided by `App\Apps\GrantablePermissions` (role
form, saving, copying): whoever manages the roles of an app grants permissions of plugins of that app; permissions of
plugins without an app only central administration. Installer and update discard system permissions in roles of an app
package. Who may assign which role to whom is decided by `App\Apps\AssignableRoles` (app permission `roles.assign` in
the role’s app; the role’s “Members” tab, user form); the plugin API does not change. Roles and profiles have separate
pages (`RoleResource` only roles with an app, `ProfileResource` roles without an app, B-220) on the same model and with
the same permission checks; role choices group them with `Role::groupedOptions()` into “Profiles” and “Roles”. A system
menu entry pointing to the list of a resource appears only if the resource allows access (`canAccess()`). New resources
and pages appear locally only after `php artisan filament:cache-components` if `bootstrap/cache/filament` exists.

If you also need **data permissions** on table designer tables (e.g. “Stock levels: edit”), check them in your code
(see [chapter 9](#9-accessing-data)) and mention them in the plugin description so that the administration grants
them as well.

**Menu suggestions** (`App\Plugins\MenuSuggestion`):

| Parameter | Meaning |
|---|---|
| `route` | route name of the page |
| `label` | label per language (`['de' => …, 'en' => …]`); any language is allowed, shown through the fallback chain |
| `icon` | Heroicon, e.g. `heroicon-o-arrows-right-left` |
| `permission` | permission that makes the entry visible (full name) |
| `group` | menu group per language; found by a matching label in any language (system groups such as “Data” by their supplied text), otherwise created; `null` = top level |
| `subgroup` | submenu within the group per language (since API 1.7), e.g. "Warehouse operations"; found like the group, otherwise created; `null` = directly in the group |
| `sortOrder` | order within the group or submenu |
| `groupKey` | key of a system group (since API 1.14), e.g. `admin`: found regardless of language and renaming; if it does not exist, `group` applies, without `group` the top level |
| `subgroupKey` | key of the submenu within the group (since API 1.14), e.g. `admin.operations`; otherwise `subgroup` applies |

The suggestions are only adopted when the administration chooses “Create menu entries” on the **Plugins** page.
Afterwards they are ordinary menu entries that can be moved and renamed. Step by step:
[appendix A.7](#a7-menu-suggestions).

## 8. Translations, views and own tables

- **Translations** live under `lang/<language>/<file>.php` and are called with `__('<id>::<file>.<key>')`. Provide
  German and English; French and Italian otherwise fall back to English. German texts use Swiss spelling (ss instead
  of ß), like the rest of SAFT.
- **Preparing for more languages:** The guard rails in
  [architecture decision no. 36](../ARCHITECTURE.md#10-decisions) (*consequence*) apply. For plugins this means: the
  current language through `app()->getLocale()`, the languages of the installation through `Saft::locales()` (active
  languages), `Saft::defaultLocale()` and `Saft::localeChain($language)` (fallback chain; since API 1.14) instead of
  `AppLocale` (not part of the API) and instead of a list of your own; `Manual::LANGUAGES` is deprecated. Give the
  texts per language that the API asks for (`MenuSuggestion`, `Manual`) in every language you have translated; further
  languages are allowed and stay stored even if the installation does not offer them.
- **Views** under `resources/views/` are called with `view('<id>::<name>')`.
- **Confirmations** before deleting, cancelling or discarding are a Filament action with `requiresConfirmation()`
  (`modalHeading` as a yes/no question “Do you want to …?”, consequence in `modalDescription`). SAFT sets the buttons
  **Yes** and **No** itself; do not give them labels of your own. If the dialog has inputs, a choice or a preview, it is
  not a question: a heading without a question mark and, with `modalSubmitActionLabel()`, a button that names the deed,
  next to “Cancel”. Never use `wire:confirm`: the browser's window shows the
  server's address and buttons in the browser's language. A Livewire component outside a Filament page needs
  `HasActions`/`HasSchemas` and `<x-filament-actions::modals />` in its view for this. The architecture test also checks
  the plugins' views ([architecture decision no. 68](../ARCHITECTURE.md#10-decisions)).
- **Own tables** are created with migrations under `database/migrations/`; they run with `php artisan migrate`. SAFT's
  rules apply:
  - No dialect-specific SQL – only the schema builder, Eloquent and the query builder (SAFT runs on PostgreSQL, MySQL
    and MariaDB).
  - Models follow the base model pattern: schema definition in `src/Models/Base/`, logic in `src/Models/`.
  - Every business-relevant model logs changes with `Spatie\Activitylog\Traits\LogsActivity` and `logOnlyDirty()`; the
    person making the change is recorded automatically as the causer.
  - Table names with a prefix derived from the id, e.g. `lager_umbuchung_…`.

## 9. Accessing data

Table designer tables have no fixed model. Plugins access them through `App\Plugins\Api\Saft`:

```php
use App\Plugins\Api\Saft;

$stocks = Saft::table('lager_bestaende');                       // InvalidArgumentException if it does not exist
$stocks->query()->where('artikel_id', $id)->get();              // Eloquent query (without the recycle bin)
$stocks->find($id);
$movement = Saft::table('lager_bewegungen')->create(['artikel_id' => $id, 'art' => 'Eingang', 'menge' => 5]);
Saft::table('lager_bewegungen')->update($movement, ['menge' => 4]);
Saft::table('lager_bewegungen')->delete($movement);

Saft::transaction(function (): void { /* several changes: all or nothing */ });
```

| Method | Meaning |
|---|---|
| `Saft::hasTable($name)` | Does the table exist? Check this before showing a page and show a hint otherwise |
| `Saft::table($name)` | table designer table (connected tables read-only) |
| `->label()`, `->name()`, `->fieldNames()` | label, internal name, technical names of the active fields |
| `->isPersonal()` | marked as personal data (table designer, since API 1.17, see chapter 9 “Commands”) |
| `->query()`, `->find($id)` | reading; records in the recycle bin are excluded |
| `->version($record)`, `->update($record, $values, $version)` | optimistic locking (since API 1.10): remember `version()` when reading (e.g. hidden in the form of your page) and pass it to `update()`. If someone has changed the record in the meantime, SAFT throws `StaleRecordException` (`changedBy`, `changedAt`, `currentVersion`) and saves nothing; `currentVersion` allows a deliberate overwrite. Without `$version` SAFT checks nothing |
| `->create($values)`, `->update($record, $values)`, `->delete($record)` | writing; `$record` as model or key |
| `->validate($values, $existing)` | validate without saving |
| `->can('update')`, `->authorize('update')` | data permissions of the signed-in person (`view`, `create`, `update`, `delete`, `export`, `import`) |
| `->formFields(only: [...], except: [...])` | form fields from the table designer for your own forms |
| `->files($record, 'field')`, `->attachFile($record, 'field', $file, $name)`, `->detachFile($record, 'field', $id)` | read, attach and remove files of a field of type “File” (since API 1.8, see below) |
| `->url($record)` | address of the data view with the record selected (without `$record`: the table) – for links from your own pages; the data view checks the permissions (since API 1.9) |
| `->withoutAuthorization()` | copy without permission checks and without row access (read all records, write any), for background work and business logic that needs the whole stock (since API 1.13, see below) |
| `Saft::transaction(fn …)` | several changes as one unit. Each single change (`create`, `update`, `delete`) is already a transaction of its own across the record, totals in master records, files and the activity log (since API 1.10) |
| `Saft::startWork($kind, $parameters)` | Start a [job](#a8-scheduled-tasks) (since API 1.10) as the signed-in person in their current app; returns the address of the job with its progress |
| `Saft::afterCommit($callback)` | An outward effect (e-mail, call to a service) only after the running write has been committed (since API 1.10) – from a `RecordSaved` listener or inside `Saft::transaction()`; it does not run after a rollback, and runs at once when no write is in progress |
| `Saft::notify($person, $notification)` | notification in the bell (see below) |
| `Saft::command($command, $input, trial: false)` | run a command of the command catalogue as the signed-in person; returns the output as an array (since API 1.15, trial run and writing commands since 1.16, see below) |

**Permissions:** every method checks the data permissions of the signed-in person and otherwise throws an
`Illuminate\Auth\Access\AuthorizationException`, which SAFT shows as a message. Without a signed-in person (console,
scheduled task) or for deliberate system bookings, switch the check off with `withoutAuthorization()` – only where it
is intended.

**Row access (API 1.13, from v0.12.0):** If a role may only see certain records of a table, `query()`, `find()` and
the resolution of a key in `update()`, `delete()`, `version()` and the file methods return only those records while a
person is signed in and may view the table; a key that is not visible is “not found”. The same applies to direct
queries on `DynamicRecord`, for example in a listener. Without a signed-in person (console, tasks) nothing is filtered.
**`withoutAuthorization()` also switches row access off** and reads all records – for business logic that needs the
whole stock (checking stock, locking a number, finding conflicts). The risk is the reverse of the data permissions: a
forgotten `withoutAuthorization()` is not a leak, but a **silently wrong result** instead of a message – the listener
of a person with a restricted role sees only a part and calculates with it. SAFT therefore writes a notice to the
system log (`notice`, `row_access.listener_filtered` with plugin and table, once per request, plugin and table) as
soon as a listener reads filtered from a table that is restricted for the person. Check these notices after setting up
restrictions and give the reason for every `withoutAuthorization()` in a comment; the example plugins show this
(`LockArticleNumber`, `StockLedger`, `School`).

**Writing with row access (from v0.12.0, Z3a):** `create()`, `update()`, `delete()` and the file methods check like
the interface whether the person may edit or delete the record (stored state), whether the new state still meets their
condition and whether changed links point to visible records; otherwise a `BusinessRuleException` with `errorCode`
`row_access.denied`, `row_access.left_view` or `row_access.target_hidden`, and the write including its transaction
rolls back. A listener that updates another record on behalf of the person (stock, counters) therefore writes with
`withoutAuthorization()` – otherwise the person's save fails on a table they do not edit at all. A direct
`$record->save()` in your own code is checked too while a person is signed in.

**Validation rules:** `create` and `update` check the same rules as data entry in SAFT: required fields, length,
minimum and maximum, e-mail and URL, unique values, valid values of select lists, existing linked records and the
table's rules. Violations throw an `Illuminate\Validation\ValidationException` with messages per field name. There is
deliberately no way to bypass the rules: if a plugin must write values the rules forbid, adapt the rules in the table
designer. Unknown and computed fields are rejected.

**Values:** fields of type URL expect a complete address with `https://` or `http://`, relations the key of the linked
record, select lists the stored value (not the label), date and time a text such as `2026-11-15` or `2026-11-15
10:30:00` or a date object. SAFT sets computed fields, sequences and “copy from” itself; all changes go to the activity
log. **User fields** (type `user`, B-020) expect the user ID as an integer (`$user->id`); in the database this is a
`bigint` column with an index and no foreign key, because `users` lives on the main connection and the data in
`app_data`. If “Prefill with the creating user” (option `prefill_me`) is on and the field is empty on create, the write
path (`WritePhases`, after “copy from”, before `RecordSaving`) fills in the signed-in person – also for `create()` from
a plugin; without a signed-in person it stays empty. Code that evaluates types with `match` needs a branch for
`'user'`; the plugin API does not change. `create()` and `update()` check a changed value: it must be an existing user,
otherwise there is a validation error. The role in the app is not required, and an unchanged value of a user deleted in
the meantime stays valid.

**Connected tables** (table connector) are read-only through the interface.

**Declaring required tables and fields:** columns are named like the technical names in the table designer – if the
administration renames or deletes a field, the plugin stops working. Therefore declare in the plugin class what it
needs:

```php
public function requiredTables(): array
{
    return [
        'lager_bestaende' => ['artikel_id', 'lagerort_id', 'menge'],
        'lager_orte' => ['bezeichnung'],
    ];
}
```

- As long as the plugin is installed, these tables and fields cannot be deleted, deactivated or renamed in the table
  designer, and the fields' type is fixed. The field list marks them with a puzzle icon.
- If something is missing or deactivated (e.g. because the plugin was installed before the warehouse demo), the plugin
  **rests**: its listeners and data actions do not apply, and the **Plugins** page warns with a list of what is missing.
- Your pages check this with `$plugin->missingDependencies()` (list of readable messages, empty = all present) and show
  a hint instead of an error otherwise. The list also names plugins from `require` that are switched off or resting
  (“Plugin Stock transfer is switched off”).
- Only declare what the plugin cannot work without. Check optional fields (in the example *minimum stock*) when
  accessing them – if they are missing, only that function is skipped.

**Form fields for your own forms:** `formFields()` returns Filament fields with label, validation rules, select lists
and relation pickers as defined in the table designer. Each field's name is the technical name; the fields can be
adjusted like other Filament fields:

```php
...array_map(fn ($field) => $field->columnSpanFull(), Saft::table('lager_bewegungen')->formFields(only: ['bemerkung'])),
```

Show errors of the interface in forms as a message, as the field names need not match your form:
`catch (ValidationException $e) { Notification::make()->danger()->body(implode("\n", Arr::flatten($e->errors())))->send(); }`.

**Files from file fields** (since API 1.8): `files()` returns the files of a field as `StoredFile` (ID, name, type,
size, `contents()`, `stream()`, `url()`). `attachFile()` attaches a file – as a path on the server or as an uploaded
file – and checks file kind (by content), maximum size and number like the form; violations come as
`ValidationException`. `detachFile()` removes a file and deletes it. Both need the **update** permission and are
recorded in the activity log. File fields cannot be set through `create()` and `update()`:

```php
$table = Saft::table('lager_lieferanten');
$file = $table->attachFile($supplier, 'vertrag', storage_path('app/import/contract-17.pdf'), 'Framework contract.pdf');
foreach ($table->files($supplier, 'vertrag') as $existing) {
    $content = $existing->contents();
}
$table->detachFile($supplier, 'vertrag', $file->id);
```

**Notifications in the bell** are sent with `Saft::notify($person, Notification::make()->…)`. Filament's own
`sendToDatabase()` puts them in a queue that is never processed without a queue worker. `Saft::notify()` stores
links of actions that point to SAFT itself (e.g. `Lagerspiegel::getUrl()`) as a path, so they apply to the address
under which SAFT is open, even when the notification is created in a task without a browser and `APP_URL` is wrong
([ARCHITECTURE no. 64](../ARCHITECTURE.md#10-decisions)). Foreign addresses stay as they are.

**Commands** (since API 1.15): `Saft::command($command, $input)` runs a command of the command catalogue that processes
and the assistant use as well ([ARCHITECTURE no. 47](../ARCHITECTURE.md#10-decisions)). It runs as the signed-in
person in their current app, with their table permissions and row access, and returns the complete output. `where`
determines a set of records: a formula condition in the context “selection” (as in a jump link `?where=`). Reading
commands:

| Command | Input | Output |
|---|---|---|
| `record.count` | `table`, `where` | `table`, `reads`, `count` (exact or `null`), `at_most`, `exact`, `class`, `notes` |
| `record.search` | `table`, `where`, `sort` (`[['field' => …, 'direction' => 'asc'\|'desc']]`), `limit` (default 50, at most 200), `fields` | `table`, `reads`, `rows` (key `id` and field values), `count`, `total`, `at_most`, `class`, `notes` |
| `record.get` | `table`, `id`, `fields` | `found`, `record` |
| `record.statistics` | `table`, `where`, `fields` (1–20) | `table`, `reads`, `count`; per field `filled`, `distinct`, `min`/`max` for numbers and dates, `sum`/`avg` for numbers, `distribution` for choice fields |

```php
$open = Saft::command('record.count', ['table' => 'rechnungen', 'where' => "status = 'offen' and faellig_am < today()"]);
if ($open['exact']) {
    $text = $open['count'].' open invoices';
}
$list = Saft::command('record.search', ['table' => 'rechnungen', 'where' => "status = 'offen'", 'sort' => [['field' => 'faellig_am']], 'limit' => 10]);
```

If part of the condition cannot be filtered in the database (class `mixed` or `php`, reasons in `notes`), PHP checks
the rest; it checks no more than `APP_DATA_BULK_MAX` candidates, and then `count` or `total` is `null` and `at_most`
the upper bound. `record.statistics` only takes conditions the database can filter completely.

Writing commands (since API 1.16) write through the RecordWriter with origin `plugin`, with all rules of the table and
the person's permissions and row access:

| Command | Input | Output |
|---|---|---|
| `record.create` | `table`, `values` (field name => value, as stored) | `table`, `id` |
| `record.update` | `table`, `id`, `values`, optionally `version` (optimistic lock) | `table`, `id`, `changed` |
| `record.delete` | `table`, `id`, optionally `version` | `table`, `id` |
| `record.restore` | `table`, `id` | `table`, `id`, `changed` |
| `record.update_where` (since 1.18) | `table`, `where` (condition as for `record.search`, required), `values` (fixed values) | `table`, `count`, `changed`, `records` |
| `document.generate` (since 1.18) | `template` (name of the template in the current app), `id` (record of the base table), optionally `store` | `template`, `table`, `id`, `name`, `stored` |
| `notify` | `to` (`starter`, `role`, `users`), `title`, `text` (text or language => text) | `recipients`, `sent` |

`record.update_where` writes at most `PROCESS_SET_MAX` records (default 200); if the condition hits more, it writes
nothing (`commands.set_too_many`). `document.generate` needs *Documents: generate* and, for `store`, the permission to
edit; the command does not return the document itself, only its name.

With `trial: true` a trial run takes place: writing commands really write and roll back (all checks and plugin events
run), `notify` only counts the recipients. Notifications go out only after the commit.

```php
$trial = Saft::command('record.update', ['table' => 'rechnungen', 'id' => 7, 'values' => ['mahnstufe' => 1]], trial: true);
Saft::command('notify', ['to' => ['role' => 'Buchhaltung'], 'title' => ['de' => 'Mahnlauf fertig', 'en' => 'Dunning run done']]);
```

Commands for runs (since API 1.19) address an instance by its identifier (UUID); whoever may not see or control it
gets the same answer as for an unknown one (`commands.unknown_instance`):

| Command | Input | Output |
|---|---|---|
| `process.status` | `instance` | `table`, `status`, `hits`, `processed`, `failed`, `skipped`, `errors` (per error `code`, `field`, `count`; never values or messages) |
| `process.pause` | `instance` | `status` – pauses a running instance before the next hit (permission as for cancelling); if it is not running, `processes.not_running` |

Emails (since API 1.20): `mail` sends an email to people and addresses; the signed-in person needs the app permission
*Emails: send* (`mail.send`). `document.generate` with `send: true` sends the document to the address of the template
(permission *Documents: send*). Sending happens after the commit, not in a trial; the output only names the number of
recipients (`recipients`, `sent`), never addresses. No valid address: `commands.mail_no_address`; in
rules, runs and processes an email without a recipient is dropped instead (no. 115).

```php
Saft::command('mail', ['to' => ['role' => 'Buchhaltung', 'addresses' => ['revision@example.ch']],
    'subject' => ['de' => 'Mahnlauf fertig', 'en' => 'Dunning run done'], 'text' => 'See SAFT.']);
```

Files and reports (since API 1.21): `file.attach` attaches the files of a file field of another record of the app
(`from`, copied, optionally only with `name`; `replace` replaces), `file.detach` removes uploaded files (all or with
`name`; generated documents stay, output `detached`, `kept`); both with the permissions of `record.update`.
`report.run` runs a report the person can see and may run, named by its stable key (`uuid`); the output has `columns`
with data level, `rows`, `count` and `truncated`. A file (`file`) and attachments to `mail` exist only in a run or
process. Errors: `commands.unknown_report`, `commands.not_a_file_field`, `commands.file_field_full`.

```php
Saft::command('file.attach', ['table' => 'rechnungen', 'id' => $rechnung, 'field' => 'beleg',
    'from' => ['table' => 'vertraege', 'id' => $vertrag, 'field' => 'dokument']]);
$report = Saft::command('report.run', ['report' => $uuid, 'limit' => 100]);
```

Starting jobs (since API 1.22): `export.start` creates an export of a table as a job (`table`, `where` as a formula,
`fields`, `format` `xlsx` or `csv`; the file appears under *Jobs*), `import.start` an import from the file field of a
record of the app (`table`, `from: {table, id, field, name?}`; validation rules run) and `work.start` a job of a kind
with `DescribesParameters` (`type`, `params` according to its schema). All three with the permissions as by hand; the
job begins after the commit. The output names `work` (UUID), `status`, `count` and `file`; nothing waits. Errors:
`commands.export_too_large`, `commands.import_file_ambiguous`, `commands.work_not_startable`, `commands.work_params`;
an export or import not allowed in the master data, or missing permissions, are an authorization error.

```php
Saft::command('export.start', ['table' => 'bestellungen', 'where' => "status = 'offen'", 'format' => 'xlsx']);
Saft::command('work.start', ['type' => 'lager_tafel_inventory_count', 'params' => ['location' => 'A']]);
```

Reports and menu entries (since API 1.23): `report.create` creates a report of the current app, as a copy (`from`,
key of a report) or with a complete structure (`definition` as in the editor), plus `name`, `description` and
`shared`; permission *Reports: create* and reading the base table. `report.update` changes `name`, `description`,
`shared` or `definition`, `report.delete` deletes, both according to the rights on the report; `report.delete`
refuses with `commands.report_in_use` as long as a menu entry or an active run or process needs the report.
`menu.create` creates a menu entry of the app (`label` as text or per language, `report` or `table` as target, without
a target a group, `parent`, `icon`, `position`), `menu.update` changes it (`menu`, key); permissions *Menus: create* or
*edit*. The output returns the key (`report` or `menu`). The commands have the effect `structure`; changes and
deletions cannot be undone.

```php
$copy = Saft::command('report.create', ['from' => $reportKey, 'name' => 'Open orders warehouse A', 'shared' => true]);
Saft::command('menu.create', ['label' => ['de' => 'Lager A', 'en' => 'Warehouse A'], 'report' => $copy['report']]);
```

Errors: unknown command `InvalidArgumentException`, missing permission `AuthorizationException`, otherwise
`BusinessRuleException` with a code (`commands.invalid_input`, `commands.invalid_selection`, `commands.unknown_table`,
`commands.unknown_field`, `commands.selection_not_translatable`, `commands.record_not_found`, `commands.no_trash`,
`commands.unknown_role`); a violated rule is an `App\Commands\FieldRuleException` with code `commands.invalid_value` or
`commands.field_not_writable` and the field name in `$field`. Commands of your own from plugins are planned but not
possible yet.

## 10. Reacting to changes (events)

For every change to a record of a table designer table – through the data view, the import, the interface or a
scheduled task – SAFT fires events (`App\Plugins\Api\Events`):

| Event | When | Typical use |
|---|---|---|
| `RecordSaving` | before saving, after the defaults (sequence, copy from, creating user, number sequences without condition) and the app's rules, **before** computed fields and number sequences with "Assign when" | complete or correct values, reject the change |
| `RecordSaved` | after saving, after the sums in master records and after updating the records that read fields of this record in formulas (`relation.field`, B-166; up to 500 immediately, each also with `RecordSaved`, above that as work without events) | follow-up bookings in other tables, notifications |
| `RecordDeleting` | before deleting (also to the recycle bin) | reject deletion |
| `RecordDeleted` | after deleting | reverse follow-up bookings |

**Rules of the app** (Automation › Rules, ARCHITECTURE no. 78) run before `RecordSaving` or `RecordDeleting`: your
listener sees values a rule has set and can still reject. If a rule rejects, the change does not reach your listener.
If your plugin writes through `RecordWriter`, rules run as well; `WriteOptions::withoutRules()` switches them off for
one write, for example when taking over legacy data. If a rule before saving sets a required field on creation, SAFT
checks the required field only after the rules (no. 80): `RecordChecker::hasDefault()` and `check()` then treat the
field as preset, and if it stays empty, the writer rejects with `BusinessRuleException` and code `rules.required`.
Without rules (`withoutRules()`, on import the argument `rules: false` of the work `record_import`) the required field
applies as usual. **Rules after saving** (no. 79) run after the sums and before
`RecordSaved` or `RecordDeleted`, in the same transaction: your listener sees records a rule has created or changed, and
their writes in turn trigger your events. Such writes carry `WriteOptions::$source` (definition, key, version of the
rule) and the origin `process`; the log holds the rule under `properties.rule`.

**App restored** (since API 1.12): When the super admin restores the data of an app from an app backup, SAFT writes
past the write path, without phases (ARCHITECTURE no. 34): none of the four events, no defaults, no validation rules.
Afterwards, after the commit, `AppDataRestored` follows once with `$app` (uuid), `$backup` (name of the backup) and
`$tables` (internal names). Plugins with their own caches or follow-up data for records reconcile them there; register
like any Laravel listener (`Event::listen(AppDataRestored::class, …)` in the `PluginServiceProvider`).

A plugin registers its listeners in the plugin class; they only run for the given table:

```php
public function recordListeners(): array
{
    return [
        new RecordListener('lager_bewegungen', RecordSaving::class, CheckStock::class),       // class with __invoke
        new RecordListener('lager_bestaende', RecordSaved::class, fn (RecordSaved $e) => …),  // or closure
    ];
}
```

The event provides `$event->table` (internal name), `$event->record` (the record), `$event->value('field')`,
`$event->previous('field')` (value before the change) and, for `RecordSaving`/`RecordSaved`, `$event->creating()` (new
or changed).

- **Set values** in `RecordSaving`: `$event->record->setAttribute('menge', -abs($quantity))`. Computed fields see the new
  value.
- **Number sequences** (field type "number sequence"): SAFT assigns the number on create before `RecordSaving`; the
  listener already sees it but may neither set nor change it – otherwise saving is rejected. Likewise `DataTable::create()`
  rejects a given number (code `dynamic.number_given`) and `update()` a change of an assigned one
  (`dynamic.number_immutable`); simply leave the field out. Only the data import and seeders may bring numbers.
  Empty numbers of existing records are filled only by the job "Assign empty numbers" (`number_backfill`, origin
  `WriteOptions::NUMBERING` without plugin events); its change log entries carry the run identifier `run`. If the field
  has an **"Assign when"** condition (option `assign_when`), SAFT assigns the number only **after** `RecordSaving` on
  the first save on which the condition is true – also on `update()`. The condition therefore sees values your listener
  sets (e.g. a status); the listener itself sees the number only in `RecordSaved`. With a **group** (options
  `group_field`, `group_codes`) SAFT counts per code of the choice in the group field at the time of assignment; if the
  group field has no value, the write path rejects with `dynamic.number_group_missing`.
- **Reject** in `RecordSaving` or `RecordDeleting`: `throw new RecordRejected('Message for display');`. SAFT saves
  nothing and shows “Action not possible” with your message; in an import it appears as an error of the row and the
  whole import is not carried out.
- **Bulk edit** (job `bulk_records`, origin `WriteOptions::BULK`, run identifier `run` = `bulk:<uuid>`): your listener
  sees every selected record as on edit, and **twice**: first in the check phase, which really saves and then rolls back
  (`RecordWriter::trial()`), then on the actual write. A `RecordRejected` in the check phase prevents the whole bulk
  edit; nothing is changed. Register external effects (e-mail, webhook, files outside the database) with
  `Saft::afterCommit()`; they are discarded in the check phase. If the write phase fails, SAFT writes the old values back
  **without** plugin events. Whether a change comes from a bulk edit is recorded in the change log entry (`via: bulk`).
  For the kinds *calculate*, *replace* and *formula*, SAFT computes the new value per record
  (`App\DynamicData\Bulk\BulkChange::resolve()`) before your listener runs; it sees it like an entered value. Records
  without a value or match are not saved at all, so your listener does not see them.
- **Undoing a bulk edit** (S3): every successful bulk action creates a header in `bulk_changes` (identifier, person,
  kind and details per field, changed keys; `App\Models\BulkChange`). The undo is again a job `bulk_records`
  (parameter `undo_of`) with its own identifier `bulk:<uuid>` and origin `bulk`. Your listener sees it like an ordinary
  edit, including the check phase, and a `RecordRejected` only keeps that record as it is (it is reported), not the
  whole undo. `App\DynamicData\Bulk\BulkUndo` reads the old values from the activity log. Since 0.8.1,
  `attribute_changes` holds **raw values** as stored in the database, old and new in the same form (date `2026-09-01`,
  date/time in the application time zone, decimals as text); older entries have new date values in UTC (`…Z`).
  `App\DynamicData\Write\LoggedValue` compares values.
- **Undoing a single change** (B-173): in a record's history, an entry “updated” can be undone field by field
  (`App\DynamicData\History\HistoryUndo`). This is an ordinary edit with origin `ui` and the version at opening; your
  listener sees it like any update, and `RecordRejected` prevents it. The log entry additionally holds `reverts` with
  the id of the undone entry (`WriteOptions::reverting()`, internal; not part of the plugin API). Totals in the master
  record do not take over the note.
- **Follow-up changes** in `RecordSaved` and `RecordDeleted` are written through `Saft::table(…)`. They always run in the
  same transaction as the triggering change (since API 1.10: record, totals, files and activity log): if a listener
  throws there, the triggering change is rolled back as well. If you trigger events yourself, beware of endless loops.
- **Demo data:** while demo data is being loaded (`db:seed --class=…DemoSeeder`), events for plugins are switched off –
  your rules do not apply there.
- **Deleting related records** is rejected by SAFT itself as long as records of other tables refer to them – no
  listener is needed for that.
- On the **Plugins** page the administration sees which tables a plugin listens to.
- Step by step, with setting values and rejecting: [appendix A.5](#a5-listeners).

## 11. Actions in data views

Buttons in the data view of a table (also in detail tables) are registered by the plugin class:

```php
public function dataActions(): array
{
    return [
        new DataAction('lager_bestaende', DataAction::RECORD, fn (DataTable $table): Action => Action::make('lagerUmbuchung')
            ->label('Transfer')
            ->icon('heroicon-o-arrows-right-left')
            ->iconButton()
            ->visible(fn (): bool => Umbuchung::canAccess())
            ->disabled(fn (DynamicRecord $record): bool => (int) $record->getAttribute('menge') <= 0)
            ->url(fn (DynamicRecord $record): string => Umbuchung::getUrl(['artikel' => $record->getAttribute('artikel_id')]))),
    ];
}
```

- `DataAction::TABLE` puts the button above the table (next to “New” and “Export”), `DataAction::RECORD` in every row
  (next to “Details”); there closures receive the record as `$record`.
- The action is an ordinary Filament action: with `url()` it opens a page, with `action()` and `schema()` a dialog.
  Check visibility and permissions in the action itself.
- Rows without a key of their own (e.g. views) get no row actions.
- Step by step: [appendix A.4](#a4-action-in-an-existing-table-view).

**Bulk actions** (since API 1.11): `DataAction::BULK` puts an action for the selected records into the bar above the
table (next to “Change …”). It must be a `Filament\Actions\BulkAction`; its closures receive the selected records as
`$records` (or via `$action->getSelectedRecords()`), intersected with filter and search. Example from “Music school:
planning”:

```php
new DataAction(School::COURSES, DataAction::BULK, fn (DataTable $table): BulkAction => BulkAction::make('musikschuleLektionenSelected')
    ->label('Generate lessons')
    ->visible(fn (): bool => LessonAction::allowed())
    ->schema([/* from, to, skip holidays, preview */])
    ->action(function (Collection $records, array $data): void {
        app(LessonGenerator::class)->run($records->modelKeys(), $data['von'], $data['bis']);
    })),
```

- SAFT provides the frame: only for tables with a single key; hidden as soon as the trash filter is set (so deleted
  records are never included); the limit `APP_DATA_BULK_MAX` is checked before running; the selection is cleared
  afterwards. Your own `hidden()` and `before()` hooks are kept. An action other than `BulkAction` is written to the
  error log with the plugin name and not shown.
- The action checks permissions itself (`visible()`, e.g. a plugin permission of its own). The table switch “Allow bulk
  edit” only applies to “Change …”, not to plugin actions.
- **In the request or as a job:** small amounts (up to a few hundred records, without outward effects) are handled in
  the request, preferably in `Saft::transaction()` (all or nothing). Business processes over many records – creating
  invoices, generating documents, sending e-mails – are built as a **job** of their own (`SaftPlugin::workTypes()`, see
  [appendix A.8](#a8-scheduled-tasks)) and started with `Saft::startWork()` and the keys as parameters; the action redirects to the
  returned address. That way they can later also be started from runs of the rule engine. E-mails and webhooks always
  via `Saft::afterCommit()`.
- **No undo by SAFT:** plugin bulk actions write with origin `plugin`, without a `run` identifier, and do not appear
  under “Recent bulk edits”. A general run log with undo (including created records) comes with the rule engine; until
  then a plugin that needs it offers its own reverse action.
- Bulk actions also appear in detail tables of the table.

## 12. Formula functions and validation rules

Two building blocks extend the table designer without your plugin needing a page of its own.

**Formula functions** for computed fields come from `formulaFunctions()`:

```php
public function formulaFunctions(): array
{
    return [new FormulaFunction(
        name: 'rappen',
        minArguments: 1,
        maxArguments: 1,
        evaluate: static fn (array $args): string => SwissChecks::roundToFiveRappen($args[0]),
        description: __('ch-pruefungen::pruefungen.functions.rappen'),   // explanation in the formula editor
    )];
}
```

- Formulas calculate with decimals: arguments and result are **numbers as text** ("12.35"); calculate exactly
  (`bcmath`), not with `float`. `null` as the result means empty. If an argument is empty, the function is not called –
  the result is empty.
- **Semantics:** what empty, rounding, comparisons and contexts mean is defined by the [formula language
  specification](../concept/FORMULA_SPEC.md) (German); it also lists the reserved names of future functions that a plugin
  must not use.
- **Dates:** plugin functions receive numbers only. The built-in date functions `days_between`, `add_days`, `today`
  and `now` (B-184, B-167) are reserved and calculate in PHP (`Evaluator`) and in SQL (`ReportExpression`). `today()`
  and `now()` always come from PHP in the application's time zone, never from the database (ARCHITECTURE no. 42): a new
  query dialect provides `QueryDialect::dateLiteral()`, `dateTimeLiteral()`, `daysBetween()` and `addDays()` and must
  pass the date cases in `formula-conformance.json`, including those with a date result (`type`).
- **Sorting (B-242, ARCHITECTURE no. 73):** empty values come last, both ascending and descending. Reports and lists
  sort via `QueryDialect::orderByEmptyLast($query, $column, $direction)` (PostgreSQL `NULLS LAST`, MySQL/MariaDB
  `column IS NULL` first); the column may be an output alias. New places that sort use the same method.
- **Values of child records (B-239, ARCHITECTURE no. 74):** a field with `child` (the child table's relation field
  pointing to the base table, `path` then starts at the child table) becomes one correlated subquery per column in
  `ReportQuery`, with the recycle bin and `RowFilter::apply()` of the child table. A new query dialect provides
  `QueryDialect::listAggregate($value, $order)` (values as text, separated by `LIST_SEPARATOR` U+001F, empty ones
  dropped; PostgreSQL `string_agg`, MySQL/MariaDB `GROUP_CONCAT` with a raised `group_concat_max_len`) and `listParts()`
  for the display fields of a relation field (`PART_SEPARATOR` U+001E). `ReportResult` splits, formats, removes
  repetitions and caps at `reports.list_values`. In the editor the reference reads `~<child>/<path>:<field>`.
- **Rounding up and down (B-168):** `roundup`/`rounddown` calculate in PHP with `bcround` (`AwayFromZero`/
  `TowardsZero`). `ReportExpression` translates them without division via `QueryDialect::truncate()` (PostgreSQL
  `TRUNC`, MySQL/MariaDB `TRUNCATE`): first truncate to `Evaluator::SCALE` (12) places like PHP, then to the digits;
  rounding up adds one unit of the last place with the sign of x. A new dialect must pass the cases
  “Auf-/Abrunden (B-168)” in `formula-conformance.json`.
- **Result type (B-167, ARCHITECTURE no. 43):** besides the tree, `FormulaAnalyzer::compile()` returns the type
  (`number`, `date`, `datetime`, `FormulaAnalyzer::typeOf()`); date nodes carry `'type'`. Code that binds a formula to a
  target checks it with `FormulaAnalyzer::assertResult($type, FormulaAnalyzer::targetOf($fieldType))`. In the
  `Evaluator` a date is the text `YYYY-MM-DD[ HH:MM:SS]`; only a number is rounded.
- **Formula editor (B-209, ARCHITECTURE no. 46):** a formula input is `App\Filament\Forms\Components\FormulaEditor`
  (a textarea) with `->context(fn (Get $get): FormulaContext => …)`. The `App\DynamicData\Formula\FormulaContext`
  names the place (`FormulaContextKind`: `Field`, `BulkChange`, `Condition`, `Report`, `ReportCalc`, `RowAccess`), the title, the field groups
  (`FormulaContext::tableGroups()` for a table), the check (`Closure(string): array{state, message}`), the app (plugin
  functions) and optionally an example result. Which functions the editor offers follows from
  `FormulaContextKind::functions()`; `FormulaSpecTest` compares it with the function matrix. A new function thus only
  appears where the matrix allows it; its explanation lives in `tables.formula.tips.<name>` (row access:
  `row_access.form.tips.<name>`). Operators per place come from `FormulaContextKind::operators()` (reports
  `+ − × ÷ ( ) ;`, row access only comparisons, `and`/`or` and brackets); plugin functions only where PHP computes
  (`offersPlugins()`).
- **AI help in the formula editor (B-267, ARCHITECTURE no. 85):** every place with a `FormulaEditor` has it without
  further work as soon as its `FormulaContext` provides groups and a check. `App\DynamicData\Formula\FormulaGuide`
  builds the guide for the model from it: `syntax(kind)` (notation of the kind), `functions(kind, appId)` (operators and
  functions with the English explanations from `tipPrefix()`), `blocks(groups, withChoices)` (building blocks as they
  are inserted) and `for(context, withChoices)`. `App\DynamicData\Assistant\FormulaAssistant` (`suggest()`,
  `explain()`, `availableFor()`; permission `assistant.formulas`, purpose `AiPurpose::Formulas`) asks through
  `AiConversation` with one correction round against `FormulaContext::check()`. Data level 0: a building block may
  carry `type`, `description` and `values` (`FormulaContext::facts($field)` for a field); `values` reach the model only
  with “Send the values of selection fields”, `title` and the example never. A place's own building blocks (e.g.
  `param(x)`) only need `label` and `insert`. A new kind in `FormulaContextKind` needs its branch in
  `FormulaGuide::syntax()`.
- **Name:** lowercase letters, digits and `_`; built-in functions (`round`, `sum` …) cannot be replaced. If two plugins
  use the same name, the first by ID applies – `saft:plugins --check` reports the conflict.
- The function appears in the formula editor under **Functions from plugins**. It is not available in the
  report designer's expressions (these become SQL); computed fields using it can be reported on normally, their value
  is stored.
- If the function throws an exception, the result stays empty and the error is logged – saving does not fail.
- The **formula** kind of the bulk edit knows the function as well (context “bulk edit” of the specification). There SAFT
  calculates strictly (`Evaluator::evaluateStrict()`): a division by 0 is an error per record; the same rules as above
  apply to your function.

**Validation rules** for fields come from `fieldRules()`:

```php
public function fieldRules(): array
{
    return [new FieldRule(
        name: 'iban',
        label: __('ch-pruefungen::pruefungen.rules.iban'),
        types: ['string'],                                    // string, text, integer, decimal
        check: static fn (mixed $value): ?string => SwissChecks::iban((string) $value)
            ? null : __('ch-pruefungen::pruefungen.invalid.iban'),
        description: __('ch-pruefungen::pruefungen.descriptions.iban'),   // what the rule requires (since API 1.6)
    )];
}
```

- The administration selects the rule in the table designer on the field under **Further checks**; it is stored as
  `<plugin-id>.<name>`, e.g. `ch-pruefungen.iban`. Name: lowercase letters, digits and hyphens.
- `check` returns the error message or `null`. Empty values are not checked (that is what "required" is for).
- The rule applies when entering data, when importing and through `Saft::table(…)`.
- `description` (optional) says in one sentence what the rule requires. It appears in the table designer as help text
  for the selected rule, in the data model for the help assistant and in the developer context.
- Step by step: [appendix A.6](#a6-validation-rules).

**If the plugin is missing or resting:** validation rules are skipped, formulas using its functions return empty. The
table designer shows "not available" on the field, and `php artisan saft:plugins --check` lists the affected fields
under **Table designer**.

## 13. Installing, updating, removing

SAFT includes every package under `plugins/` as a Composer repository. Plugins are installed, updated and removed by
the system administration on the console (see [System administration, chapter 7](SYSADMIN_GUIDE.md#7-plugins)):

```bash
composer require saft/lager-umbuchung       # install (folder plugins/lager-umbuchung)
php artisan migrate --force                 # own tables and permissions
php artisan optimize && php artisan filament:optimize
```

For a plugin from its own Git repository, also add it under `repositories` in SAFT's `composer.json`
(`{"type": "vcs", "url": "…"}`). Before delivery: `php artisan saft:plugins --check <id>` without errors, version
increased in `composer.json` or as a Git tag.

After installation, **Administration › Application › Plugins** shows the plugin with version, compatibility and extensions; there the
administration adopts the menu entries and then grants the permissions in role management.

**Switching off:** the administration can switch off an installed plugin on the **Plugins** page, system
administration with `php artisan saft:plugins --disable=<id>` (`--enable=<id>` switches it on again). A switched-off
plugin stays installed but does not take effect: pages, resources and tiles return “not found” (SAFT blocks all Livewire
components in the namespace of the plugin class), menu entries are hidden, listeners, data actions, validation rules
and formula functions rest, scheduled tasks of its kinds are skipped. Plugins that require it through `require` rest as
well. Your plugin does not need to do anything for this. If you need another plugin only optionally, check it with
`Saft::plugin('…')->isEnabled()`; if it is not installed, `Saft::plugin()` throws an `InvalidArgumentException`.

**Removing:** first roll back own tables (`php artisan migrate:rollback --path=…` on the plugin's migrations), then
`composer remove <package>` and `php artisan optimize`. The plugin's menu entries are then hidden automatically;
together with the permissions they can be deleted on the **Plugins** page under **Clean up**. Data the plugin wrote to
table designer tables is kept; its listeners and actions no longer apply.

## 14. Testing

A plugin's tests live in its `tests/` folder and run with SAFT's **Plugins** test suite – on PostgreSQL, MySQL and
MariaDB like SAFT's own tests. SAFT loads the namespace from `autoload-dev` in the plugin's `composer.json`; tests of
plugins that are not installed are skipped.

```bash
vendor/bin/phpunit --testsuite Plugins                           # all plugins
vendor/bin/phpunit --testsuite Plugins --filter CustomerPortal   # only one
vendor/bin/phpunit -c phpunit.mysql.xml --testsuite Plugins      # on MySQL (phpunit.mariadb.xml: MariaDB)
```

Test classes extend `App\Plugins\Testing\PluginTestCase` (part of the plugin API). Every test starts with an empty test
database including roles, permissions, menu and an app “Test app” (B-107): tables, roles and menu groups without an
app end up there. If a test has several apps (e.g. after seeding a demo), pass the app when creating a table
(`DynamicSchemaService::createTable(['app_id' => …, 'name' => …])`); without it SAFT then refuses with
“Please choose an app”.

| Helper | Purpose |
|---|---|
| `$this->actingAsSuperAdmin()` | signs in a person with all permissions |
| `$this->actingWithPermissions(['customer-portal.use', 'data.customers.view'])` | signs in a person with exactly these permissions |
| `$this->createTable('customers', 'Customers', [...])` | creates a table designer table (fields as in the table designer) and returns its `DataTable` |
| `$this->withoutPluginEvents(fn () => …)` | creates test data without listeners reacting – e.g. to bypass your own rules |
| `$this->withoutPlugin('lager-umbuchung', fn () => …)` | switches one plugin off only for the duration of the closure, without a database entry – e.g. to check that your plugin rests when a required plugin is switched off |
| `$this->createTablesFromSchema($path, ['customers'])` | creates tables from the developer context's `schema.json`, see [chapter 15](#15-context-for-external-development-and-ai-agents) |
| `$this->dataView('customers')` | data view as a Livewire test, e.g. for the plugin's buttons (`TestAction::make('…')->table($record)`) |

```php
final class CustomerPortalTest extends PluginTestCase
{
    public function test_start_page_needs_the_permission(): void
    {
        $this->actingWithPermissions([]);
        $this->get(StartPage::getUrl())->assertForbidden();

        $this->actingWithPermissions(['customer-portal.use']);
        $this->get(StartPage::getUrl())->assertOk();
    }
}
```

For forms: `Livewire::test(MyPage::class)->fillForm([...])->call('action')->assertNotified()`. Listeners of an installed
plugin are active in tests.

Example: `plugins/lager-umbuchung/tests/LagerUmbuchungTest.php`.

## 15. Context for external development and AI agents

Whoever writes a plugin for a specific installation – an external company or an AI agent – needs the rules, the plugin
API and the schema of that installation's business tables. SAFT generates this as the **developer context** (in
English, which agents and many developers work with best):

| File | Content |
|---|---|
| `AGENTS.md` | entry point: mandatory rules, environment (versions, languages, databases), commands, definition of done, installed plugins, available formula functions and validation rules |
| `api-reference.md` | every guaranteed class and method with signatures and doc comments – generated from the code, so it always matches the installation |
| `schema.md` | the business tables in compact form: fields, types, field descriptions (what a field means in the business, first in the "Details" column), select values, relations, formulas, checks, table rules |
| `schema.json` | the same, exact (format `saft-schema/1`), e.g. for `createTablesFromSchema()`; per field `description` with the text per language or `null` |

Records, users and credentials of external connections are never included; connected tables appear with their fields
only. Table and field names may still be confidential.

**Generate:**

```bash
php artisan saft:plugin-context --output=plugins/customer-portal/context   # folder (default: storage/app/plugin-context)
php artisan saft:plugin-context --tables=customers --tables=orders         # only these tables
php artisan saft:plugin-context --zip --output=context.zip                 # as ZIP; --without-external without connected ones
```

In the user interface: **Administration › Application › Plugins › "Download developer context"** (permission *Plugins: manage*) with
a selection of tables – this way the administration of a customer installation passes on the context without granting
access to the database. The download is recorded in the activity log.

**Giving it to an AI agent:** the scaffold (`saft:make-plugin`) puts an `AGENTS.md` into the plugin that points to
`context/`; agents such as Claude Code, Codex or Cursor read it on their own. Put the context into
`plugins/<id>/context/` (in the plugin's `.gitignore`) and start the task with "Read AGENTS.md". If the agent works in the
development installation, it can refresh the context with the command above itself.

**Example prompt** for an agent working in the plugin's folder (`plugins/customer-portal`) with the context in
`context/`:

```text
You are developing the SAFT plugin in this folder. First read AGENTS.md and context/AGENTS.md
and follow the rules stated there. The plugin API is described in context/api-reference.md,
the business tables in context/schema.md.

Task: create a page "Open orders" that lists all orders with status "open" for a selected
customer (tables customers and orders) and sets the status to "done" with a "Done" button.
- Access only with the plugin permission customer-portal.use; data only through Saft::table(…).
- Offer a menu suggestion and declare the required tables and fields in requiredTables().
- Texts in German and English.
- Write tests with PluginTestCase; create the tables with
  createTablesFromSchema(__DIR__.'/../context/schema.json', ['customers', 'orders']).

The task is done when
  vendor/bin/phpunit --testsuite Plugins --filter CustomerPortal
passes and
  php artisan saft:plugins --check customer-portal
reports no errors (both commands in SAFT's main folder). Finally, summarise which files you
changed and what the administration has to set up (adopt the menu suggestion, grant permissions).
```

What works well: describe the task in business terms (which tables, what should happen), name the permissions and
state the acceptance commands as the end. An agent without access to the customer installation works with `context/`
only; it creates the tables for its tests with `createTablesFromSchema()`.

**Testing against another installation's schema:** `createTablesFromSchema()` creates the tables from `schema.json` in
your own development SAFT (in passes, including mutual relations and formulas):

```php
public function test_orders_page(): void
{
    $this->createTablesFromSchema(__DIR__.'/../context/schema.json', ['customers', 'orders']);
    $this->actingWithPermissions(['customer-portal.use', 'data.customers.view', 'data.orders.view']);
    // …
}
```

### App definition (`saft-app/1`)

Since B-107 a whole app can be exported as a definition (**Apps** page › action menu › **Export …**, permission
*Apps: export*). The file describes the app completely and is the common basis for packages, later updates and AI
tools; the database remains authoritative, the definition is generated anew with every export
(`App\Apps\Definition\AppDefinition`).

| Key | Content |
|---|---|
| `format`, `saft`, `api`, `exported_at` | `saft-app/1`, SAFT and API version, time |
| `app` | `key`, name and description per language (languages the installation does not offer are kept as well), `source_locale` (the language the app was written in; a hint only), icon, prefix, version, manual per language (Markdown); `saft_min` (minimum SAFT version) only when the app contains something that needs it: the highest version of the components used, from the table `SaftMinimum::SINCE` (B-293, no. 109) – user fields and row-level restrictions `0.12.0`; restrictions with `me()` or `has_role()` and automations `0.18.0`; in the process document `trigger.manual`, parameter type `person`, choice list `options`/`options_of`, task kind `confirm` and the record of a task `record` on `human`/`task.create` (`ProcessFormat::features()`), groups and the form of a view (`form`/`read_only` in the menu target) `0.19.0`. A new component that an older version rejects or silently skips gets an entry there. The validator rejects a definition with a higher `saft_min` (`SaftMinimum::understood()`: maximum of `saft.version` and the table); installing and updating show this as a blocker |
| `plugins` | required plugins with installed version |
| `tables` | tables in the input format of the table designer like `saft-schema/1` (fields with options and field rules, table rules, details), plus `key` per table and field |
| `external_tables` | connected tables only as a reference (name, label, name of the connection – without credentials) |
| `report_links`, `reports`, `menus`, `roles`, `tasks` | as in the configuration package, each with `key`; menus with path (“Lager › Artikel”), parents before children; roles additionally `row_access` (only when present): per table `table` (key of the table), `view` (tree of the *view* restriction with `field_key`, `path_keys`, `master_key`, `exists.table_key`/`via_key` instead of ids) and `formula` (text for readability only), `change` and `change_formula` likewise for the *change* restriction (from v0.12.0); at least one of the two trees |
| `documents` | document templates (part `documents`): `key`, `name`, `table` (base table), `recipient`, `body`, `file_name`, `language_field`, `file_field` (field names of the base table), `email_to`, `email_subject`, `email_body`, `email_reply_to` (email with placeholders), `qr_bill` (QR bill: `enabled`, `position` `page`/`bottom`, `amount`, `currency`, `reference`, `message`, `debtor_name`, `debtor_street`, `debtor_building_number`, `debtor_postal_code`, `debtor_city`, `debtor_country` – texts with placeholders), `formats` (`pdf`, `docx` or `both`; if the key is missing, `pdf` applies), `is_active`, `sort_order`. Sections `{{#table}}` name child tables by name; a copy with a new prefix renames them. The letterhead is not included |
| `automations` | rules, runs and processes (part `automations`, B-142 P5.1, `DefinitionAutomations`): per definition `key` (UUID of the definition), `name` (business key, unique across the installation), `kind` (`rule`, `run`, `process`), `label` and `description` per language, `sort_order`, `log_verbose` and `document` – the `saft-process/1` document of the **approved** version without `key`. Not approved, personal or from the assistant: not included. References in the document: tables and fields by name, reports and menus by key, roles (`to.role`) and templates by name, `call`/`process.start` by business key; specific people (`to.users`, B-262) do not travel. Installing creates them inactive without approval before the roles (start permissions `processes.run.<name>`), sets `to.role` to renamed roles and checks them with the `ProcessValidator` (notes); a copy puts the prefix in front of `name`, calls and start permissions. Updating compares with the latest version; a changed `document` becomes a draft through `ProcessDefinition::revise()`. `saft_min` `0.18.0` |
| `automation_groups` | groups of runs and processes (B-273/W3, no. 107, `DefinitionAutomations::groups()`): per group `key` (UUID), `name` and `description` per language, `sort_order`; only with the `automations` part and only if the app has groups. An automation names its group in the attribute `group` (key). The validator requires a known group (`apps.definition.errors.automation_group`); installation creates groups before the automations, a copy gets new keys and maps `group` along; update knows the object kind `automation_group` (create, change, remove). `saft_min` `0.19.0` (`SaftMinimum::SINCE`). A group's start permission is listed in the roles' permissions as `processes.group.<key>` (B-273/W4, no. 108); the validator requires a group of the package, a copy moves the key |
| `parts` | the selected parts: `reports`, `roles`, `tasks`, `documents`, `automations`, `manual` (`AppDefinition::PARTS`; “Design app” builds without `automations`, `AppDefinition::designParts()`, except in the step Automation) |

**Reports** (`reports[].definition`) list their fields as `{key, path, field, bucket, label}` with `field` =
`table.field`. A **system column** (created/changed at and by) has no field id: `field` is `null` and `system` names
`created_at`, `updated_at`, `created_by` or `updated_by`; the table follows from `path`. In the stored definition
(`reports.definition`) `field` is then `0`. Filters on a person know `eq`, `neq`, `in` (user ids), `is_me` (the
person running the report), `is_empty` and `not_empty`; the export omits `eq`, `neq` and `in` because user ids are
valid in one installation only. A field from child records (B-239) also carries `child` = `table.field` of the child
table's relation field; `path` then starts at the child table.

Every object carries its **stable key** (`key`, UUID), which does not change on renaming. References are given as names
(“bestellungen.kunde_id”, menu path) so that the file stays readable. Not included are records, credentials, the letterhead,
system menus, profiles (roles without an app) and system tasks. `App\Apps\Definition\AppDefinitionValidator::errors()` checks a definition
(required data, keys, field types, references within the app) and reports errors with a path, e.g.
`tables[2].fields[5].type: Unknown field type “foo”.`

## 16. Security

A plugin is program code that runs with all of SAFT's rights. The administration should only install plugins from a
trusted source; for your own plugins check at least:

- Every page has `canAccess()`, every changing action checks the permission again.
- Access to tables only through `Saft::table(…)`; `withoutAuthorization()` only where intended, with a comment.
- Input is validated; no unchecked values in queries, file paths or shell calls.
- No raw SQL, no shell calls, no `eval`; files only under `storage/`.
- Listeners only reject what is wrong in business terms – they apply in all data views and in imports.
- Credentials and keys never in code, but in `.env` or encrypted settings.

## 17. Examples: stock transfer, stock board, Swiss checks and music school planning

Four example plugins ship with SAFT: *Lager-Umbuchung* (stock transfer) shows a business application with a form,
business rules and a tile, *Lager-Tafel* (stock board) is the example for the guides in appendix A, *CH-Prüfungen*
(Swiss checks) shows formula functions and validation rules without pages of its own, *Musikschule-Planung* (music
school planning) shows a planning view and a bulk action for an app that was designed with the AI app designer.

### 17.1 Stock transfer

The plugin `plugins/lager-umbuchung` ships with SAFT and is active in development and demo installations (not in
production with `--no-dev`). It shows every building block on the warehouse demo:

| Building block | File | What it does |
|---|---|---|
| Business form | `src/Pages/Umbuchung.php` | choose an item; “From location” only with stock; quantity at most the stock; note as a field from the table designer; prefilled via `?artikel=…&von=…` |
| Process | `src/StockTransfer.php` | writes two stock movements of the kind “Transfer” (−/+) in one transaction |
| Listener `StockLedger` | `src/StockLedger.php` | every new, changed, deleted or restored stock movement books the stock at the location; issues always negative, receipts always positive; rejects if a stock level would become negative; a stocktaking sets the last count |
| Listener `StockGuard` | `src/StockGuard.php` | stock levels can only be changed through stock movements – creating, editing or deleting them directly is rejected |
| Listener `MinimumStockAlert` | `src/MinimumStockAlert.php` | if an item's total stock falls below its minimum stock, a notification goes to the bell (not for transfers) |
| Row action | `LagerUmbuchungPlugin::dataActions()` | button “Transfer” in every row of *Stock levels*; greyed out without stock |
| Dependencies | `LagerUmbuchungPlugin::requiredTables()` | four tables of the warehouse demo with ten fields; without them the form shows what is missing |

**Permissions:** the page needs the plugin permission *Stock transfer: Perform transfers* and the data permissions
*view* on items and locations, *view*, *create* and *update* on stock levels and *create* on stock movements. The
listener books stock levels without a permission check – whoever only records movements in the data view needs no
permissions on stock levels.

To try it: load the warehouse demo (`php artisan db:seed --class=LagerDemoSeeder`), choose “Create menu entries” under
**Administration › Application › Plugins**, then **Warehouse (demo) › Warehouse operations › Transfer** or the “Transfer” button in **Warehouse (demo) ›
Warehouse operations › Stock levels**. A stock movement “Issue” shows how the stock is booked and – below the minimum stock – the notification
in the bell. The tile **Warehouse: minimum stock** (`src/Widgets/MinimumStockWidget.php`) on the dashboard shows the
items below minimum stock. The user guide (`docs/manual/`) appears as the tab *Stock transfer* in the online help.

### 17.2 Stock board

The plugin `plugins/lager-tafel` (only in development and demo installations) implements every building block from
[appendix A](#appendix-a--step-by-step-guides) once on the warehouse demo. It requires the plugin *Lager-Umbuchung*,
through whose procedure it books.

| Building block | File | What it does |
|---|---|---|
| Table view | `src/Pages/Lagerspiegel.php` | one row per item, one column per location; search, filter “Below minimum stock only” |
| Form with drag and drop | `src/Pages/Lagertafel.php`, `resources/views/lagertafel.blade.php` | drag stock onto another location, quantity in a dialog, booking through `StockTransfer` |
| Tile | `src/Widgets/StockByLocationChart.php` | bar chart: stock by location |
| Buttons | `LagerTafelPlugin::dataActions()` | in the items data view: “Stock matrix” above the table, “Distribute on stock board” per row |
| Listeners | `src/Listeners/` | store the item number in one spelling; locked once stock movements exist |
| Validation rule | `src/ArticleNumber.php`, `LagerTafelPlugin::fieldRules()` | “Item number (warehouse demo)”: one letter, hyphen, four digits |
| Menu suggestions | `LagerTafelPlugin::menuSuggestions()` | stock matrix and stock board in the group *Warehouse (demo)* |
| User guide | `docs/manual/{de,en,fr,it}.md`, `LagerTafelPlugin::manuals()` | tab *Stock board* in the online help, knowledge for the help assistant |
| Scheduled tasks | `src/Tasks/` | “Warehouse: stocktaking reminder” (stock not counted for N days) and “Warehouse: report minimum stock” (bell) |

**Permissions:** *Stock board: View stock matrix* for the stock matrix and the tile, *Stock board: Transfer on the stock
board* for the stock board; plus the data permissions as for Lager-Umbuchung.

### 17.3 Swiss checks

The plugin `plugins/ch-pruefungen` (likewise only in development and demo installations) shows formula functions and
validation rules without pages of its own – so it needs neither permissions nor menu suggestions, and requires no
tables:

| Building block | File | What it does |
|---|---|---|
| Validation rules | `ChPruefungenPlugin::fieldRules()` | AHV number (756.xxxx.xxxx.xx with check digit), IBAN (checksum, CH/LI 21 characters), UID (CHE-xxx.xxx.xxx with check digit), Swiss postal code |
| Formula function | `ChPruefungenPlugin::formulaFunctions()` | `rappen(amount)`: commercial rounding to 5 centimes |
| Check digits | `src/SwissChecks.php` | the algorithms, independent of SAFT – easy to test |
| Translations | `lang/{de,en,fr,it}/pruefungen.php` | labels of the rules, error messages, description of `rappen()` |
| Tests | `tests/ChPruefungenTest.php` | check digits, rules through the interface and in the data view, `rappen` in a computed field |

To try it: in the table designer select “IBAN” under **Further checks** on a text field, or create a computed field
with the formula `rappen(amount * 1.081)`.

### 17.4 Music school planning

The plugin `plugins/musikschule-planung` (only in development and demo installations) works with the tables of the demo
app *Music school* (`php artisan db:seed --class=MusikschuleDemoSeeder`). It shows how a plugin extends an app that was
not built by hand but designed with the AI app designer:

| Building block | File | What it does |
|---|---|---|
| Access to the app | `src/School.php` | table and field names in one place (`REQUIRED` for `requiredTables()`), courses with time slot (duration from the course type), overlap, current and next semester |
| Own view | `src/Pages/Stundenplan.php`, `resources/views/stundenplan.blade.php` | weekly grid per teacher, room or student: blocks by time, colour per subject, overlaps side by side, print view; links with `DataTable::url()` (API 1.9) |
| Listener (rejects) | `src/CourseConflictGuard.php` | `RecordSaving`: teacher or room booked at the same time → `RecordRejected` with a message |
| Listener (notifies) | `src/RoomCapacityHint.php` | `RecordSaved`: more participants than places → notice in the bell |
| Bulk action | `src/SemesterRollover.php`, `src/RolloverAction.php` | copy courses and enrollments to another semester, with a preview in the dialog, in one transaction (`Saft::transaction`); button per row and above the table Semesters |
| Bulk action with calendar | `src/LessonGenerator.php`, `src/LessonAction.php` | weekly lessons for a period, limited to the semester, skipping holidays and existing dates; one dialog for three places (course row, semester row, above the table Courses) |
| Entry page | `src/Pages/Praesenz.php`, `resources/views/praesenz.blade.php` | own Livewire page instead of a form: one row per student, loads existing records and on saving creates missing ones or changes modified ones; opened with `?lektion=` from a row action |
| Listener (notifies with link) | `src/WaitingListHint.php` | `RecordSaved`/`RecordDeleted` on enrollments and courses: place free and people waiting → notice with an action that opens the course via `DataTable::url()` |
| Optional table | `School::hasHolidays()` | the table Holidays (app 1.1) is not in `requiredTables()`; without it, the switch “Skip holidays” stays off |
| Tests | `tests/MusikschulePlanungTest.php` | installs the app from its app definition and tests conflicts, rollover (including “all or nothing”), timetable, lessons, attendance, waiting list and permissions |

**Permissions:** *Music school: planning: View timetable*, *Roll over semester*, *Generate lessons* and *Record
attendance*; plus the data permissions on courses, enrollments, lessons or attendance. Rollover, lessons and attendance write with the permissions of the signed-in person; the conflict check applies as for any
other entry.

## 18. API versions and change log

The plugin API has its own version number **major.minor** (currently **1.23**). It is set in `config/saft.php`
(`api_versions`) and shown under **Documentation › About SAFT XT** and on the **Plugins** page.

| Change | Version | Effect on plugins |
|---|---|---|
| New classes, methods, events, optional parameters | **minor** (1.0 → 1.1) | none – existing plugins keep working |
| Removing or changing a guaranteed method, event or behaviour | **major** (1 → 2) | adapt the plugin |
| Internal SAFT classes, new SAFT versions | none | none, as long as the API version stays the same |

**Rules SAFT follows:**

- Breaking changes only with a new API major version. What is to be removed is first marked as *deprecated* in a minor
  version (`@deprecated` in the code, note in this chapter).
- When API 2 appears, SAFT keeps shipping API 1 for at least twelve months or until the next SAFT major version (both
  versions are then listed in `api_versions`). Plugins with `"api": "^1.0"` count as compatible during that time.
- The guaranteed classes and their public methods, properties and constants, as well as their protected methods (for
  subclasses), are recorded in
  `tests/Feature/Plugins/plugin-api.json`. The test `PluginApiContractTest` fails if any of it changes without a fitting
  increase of the API version, and if a plugin under `plugins/` uses other SAFT classes.

**For plugin developers:** state the lowest minor version whose features you use – e.g. `"api": "^1.1"` if your tests
use `PluginTestCase` – and test your plugin when a new API major version appears, not with every SAFT release. Only use
the guaranteed classes; `php artisan saft:plugins --check` checks this.

### Change log

| API | SAFT | Changes |
|---|---|---|
| **1.15** | 0.15.0 | **Commands** (B-142 P1a.1, no. 47): `Saft::command()` runs a command of the command catalogue as the signed-in person; reading commands `record.search`, `record.get`, `record.count`, `record.statistics` with a selection as a formula condition (chapter 9) |
| **1.23** | 0.18.0 | **Reports and menu entries** (B-142 P4.4, no. 94): `report.create`, `report.update`, `report.delete`, `menu.create` and `menu.update` via `Saft::command()` (chapter 9); new undo mode `UndoMode::Remove` |
| **1.22** | 0.18.0 | **Starting jobs** (B-142 P4.3, no. 93): `App\Work\DescribesParameters` (`parameterSchema()` with `x-effect`, `authorizeStart()`) makes a kind of job startable from runs and processes; `export.start`, `import.start` and `work.start` via `Saft::command()` (chapter 9, appendix A.8) |
| **1.21** | 0.18.0 | **Files and reports** (B-142 P4.2, no. 92): `file.attach`, `file.detach` and `report.run` via `Saft::command()` (chapter 9) |
| **1.20** | 0.18.0 | **Emails** (B-142 P4.1, no. 91): `mail` (to people and addresses, permission *Emails: send*) and `document.generate` with `send` (to the address of the template) via `Saft::command()` (chapter 9) |
| **1.19** | 0.16.0 | **Commands for runs** (B-051 P6a.1a, no. 47, 65): `process.status` (state, counts, errors as code) and `process.pause` (pause a running instance) via `Saft::command()` (chapter 9) |
| **1.18** | 0.16.0 | **Commands on sets and documents** (B-142 P1b.2, no. 47, 52, 63): `record.update_where` and `document.generate` via `Saft::command()`; conditions may compare a link with a fixed key (`kunde = 7`) (chapter 9) |
| **1.17** | 0.15.0 | **Personal data and model view** (B-051 A1b, B-215, no. 53, 62): `DataTable::isPersonal()` – the table is marked as personal data; a plugin that passes numbers to an AI model then reduces small counts and passes on no field values. Output schemas of commands know `x-count` (count of records) and `x-field-value` (value of a field); `record.count`, `record.search` and `record.statistics` also return `table` and `reads` (further tables the condition reads) |
| **1.16** | 0.15.0 | **Writing commands** (B-142 P1a.2, no. 47, 49): `record.create`, `record.update`, `record.delete`, `record.restore` and `notify` through `Saft::command()`; new optional parameter `trial` for the trial run (chapter 9) |
| **1.14** | 0.14.0 | **Languages** (B-194 E3, no. 36): `Saft::locales()`, `Saft::defaultLocale()`, `Saft::localeChain()`; `Manual::LANGUAGES` deprecated (removed with 2.0), manuals and titles in any language, shown through the fallback chain; `MenuSuggestion::$groupKey` and `$subgroupKey` find system groups by their key; `saft:plugins --check` asks for the title of a manual in the default language or in English and names missing active languages |
| **1.13** | 0.12.0 | **Row access** (B-020): `DataTable::query()`, `find()` and the resolution of a key (`update`, `delete`, `version`, files) return only the records the signed-in person sees under the restrictions of their roles; `withoutAuthorization()` reads all. If a `RecordListener` reads filtered from a table restricted for the person, a notice `row_access.listener_filtered` goes to the system log (chapter 9). Writing (`create`, `update`, `delete`, files) checks row access from Z3a (`row_access.denied`, `row_access.left_view`, `row_access.target_hidden`), not after `withoutAuthorization()`. No new classes; behaviour changed, but visible only once a role has restrictions (role form from Z2d) |
| **1.12** | 0.11.0 | Event `AppDataRestored` (app, backup, tables): the data of an app was restored from an app backup, after the commit; the restore does not raise `RecordSaving`/`RecordSaved`/`RecordDeleting`/`RecordDeleted` (chapter 10). Writes into an app that is being backed up or restored are rejected with `BusinessRuleException` (code `apps.locked`) |
| **1.11** | 0.10.0 | `DataAction::BULK` – bulk action for the selected records (Filament `BulkAction`, records as `$records`); SAFT hides it with the trash filter, checks `APP_DATA_BULK_MAX` and clears the selection afterwards (chapter 11). `ReportsPhaseProgress` – progress per phase of a job (appendix A.8) |
| **1.10** | 0.6.0 | Every change through `DataTable` (also `$record->save()` on a record) runs in its own transaction across data and activity log; `RecordSaved` and `RecordDeleted` run **inside** that transaction – if a listener throws there, the triggering change is rolled back (previously only described that way in the documentation). `Saft::transaction()` and `DataTable::transaction()` combine several changes into one transaction (unchanged). Optimistic locking: `DataTable::version()`, `update()` with `$expectedVersion`, `StaleRecordException`. Kinds of jobs: `SaftPlugin::workTypes()`, `Saft::startWork()`, `WorkType`, `WorkPlan`, `WorkStep`, `StepOutcome`, `WritesRecords`, `CleansUp` (clean up on failure or cancellation), `LongSteps` (indivisible long steps such as AI requests). `Saft::afterCommit()` for outward effects only after the commit. New: `DynamicRecord::definition()` (internal, not part of the contract) |
| **1.9** | 0.5.0 | `DataTable::url()` – address of the data view with a selected record, e.g. for links from a timetable |
| **1.8** | 0.3.0 | `DataTable::files()`, `attachFile()` and `detachFile()` plus `StoredFile` – read, attach (with the form's checks) and remove files of fields of type “File” |
| **1.7** | 0.1 | `MenuSuggestion` with optional `subgroup` – menu suggestion into a submenu of the group (third level) |
| **1.6** | 0.1 | `FieldRule` with optional `description`; `SaftPlugin::manuals()` and `Manual` – manuals from plugins in online help and help assistant; `saft:plugins --check` checks them |
| **1.5** | 0.1 | `App\Tasks\TaskType`, `TaskResult` and `TaskSkipped` belong to the API – kinds of scheduled tasks from plugins (`SaftPlugin::taskTypes()`) thus pass `saft:plugins --check` |
| **1.4** | 0.1 | `SaftPlugin::isEnabled()`, `PluginTestCase::withoutPlugin()`. Plugins can be switched off (**Plugins** page, `saft:plugins --disable`); plugins in `require` of `composer.json` count as required – if one is resting or missing, the dependent plugin rests as well |
| **1.3** | 0.1 | `PluginTestCase::createTablesFromSchema()`. Tools (not part of the API): developer context (`saft:plugin-context`, download in plugin administration), `AGENTS.md` in the scaffold |
| **1.2** | 0.1 | `DashboardWidget` (tile label), `FormulaFunction` and `SaftPlugin::formulaFunctions()`, `FieldRule` and `SaftPlugin::fieldRules()` |
| **1.1** | 0.1 | Test base `PluginTestCase` (`actingAsSuperAdmin`, `actingWithPermissions`, `createTable`, `withoutPluginEvents`, `dataView`); protected methods are part of the contract (`PluginServiceProvider::plugin()`). Tools (not part of the API): `saft:make-plugin`, `saft:plugins --check`, test suite "Plugins" |
| **1.0** | 0.1 | First version: `SaftPlugin` (permissions, menu suggestions, task kinds, `requiredTables()`, `recordListeners()`, `dataActions()`), `PluginServiceProvider`, `MenuSuggestion`; `Saft` (`table`, `hasTable`, `plugin`, `transaction`, `notify`), `DataTable` (reading, writing with permissions and validation rules, `formFields`, `withoutAuthorization`), events `RecordSaving`, `RecordSaved`, `RecordDeleting`, `RecordDeleted`, `RecordRejected`, `RecordListener`, `DataAction`; trait `LimitsFormWidth` |

## 19. Developing the core

This chapter is for everyone who changes SAFT itself instead of writing a plugin. Binding are
[`AGENTS.md`](../../AGENTS.md) (rules, commands, when a task is done, in German) and the numbered decisions in
[`ARCHITECTURE.md`](../ARCHITECTURE.md).

**Languages.** SAFT is meant to take on further languages without changes to code, migrations and data structures
(concept [`I18N.md`](../concept/I18N.md), in German, stages E1–E6). Until that is implemented, the guard rails in
[architecture decision no. 36](../ARCHITECTURE.md#10-decisions) (*consequence*) apply to every new feature. Since E1
(v0.12.0) `App\Support\AppLocale` is the single source: `available()` (languages from `config/locales.php`, for values
from files and from outside), `active()` and `activeLabels()` (switched on by the installation, for the switcher and
forms), `default()` (default language, labels are mandatory in it), `chain($locale)` (fallback chain: language,
`fallback` from the configuration, default) and `pick($texts)` (text along the chain, otherwise any one – the single
rule behind `Translations::pick`, `HasTranslatedAttributes` and `AppLock`), `forUser($user)` (stored language if
active, otherwise the default – for mails, notifications and the steps of work),
`documentRegion()`/`documentNumberLocale()` (number format in documents) as well as `bcp47()`, `english()`, `aiHint()`
and `importNumberFormat()` instead of mappings in code. Assistants name the language to the AI with
`aiLanguage($locale)` (English name followed by `ai_hint` with spelling, quotation marks and form of address, e.g.
"Sie", "vous", "Lei"); a new language brings its form of address in `ai_hint`, a new assistant uses `aiLanguage()`
instead of `getLocale()`. The settings are read once per request (`LocaleSettings`, scoped); `Translations::clean()`
always stores `{language: text}`, never a plain text.

**System menus (E2).** Menu entries supplied by SAFT carry a key in `menus.system_key` and no stored text; the texts
live in `lang/<language>/menus.php` under `system` and are read only through `App\Navigation\SystemMenus` (`text()`,
`texts()`, `keysMatching()`; the keys contain dots, so never `__('menus.system.…')`). `Menu::getTranslation()` returns
the stored text of the language, otherwise the one from `lang/`; `getTranslations()` only what is stored. A
**migration creates a new system menu with `system_key` only**, without texts, and adds the text in every available
language to `lang/*/menus.php` (`SystemMenusTest` checks completeness); it is found with `where('system_key', …)`,
never by `label->de` (architecture test 6). Groups without a key (plugins, demos, moving) are found by
`Menu::matchesLabel()` through a matching label in any language. Sorting happens in PHP (`Menu::sortByLabel()`)
because system menus have no stored text.

**Row access: the row access context of the formula language (B-020 Z2a).** A restriction per role and table is stored
in `row_restrictions` (`view_filter`, `change_filter`) as a **tree with field IDs**
(`App\DynamicData\RowAccess\RowFilterTree`), never as text; `RowFilterTree::print()` produces the text through the
`Printer`. It is checked on saving with `RowFilterAnalyzer::compile($formula, $table)`: a subset of the formula language
(comparison of a field, path or system column with a fixed value or `user()`, `and`/`or`, `isblank()`,
`exists(child, condition[, relation])`, `master(relation)`; text and number sequence only with `=`/`<>` (Z3c), no fixed IDs, at most 5
levels, paths only within one connection), details in [FORMULA_SPEC.md](../concept/FORMULA_SPEC.md) section 13
(German). `RowFilterCompiler::prepare()` translates the tree into query builder calls (no raw SQL; only the text comparison
goes through the dialect, see below) and throws when it is no longer valid. `App\DynamicData\RowAccess\RowAccess::rule($table, $action)` returns the person's
`RowRule` (all, none, or OR across the roles; per role *view* ∧ *change* for `create`, `update`, `delete`), held per
person, simulated roles and app; `RowRule::apply($query, $alias, $key)` attaches it to a query. In the write path it acts
through `forWrite()` (Z3a). A field named by a restriction cannot be removed, deactivated or
changed in type (`RowRestrictionUsages`); renaming is free. New formula functions for this context go into the
specification's matrix first (`FormulaSpecTest` compares the column “Zeilenrecht” with `RowFilterAnalyzer::FUNCTIONS`
and `RESERVED`), together with cases in context `row` in the conformance table.

**Person tables (B-020 Z4, no. 77).** The right side of a comparison may also be `me('table'[, 'user_field'])[.field]`
(tree node `['me' => ['table_id', 'user_field_id', 'explicit', 'field_id'?]]`), and `has_role('Name')` is a condition
(`['role_id' => …]`, roles of the table's app). The compiler inserts both as fixed values when preparing: the values of
the own record come from `RowFilterContext::$meValues` (in `RowAccess` via `PersonRecords`, once per person and
reference, `scope: system`, without the recycle bin) as `whereIn`/`whereNotIn`, the roles from
`RowFilterContext::$roleIds` as `whereNotIn(…, [])` or `whereIn(…, [])` (1 = 1 or 0 = 1, so that `or` holds). Neither
exists in the selection context (`RowFilterAnalyzer::ROW_ONLY`). In `saft-app/1` they appear as `me.table_key`,
`user_field_key`, `field_key` and `role_key`; the installer creates all roles first, then the restrictions, and sets
`saft_min` to `0.18.0`.

**Row access at the read sites (B-020 Z2b, no. 37).** The global scope `RowAccessScope` on `DynamicRecord` filters
**every** Eloquent query on records with `RowAccess::forScope()`: unfiltered without a signed-in person, for the super
admin without “view as role”, without a restriction and without the *view* permission on the table (the entry points
check that through `DataAccess` as before). Count, pages, “select all”, recycle bin, detail tables, cascade, the choice
of a relation and jobs (as the person who started them) follow by themselves. Code that needs **all** records because
it implements SAFT's own rules (totals, delete guard, unique values, numbers, counting in the table designer, the label
of a linked record) writes `->withoutRowAccess()` (local scope on the model) and lists the site in
[`tests/Fixtures/read-sites.json`](../../tests/Fixtures/read-sites.json) with `scope: system`; a file with several
classifications gets `"sites": [{scope, count, reason}, …]`. **Architecture test 4** requires exactly as many calls of
`withoutRowAccess()` per file as `system` sites, **architecture test 7** forbids `withoutGlobalScopes()` without an
argument and `newQueryWithoutScopes()` (both would also remove row access); for the recycle bin use `withTrashed()` or
`withoutGlobalScope(SoftDeletingScope::class)`. Subqueries on the same table (a relation to itself) read with
`from('table as alias')`; the scope then uses the alias. Hidden linked records are **shown, not linked**: the list
reads the label without row access and, only for a restricted target table, a column `field__visible` with the scope
(`DynamicTableBuilder::relationVisible()`). A record in `?sel=` that does not exist or is not visible gives 404 when the
address is called. Restrictions cost one query per request (`QueryBudgetTest`); the measurement with many records runs
with `SAFT_MEASURE=1 vendor/bin/phpunit -c phpunit.mysql.xml --filter RowAccessMeasureTest`.

**Row access on the query builder, plugin API and meta test (B-020 Z2c, no. 37).** Read sites that bypass the model and
read `app_data` or a connected connection with the query builder (`->table(` in a file with `qualify()`, `qualified()`
or `ConnectionRegistry`) are listed in the **`query_builder`** part of `read-sites.json`; a `person` site calls
**`RowFilter::apply($query, $table, $alias)`** per table or alias (reports: base in `WHERE`, joins in the `ON`
condition, snapshots through `SnapshotSources`), **architecture test 8** checks `person` ⇔ `RowFilter::apply()`.
Architecture test 4 also counts `DynamicRecord::forMorphType()` (subject of a log entry: only visible records give a
link and a subject). `DataTable::records()` (private) is the one read site of the plugin API: filtered while the
permission check is on, otherwise `withoutRowAccess()` (`person` 1, `system` 1 in the inventory). While a
`RecordListener` runs, `App\Plugins\PluginListenerScope` (scoped) keeps the plugin id on a stack; `RowAccessScope`
reports through `noticeFiltered()` once per plugin and table when the rule is not “all”. **Every `person` site needs a
security test** with a restricted role (trait `Tests\Concerns\RestrictsRows`), marked with `#[CoversReadSite('app/…')]`
(`tests/Support/CoversReadSite.php`) on the class or method in `tests/Feature`; `tests/Unit/ReadSiteCoverageTest.php`
searches the attributes as text and fails when a `person` file has no test or an attribute points to a file that is not
`person`. A new read site therefore means: an entry in `read-sites.json`, for `person` a test with the attribute, for
`system` `withoutRowAccess()` with a reason.

**Row access in the role form, view as person, app definition (B-020 Z2d, no. 37/40).**
`App\Filament\Resources\Roles\Schemas\RowRestrictionFields` builds, in the “Row permissions” tab, a row per table with a permission in the “Table permissions” tab (matrix
`->live()`, falling back to the saved permissions while loading) with a formula input (`FormulaEditor` in the `RowAccess` context, building blocks including the shortcut
`master(relation)`, check in the editor with the summary in words), checks while typing via `RowFilterAnalyzer::compile()` and stores the tree in
`RowRestriction` (`saveRelationshipsUsing`; the textarea is not dehydrated). The summary in words comes from
`RowFilterSummary` using the tree and the texts `row_access.summary.*`; the test count comes from `RowRestrictionProbe`
via `RowAccess::ruleForPerson($person, $table, $tree)` – the one method that builds a rule for **another** person
without changing the login (two `system` read sites). The hint “Restricted view (role …)” comes from
`RowAccess::restrictingRoles($table)` (roles with the *view* permission and a restriction, empty when one role allows
everything), without another query; `DynamicDataPage::restrictedHint()` shows it above the list, `DynamicDetailTable`
as the description of the detail table. Under “View as role” without a person it adds `row_access.hint.no_person`
(`data-row-access-no-person`) when `RowAccess::userBlankWithoutPerson($table)` is true: a *view* restriction of the
roles names `user()` (`RowFilterTree::usesUser()`, also inside `exists()`) or leads via `master()` to a target table
whose restriction does – like `ruleFor()`, the path ends at a role without restriction; from the loaded restrictions,
without a query (B-198). “View as role and person”: `RoleSimulation::start($user, $roles, $person)`
puts `saft.simulated_user` into the session, `applyRoles($user, $ids, $personId)` and `person()` carry it through the
request, `work_items.simulated_user_id` (migration 111) through jobs (`WorkService::create()`,
`WorkRunner::within()`); the key of `RowAccess` has the person as its third part, `user()` is the chosen person under
the view, otherwise empty. Every view has an id (`saft.simulation_token`); `stop()` records it in the cache as ended and
`apply()` discards ended views, because a request still running while the view is ended writes its old session back
(B-070). In `saft-app/1` restrictions travel as `roles[].row_access` (`RowFilterKeys::toKeys()`/
`toIds()`, `DefinitionParts::role()`); `app.saft_min` is then `0.12.0`. The validator checks table and field keys
against the definition, `AppInstaller::rowRestrictions()` translates keys into ids and recompiles the tree against the
created table (an invalid tree aborts so that no role silently sees everything); a copy (`asCopy()`) remaps the keys
with the map from `newKeys()`. In the change plan a changed `row_access` is **risky** (`apps.update.notes.row_access`),
`ChangeExecutor` replaces the role's state. `Role::copyAs()` copies the restrictions of the target app along.
The plan compares a role's permissions and hidden menus as a set (`ChangePlanner::canonicalRoles()`, B-294): a
different order in the package is no change; `DefinitionParts::role()`, `AppDefinition` and `DraftCompiler` write the
permissions sorted.

**Row access in the write path (B-020 Z3a, no. 39).** `App\DynamicData\RowAccess\RowWriteGuard` is the phase “row
access” in `WritePhases`: `beforeSave` (editing, also restoring) and `beforeDelete` check the **stored** state right
after “read-only?” (`row_access.denied`), `afterSave` checks the **new** state before the totals
(`row_access.left_view`) and, per changed link field, the target (`row_access.target_hidden`, with
`RowAccess::forScope()` of the target table like the choice in the form; not when copying). The rule comes from
`RowAccess::forWrite($table, $action)`: bracketing *view* ∧ *change* per role with the permission of the action, Or
across them; if the person lacks the permission of the action altogether, it does not filter – the entry points check
the table permission. If the rule is “all”, there is no query, otherwise one `exists()` over the key per check inside
the transaction (`system` 2 in `read-sites.json`). Exempt are writes with `WriteOptions::checksRowAccess() === false`:
the system origins `recompute`, `seed`, `numbering` and `withoutRowAccessCheck()` – set by `Recalculator::propagate()`
(totals in the master), `Recalculator::follow()` (fields of the master record, B-166), the rollback of an import and `DataTable` after `withoutAuthorization()`; nested writes inherit
the option via `nested()`. The name is deliberately not `withoutRowAccess()`, because architecture test 4 counts that
call as a read site. Import, bulk edit (trial run), undo and recycle bin need no mechanism of their own: the phase's
`BusinessRuleException` fails there per row or record like any other check; the import reports it with the row number.
Tests: `RowAccessWriteTest`.

**Form of a view (B-265, no. 103).** A "data table" menu entry can carry the lists `form` and `read_only` next to
`columns` in `view_config` (field IDs; without `form` no restriction). `App\DynamicData\DataView::resolve($user,
$table, $viewId)` is the one place that resolves a person's view: super admin and `custom_tables.update` full;
`?view=` only if `Menu::visibleFor()` returns the entry; otherwise default, union of the visible restricted entries
or `allReadOnly`. `DynamicFormBuilder::components(…, $view)` leaves out fields not shown and locks read-only ones; the
data page actions (`DynamicRecordActions::create/edit/view/copy/history/rowActions`, `RecordCopier`, `HistoryUndo`) pass the
view on. Bulk edit and import receive `DataView::lockedNames($table, $creating)` as `$locked` (parameter `locked` of
`BulkRecordsWork` and `RecordImportWork`, `RecordImporter::fields/template/analyze/columns`); undoing a bulk edit checks
`BulkUndoActions::fitsView()`. In
the write path `WriteOptions::inView($view)` carries it (only a restricted one; `nested()` and `WriteOptions::rule()`
without), and `App\DynamicData\Write\ViewWriteGuard`, as the second phase after "read-only?", checks the fields that
were set (`DataView::blocked()`): non-empty values when creating, `getDirty()` when updating; rejection with
`BusinessRuleException` code `dynamic.view_read_only`. Plugins (`DataTable`, `formFields()`) know no view;
`WriteOptions` is not in the ApiManifest. In `saft-app/1`, `form` and `read_only` travel in the `data` target as field
keys (`DefinitionParts::menu()`, `DefinitionObjects::menuTarget()`, `AppInstaller` when copying). Tests:
`DataViewTest`.

**Change and delete in the role form, buttons per row (B-020 Z3b, no. 39).** `RowRestrictionFields` shows, per table
with a *Create*, *Edit* or *Delete* permission, a second field `row_access_change.<table>` (not dehydrated, saved via
the first) for `change_filter`; summary and hints cover both trees, `RowRestrictionProbe::count()` also returns
`changeable` via `RowAccess::ruleForPerson($person, $table, $view, $change)`. The Edit, Delete and Restore buttons in
`DynamicRecordActions` ask `App\DynamicData\RowAccess\ChangeableRecords::allows($table, $action, $record, $livewire)`:
rule “all” or `RowAccess::changesAllVisible()` (every role with *view* has the action's permission without
`change_filter`) – no query; otherwise **one** query per page over the keys of the loaded page (`cachedTableRecords`,
without loading), memoized per `RowAccess::writeSignature()` (the same roles with both permissions share the query;
`flush()` invalidates the signature). Read site `system` in `read-sites.json`; the `RowWriteGuard` remains the check,
the buttons are only convenience. A form that is already open stays visible (the action is mounted). Tests:
`RowAccessButtonsTest`. In `saft-app/1` the restriction is `row_access[].change`/`change_formula`.

**Text in restrictions (B-020 Z3c, no. 41).** Single-line text and number sequence are the kind
`RowFilterTypes::TEXT` with `=`/`<>`. The comparison ignores upper and lower case and is otherwise exact, via
`QueryDialect::whereTextEquals($query, $column, $op, $value)`: PostgreSQL `lower(column) = lower(?)`, MySQL and
MariaDB `CAST(LOWER(CONVERT(column USING utf8mb4)) AS BINARY)` on both sides – otherwise the column's collation would
skip accents and trailing spaces. `<>` and `isblank()` treat an empty text like choice fields. The formula language
itself stays exact in the other contexts (conformance cases differing only in case run only in the `row` context).
`RowFilterTextCheck::unmatched($tree)` returns, for the hint in the role form, the `=` comparisons without a match in
the field's table (read site `system`). A new dialect needs `whereTextEquals()` and must pass
`formula-conformance.json`.

**Selection: the selection context of the formula language (B-142 P1a.1, no. 52).** A set of records is determined
by a formula condition in the `select` context (`FormulaContextKind::Selection`), details in
[FORMULA_SPEC.md](../concept/FORMULA_SPEC.md) section 16. `App\DynamicData\Selection\SelectionAnalyzer::analyze($table,
$formula, asPerson: true)` splits the condition at its top-level `and` terms, computes constant parts beforehand
(`today()`, `now()`, `add_days()` on constants) and returns a `Selection` with a pre-filter (trees for the
`RowFilterCompiler` in selection mode: calculated fields as columns, field against field for number and date via
`whereColumn`, choice values without case) and a post-filter (ASTs for `Evaluator::evaluateCondition()`, text without
case). `class()` names *fully translatable*, *mixed* or *PHP only*, `notes` the reason per post-filter term.
`isblank()`, `exists()`, `notexists()`, `user()` and long paths exist only in the pre-filter;
`notexists()` (`whereNotExists`) and `isblank()` on file fields (`RowFilterTypes::FILE`) only in a selection, not in row
access (B-226). On behalf of a person, paths and
`exists()` filter by that person's row access (`RowFilterContext::forSelection()`), every named table needs *view*,
and aggregates in the post-filter are blocked (B-210). `SelectionQuery` executes: `query()`, `constrain()` (pre-filter
on an existing query), `matches()` (post-filter per record) and `count()` (exact up to `APP_DATA_BULK_MAX` candidates,
otherwise `atMost`); read site `person`. `DynamicDataPage::urlFor($table, where: $formula)` builds the deep link; the
filter `SelectionFilter` (`_selection`) only applies in the temporary view. A new function for this context goes into
the “selection” column of the matrix first (`FormulaSpecTest`) and gets conformance cases with `select` and `class`;
the conformance test computes every case mixed and, where possible, entirely in PHP and compares.

**Command catalogue (B-142 P1a.1, no. 47, 53, 55).** What processes, the assistant, plugins and later REST and MCP do
in the business application is a command: a class implementing `App\Commands\Command` (`key()` as `family.name`,
`label()`, `describe($input)`, `inputSchema()`, `outputSchema()`, `effect()`, `trial()`, `undo()`, `dataLevel()`,
`authorize($input, $context)`, `run($input, $context)`), registered in `config/commands.php`. Commands run only through
`CommandExecutor::run($key, $input, $context)`: check the input against the schema and fill in defaults
(`CommandInputException`, code `commands.invalid_input`), `authorize()`, `run()`, check the output against the output
schema (a violation is a `LogicException`, i.e. a bug in the command). Schemas are JSON Schema in the subset of
`App\Commands\Schema\SchemaValidator` (`type`, `properties`, `required`, `additionalProperties`, `items`, `enum`,
bounds, `default`); other keywords are an error. The output schema names the data level `x-data-level` on **every**
property (0 metadata, 1 statistics, 2 choice values, 3 records and keys; enum `DataLevel`); `dataLevel()` is the
smallest of them. `CommandOutputSchemaTest` checks this for every registered command, including `items` and
`additionalProperties`. The command returns **one** complete output in `CommandResult` and never filters itself; the
view for a model is derived by the projector `App\Commands\ModelView` (no. 53, 62). For this the output schema marks
counts of records with `x-count: true` and values of a field (e.g. `min`, `max`) with `x-field-value: true`; a command
that counts records of a table names it in `table` and the tables its condition reads in `reads`
(`RecordCommand::reads()`). If one of them is personal or unknown, counts from 1 to below the threshold become “fewer
than n” and field values count as level 3. The card for the person (`Card` with `CardKind`, closed set
per no. 53) is a reference made of kind, title and selection or record; `Card::url()` resolves it with the current
permissions and returns the jump link `?where=` for a fully translatable selection, otherwise `null`.
`CommandContext::person()` is the only actor until P1a.2 (the signed-in person). The reading commands under
`App\Commands\Records` read through the selection (`SelectionAnalyzer`, `SelectionQuery`) or in `RecordCommand`
(read site `person`); `record.statistics` computes with the query builder and requires a fully translatable selection.
A new command needs texts in `lang/*/commands.php` and tests with a restricted role.

**Runs: `saft-process/1` and the engine (B-142 P1a.2, no. 39, 47–53).** A run is a definition of kind `run` in
`process_definitions` (key, name and description per language, active, `current_version`) with versions in
`process_versions` (JSON document, check result, declared effect, `approved_by`/`approved_at`).
`ProcessDefinition::revise($document, $person)` creates a new version only when the content changed (compared with
sorted keys); the key is fixed after creation because the permission `processes.run.<key>` derives from it
(`ProcessPermissions::sync()` on save). The format is in `App\Processes\ProcessFormat`: root `format`, `kind`, `key`,
`trigger` (so far only `manual`), `params` (`name`, `type` `date|number|text|boolean`, `default`, `required`, `label`
per language), `effect`, `limits` (`max_records`, `max_notifications`,
`expire_hours`) and `steps` with the blocks `select`, `preview`, `foreach`, `command`, `if`.

- **`ProcessValidator::validate($document, $appId)`** checks against the app's data model and returns
  `ProcessValidation` with errors and warnings per path (`steps[2].do[0].values.mahnstufe`). The `SelectionAnalyzer`
  checks the selection (selection context), `ProcessExpressions` values and conditions (process context, FORMULA_SPEC
  §17): `param(name)` and `@name.field` are fixed parts, fields of the hit are field values; `user()` and
  `has_role()` are rejected. A flow for everyone reads `link.field` with the declared effect, a personal or one-time one
  with the person's rights (ARCHITECTURE no. 119): pass the acting person to the validator as `actor`, without one it only
  checks the structure. The validator derives the effect from the blocks and compares it with `effect`.
  `ProcessScope::bind()` marks the value of a `record` parameter with its table (`ProcessScope::RECORD_MARK`); only
  then does `RowFilterAnalyzer` accept `id = param(x)` in the selection context (B-229, addendum to ARCHITECTURE
  no. 63), and `RowFilterCompiler` then compares the key column (`keyColumn()`). Whoever calls `withParam()` for such a
  parameter passes the table along. `param(x).field`, also over links, is a fixed part too (B-234): the parser stores
  the path as `param_path` on the `param` call, `ProcessScope` reads every record along it once per run (with row
  access for `ProcessScope(asPerson: true)`, as the runner sets it for proposals and personal runs, otherwise without),
  and `readTables()` names the tables read, from which `ProcessValidator` derives reading for the effect.
- **References (B-142 P5.2, ARCHITECTURE no. 98):** During `ProcessReferences::collect($check, $rename)` the validators
  report which tables and fields a document names. `ProcessExpressions` and `RuleExpressions` report formulas and texts
  themselves (`compile()`, `simple()`, `selection()`, `interpolate()` per language); `FormulaReferences` reads the
  unbound tree with base table and `ProcessScope` for this (own fields, paths, child tables, `@name.field`,
  `param(x).field…`, `me('t').field`). The validator reports field names outside formulas at their path:
  `field($table, $name, $path)` or `references()->name($path, $table, $name, key: true)` for keys of `values`/`set`.
  **Whoever adds a block or command that names fields by name reports them this way**, otherwise they are missing from
  the "Used in" tab and are not updated on renaming (CONFIG_PERSPECTIVE §8 no. 3). With `$rename` the changes are
  produced at the same time (`ReferenceSet::apply()`); values under the keys `ReferenceSet::STRUCTURE` (`id`, `as`,
  `name` …) are never changed. `ProcessUsages` uses this for the tab (`of()`), blocking deletion (`blockingField()`,
  `blockingTable()`, `warningsForField()`) and renaming (`renamePlan()` before, `applyRename()` after renaming the
  column in `DynamicSchemaService::updateField()`).
- **`ProcessApproval`**: `approve($version, $person)` requires *Processes: manage* and every permission of the effect
  (`missingRights()`); `problem($version)` re-checks (person active, permissions, effect, data model), `invalidate()`
  switches the definition off only on the change from active to inactive (reason in `approval_problem`), holds its
  open instances (`ApprovalHold`, `approval_hold`), writes an `invalidated` row to `rule_runs` for rules and notifies
  the managers with a link (B-225, ARCHITECTURE no. 83).
- **Immediate approval check (B-225):** `ApprovalTriggers` listens to removed permissions and roles (spatie events,
  `permission.events_enabled`), deleted roles and permissions, deactivated or deleted accounts, deactivated apps and
  changes to tables and fields, and reports persons or apps to `ApprovalWatch` (scoped). The collector checks after the
  response (`defer()`) once per definition; in tests call `flush()` yourself. Code changes permissions and roles only
  with spatie's methods (`revokePermissionTo()`, `removeRole()` …), not via `roles()`/`permissions()` with
  `attach`/`detach`/`sync` (**architecture test 12**); whoever has to save past spatie (Filament forms) reports
  `ApprovalWatch::role()` or `user()` afterwards. The `ProcessRunner` checks before every piece,
  `ProcessService::confirm()`/`resume()` refuse a held instance with `processes.approval_hold`.
- **`ProcessService`**: `start($definition, $input, $person)` (permission, active, approval, one open instance per run,
  parameters via `params()`), `confirm($instance, $deselected, $person)`, `resume()`, `cancel()`; each action starts or
  drives the job `ProcessWork`. Only hits the person can see may be deselected.
- **`ProcessRunner`** executes one piece: `select` freezes the hits with their version in `process_instances.hits`,
  `preview` stops (state `waiting`), `foreach` processes one transaction per hit via `RecordWriter::batch()` with
  origin `process` and the optimistic lock from the preview. It acts as the actor **declared effect**
  (`CommandContext` with `DeclaredEffect`), not as the person; `WriteOptions::process($run, true)` switches off the row
  access phase in the RecordWriter for it (no. 39), and only the runner may act this way
  (`ArchitectureTest::test_only_the_process_runner_acts_with_a_declared_effect`). Every step is in `process_steps`
  (block, hit, command, state, duration, on errors code and field, never values); a restart after an abort skips what
  the journal already holds. `ProcessBudget` counts the limits.
- **Views:** `ProcessSummary::lines($document, $description)` produces the summary in sentences (start dialog and
  resource; with `manualStart: false` without “Is started by hand.”), `RuleSummary::lines()` that of a rule. Both
  take the plain text for tables, fields, parameters and values from `SummaryText`; a line may carry `detail`
  (“Exact condition”), `SummaryText::inline()` appends it where nothing can be expanded. A new block or command gets
  its sentence in `ProcessSummary::sentence()` or `command()` and texts under `processes.summary.*` in all four
  languages. `Card::preview()` and `Card::instance()` are the cards of a run; `Card::url()` leads to the instance page
  or, with `?process=<uuid>`, to the data view. `ProcessHitsFilter` filters this view to the frozen hits, with the
  person's row access; it is not saved.
- **Flow diagram (B-287, ARCHITECTURE no. 120):** `ProcessSummary::tree($document)` returns the block tree with the same
  sentences; `lines()` is built from the same tree. `FlowDiagram::forDocument()` and `::forInstance()` add icons and the
  state from `InstanceProgress` (log and position). A new block with steps of its own needs its branches in
  `ProcessSummary::nodes()` and an icon in `FlowDiagram::ICONS`; `FlowDiagramTest` compares diagram and summary in all
  languages, add the block to `everyBlock()` there. View: `filament.processes.diagram`, on the instance page in the
  Livewire component `ProcessFlowDiagram`.
- **Interface:** resource `ProcessDefinitions` (JSON with check result, summary, effect, approve, instances),
  `StartProcessAction`, resource `ProcessInstances` with the Livewire component `ProcessInstanceMonitor` (preview,
  confirm, cancel, resume) and `ProcessStepsTable`; menu `automation.runs` (migration 123).
- **Tests:** `tests/Feature/Processes` with `ProcessTestCase` (table with dunning fields, dunning run, `drive()` drives
  the job to the waiting point); browser `ProcessRunsTest`. A complete example is
  `MusikschuleDemoSeeder::dunningRun()`.

**Undo, personal runs, schedule (B-142 P1b.1, no. 50, 51).**

- **Undo:** one shared job `UndoWork` with sources (`UndoSource`): `BulkUndo` for the bulk edit, `ProcessUndo` for an
  instance. `UndoLog` reads the old values per run id from the change log; the instance is the head (`undone_at`,
  `undone_by`, `undo_result`, status `undone`), not an instance of its own. `ProcessUndo::problem()` says why not
  (permission, open, already undone, no log, table restored). The log names fields by their name at the time;
  `UndoLog::logged()` maps them to today's field via `FieldNameHistory` (renaming, creating and deleting fields are
  in the log themselves, B-284, no. 102). What no longer exists or is inactive is in `lost` and in the result under
  `lost_fields`.
- **Personal runs:** `PersonalProcesses` (`create`, `save`, `copy`), `ProcessValidator::validate(…, personal: true)`
  (limit `max_records` required, `notify` only to `starter`, no effect), `CommandContext::forPersonal()` – runner and
  undo act with the owner's permissions and row permissions. `ProcessNotices` reports interventions by the management.
- **Schedule:** task type `ProcessStartTask` (`process_start`, parameter `definition` = UUID) calls
  `ProcessService::startScheduled()`; origin `ProcessInstance::SCHEDULE`, a run for everyone without a person, a
  personal one as a job of its owner. `ProcessSchedule` finds a run's tasks, sets the owner's schedule (`setPersonal`),
  pauses it when switched off (`pause`) and deletes it with the run. The validator checks `schedule.preview`
  (`wait` | `skip`), the runner evaluates it at the `preview` block.
- **Expiry (B-223):** the runner sets `process_instances.expires_at` on entering `waiting` or `paused`
  (`ProcessExpiry::deadline()`: `limits.expire_hours` or `AppSettings::$process_expire_hours`); `confirm()`/`resume()`
  clear it with a conditional update that no longer continues an instance expiring at the same moment (code
  `processes.expired`). `ProcessExpiry::expire()` cancels under a row lock, writes the log line with the pseudo block
  `ProcessExpiry::BLOCK` (`~expired`, not a valid block key) and the codes
  `processes.preview_expired`/`processes.paused_expired`, and notifies via `ProcessNotices::expired()`. Called by the
  system task `ProcessExpireTask` (`process_expire`), by `ProcessService::open()` (without cron), on confirming and
  resuming and when the instance page opens. `ProcessDefinition::openInstance()` does not count expired instances;
  `ProcessInstance::displayStatus()` returns `expired` for display (“Expired”); it is never stored.
- **Tests:** `ProcessUndoTest`, `PersonalProcessTest`, `ProcessScheduleTest` (also via the web cron), `ProcessExpiryTest`.

**Sets and documents (B-142 P1b.2, no. 47–50, 52, 63).**

- **Commands:** `record.update_where` (command, `RecordUpdateWhere::max()` = `commands.set_max`), `record.create_each`
  (not a command of the catalogue but a step of the runner: children via `ProcessFormat::childRelation()`, one
  `record.create` per child, then `then` as `record.update` on the child) and `document.generate`
  (`DocumentGenerate`, `DocumentGenerator` with the effect as actor, `RecordContext` in system mode). `as` on the
  `foreach` makes the hit available as `@name` (`ProcessScope`).
- **Collection file:** `CommandContext::withCollector()` passes each document of a block with `collect` to
  `ProcessFiles` (`processes/<uuid>/parts/<block>/<hit>.pdf`); before *Done*, `ProcessFiles::assemble()` combines the
  parts of the finished steps via `DocumentBatch::assemble()` and writes `process_instances.files` (migration 131).
  Download via `ProcessFileController` (route `processes.file`, policy `download`), cleanup in
  `WorkPruneTask::pruneProcessFiles()`.
- **Parameter `record`:** `ProcessFormat::RECORD_PARAM`; `StartProcessAction::recordSelect()` offers the records
  visible to the person, `ProcessService` checks the value with their row access, `ProcessStartTask` skips the
  schedule (`tasks.results.process_record_param`).
- **Selection:** `RowFilterAnalyzer` and `RowFilterCompiler` allow, in selection mode, a link `=`/`<>` a fixed key
  (no. 63); row access stays without.
- **Undo:** `ProcessUndo` includes `document.generate` only when filed, orders the records by their earliest step
  (children before the master record) and reports remaining documents; `UndoLog` skips computed fields.
- **Tests:** `ProcessSetCommandsTest`, `ProcessDocumentsTest`, `ProcessRecordParamTest`,
  `DemoSeedersTest::test_musikschule_invoice_run_…`. A complete example is `MusikschuleDemoSeeder::invoiceRun()`.

Plugins do not start runs yet; a command `process.start` comes with a later stage.

**Assistant · Data: runtime (B-051 A1a, no. 51, 53, 56, 57).** SAFT drives the tool loop, not the provider SDK:

- **Message model** in `App\Ai\Agent`: `AgentMessage` with blocks (`TextBlock`, `ToolUseBlock`, `ToolResultBlock`,
  `DocumentBlock`, `ImageBlock`), `ToolDefinition`, `AgentReply` (stop reason, usage). The interface
  `AgentClient::turn($system, $tools, $messages, $answer)` is provider-neutral; `AnthropicAgentClient` translates (own
  keys `x-…` in the schema are removed, the last tool gets the cache point). With `$answer = true` the model must answer
  and may not call a tool (in the Anthropic client `tool_choice: none`); the tools are still sent, because the history
  contains calls and the cache needs them. In tests `Tests\Fakes\FakeAgentClient`
  replaces the provider (`text()`, `tool()`, `fail()`, recorded `calls`).
- **Session and turn:** `AssistantSession` (person, app, mode, context, usage) with `AssistantMessage` (blocks in JSON,
  kind `answer`, `question`, `error`). Every question starts the work `AssistantTurnWork` (`assistant_turn`); a step is
  one model call with the tools after it (`AgentLoop::step`). Limits in `config/ai.php` under `agent`
  (`max_model_calls` 12, `max_tool_calls` 20, `history_turns`); the last allowed model call is made with
  `$answer = true`. If a turn still ends at a limit, `DataAssistant` appends the cards of the turn to the error message
  (`assistant_chat.errors.limit`).
- **Profile and tools:** `AgentMode` (today only `data`, permission `assistant.data` per app), `DataProfile`
  (instructions, app description and app manual, highest data level). `ToolRegistry` selects the tools by mode and
  data level: `schema`, `pages`, `validate`, `ask_user`. A tool (`AgentTool`) takes a JSON schema as input; SAFT checks
  the input with the `SchemaValidator` before it runs and returns errors as `tool_result` with a code
  (`invalid_input`, `unknown_tool`, `forbidden`, the code of the `BusinessRuleException`). The tools apply with the
  permissions of the person (`DataAccess::current`, `PersonSchema`, `PersonMenu`); `ArchitectureTest` forbids bypassing
  the permissions under `app/Ai`.
- **Answer:** `DataAssistant::html()` replaces links `[text](page:KEY)` with the person's menu entries; unknown keys
  and links to the outside become text. The interface is `App\Livewire\AssistantChat` in the window
  `saft-data-assistant` behind its own button with a star (since P6a.2a; before, the second tab behind **?**).
- **Tests:** `tests/Feature/Ai/DataAssistantTest.php`, `tests/Unit/Ai/AnthropicAgentClientTest.php`.

**Assistant · Data: numbers, cards, budget (B-051 A1b, no. 53, 55, 57, 62).**

- **Commands as tools:** `App\Ai\Tools\CommandTool` turns a command of the catalogue into a tool (`RecordCountTool` →
  `record_count`, `RecordStatisticsTool` → `record_statistics`; underscore instead of dot because the provider allows
  no dots). It runs the command through the `CommandExecutor` as the person and gives the model only the view of the
  projector (`ModelView::project()` with the maximum level from `AgentContext::$maxLevel` and
  `AiConfig::personalThreshold()`).
- **Cards:** `AgentLoop` assigns identifiers `c1`, `c2`, … per session and stores the card with the exact number in
  `ToolResultBlock::$meta['card']` (never sent to the provider). The model writes `[[card:c1]]`;
  `DataAssistant::html()` inserts `livewire.partials.assistant-card`, with the link from `Card::url()` under the
  current permissions; unknown identifiers are dropped.
- **Limits and audit:** token budget per session `AppSettings::$ai_session_token_budget` (`AgentLoop::overBudget()`),
  model per assistant through `AiPurpose` and `AiConfig::model($purpose)`; clients get the purpose with
  `withPurpose()` (also `ChatClient` and `AssistantClient`; the fakes record `purposes`). `AiUsage::log(..., tools:)`
  writes the number of tool calls.
- **Personal data:** `CustomTable::isPersonal()` (column `is_personal`), in `saft-schema/1` and `saft-app/1` as
  `personal` of the table; `SelectionAnalyzer::touchedTables()` returns the tables a condition reads.
- **Tests:** reference queries in `tests/Feature/Ai/DataAssistantReferenceTest.php` (`FakeAgentClient::tool()` and
  `results()`), projector in `tests/Feature/Commands/ModelViewTest.php`, marker in
  `tests/Feature/DynamicData/PersonalTablesTest.php`.

**Assistant · Data: proposing runs (B-051 P6a.1a, no. 51, 54, 65).**

- **Draft in steps:** `App\Ai\Proposals\RunProposal` (proposal type “run”) keeps the draft in
  `assistant_sessions.draft`: a selection (`select` “auswahl”) and a `foreach` block (“je_treffer”). The tools
  `draft_select` (name, table, condition; counts via `record.count`), `draft_step` (set, replace or remove a step per
  hit) and `draft_check` (check and trial run) answer with the check result with path and code; `propose_process`
  creates the proposal, with `after` as the next step after a finished run of the session. `process_status` and
  `process_pause` call the commands of the same name. The model addresses a run only by the identifier of its card
  (`c1`, …), resolved by `RunReference`; it never sees the UUID.
- **Contract:** `ProposalType::propose()` (formerly `apply()`) creates the proposal and returns the card; it applies
  nothing, execution only follows approval.
- **Engine:** `ProcessService::propose($user, $appId, $document, $session, $after)` checks with
  `ProcessValidator::validate(…, proposal: true)`, freezes the hits, makes a trial run via `ProcessTrial` (at most
  `ProcessTrial::SAMPLE` = 20 hits, rolled back) and suggests `limits.max_records`.
  `approve($instance, $user, $limits, $deselected, $confirmed)` requires the confirmation of every sensitive step
  (`ProcessService::RISKY`: `record.delete`, `record.update_where`), `reject()` discards, `pause()` pauses.
  Migration 135 adds `definition`, `assistant_session_id`, `parent_id`, `proposal` and `approved_at` to
  `process_instances`; states `proposed`, `rejected`, `replaced`, origin `assistant`. `ProcessInstance::head()` is the
  first run of a sequence, whose identifier `assistant:<uuid>` all members share.
- **Permissions:** `ProcessInstancePolicy` – control (`update`) only the person, undo (`undo`) only on the first run,
  pause and cancel (`cancel`) also the management.
- **Interface:** approval, discarding and pausing in `ProcessInstanceMonitor`, list `ListAssistantRuns` with the trait
  `RunListTabs`, card `livewire.partials.assistant-card`.
- **Tests:** `tests/Feature/Processes/AssistantProposalTest.php`, `AssistantProposalPageTest.php`,
  `ProcessInstanceCommandsTest.php`, `tests/Feature/Ai/DataAssistantRunTest.php`, in the browser LAU-15 to LAU-20 in
  `tests/Browser/ProcessRunsTest.php`.

**Assistant · Data: selection card, save for me, request (B-051 P6a.1b, nos. 51, 53, 65, 66).**

- **Selection card:** the tool `App\Ai\Tools\ChooseRecordTool` (`choose_record`: `table`, `where`, `question`;
  level 1) counts via `record.count`, returns `Card::selection()` and ends the turn (`AgentLoop::ENDS_TURN` next to
  `ask_user`). `App\Ai\RecordChoices` reads the rows of the card (at most `LIMIT` = 20) via `record.search` as the
  signed-in person, labelled as in the start dialog; none of it goes to the model.
  `DataAssistant::choose($user, $session, $card, $key)` only accepts a choice on the card the last turn ended with
  (`openSelection()`), and only a hit the card shows now; Livewire method `AssistantChat::choose()`, view
  `livewire.partials.assistant-selection-card`.
- **Reference:** the choice becomes a message of the person with a `TextBlock` whose `$meta['choice']` holds card,
  reference, table and key. Like `ToolResultBlock::$meta`, `TextBlock::$meta` never goes to the provider; the model
  only reads the text with the reference `r1`, `r2`, … `App\Ai\Tools\RecordReference` collects the choices of the
  session (`choices()`), resolves a reference (`resolve()`, otherwise `assistant.record_unknown`) and assigns the next
  one (`next()`).
- **Flowing back:** `draft_select` takes `params: [{name, label, ref}]` (at most three) and sets one parameter `record`
  per entry with the table of the choice; `RunProposal::store()` keeps the binding parameter → reference in the draft
  (`bindings`), the definition contains no key. `draft_check` and `propose_process` resolve the bindings with
  `RunProposal::boundParams()`; `ProcessService::propose(…, $params)` checks them as in the start dialog, `approve()`
  checks them again (`processes.param_invalid`). In proposal mode the checker only allows parameters of the type
  `record` (`proposal_param`).
- **Save for me:** `PersonalProcesses::fromInstance($instance, $user, $name, $description, $maxRecords, $preview)`
  builds the definition with `fromProposal()` (limit, parameters required, optionally a `preview` block with the ID
  `PersonalProcesses::PREVIEW_ID` after the selection), creates the personal run, sets `source_instance_id` and logs
  `saved_from`. Interface: `SaveForMeAction` on `ViewProcessInstance` (`?action=save_for_me` opens it directly),
  display “Saved as”.
- **Parameters on saving (B-228, addendum to no. 51):** `App\Processes\ParamSuggestions::suggest($document,
  $reference)` lists fixed values of the definition as candidates (name, type, label in all languages, default,
  preselected, places); `apply($document, $chosen, $reference, $locale)` checks each chosen default with
  `ProcessExpressions::constant()` (`FieldRuleException` `processes.param_default`), inserts `param(name)` at the
  positions the parser reports (`pos`) and appends the parameters. The reference is
  `PersonalProcesses::reference($instance)` (`started_at`). `fromInstance(…, $params)` takes the chosen ones by name;
  `fromProposal()` makes only “record” parameters required. The dialog shows them as a fixed repeater `params`.
  Tests: `tests/Feature/Processes/ParamSuggestionsTest.php`, `AssistantSaveRequestPageTest.php`, browser LAU-29 and
  LAU-30.
- **Request:** `App\Processes\ProcessRequests` with `request()`, `withdraw()`, `accept()` (copy of the requested
  version via `PersonalProcesses::copy(…, personal: false, version: …)`) and `decline()` (reason required,
  `FieldRuleException` on `reply`); `canDecide()` means managing the app's runs. Text at most `MAX_TEXT` = 2000
  characters. States as constants `ProcessDefinition::REQUEST_*`, `hasOpenRequest()`; notifications via
  `ProcessNotices::requested()` and `requestDecided()`. Interface: `ProcessRequestActions` (view and edit pages),
  `ProcessRequestSection` (“Origin and request”), filter `requests` in `ProcessDefinitionsTable`. Migration 136.
- **Plugin API:** unchanged at 1.19; none of the new classes is in the `ApiManifest`.
- **Tests:** `tests/Feature/Ai/DataAssistantChoiceTest.php`, `tests/Feature/Processes/AssistantSaveRequestTest.php`,
  `AssistantSaveRequestPageTest.php`, in the browser LAU-21 to LAU-27 in `tests/Browser/ProcessRunsTest.php`.

**Form assistants as a chat (B-211, no. 67).** The assistants for reports, tables and document templates
(`ReportAssistant`, `TableAssistant`, `TemplateAssistant`) stay as they are; only their interface is shared:

- **Trait** `App\Filament\Concerns\ChatsWithAssistant` for the page that holds the editor (`ReportDesigner`,
  `CreateCustomTable`, `EditCustomTable`, via `AssistsDocumentTemplate` the template pages). The page provides
  `assistantName()` (`reports`, `tables`, `tables_edit`, `templates`), `assistantSubject()` (key of the saved subject,
  `null` when creating), `assistantAvailable()`, `assistantTexts()` and `assistantTurn($user, $prompt, $history)`: it
  asks its assistant, applies a valid proposal to the editor itself and returns an
  `App\Ai\FormAssistant\FormAssistantTurn` (status, text, history, lines, `applied` or `pending`). Optionally
  `assistantSnapshot()`/`restoreAssistantSnapshot()` for **Undo**, `applyAssistantPending()` and
  `afterAssistantApplied()` for a proposal with **Apply** (adjust table), `afterAssistantReset()`.
- **Confirming:** After a question (`assistantAwaitsAnswer`) an empty field becomes `assistant.chat.confirm_text`;
  `confirmAssistant()` is the “Yes, do it” button. If the question has answers (`FormAssistantTurn::$options`, from
  `options` of the answer schema via `AiConversation::options()`, at most 4; B-252), they are stored as `meta.options`
  on the message and shown as buttons in the panel; `answerAssistant($option)` sends one via `askAssistant()`, an empty
  field becomes the first one (`assistantEmptyAnswer()`). A new answer schema with `kind: question` gets `options` as a
  required array (no `null`, limit `ProposalSchema::MAX_UNIONS`) and `AiConversation::OPTIONS_INSTRUCTION` in the
  system prompt. A `BusinessRuleException` of the assistant becomes `assistantError`
  below the input field, an invalid proposal an error message in the history.
- **Conversation:** `App\Ai\FormAssistant\FormAssistantSessions` stores it as an `AssistantSession` in mode `design`
  with `context = {assistant, subject}`; messages are text blocks with `$meta` (`lines`, `applied`, `pending`, `options`,
  `undone`), the history for the model and a waiting proposal are in the draft (`draft.history`, `draft.pending`).
  `loadAssistant()` in `mount()` loads the last conversation about the subject; `attachAssistantSession($id)` after
  the first save attaches a conversation from creating to the new subject. No migration; cleanup via the existing
  system task.
- **View:** `filament.assistant.dock` with `['assistant' => $this->assistantView()]`, fixed position, so it also works
  as a `View` component inside a form (without its own `<form>`). `assistantToggleAction()` provides the header button;
  it sends the browser event `saft-assistant-toggle`, an applied proposal sends `saft-assistant-applied` (closes the
  panel below 1280 px). Alpine `$persist` remembers open/closed per assistant.
- **Data assistant:** `AssistantChat::confirm()` and an empty field only agree to a question without `options`
  (`openQuestion()`); with an open question the send button is called “Reply”.
- **Plugin API:** unchanged 1.19.
- **Tests:** `tests/Feature/Reports/ReportAssistantTest.php`, `tests/Feature/DynamicData/TableAssistantTest.php`,
  `tests/Feature/Documents/TemplateAssistantTest.php`, `tests/Feature/Ai/DataAssistantTest.php`, in the browser KIA-24
  to KIA-26 in `tests/Browser/AssistantTest.php`.

**Assistant for runs (B-233, no. 69).** The first assistant in the design mode with a tool loop:

- **Profile:** `App\Ai\Agent\ProcessFormProfile` (`ASSISTANT` = `processes`, mode `design`, highest level
  `DataLevel::Metadata`). Instructions and app description are cached; the run in the draft is the last block without
  cache. `AgentProfile::purpose()` names the purpose (`AiPurpose::Processes`); `AgentContext::isProcessForm()` and
  `personal()` read the session context `{assistant, subject, personal}`, by which `AssistantTurnWork` picks the
  profile.
- **Tools:** `draft_step` with `parent` (`top`, ID of a `foreach` or `if`) and `branch` (`then`, `else`); replace and
  remove find the block anywhere, the answer lists the outline (`RunProposal::outline()`). `FormDraftSelectTool` is
  `draft_select` in the design mode (changes the existing selection, name optional, no selection card),
  `DraftParamsTool` (`draft_params`) sets and removes parameters. In the form `draft_check` tries with the parameters'
  defaults and otherwise reports `trial_skipped`; `propose_process` and the data assistant's `draft_select` exist only
  in mode `data`.
- **Draft:** `RunProposal::store(…, $extra)` keeps `trial`, `editor`, `seeded` and `applied` next to the definition
  (hash via `RunProposal::hash()`). `formDocument()` turns it into the editor's document (personal without effect, for
  everyone with derived effect), `formCheck()` checks like the form.
- **Service:** `App\Ai\FormAssistant\ProcessFormAssistant` (`PERMISSION` = `processes.assistant`) with
  `availableFor()`, `ask()` (checks length, budget, app; creates the session, reseeds the draft when the editor has
  changed, and starts the job), `entries()`, `pending()`, `lines()` (check, hits, trial, summary with indentation) and
  `apply()`.
- **Pages:** trait `App\Filament\Resources\ProcessDefinitions\Concerns\AssistsProcessDefinition` over
  `ChatsWithAssistant` on `CreateProcessDefinition` and `EditProcessDefinition`; `pollAssistant()` drives the job, the
  view `filament.assistant.dock` polls with `wire:poll.2s` while it runs. Migration 137 creates the permission.
- **Plugin API:** unchanged 1.19.
- **Tests:** `tests/Feature/Processes/ProcessFormAssistantTest.php`, in the browser LAU-31 in
  `tests/Browser/ProcessRunsTest.php`.

**Assistant for rules (B-258, no. 81).** The same pattern for the pages of a rule; what is shared with runs lives in
two building blocks:

- **Shared:** `App\Ai\FormAssistant\LoopFormAssistant` (`PERMISSION` = `processes.assistant`, `availableFor()`,
  `latest()`, `find()`, `openWork()`, `attach()`, `entries()`, protected `begin()` and `startTurn()`; abstract
  `assistant()`, `pending()`, `lines()`, `apply()`) and the trait `App\Filament\Concerns\AssistsWithAgentLoop`
  (dock, polling, apply, undo; the page provides `loopAssistant()`, `loopRecord()`, `loopLang()`, `askLoop()` and
  `fillApplied()`). `ProcessFormAssistant` and `AssistsProcessDefinition` build on them.
- **Profile:** `App\Ai\Agent\RuleFormProfile` (`ASSISTANT` = `rules`, purpose `AiPurpose::Processes`, level 0),
  `AgentContext::isRuleForm()`; `AssistantTurnWork` picks it. The system text names the buttons with their label in the
  language of the person.
- **Draft and tools:** `App\Ai\Proposals\RuleDraft` (type `process.rule`; `withTrigger()`, `withStep()`,
  `outline()`, `formDocument()` with the derived effect, `formCheck()`), tools `rule_trigger`, `rule_step`,
  `rule_check` under `App\Ai\Tools\Rules` (only in `isRuleForm()`), plus `schema`, `validate`, `ask_user`.
- **Pages:** trait `App\Filament\Resources\Rules\Concerns\AssistsRule` on `CreateRule` and `EditRule`;
  `fillApplied()` then calls `ruleJsonChanged()` so that the "When … then" form follows, and when creating sets a free
  key from the name. "When … then" and JSON are collapsed.
- **Checker:** `RuleFormat::REJECT_KEYS` and `SET_KEYS`; `RuleValidator` reports further keys on `reject` and `set` as
  `processes.unknown_key`, `RuleDocumentForm` uses the same lists.
- **Plugin API:** unchanged. No migration.
- **Tests:** `tests/Feature/Processes/RuleFormAssistantTest.php`, cases in `RuleValidatorTest`, in the browser REG-14 in
  `tests/Browser/RulesTest.php`.

**Assistant for processes and shared base (B-051 P6b.2a, no. 100).** The third form assistant of automation; asking,
waiting for "Apply" and applying now live once in the base:

- **Base:** `LoopFormAssistant` implements `ask()`, `pending()` and `apply()`; an assistant only provides
  `assistant()`, `draft()`, `store()`, `meta()`, `document()` and `lines()`. `LoopFormAssistant::PROFILES` maps the
  name in the session context (`processes`, `rules`, `flows`) to the profile; `AssistantTurnWork` picks by it. The
  trait `AssistsWithAgentLoop` implements `askLoop()`, `fillApplied()` and `assistantSnapshot()`; the page provides
  `loopAssistant()`, `loopRecord()`, `loopLang()` and `loopDocumentChanged()`, and where needed `loopSnapshotKeys()`,
  `loopContext()`, `loopCreateFill()` and `loopEditorDocument()`. A further form assistant is thus a profile, a
  service with six methods, a thin trait and an entry in `PROFILES`.
- **Profile:** `App\Ai\Agent\FlowFormProfile` (`ASSISTANT` = `flows`, purpose `AiPurpose::Processes`, level 0),
  `AgentContext::isFlowForm()`. The system text names the blocks, the commands from
  `ProcessFormat::PROCESS_COMMANDS`, the roles of the app and the keys of its other processes.
- **Tools:** `draft_trigger` (`DraftTriggerTool`, kinds from `TriggerForm`) only in `isFlowForm()`; `draft_step`,
  `draft_params`, `draft_check` and `app_objects` there too, `draft_select` not (in processes the selection is a
  step). `DraftTool::checkedWhileBuilding()` suppresses the error "no steps" while the process is empty.
  `draft_check` tries up to the first wait point and reports `trial_skipped` for `trigger.on = record` or a required
  parameter without a default.
- **Service and draft:** `App\Ai\FormAssistant\FlowFormAssistant` keeps the draft like a run (`RunProposal`, type
  `process.run`) and returns it for the JSON with `formDocument(…, false)`.
- **Pages:** trait `App\Filament\Resources\Processes\Concerns\AssistsProcess` on `CreateProcess` and
  `EditProcess`; the unchanged template (`ProcessForm::template()`) goes to the assistant as a process without steps.
  On creating, the dock is open (`open` in `assistantDock()`); since B-288 the lists have no button of their own.
- **Plugin API:** unchanged. No migration, no new permission.
- **Tests:** `tests/Feature/Processes/FlowFormAssistantTest.php`, in the browser PRZ-46 in
  `tests/Browser/ProcessFlowsTest.php`.

**Reviewing requests in a conversation (B-051 P6b.2b, no. 101).** A fourth entry in `LoopFormAssistant::PROFILES`,
but without a draft and without an editor:

- **Profile:** `App\Ai\Agent\ProcessReviewProfile` (context `{assistant: process_review, subject, version}`, data
  level 0). `subject()` returns the requested run only in the app of the session and only while the person may decide
  (`ProcessRequests::canDecide()`); the system text contains the frozen version (`request_version`), name,
  description and the note, never the applicant.
- **Tools:** `schema`, `validate`, `ask_user` and `App\Ai\Tools\RequestReplyTool` (`request_reply`), which only
  stores a reason in `assistant_sessions.draft` (`ProcessReviewAssistant::storeReply()`, `reply()`).
  `AgentContext::isProcessReview()` enables it; no `draft_*`.
- **Service:** `App\Ai\FormAssistant\ProcessReviewAssistant` – `allowed()`, `review()` (only with an open request),
  `latestFor()` (conversation per run and requested version), `requestLines()` (lines by SAFT for the person).
  `draft()` is empty, so nothing ever waits for "Apply".
- **Page:** trait `App\Filament\Resources\ProcessDefinitions\Concerns\ReviewsProcessRequest` on
  `ViewProcessDefinition`; it uses `AssistsWithAgentLoop` and overrides availability, `askLoop()` and
  `assistantView()` (keys `starter`, `reply`, `closed` for `filament/assistant/dock.blade.php`).
  `useAssistantReply()` opens `request_decline` with the argument `reply`.
- **Also:** `PersonalProcesses::copy()` derives the effect for a copy for everyone (addendum to no. 66);
  `ApprovalProblemSection` checks with `ProcessApproval::problem()` when shown whether the reason still applies
  (addendum to no. 83); `ProcessFormProfile` explains on request (addendum to no. 69).
- **Plugin API:** unchanged. No migration, no new permission.
- **Tests:** `tests/Feature/Processes/ProcessReviewAssistantTest.php`, `AssistantSaveRequestPageTest`,
  `ApprovalWatchTest`, in the browser LAU-40 and LAU-41 in `tests/Browser/ProcessRunsTest.php`.

**Forms from building blocks per block type (B-261, no. 84).**

- **Document:** `App\Processes\Forms` – interface `BlockPart` (`matches()`, `state()`, `block()`), one class per block
  type (`SelectPart`, `PreviewPart`, `ForeachPart`, `IfPart`, `CreatePart`, `UpdatePart`, `ChildrenPart`,
  `DeletePart`, `NotifyPart`, `SetPart`, `RejectPart`), the registry `BlockParts` (list of blocks ↔ steps, at any
  depth) and `BlockIds` (stable ids). `RunDocumentForm` and `RuleDocumentForm` build `state()` and `document()` from
  them; a part that cannot show a block completely returns null; since no. 99 only this step is then
  locked (`RawPart`). Differences between rule and
  run are options of the part (`CreatePart(unlessLinked:, as:)`, `UpdatePart(targetOptional:)`, recipients of
  `NotifyPart`).
- **Interface:** `App\Filament\Support\ProcessBlocks` – `ValuesFields`, `CreateFields`, `TargetFields`,
  `NotifyFields`, `StepFields` (list of steps, condition with branches), `ParamFields`, `SelectFields`,
  `PreviewFields`. They only know `BlockHost` or `RunHost` (texts, tables, formula contexts, updating the JSON); the
  hosts are `RuleBlockHost` and `RunBlockHost`. The block editor (P5) builds another host and passes `StepFields` the
  same types for the branches as well.
- **In step:** trait `SyncsDocumentForm` (`writeDocumentFromForm()`, `fillFormFromDocument()`), on top of it
  `SyncsRuleDocument` (`rule`, `rule_locked`) and `SyncsRunDocument` (`run`, `run_locked`). The state of the form is
  never saved.
- **Formulas:** `RunFormulaContexts` checks with `ProcessExpressions` and a `ProcessScope` built from the form
  (placeholders), like the `ProcessValidator`. No new `FormulaContextKind`.
- **New part:** a class with `BlockPart`, into the registry of the host, fields in `StepFields::item()`, texts
  `types.<type>` in `rules.ui.form` or `processes.ui.run_form`.
- **Plugin API:** unchanged. No migration.
- **Tests:** `tests/Feature/Processes/RunDocumentFormTest.php`, `RunStepsFormTest.php`, unchanged
  `RuleWhenThenFormTest.php`; in the browser LAU-33 to LAU-35 in `tests/Browser/ProcessRunsTest.php`.

**Block editor for processes and lock per step (B-142 P5.3a, no. 99).**

- **Document:** `ProcessDocumentForm` (`parts()`, `types(each:, repeat:)`, `state()`, `document()`) with the parts
  `WaitPart`, `HumanPart`, `RepeatPart`, `CallPart`, `FailPart`, `EndPart`, plus `DocumentPart` (`document.generate`,
  also in runs), `Deadline` (duration or point in time), `ParamRows` (parameters and `human.fields`) and `TriggerForm`
  (the trigger as a part with kinds; another kind is another case there and in `TriggerFields`).
- **Lock per step:** `BlockParts::withRaw()` turns a block that no part shows completely into a `RawPart` (type `raw`,
  the block verbatim); `inner()` and `writer()` pass the registry into the branches, up to `BlockParts::MAX_DEPTH`.
  `BlockIds::reserve()` also knows the ids inside locked steps. `state()` only returns null if the shape of the
  document does not fit (not a process, a run without the fixed shape, not a rule).
- **Places from the validator:** `ProcessValidation::$places` gives, per path of a block (`steps[1].then[0]`, `''` for
  the beginning, `….until` of a repetition), the record of the place and the `ProcessScope`. `ProcessBlockHost` maps
  the state path of a field to this path (`documentPath()`) and asks for the place; `ProcessFormulaContexts` builds the
  formula contexts from it (`ProcessScope::describe()`). The scope is never rebuilt.
- **Interface:** `FlowHost` (extends `RunHost`), `FlowFields`, `DeadlineFields`, `DocumentFields`, `TriggerFields`,
  `StepPlace` (which types a place offers). `StepFields::repeater()` takes place and depth and builds the schema as a
  closure, so only for existing steps. Host methods with a place receive `?Component $at`.
- **State names:** all parts of a step share one state; equal names need the same shape (hence `inputs` for
  `human.fields` next to `fields` of the export and `call_params` next to `params`).
- **In step:** `SyncsProcessDocument` (`flow`, `flow_locked`), `ProcessStepsForm`. Texts under
  `processes.ui.flow_form`, falling back to `processes.ui.run_form`.
- **New block of a process:** part into the registry of `ProcessDocumentForm::parts()`, fields in `FlowFields`, type
  in `StepPlace`, text `types.<type>`; the validator reports place and field names (no. 98).
- **Validator:** code `processes.inactive_table` for a deactivated table of the app (previously `foreign_table`).
- **Plugin API:** unchanged. No migration, no new permission.
- **Tests:** `ProcessDocumentFormTest`, `ProcessStepsFormTest`, adjusted `RunDocumentFormTest`, `RunStepsFormTest`,
  `RuleWhenThenFormTest`, `tests/Unit/RuleDocumentFormTest.php`; in the browser PRZ-41 in
  `tests/Browser/ProcessFlowsTest.php` and LAU-35 in `tests/Browser/ProcessRunsTest.php`.

**Button of a rule and personal rule (B-142 P2.4, no. 82).**

- **Format:** `RuleFormat::MANUAL` (alone, phase after, without `fields`), `RECORD_EVENTS`, `PERSONAL_EVENTS`, `OWNER`
  in `notify.to`. `RuleValidator::validate($document, $appId, personal: true)` checks the personal form (codes
  `rules.personal_*`, `rules.owner_personal`, `rules.manual_alone`, `rules.manual_phase`); `ProcessValidator` passes
  `personal` on.
- **Button:** `App\Processes\Rules\RuleButton` (`available()`, `press()`; transaction via `RecordWriter::batch()` with
  `WriteOptions::ui()->withRun('rule:'.uuid)`, read site `scope: person`), `RuleEngine::button()`,
  `RuleRegistry::buttons()`. Interface `App\DynamicData\Ui\RuleButtonActions` (`record()`, `bulk()`) in
  `DynamicDataPage` and `DynamicDetailTable`. Permission per rule via `ProcessPermissions::sync()` and `canPress()`,
  `ProcessDefinition::isButton()`. Trial run: `RuleTrial` with event `manual`.
- **Personal rule:** `App\Processes\Rules\PersonalRules` (`canCreate()`, `create()`, `save()`, `dormant()`; limit
  `commands.personal_rules_max`), `RuleEngine::personal()` (condition with the owner as `user()`, errors only into the
  log), `PersonalRuleNotifier` (scoped; `queue()` via `WriteContext::afterCommit()`, `deliver()` as the owner, read site
  `scope: person`, `MAX_SINGLE` = 5, `Bell::send`). `User` deletes its personal rules when deleted. Pages: `CreateRule`
  with `?personal=1`, `RuleWhenThenForm::personalSection()`, `ProcessPermissions::seesRules()` for menu and list;
  `AssistsRule::assistantAvailable()` is false for personal rules.
- **Plugin API:** unchanged. No migration.
- **Tests:** `tests/Feature/Processes/RuleManualTest.php`, `PersonalRuleTest.php`, in the browser REG-15 to REG-17 in
  `tests/Browser/RulesTest.php`.

**Design app (B-051 P6b.1a, no. 70).** The data model step of design mode on a page of its own:

- **Business concept:** `App\Apps\Concept\AppConcepts` (`store()` as a new version, `current()`, `versions()`,
  `knowledge()` as a cached block, `transfer()` when creating; `MAX_CHARS` = 60,000, files under
  `documents/concepts`) and `ConceptImporter` (`.md`, `.txt`, `.docx` → Markdown). Model `AppConcept`, table
  `app_concepts` (migration 138), listed in `tests/Fixtures/app-scoped-models.json`.
- **Profile:** `App\Ai\Agent\AppModelProfile` (`ASSISTANT` = `app_model`, `STEP` = `datamodel`, mode `design`,
  `DataLevel::Metadata`, purpose `AiPurpose::AppDesigner`): two cached blocks (instructions; context with prefixes,
  shared tables, icons, state of the app and business concept), the draft without cache. `ProcessFormProfile` and the
  `ReportAssistant` (only with `assistant.design`, `ReportAssistant::concept()`) also append the business concept.
- **Tools:** `App\Ai\Tools\Model\*` – `model_app` (new app only), `model_table`, `model_field` (also new fields of
  existing tables), `model_check`, `propose_model`; common base `ModelTool` with the check after each step.
- **Proposal:** `App\Ai\Proposals\AppModelProposal` keeps the draft `{app, tables, fields}` in
  `assistant_sessions.draft`, `compile()` checks via `DraftCompiler::compile()` or `compileExtension()` and
  `ChangePlanner`, `propose()` freezes the hash and the plan's `signature()`, `pending()` says whether it still holds;
  `isAddition()` allows only additions when extending.
- **Service and job:** `App\Ai\FormAssistant\AppModelAssistant` (`availableFor()`, `ask()`, `start()`,
  `latest()`, `drafts()`, `apply()`, `prepare()`, `install()`, `extend()`); `App\Work\Types\AppModelApplyWork`
  (`app_model_apply`, `LongSteps`: translate with `DraftTranslator`, then `AppInstaller` or `ChangeExecutor` with
  `package: false`).
- **Page:** `App\Filament\Pages\AppDesignPage` (`app-design`, `?app=`), view `filament.pages.app-design`, the
  conversation via `ChatsWithAssistant` in the docked panel. On the Apps page the header action `designApp` and the
  row action “Design”. Migration 139 creates `assistant.design`, migration 140 takes over `app_drafts`.
- **Plugin API:** unchanged at 1.19.
- **Tests:** `tests/Feature/Apps/AppConceptTest.php`, `tests/Feature/Ai/AppModelAssistantTest.php`,
  `tests/Feature/Apps/AppDesignPageTest.php`, `tests/Feature/Apps/AppDesignerTest.php` (compiler and translator),
  `tests/Feature/Reports/ReportAssistantTest.php`, in the browser FAP-19 ff. and FAP-30 ff. in
  `tests/Browser/AppDesignTest.php`.

**Design app: steps after the data model (B-051 P6b.1b, no. 71).** Reports, menus, roles and document templates on
the same page, one session per step `{assistant: app_design, step, subject}`:

- **Step:** `App\Ai\Design\DesignStep` with `key()`, `permission()` (app permission in addition to
  `assistant.design`), `merge()` (insert the draft's entries into the definition from `AppDefinition::build()`, report
  problems), `allows()` (which steps of the `ChangePlanner` may result), `authorize()` (right before running, e.g.
  `GrantablePermissions` for roles) and `summary()` (“2 reports”). Implementations `ReportsStep`, `MenusStep`,
  `RolesStep` (allow list `FUNCTIONAL`), `TemplatesStep` (content from the template assistant, `content()`,
  `contentSummary()`, `MAX_BODY`; entries without `body` from older drafts via `TemplateSkeletons` and `EMPTY_BODY`); order and profiles in
  `DesignSteps::STEPS`/`PROFILES`.
- **Profile:** `App\Ai\Agent\DesignStepProfile` (mode `design`, `DataLevel::Metadata`, purpose
  `AiPurpose::AppDesigner`) with `instructions()`, `stepKnowledge(App, AgentContext)` and `draftText()`; instructions
  and knowledge block (`appKnowledge()` with the business concept) are cached, the draft is not. Implementations
  `AppReportsProfile`, `AppMenusProfile`, `AppRolesProfile`, `AppTemplatesProfile`.
- **Tools:** `App\Ai\Tools\Design\*` on the base `DesignTool` (`step()` binds a tool to its step, without it the
  tool applies to all): `report_draft` (report assistant as a tool), `report_remove`, `menu_set`, `menu_remove`,
  `role_set`, `role_remove`, `template_draft` (template assistant as a tool: `TemplateAssistant::propose()` with
  `checkPermission: false`; the model only gets `contentSummary()`, never the content), `template_remove`,
  `design_check`, `propose_design`.
- **Proposal and service:** `App\Ai\Proposals\AppPartProposal` (`compile()`, `items()`, `meta()`, `pending()`; entries,
  hash and plan signature are frozen, after applying `last` remains). `App\Ai\FormAssistant\AppPartAssistant`
  (`availableFor()`, `ask()`, `latest()`, `lastApplied()`, `apply()`, `prepare()` translates new and renamed menu
  entries, `execute()` checks `allows()` and `authorize()` and calls the `ChangeExecutor` with `package: false`).
  Applying uses `app_model_apply` with the parameter `step`.
- **Page:** `AppDesignPage` (`?app=&step=`); preview per step, menu tree before/after
  (`filament.partials.menu-tree-compare`), roles (`filament.partials.role-preview`), per entry `filament.partials.app-design-item` (for templates with
  note and collapsible source). Migration 141 removes
  `app_drafts`, `DraftReports` and `AppDesignerReportsWork`.
- **Adding a step:** create a class for `DesignStep` and a profile from `DesignStepProfile`, add them to
  `DesignSteps::STEPS` and `PROFILES`; add tools based on `DesignTool` with `step()` to
  `ToolRegistry`; tool labels in `lang/*/assistant_chat.php` (`tools`), texts of the step in `lang/*/app_design.php`
  (`steps`, `apply`, `lines` and a section of its own), each in all four languages; extend the preview in
  `AppDesignPage` and the view if the line per entry is not enough. Keep `allows()` as narrow as possible – it is the
  limit of what the AI can change.
- **Plugin API:** unchanged at 1.19.
- **Tests:** `tests/Feature/Ai/AppPartAssistantTest.php` (frame and reports), `AppMenusStepTest.php`,
  `AppRolesStepTest.php`, `AppTemplatesStepTest.php`, plus `tests/Feature/Apps/AppDesignPageTest.php` and
  `AppUpdateTest.php` (hidden menus by key); in the browser FAP-33 ff. in `tests/Browser/AppDesignTest.php`.

**Design app: step Automation (B-051 P6b.3a, no. 111).** Copies of the patterns and groups as a `DesignStep`:

- **Step:** `App\Ai\Design\AutomationStep` (`KEY = 'automation'`, entries of type `PATTERN` and `GROUP`,
  `MAX_ITEMS = 12`, permission `ProcessPermissions::MANAGE`). `merge()` creates or changes groups (name searched in
  every language, UUID v5 from app and name) and builds the document of each pattern with `ProcessPatterns::document()`,
  checked by the `ProcessValidator`; the copy carries `ORIGIN` (pattern, version). `allows()`: `automation` only
  `create` or `update` with only `group`, `automation_group` `create` or `update` of name, description, order.
  `itemRow()` returns title, description, key facts and the steps from `ProcessSummary::lines()` for
  `filament.partials.app-design-item` (`data-design-item-steps`).
- **State with automations:** a step implementing `App\Ai\Design\DesignsAutomations` gets the definition with all
  parts and `DefinitionAutomations::export(latest: true)` in `AppPartProposal`; after the `ChangeExecutor`,
  `AppPartAssistant::execute()` calls `applied()` (here: `pattern` and `pattern_version` on the new definitions).
- **Plan from the current state:** `ChangePlanner::plan($app, $target, $user, fromCurrent: true)` in
  `AppPartProposal` and `AppPartAssistant` – the base is the current state, not the package baseline. Updating from a
  package still calls `plan()` without `fromCurrent`.
- **Translation:** `AppPartAssistant::prepare()` translates new and renamed groups and the descriptions of the copies
  (`DraftTranslator` knows `automation_groups` and `automations.description`); without translation the person's text
  stands for all languages.
- **Profile and tools:** `AppAutomationProfile` (knowledge: patterns, eligible tables, roles, groups, existing
  definitions without document; permission and the word “approve” from `app_design.automation.manage_right`/
  `approve_word` in the person's language), tools `pattern_set`, `pattern_remove`, `group_set`, `group_remove`.
- **Page:** `AppDesignPage::planSteps()` labels automations with name and kind, with equal names also with the
  technical key.
- **Plugin API:** unchanged.
- **Tests:** `tests/Feature/Ai/AppAutomationStepTest.php` (also the texts of all steps in four languages),
  `tests/Feature/Apps/AppDesignPageTest.php`; in the browser FAP-42 in `tests/Browser/AppDesignTest.php`.

**Design app: rules, runs, processes from words and start rights (B-051 P6b.3b, no. 112).** Extension of
`AutomationStep`:

- **Open piece:** entries of type `rule`, `run`, `process` (`AutomationStep::PIECE_KINDS`) are built in the piece
  `piece` of the session draft (`AutomationStep::piece()`, `openPiece()`, `storePiece()`). `RunProposal` and
  `RuleDraft` read and write their draft there while a piece is open (`slot()`). `AgentContext::of()` puts the kind of
  the piece into the subject; `AgentContext::draftKind()` returns `run`, `process` or `rule` for the form assistants
  and the open piece. New tools ask this one place, not `isProcessForm()`/`isFlowForm()`/`isRuleForm()`.
- **Tools:** `automation_open`, `automation_take` (checks with `RunProposal::formCheck()` or `RuleDraft::formCheck()`,
  key from the name via `Str::slug` in the person's language and `freeKey()`; optional `key` when the person names one,
  otherwise `key_problem` with the reason, B-304), `automation_remove`; plus
  `start_right_set`/`start_right_remove`, visible only with `roles.update` in the app.
- **Formats:** `RuleFormProfile::formatTrigger()`, `formatAfter()`, `formatValues()`, `ProcessFormProfile::format()`,
  `conditions()`, `FlowFormProfile::format()`, `formulas()` – one source for the form assistants and
  `AppAutomationProfile`. Changing a format changes it for both.
- **Start rights:** entry `{type: start_right, role, automation | group}`; `merge()` adds `processes.run.<key>` or
  `processes.group.<uuid>` to `roles[].permissions` (sorted). `allows()` permits for `role` only an `update` of
  `permissions` that only adds such rights; `authorize()` checks `StartRoles::grantable()` and
  `GrantablePermissions::filter()` for everything the plan does not create itself.
- **Translation:** `AppPartAssistant::prepare()` translates name and description of entries from words
  (`DraftTranslator` knows `automations.label`).
- **Tests:** `tests/Feature/Ai/AppAutomationStepTest.php`; in the browser FAP-45 in `tests/Browser/AppDesignTest.php`.

**Design app: step Test data (B-241, no. 75).** A form, not a `DesignStep`: records are not part of the definition
`saft-app/1`, hence an own path next to the change plan and the `ChangeExecutor`.

- **Planner:** `App\Apps\TestData\TestDataPlanner` – `tables(App, User)` in the order of the links (targets first, a
  circle of required links → `CYCLE`), per table a reason (`NO_RIGHT`, `HAS_RECORDS`, `NO_TARGET`, `CYCLE`), fields for
  the AI (`aiFields()`: as for the import without link, person, number sequence, copied values), links and person
  fields; `validate()` checks a selection; `targets()` returns the targets of a link (test data of the target,
  otherwise existing records the person can see). Limits `DEFAULT_COUNT`, `MAX_TABLE`, `MAX_RUN`, `CHUNK`. Lives in
  `app/Apps` because it counts all records (`withoutRowAccess()` is forbidden under `app/Ai`).
- **AI:** `App\Ai\Design\TestDataAssistant` via `AssistantClient`/`AiConversation`, purpose `AppDesigner`, data level 0
  (app, tables, business concept, never records). Schema without unions: `{rows: [{values: [{field, value}]}]}`,
  `field` as `enum`, `value` always text. Checked with `RecordImporter::convert()` and `RecordChecker`; one
  correction round, then valid rows are kept and the others reported.
- **Work:** `test_data` (`TestDataWork`, `LongSteps`, `WritesRecords`): per block two steps – AI first, then writing
  with `RecordWriter::create()` in a savepoint per record, `WriteOptions::testData($run)` (origin `test_data`, run
  `testdata:<uuid>`). `test_data_remove` (`TestDataRemoveWork`): `forceDelete()` dependent tables first, `DeleteGuard`
  keeps test records in use; no `UndoWork`.
- **Marking:** migration 142 `app_test_data` (run) and `app_test_data_records` (table, key); models `AppTestData`
  (`countFor()`, `holds()`) and `AppTestDataRecord`. `TestDataService` (start, permissions, state);
  `DynamicDataPage::testDataHint()` and the hint on the record.
- **Page:** `AppDesignPage` with `TestDataService::STEP` (no dock), view `filament.partials.app-design-testdata`.
- **Plugin API:** unchanged 1.19. **Tests:** `tests/Feature/Apps/AppTestDataTest.php` (AI via `FakeAssistantClient`),
  in the browser FAP-38 in `tests/Browser/AppDesignTest.php`.

**Processes: kind `process` and waiting for time (B-142 P3.1, no. 86).**

- **Format:** `kind: process` (`ProcessFormat::PROCESS`) with the blocks `command`, `if`, `wait` (`until` or `for`),
  `fail`, `end` at any depth, `trigger.on: manual`. The `ProcessValidator` has a branch of its own for it; what later
  stages bring it rejected with `block_later` (dropped since P3.4a; `preview` in a process is `process_preview`),
  `wait` outside processes with `block_process_only`.
- **`ProcessFlow::advance()`** executes one piece: from `position.path` (path in the tree, e.g. `[2, "else", 0]`) to
  the next `wait` or to the end, in **one** transaction through `RecordWriter::batch()`. Command blocks go to
  `ProcessRunner::runBlock()` (`@internal`); the actor is still created by the runner only. An error rolls the piece
  back, the instance becomes `failed` (`paused` at a limit). `ProcessExpressions::moment()` evaluates `until`;
  `CommandContext::$moment` is the beginning of the piece.
- **Waiting and waking:** At the wait point the flow sets `status = waiting` and `wake_at` (migration 150);
  `ProcessInstance::waitsForTime()`/`wakeDue()`, display `WAITING_TIME`. `ProcessService::wake($instance, $by = null)`
  switches to `running`, notes `position.woken` (`time` or `manual`) and executes the next piece right away as
  `ProcessWork` (`WorkService::startAndAdvance()`), **without a person**; with `$by` ("Continue now") only the
  permission *Processes: manage* is checked. `wakeDue()` wakes all due instances, optionally only those of one
  definition and up to a time limit (`WAKE_ON_PAGE_SECONDS` on the pages). Locked apps and instances with
  `approval_hold` are skipped.
- **Task:** `App\Tasks\Types\ProcessResumeTask` (`process_resume`, system task, migration 152) with
  `Frequency::EveryMinutes` (every `Frequency::MINUTES` minutes; selectable only through
  `Frequency::options(system: true)`).
- **Differences from a run:** no lock per definition (`ProcessService::start()` without `openInstance()`), no expiry
  (`ProcessExpiry::deadline()` returns `null`), no undo (`ProcessInstancePolicy::undo`),
  `ProcessNotices::stoppedUnattended()` reports a stopped piece through `Bell`.
- **Interface:** `App\Filament\Resources\Processes\ProcessResource` (slug `processes`, system menu
  `automation.processes`, migration 151) uses the building blocks of `ProcessDefinitionForm` and the instance page of
  the runs (`ProcessInstanceResource::definitionResource()` picks the resource of the definition).
  `ProcessPermissions::scope()`/`startableIds()` take the kind as a parameter, `seesProcesses()` controls the menu.
- **Tests:** `ProcessFlowTest`, `ProcessResourceTest`, `DemoSeedersTest` (process "Rechnung nachfassen"),
  `ProcessValidatorTest`, `ScheduledTasksTest`.

**Processes for a record (B-142 P3.2, no. 87).**

- **Format:** `trigger.on: record` with `table`, optionally `events` (`created`, `updated`), `fields`, `when`
  (`ProcessFormat::ON_RECORD`, `TRIGGER_KEYS`); `wait` with `when`, optionally `record`, `timeout`, `on_timeout`; in rules the
  command `process.start` with `process` and `params` (`RuleFormat`, `RuleValidator::start()`). The effect names the
  process: `DeclaredEffect::processes()`, in document form through `DeclaredEffect::toDocument()`. The validator
  rejects connected tables.
- **Instance:** `process_instances.record_table_id`, `record_key`, `depth` (migration 154);
  `ProcessInstance::recordTable()`, `triggered()`, `waitsForRecord()`, display `WAITING_RECORD`.
  `ProcessDefinition::startsForRecord()` blocks the start by hand.
- **Start:** `ProcessTriggers::after()` runs in `RuleEngine::after()` after the rules, checks `events`, `fields` and
  `when` with `RuleExpressions` and puts the start into `WriteContext::afterCommit()` through `queue()`. There
  `ProcessService::startForRecord()` starts the process: at most one open instance per definition and record, first
  piece immediately (`WorkService::startAndAdvance()`), the causer is the person who saves. `RuleActions::start()`
  takes the same path. `ProcessTriggers::within()` counts the depth; above 5 the triggering write fails with
  `processes.start_depth`.
- **`@record`:** `ProcessScope` and `ProcessExpressions` provide the record fresh for each piece (`ProcessFlow`, read
  site with `scope: system` in `read-sites.json`). If it is missing, the instance becomes `cancelled`.
- **Waiting:** `ProcessFlow` evaluates `when`; if the condition does not hold, `ProcessWaits::subscribe()` creates a
  subscription in `process_waits` (migration 153; one per instance), `wake_at` carries the deadline. The runner checks
  once more after subscribing, so that a change between reading and subscribing is not lost.
- **Waking:** `WritePhases::afterSave()`/`afterDelete()` and `RecordWriter::persist()` call
  `ProcessWaits::touched($record)`: only for tables from the cached list (`process_waits.tables`), it sets
  `touched_at` in the transaction of the write and checks after the commit through `ProcessService::recheck()`.
  `ProcessService::wakeDue()` calls `checkTouched()` for what was left behind, `ProcessResumeTask` additionally
  `heal()` (reconcile the cache, delete subscriptions of finished instances). When the deadline is reached, the flow, woken
  for time (`position.woken = time`), runs into `on_timeout`; without `on_timeout` the instance becomes `failed`,
  and `ProcessNotices::stoppedUnattended()` reports it.
- **Lock and restore:** locked apps start and wake nothing. `AppRestoreWork` calls
  `ProcessNotices::restored($appId)` after releasing the lock; `ProcessWaits::touchApp()` marks all subscriptions of
  the app in the process.
- **Interface:** building block `App\Processes\Forms\StartPart` with `StartFields` in the rule form;
  `ProcessInstanceResource::recordLabel()`/`waitLabel()`, column "Record" in the `InstancesRelationManager`.
  `RuleButtonActions` reports with `rules.button.none` when the button ran for no record.
- **Tests:** `ProcessRecordFlowTest`, `RuleManualTest`, `RuleDocumentFormTest`, `DemoSeedersTest` (process "Zahlung
  überwachen").

**People in processes (B-142 P3.3, no. 88).**

- **Format:** block `human` (`ProcessFormat::HUMAN`, `HUMAN_KEYS`, `HUMAN_KINDS` `approve`/`input`) only in processes
  (`PROCESS_ONLY`); `ProcessValidator::params()` checks `fields` like `params`, `addressed()` checks `to` and texts as
  for `notify`, `timeout`/`on_timeout` as for `wait when`. Command `task.create` (`ProcessFormat::TASK`, `TASK_KEYS`) in
  rules (after), runs and processes; in personal definitions only `to: {"starter": true}` (`personal_task`).
- **Data:** `human_tasks` (migration 155) and `human_task_users` (156), model `HumanTask` (base model pattern,
  `HasAuditLog`, `HasStableKey`), states `open`, `done`, `expired`, `cancelled`, kinds `approve`, `input`, `todo`. The
  instance waits with `position = {"wait": "task", "task": <id>}`; `ProcessInstance::waitsForTask()`, display
  `WAITING_TASK`. When an instance ends, an `updated` hook closes its open tasks (`HumanTasks::closeFor()`).
- **Service `App\Processes\HumanTasks`** (scoped singleton): `resolve()` (a role stays a role, `starter`/`user` become
  people), `open()` (without assignees the bell `unassigned` goes to the managers; `tasks.no_assignee` only with
  `assigneeRequired`, no. 115; bell through `Bell` after the commit), `complete()` (row lock, app
  lock, result through `ProcessService::params()`, then `ProcessService::continueAfterTask()`), `remind()`,
  `remindDue()` (to-dos whose deadline is reached, from `ProcessResumeTask`), `visibleQuery()`/`canSee()`/
  `canComplete()` (member of the app, role, person or *Processes: manage*, read access to the record through
  `RecordChoices::labelOf()`).
- **Flow:** `ProcessFlow::human()` creates the task when the block is first reached (`openTask()`, placeholders filled
  in) and waits; woken with `woken = task` it writes the log line (`by`, `outcome`, without values) and, with `as`,
  creates a variable of kind `task` (`ProcessScope::withTask()`, restored by the runner across wait points). Woken by
  the deadline: with `on_timeout` `expire()` and the branch, otherwise `remind()` and keep waiting without a deadline.
  `ProcessService::continueAfterTask()` starts the next piece with the completing person as causer
  (`reopen(..., $user)`); if that fails (lock, approval) it sets `wake_at = now`. Manual `wake()` is blocked at a task.
  `ProcessRunner::command()` resolves `to.starter` to the instance's person when the piece runs without them.
- **Interface:** `App\Filament\Resources\MyTasks\*` (list, page; someone else's tasks 404), `MyTasksWidget`
  (permission `widgets.my_tasks`, migration 158), system menu `my_tasks` (migration 157, `SystemMenus`,
  `SystemObjects::routes()`), fields through `App\Filament\Support\ParamInputs` (shared with the start dialog, read
  site `scope: person`), building block "Task for …" (`NotifyPart`/`NotifyFields` with kind `task`). Command
  `App\Commands\Tasks\TaskCreate` (`Effect::External`, not undoable, counts against `limits.max_notifications`).
- **Record of the task (B-298/E1, no. 110):** `record` in `HUMAN_KEYS` and `TASK_KEYS` (not in
  `RuleFormat::TASK_KEYS`), an expression as with `wait`/`call` via `ProcessExpressions::recordOf()`. Validator:
  `ProcessValidator::taskRecord()` (error `invalid_value` at `….record`); the table goes to the check of fixed people.
  Run time: `ProcessFlow::taskRecord()` (precedence over the hit or the record of the process, empty → no record) for
  `openTask()` and `ProcessRunner::taskInput()`; `FixedRecipients::keep()` with the table of the task. Block editor:
  `FlowFields::record()` on `human` and, only with `RunHost`, on the part `task`; summary
  `processes.summary.task_record`. `saft_min`: component `task_record`.
- **Tests:** `HumanBlockTest`, `TaskCreateTest`, `MyTasksPageTest`, `DemoSeedersTest` (process "Zahlungsaufschub").

**Repeating, subprocesses, sets and schedule (B-142 P3.4a, no. 89).**

- **Format:** `repeat` (`ProcessFormat::REPEAT`, `REPEAT_KEYS`, `REPEAT_MAX` 10, `REPEAT_LIMIT` 100) and `call`
  (`CALL`, `CALL_KEYS`, `CALL_ON_ERROR`, result `CALL_RESULT` as a variable of the kind `task`) only in processes;
  `select`/`foreach` in processes with `ProcessValidator::processForeach()` (directly after the `select`, `do` only
  `command`, `if`, `call` without waiting; rejected inside `repeat` with `repeat_block`). `ProcessFormat::callsOf()`
  collects the called keys; the validator detects cycles over the current versions (`call_cycle`) and derives
  `process.start` into the effect. Only `ProcessDefinition::startTarget()` looks up the target of `call` and
  `process.start` (WORKFLOWS.md §9 guardrail 11).
- **Flow:** `ProcessFlow::piece()` returns `null` when a `select`/`foreach` follows; `segment()` runs them through
  `ProcessRunner::selectInProcess()` (one transaction, hits in `hits`) and `foreachInProcess()` (one transaction per
  hit, position `hit`, counters). `repeat` keeps passes in `position.loops`; the log carries them in
  `process_steps.hit` (`ProcessFlow::passOf()`, e.g. `mahnen:2`). After each command `ProcessScope::forgetRecords()`.
- **Subprocess:** `App\Processes\ProcessCalls::start()` checks effect, activity, approval and depth, looks for an open
  instance for the record (then `call_running`) and creates the instance in the caller's transaction (origin `call`,
  `caller_id`, migration 159); `ProcessService::driveCalled()` drives it after the commit. The `updated` hook of
  `ProcessInstance` calls `ProcessService::calledEnded()`, which opens the waiting caller (`reopen(..., 'call')`) or
  sets `wake_at`. `ProcessService::cancel()` cancels the subprocess waited for as well. `ProcessExpressions::param()`
  evaluates parameters.
- **Schedule:** `ProcessStartTask` takes runs and processes; for processes only an open instance with origin
  `schedule` counts, processes for a record are skipped (`tasks.results.process_record`).
- **Interface:** `ProcessInstance::WAITING_CALL`, `waitsForCall()`, `caller()`, `callees()`; monitor with `waitCall`
  and counters, details "Called by"/"Subprocesses" in `ViewProcessInstance`, schedule in `ProcessInfolist`.
- **Tests:** `ProcessRepeatCallTest`, `DemoSeedersTest` (process "Offene Rechnungen überwachen").

**Control: monitoring, retrying a step, undo, usages (B-142 P3.4b, no. 90).**

- **Permissions in one place:** `ProcessPermissions::MONITOR` (`processes.monitor`, app permission) with
  `canMonitor()`, `canViewInstance()`, `canControlInstance()`, `canCancelInstance()`, `canRetryInstance()`,
  `canUndoInstance()`, `instanceScope()`, `seesMonitoring()`, `monitoringAppIds()` and `overseers()`;
  `ProcessInstancePolicy` only delegates. `started()` does not hold for instances from a trigger and not for
  subprocesses. The policy deliberately has no `viewAny`: the instance pages are also reached by people who only
  start; access to the list is checked by `ListProcessInstances::canAccess()`.
- **Retrying a step:** `ProcessService::retry()` checks the permission, `ProcessInstance::retryProblem()`
  (`not_failed`, `final` via `FINAL_ERRORS`, `at_caller`), the app lock and the approval, increments
  `counters.retries` and moves the instance from `failed` to `running` with a conditional update; a failed `foreach`
  hit starts again (`ProcessFormat::blockKind()`). The journal writes `process_steps.attempt`
  (`ProcessInstance::attempt()`); the unique key is instance, block, hit, attempt. Whoever introduces a new final
  error code adds it to `FINAL_ERRORS`.
- **Undo:** `UndoSource::runs()` returns several identifiers (formerly `run()`), `UndoLog::logged()` and
  `ruleFollowUps()` take a list. `ProcessUndo` works over `ProcessInstance::treeIds()` (instance including
  subprocesses via `caller_id`) and additionally reports `tasks`, `started` and `subprocesses` in `undo_result`.
- **Usages of versions:** since P5.2 in `ProcessUsages::blockingField()`/`blockingTable()` (references with the table
  and all fields as active, `CustomTableLookup::pretending()`); a version with open instances refuses with
  `tables.errors.used_by_open_instances` or `table_used_by_open_instances`, the current version with
  `used_by_definition`.
- **Notification:** `ProcessNotices::stoppedUnattended()` goes to `ProcessPermissions::overseers()` and to the
  starting person if their account is active.
- **User interface:** `ListProcessInstances` (system menu `automation.monitoring`, `HasAppTabs`), button and hints in
  `ProcessInstanceMonitor` (`retryAction()`), "Attempt N" in `ProcessStepsTable`, `UndoProcessAction` with the texts
  for processes.
- **Tests:** `ProcessControlTest`.

**Emails, sending and sensitive commands (B-142 P4.1, no. 91).**

- **Command `mail`:** `App\Commands\Messages\Mail` (effect `External`, trial `Describe`, undo `None`), mailable
  `App\Mail\ProcessMail` (plain text). Recipients from `to.starter`, `to.role`, `to.users` and `to.addresses`
  (checked with `TemplateRenderer::addresses()`), language per recipient via `AppLocale::forUser()` or
  `AppLocale::default()`. Sending in `WriteContext::afterCommit()`, limit `ProcessBudget::MAILS`
  (`limits.max_mails`). In the process format the recipient is `to.user` (formula) and `to.address` (text with
  placeholders); `ProcessRunner::mailInput()` translates.
- **Failure after the commit:** `App\Commands\Messages\MailFailures` reports it: in a run or process through the
  callback from `CommandContext::withMailFailure()` (code `commands.mail_failed` on the log row, status stays done,
  one notification per instance via `ProcessNotices::mailsFailed()`), otherwise to the person
  (`ProcessNotices::mailsFailedForPerson()`).
- **Sending documents:** `DocumentGenerate` with `send` uses `DocumentMailer::send(..., declared: true)`; the effect is
  called `document.send` (`ProcessFormat::DOCUMENT_SEND`), checked in `ProcessApproval::missingRights()`.
- **Sensitive in one place:** `App\Commands\CommandRisk::sensitive($key, $input)`. A plugin command with effect
  `External` or `Structure` and undo `None` is therefore sensitive. `ProcessService::risky()`, `ProcessSummary`,
  `RuleSummary` and the hold points of the `ProcessValidator` (`holdPoints()`, `runHoldPoint()`, warnings
  `processes.hold_point` and `processes.hold_point_run`) ask there.
- **Forms:** building block `App\Processes\Forms\MailPart` with `App\Filament\Support\ProcessBlocks\MailFields`
  (in `RunDocumentForm`, `RuleDocumentForm`, `StepFields`); `BlockTables::mailFields()` returns the fields with an
  email address, also through a link; `NotifyFields::userSelect()` is shared by message and email. `FormPart` is the
  collapsed part with a short summary in "Steps" and "When … and … then"; `StepFields::label()` also labels the
  actions of rules.
- **Role dialog:** `RoleForm::permissionGroup()` shows two `CheckboxList`s on the same relation `permissions`;
  `RoleForm::appSpecific()` separates them (permission per definition `processes.run.*`, permissions of plugins of
  one app). On saving, Filament only removes permissions of its own query, so the groups leave each other untouched.
- **Permission:** `mail.send` (migration 163, `RolesAndPermissionsSeeder`, `PermissionScopes::APP`, `RolesStep`).
- **Tests:** `MailCommandTest`, `ProcessDocumentsTest`, `RuleAfterTest`, `RunDocumentFormTest`,
  `RuleWhenThenFormTest`, `ProcessDefinitionResourceTest`.

**Files and reports (B-142 P4.2, no. 92).**

- **Commands:** `App\Commands\Reports\ReportRun` (`report.run`, effect `Read`), `App\Commands\Files\FileAttach` and
  `FileDetach` (common base `FileCommand`, effect `Write`, undo `ChangeSet`, written as a change of the file field
  through the `RecordWriter`). Reports always via `Report::query()->keyed($uuid)`: a value that is not a UUID matches
  none (PostgreSQL would throw otherwise).
- **Report file:** In a run or process the runner sets `CommandContext::$collect` and `folder` (`withFolder()`);
  `report.run` writes through `ReportExporter` to `ProcessFiles::reportPath()` in the instance folder, the entry in
  `files` has the kind `ProcessFiles::REPORT`. `ProcessScope::withReport()` creates `@name` with `count` and `file`;
  the path stays internal and is restored after the preview (`ProcessRunner::scope()`). `file.attach` with
  `process_file` and `mail` with `attach` read only from this folder through `ProcessFiles::inFolder()`.
- **Declared effect:** entry `report.run` with the key under `report` (`DeclaredEffect`), run through
  `ReportRunner::runDeclared()` without row access (`ReportQuery` with `rowAccess: false`), shared reports only;
  `ProcessApproval` checks that the approving person may run it.
- **Data level per column:** keyword `ModelView::COLUMN_LEVELS` (`x-column-levels`) in the output schema;
  `ReportRun::column()` sets the level.
- **Parking files:** `RecordFiles::sync()` parks removed files with origin `process`/`assistant` (except undo) in
  `record_files.detached_run` (migration 164) and reassigns them on undo; `FilePruner` keeps them as long as the
  instance exists. `RecordFiles::copyTo()` and `storeFrom()` create copies. `LoggedValue::writable()` gives undo the
  values of JSON fields decoded.
- **Forms:** blocks `ReportRunPart`, `FileAttachPart`, `FileDetachPart` (with `ReportFields`, `FileFields`),
  `MailPart` with `attach`; `RunDocumentForm::first()` for “First”, `select.enabled` for the run without a selection,
  `RunBlockHost` with `first`, `RunFormulaContexts::reports()` for the variables.
- **Tests:** `ReportFileCommandsTest`, `RunDocumentFormTest`, `RunStepsFormTest`, `PluginApiContractTest`.

**Starting jobs (B-142 P4.3, no. 93).**

- **Commands:** `App\Commands\Data\ExportStart` (`export.start`), `ImportStart` (`import.start`) and
  `App\Commands\Work\WorkStart` (`work.start`) with the trait `StartsWork`: the job is created inside the
  transaction (`WorkService::open()`) and kicked via `WriteContext::afterCommit()` (`WorkService::kick()`); trial mode
  `describe`. The output of `work.start` has no `x-count`, because the count does not count records of a table
  (no. 61). An export not allowed in the master data is an `AuthorizationException`.
- **Kinds:** only `WorkRegistry::startable()` (kinds with `DescribesParameters`). Core kinds that create their job
  themselves implement `App\Work\OpensItself` (internal, e.g. `SnapshotRefreshWork` via `SnapshotService::open()`).
  `CommandRisk` treats `work.start` as sensitive according to `WorkStart::effectOf()`. `WorkParams` maps the schema to
  parameter types and formulas; `literals()` returns only constant values for the validator and approval.
- **Waiting:** `ProcessRunner::workStarted()` subscribes with `wait: true` via `ProcessWaits::subscribeWork()`
  (`process_waits.work_item_id`, migration 165); `WorkRunner` fires `App\Work\WorkFinished` at the end, the listener
  calls `ProcessWaits::workEnded()` and `ProcessService::workEnded()`, which wakes the instance as with `call`.
  `ProcessRunner::workCompleted()` sets `@name` (`ProcessScope::withWork()`), copies an export to `ProcessFiles::EXPORT`
  (`adoptWork()`) and charges an import against `ProcessBudget`. The validator allows waiting only where `$mayWait`
  holds.
- **Import and undo:** `RecordImportWork` writes in a run with `WriteOptions(origin: IMPORT, run: …)` and logging;
  `UndoLog::imported()` finds the records for `ProcessUndo`. `max_rows` from `ProcessBudget::remaining()`.
- **Rights:** `ProcessApproval::missingRights()` receives the document so that `authorizeStart()` sees the fixed
  parameters; `DeclaredEffect` keeps the kind under `work`.
- **Read sites:** `ExportStart` and `ExportWork` read as a person or without row access, one site each in
  `tests/Fixtures/read-sites.json`.
- **Forms:** `ExportStartPart`, `ImportStartPart`, `WorkStartPart` with `WorkFields` and `WorkPartValues`, only in
  `RunDocumentForm::first()`; `RunFormulaContexts::works()`.
- **Tests:** `WorkCommandsTest` (with `tests/Fixtures/Work/StartableWork.php`), `RunDocumentFormTest`,
  `RunStepsFormTest`, `RowAccessSitesTest`, `PluginApiContractTest`.

**Structure commands (B-142 P4.4, no. 94).**

- **Commands:** `App\Commands\Reports\ReportCreate`, `ReportUpdate`, `ReportDelete` (base `ReportStructureCommand`) and
  `App\Commands\Menus\MenuCreate`, `MenuUpdate` (base `MenuStructureCommand`), effect `structure`, trial run
  `describe`. `CommandContext::personal()` (without effect, origin `process` or `assistant`) allows only own, unshared
  reports and no menus; with a declared effect `report.create` creates shared reports, owned by
  `CommandContext::$approver` (from the version's `approved_by`).
- **Write paths:** `App\Reports\ReportStore` is the one path for reports (editor, “Duplicate”, commands); it resolves
  the definition before saving (`ReportRunner::resolve()` or `resolveDeclared()`). Menus via `MenuForm::normalize()`,
  placement via `App\Navigation\MenuSort` (also `MenusStep`). `ReportUsages::of()` finds menu entries and active
  definitions that name a report. Keys always via `Report::keyed()` or `Menu::keyed()` (an invalid UUID otherwise
  raises an error in PostgreSQL).
- **Undo:** `UndoMode::Remove`; `StructureUndo::journalOutput()` puts `created` and `fingerprint` into the journal,
  `ProcessUndo` calls `StructureUndo::preview()` and `undo()`. An undo without records completes at once in
  `UndoWork::advance()`.
- **Validator, approval, summary:** `ProcessValidator::structure()` (not in personal definitions except `report.*`,
  `shared` according to the kind of definition, `@name` only from an earlier `report.create`), `DeclaredEffect` with
  `report` or `menu`, `ProcessApproval::mayChangeStructure()`, `ProcessSummary::structure()`; sensitive via
  `CommandRisk` (change and delete without undo).
- **Forms:** `ReportCreatePart`, `ReportUpdatePart`, `ReportDeletePart`, `MenuCreatePart`, `MenuUpdatePart` with
  `StructureFields`, only in `RunDocumentForm::first()`; `RunFormulaContexts::createdReports()`.
- **Tests:** `StructureCommandsTest`, `RunDocumentFormTest`, `RunStepsFormTest`, `PluginApiContractTest`.

**Processes from words (B-051 P6a.2a, no. 95).**

- **Tools:** `App\Ai\Tools\DraftProcessTool` (`draft_process`) starts a draft of kind `process` in data mode
  (parameters from references `r1` via `RecordReference`); without steps the draft is not yet an error. `draft_step`
  knows the branches `then`, `else`, `steps`, `on_max`, `on_timeout` (`RunProposal::branches()`), `draft_check`
  returns `waiting` in the trial, `propose_process` returns `kind` and `max_days`. The prompt is in `DataProfile`.
- **Validator:** `ProcessValidator` in `proposal` mode checks processes like assistant runs (`proposalKeys()`: no
  schedule, no effect, no limits; only `trigger.on: manual`; recipients only `starter`, code `proposal_to`);
  `heldCommand()` turns the hold point after a wait point into the error `proposal_hold_point`. `CommandRisk::INSIDE`
  exempts `notify` and `task.create`.
- **Runtime:** for processes `ProcessService::propose()` sets the position `path [0]`, freezes nothing and checks
  `call` (`assertCallable()`); `approve(…, runUntil:)` requires `AdHocActor::allowed()`; `extend()` extends or lifts a
  hold. `App\Processes\AdHocActor` checks before every piece (`problem()`: account, `canActAdHoc()`, `run_until`),
  holds via `approval_hold` (`hold()`, `holdExpired()` in `ProcessResumeTask`) and notifies via `Bell`.
  `ProcessService::reopen()` wakes an ad-hoc instance as its person; `ProcessRunner::holdWithoutApproval()` stops before
  the piece. Without a declared effect `ProcessCalls` requires the person's start permission.
- **Usages:** `ProcessUsages` (role `adhoc`), error `tables.errors.used_by_adhoc_instance` in `DynamicSchemaService`;
  on renaming SAFT updates the definition of the instance (P5.2).
- **Interface:** `ProcessInstanceMonitor` (`runUntil`, `extendAction()`, hold on opening), `ProcessInstance::HELD_ADHOC`,
  `ListAssistantRuns` with filter `kind` and `?from=runs|processes`, `RunListTabs::onceKind()` also above
  `ListProcesses`; `SaveForMeAction` not for processes. Header: `filament.help-assistant-button` with two buttons
  (`data-help-button`, `data-assistant-button`) and two windows (`saft-help-assistant`, `saft-data-assistant`).
- **Migration 166:** `process_instances.run_until`.
- **Tests:** `AssistantProcessProposalTest`, `DataAssistantRunTest`, `AssistantProposalTest`, `DataAssistantTest`.

**P4 commands in proposals (B-051 P6a.2b, no. 96).**

- **Validator:** `ProcessValidator::proposalMail()` (codes `proposal_mail_role`, `proposal_mail_field`,
  `proposal_mail_reply_to`, `proposal_mail_attach`; field paths via `FIELD_PATH`), `work.start` only with
  `WorkStart::effectOf() === 'read'` (`proposal_work_effect`); `menu.*` stays rejected.
- **Limit:** `ProcessFormat::sends()`/`sendingDocuments()`; `ProcessService::propose()` sets `max_mails: 0`,
  `approve()` requires at least 1 (`FieldRuleException` `processes.mails_zero` on the field `max_mails`) and checks via
  `assertProposalRights()` the entries `mail`, `document.send`, `export.start`, `import.start`, `work.start` through
  `ProcessApproval::missingRights()`. `ProcessBudget::exhausted()` applies only for a limit above 0.
- **Trial:** `ProcessRunner::trial()` returns `mails` (recipients of finished `mail` steps, 1 per sent document) and
  `files` (`block`, `kind` `ProcessFiles::REPORT|EXPORT`, `name`, `count`) and deletes the instance's folder
  afterwards; `App\Processes\TrialFiles` remembers files from `file.attach` in the trial, `ProcessTrial` deletes them in
  `finally`.
- **Hold per step:** `ProcessFlow::failed()` holds an approved ad-hoc instance after a wait point
  (`AdHocActor::waited()`) on an error of class `authorization` via `AdHocActor::hold(…, STEP_RIGHTS)`, without a
  journal row (otherwise the next attempt collides with the unique key of `process_steps`).
- **Tool:** `App\Ai\Tools\AppObjectsTool` (`app_objects`, level 0); `draft_check` with `trial.mails` (level 1 without
  threshold) and `trial.files`; `propose_process` reports `max_mails`. Prompt in `DataProfile`.
- **Usages:** `ReportUsages::of(…, exceptRun:)` also counts open, approved ad-hoc instances.
- **User interface:** `ProcessInstanceMonitor` with `maxMails`, `riskyText()` per command, trial section with
  `data-proposal-trial-mails` and `data-proposal-trial-files`, approval with `data-proposal-max-mails`.
- **Tests:** `AssistantProposalCommandsTest`.

**Starting by hand at the record, person and choice list (B-272/W1, no. 104).**

- **Format:** `trigger.manual` (`ProcessFormat::MANUAL_START`, in `TRIGGER_KEYS`, only with `on: record`, validator
  code `trigger_manual`); parameter type `person` (`PERSON_PARAM`, in `PARAM_TYPES`, `NUMBER` in formulas, no default:
  `param_person_default`); for `text` either `options` (list of texts or `{value, label}`) or `options_of`
  (`{table, field}`, select fields only; `param_options`, `param_options_of`, `param_option_default`).
  `App\Processes\ParamOptions::choices()`/`values()` provides the choice in one place (labels via
  `Translations::pick`).
- **Start:** `ProcessService::startManually(definition, table, keys, input, user)` checks
  `ProcessPermissions::canStartForRecord()` (`processes.run.<key>` and read access), `ProcessTriggers::manual()`,
  `approvalProblem()` and the limit `config('processes.manual_start_max')`, reads the visible keys via
  `DynamicRecord::forTable()` (read site `scope: person`), checks the parameters once and starts per record via
  `openForRecord()` (shared with `startForRecord()`, origin `ProcessInstance::MANUAL`). Result
  `{started, running, hidden}`.
- **Parameters with context:** `ProcessService::params($specs, $input, $moment, $appId, $table, $keys)`; task
  (`HumanTasks::result()`) and subprocess (`ProcessCalls`) pass app, table and record. A person is checked by
  `App\Processes\PersonChoices::allows()` (active, member via `CurrentApp::accessible()`, `DataAccess::allows`, row
  access as that person via `App\Auth\AsPerson`), errors `FieldRuleException` `processes.errors.param_person` or
  `param_option`. `ProcessExpressions::interpolate()` puts in the name for `{{param(x)}}` of a person;
  `ProcessStartTask` skips a required "person" parameter (`tasks.results.process_person_param`).
- **Loading:** `App\Processes\TableDefinitions` (scoped) reads the rules and processes of a table in one query;
  `RuleRegistry::all()` and `ProcessTriggers::all()` filter from it, `flush()` as for the registries
  (`ProcessDefinition::booted()`). `ProcessTriggers::hasRecordProcesses()` decides on the "Workflows" section.
- **User interface:** `App\DynamicData\Ui\ProcessStartActions` (`rowActions()`, `bulkActions()`, action
  `startWorkflowFromList` in the "Workflows" dialog, bulk action `startWorkflowBulk`, parameters per process under `p<id>`) in `DynamicDataPage` and
  `DynamicDetailTable`; `App\DynamicData\Ui\RecordWorkflows` (`action()`, `rows()`, action `withdrawWorkflow` via
  `ProcessService::cancel()`, view `filament.data.record-workflows`) also in the details dialog
  (`DynamicRecordActions`). `ParamInputs::fields($specs, $appId, $table, $keys)` renders person (searchable) and choice
  list. Block editor: toggle in `TriggerFields`/`TriggerForm`, choice list in `ParamFields`/`ParamRows`, "person"
  parameters as recipient via `BlockHost::personParams()` in `NotifyFields::userSelect()`.
- **Assistant:** `draft_trigger` with `manual`, `draft_params` with `person`, `options`, `options_of`;
  `ParamSuggestions` sets `options_of` for a value from a select field.
- **Database:** index `process_instances(record_table_id, record_key)` (migration 167); `config/processes.php`.
- **Tests:** `ManualRecordStartTest`, browser `ProcessFlowsTest` (PRZ-49 to PRZ-51).

**Specific people as recipients (B-262, no. 105).**

- **Format:** `to.users` (list of person IDs, positive, no duplicates, at most `FixedRecipients::MAX` = 20) in `notify`,
  `mail`, `task.create` and `human` in rules, runs and processes, next to `starter`, `role` and `user`
  (`ProcessFormat::TO`, `MAIL_TO`, `RuleFormat::NOTIFY_TO`). Not in personal definitions and proposals.
- **One place:** `App\Processes\FixedRecipients`: `wellFormed()`, `ids()`, `keep()` (sending: active, member, read
  access to the table of the block via `PersonChoices::allows()` without a record), `gone()` (note), `names()`,
  `added()` (assistant), `strip()`/`restore()`/`present()` (app package).
- **Validators:** `RuleValidator` and `ProcessValidator` (`fixedRecipients()`): form as an error
  (`processes.users_invalid`, `users_max`), people who dropped out as the warning `processes.recipient_gone` – not an
  error, otherwise `ProcessApproval::problem()` would invalidate the approval. Proposals: `users_assistant`.
- **Sending:** `RuleActions::message()`, `ProcessRunner::command()` (notify, mail, task.create) and
  `ProcessFlow::openTask()` (human) merge `keep()` into `to.users` of the command; for tasks a pool.
- **Form:** `NotifyPart`, `MailPart`, `HumanPart` with `users` (`PartValues::users()`, `userIds()`);
  `NotifyFields::peopleSelect()` via `ParamInputs::peopleSelect()` (multiple choice, people who dropped out as
  `processes.ui.person_gone`). Summary: `ProcessSummary::people()`, also in `RuleSummary`.
- **Assistants:** `rule_step` and `draft_step` reject new IDs (`FixedRecipients::added()`, `processes.users_assistant`).
- **App package:** `DefinitionAutomations::item()` and `create()` without `to.users`, `update()` puts the people of the
  installation back per block `id`; `withPeople()` for the note in the export dialog.
- **Tests:** `FixedRecipientsTest`, `RuleFormAssistantTest`.

**Recipients only with sight of the record (B-291, no. 113).**

- **One place:** `App\Processes\RecipientSight::keep($people, $records)` keeps only people who see all records:
  `DataAccess` and row access, checked as them (`AsPerson`, freshly loaded, without simulated roles). It only queries
  when `RowAccess::restrictingRoles()` is not empty; the recycle bin counts.
- **Which records:** `CommandContext::$about` (`withAbout()`, list of `table`/`id`). `ProcessRunner::command()` sets the
  hit or the record of the process and those from `ProcessExpressions::recordsIn()` (`@name.field`, `param(x).field`),
  `RuleActions` the triggering one. Calls via `Saft::command()` set nothing and stay unchecked: a plugin checks itself.
- **Commands:** `notify` and `mail` return `withheld` (absent for 0). `mail` without remaining recipients does not fail
  if someone dropped out for lack of sight. Display: `ProcessStepMessage::withheld()`, in the trial run of a rule
  `rules.trace.withheld`.
- **Tasks:** `HumanTasks::open()` and `remind()` only ring for assigned people who see the record of the task; otherwise
  the process managers receive `human_tasks.notifications.unseen`.
- **Tests:** `RecipientSightTest`.

**Usages of a person (B-292, no. 114).**

- **Collecting:** `ProcessUsages::ofPeople($ids, $appIds)` returns per person `PersonUsage` (definition, versions) with a
  `PersonPlace` per block: `command`, `table`, `live` (current, active version or open instance), `receives`, `sole`
  (without all given people nobody remains).
  Only definitions for everyone; only documents containing one of the IDs are checked.
- **Reporting:** the validators report blocks with `to.users` to `ProcessReferences::people($path, $block, $table)`. A
  new block or command with recipients reports there, otherwise the table for `receives` and `sole` is missing.
- **Display:** `PersonUsagesRelationManager` (tab) and `PersonUsageHint` (`whenDeactivating()`, `leaving()`,
  `erasing()`, `withoutRole()`, `notifyLost()`). Name and link only with `ProcessPermissions::seesPersonUsage()`.
  `AutomationText` words kind, versions and link, shared with `TableUsages`.
- **Pitfall:** Filament saves relations (roles) right after `beforeSave()` and before `handleRecordUpdate()`. Read the
  previous state in `beforeSave()` if you need it.
- **Tests:** `PersonUsagesTest`, browser `RulesTest` (REG-27, REG-28).

**No recipient left (B-307, no. 115).**

- **Rule:** in rules, runs and processes a missing recipient is no error; `CommandContext::direct()` (call via
  `Saft::command()` or from SAFT itself) keeps `commands.mail_no_address` and `tasks.no_assignee`. In runs and processes
  the error also stays when `mail` names only an empty address.
- **Output:** `recipients: 0` without `withheld`; `ProcessStepMessage::noRecipient()` recognises it for the log
  (`processes.ui.steps.no_recipient`) and the trial run (`rules.trace.mailed_nobody`, `notified_nobody`).
- **Notice:** `ProcessNotices::withoutRecipient()` after the commit to the managers, only for `role` or `to.users`, once
  in 24 hours per definition and block (`Cache::add`). A new block with recipients calls it.
- **Tests:** `NoRecipientTest`, `HumanBlockTest`.

**Personal definitions and the account (B-308, no. 116).**

- **Deleting:** `User::booted()` calls `PersonalAutomations::remove()` on `forceDeleting`; `User::forceDelete()` runs in
  a transaction. An ordinary `delete()` (trash) leaves the definitions alone. Deleting permanently through the query
  builder bypasses this and would leave definitions without `owner_id` that look like definitions for everyone.
- **Runtime:** `ProcessRunner::advance()` checks `PersonalAutomations::problem()` before every piece and stops with
  `paused`; `ProcessService::reopen()` makes the owner the acting person after waiting for a work. Without a person no
  row access applies, so a new way of continuing needs the same check.
- **Display:** `ProcessDefinition::ownerName()` instead of `owner?->name`: in the trash the relation returns null.
  `PersonalAutomationHint` (`trashing()`, `restoring()`, `erasing()`) only shows counts.
- **Migration 172** cleans up orphans: no `owner_id`, valid version without `approved_at`. Setting `current_version` of a
  definition for everyone without approval breaks this distinction.
- **Tests:** `PersonalAutomationsOfAccountTest`, `PersonalRuleTest`, browser `RulesTest` (REG-32).

**Run once without AI (B-275/E1, no. 117).**

- **Scope and origin:** `ProcessInstance::isAdHoc()` means “carries its definition itself”, `fromAssistant()` names the
  origin. New code asks for the scope; for the origin only for permission, run ID and text. An instance whose definition
  was deleted is not one-time.
- **Engine:** `ProcessService::proposeOnce($user, $appId, $document, $params)` shares `openAdHoc()` with `propose()`;
  permission via `ProcessPermissions::canRunOnce()`, before every piece `AdHocActor` (`actor_own_rights`). With
  `once: true` the validator allows parameters of every type. `OneOffDocument::from()` cleans the document and reports in
  `dropped` what is left out.
- **Interface:** trait `RunsOnce` on the four editor pages, action `run_once`. `ProcessSummary::lines(…, paths: true)`
  returns the place in the document per line; `placeProblems()` assigns errors to it. A new validator code only for
  proposals needs a text under `processes.ui.once.reasons`, otherwise the text of the validator appears.
- **Step labels:** `StepFields::label()` names recipients and nested steps, `StepFields::countLabel()` counts all levels. A
  block with steps of its own belongs in `StepFields::branches()`.
- **Showing and filtering the scope (E2, no. 118):** `App\Processes\Validity` is the one place for one-time, personal and
  for everyone (`ofInstance()`, `ofDefinition()`, `text()`, filters `instances()`/`definitions()`). `ofInstance()` returns
  `null` if the definition was deleted. Lists use `ValidityColumn::make()` and `::instances()` or `::definitions()`. Lists of
  instances eager load `process_definition.owner`.
- **Retention (E2, no. 118):** `OneOffPruner::prune()` only deletes instances with their own definition, a sequence only as a
  whole and under a lock. A new table that references `process_instances` needs a foreign key with `cascade` or `set null`
  and a case in `OneOffRetentionTest`. Whatever refers to an instance (card, notification) must expect it to be gone.
- **Tests:** `OneOffRunTest`, `OneOffRetentionTest`, `ProcessStepsFormTest`, browser `ProcessRunsTest` (LAU-49 to LAU-51).

**Supplied patterns and task kind "confirm" (B-272/W2, no. 106).**

- **Patterns:** `App\Processes\Patterns\ProcessPattern` (abstract: `key()`, `version()`, `assignees()`, `usesDays()`,
  `params()`, `steps()`, `document(PatternSettings)`), four classes `ApprovalPattern`, `InputPattern`,
  `FollowUpPattern`, `AcknowledgePattern`, registered in `config('processes.patterns')`. Texts per language in
  `lang/*/process_patterns.php`; the copy carries them per language (`AppLocale::available()`), the record is named
  `{{field}} (Table)` with the first field from `RecordChoices::displayFields()`. `PatternSettings` (table,
  `person`/`role`, role, days) builds `to` and the default `add_days(today(), n)`.
- **Enabling:** `App\Processes\Patterns\ProcessPatterns::enable(user, pattern, settings, key, name, description,
  roles, approve)` checks `canManage`, the table (active, not connected, `process_patterns.table`), role, key and name
  among the copies (`key_taken`, `name_taken`), creates `ProcessDefinition` (inactive, `pattern`, `pattern_version`) and
  version 1 in one transaction (`effect` from `ProcessValidator::derivedEffect()`), grants `processes.run.<key>` to the
  roles (`GrantablePermissions::filter`, only with `roles.update`) and optionally approves afterwards via
  `ProcessApproval::approve()`; if that fails, the draft remains (`PatternResult::problem`). `suggestKey()`,
  `copies()`, `readingRoles()`, `newerVersion()`.
- **UI:** `App\Filament\Resources\Processes\Actions\EnablePatternAction::make()` (header action in `ListProcesses`,
  with app and table) and `forTable()` (in `EditCustomTable`, table from the page). Origin in `ProcessForm`
  (`patternOrigin()`, `patternNewer()`).
- **Task kind `confirm`:** `HumanTask::CONFIRM`, `ProcessFormat::HUMAN_KINDS`, result `ProcessFormat::CONFIRM_RESULT`
  (`comment`); `HumanTasks::result()`, `ViewMyTask` (action `confirm`), `ProcessFlow` (outcome `confirmed`),
  `RecordWorkflows`, `HumanPart`, `ProcessSummary` (`summary.human_confirm`), assistant (`FlowFormProfile`).
  `ProcessValidator::holdPoints()` counts only `approve`.
- **Database:** migration 168 (`process_definitions.pattern`, `pattern_version`).
- **Log:** `ProcessStepsTable` with the empty state `processes.ui.steps.empty`.
- **Tests:** `ProcessPatternsTest`, `DemoSeedersTest` (music school 1.14), browser `ProcessFlowsTest` (PRZ-56, PRZ-57).

**Groups and the "Automation" page (B-273/W3, no. 107).**

- **Data:** `process_groups` (migration 169; UUID, `app_id`, `name`/`description` per language, `sort_order`), model
  `ProcessGroup` (`BelongsToApp`, `HasAuditLog`, `HasStableKey`, `HasTranslatedAttributes`, `getRouteKeyName()` =
  `uuid`); `process_definitions.process_group_id` (nullOnDelete). `ProcessDefinition::saving` drops groups of personal
  definitions and of other apps; `ProcessGroup::deleting` sets the definitions' group to `null` through Eloquent
  (logged).
- **Maintenance:** `ProcessGroupResource` (no navigation, `HasAppTabs`, `emptyStateHeading`), `ProcessGroupPolicy`
  (*Processes: manage*), `ProcessGroupSelect::make()`/`column()`/`filter()` in `ProcessDefinitionForm`, `ProcessForm`
  and both lists.
- **Tiles:** `App\Processes\Overview\AutomationTiles::board(user, app, withInactive)` → `AutomationBoard`
  (`sections`, `personal`, `openTasks`, `previews`), one `AutomationTile` per definition (button `START`, `PREVIEW`,
  `RUNNING`, `INACTIVE`, `NONE`). A fixed number of queries (`withCount`/`withMax` within `instanceScope`, versions,
  instances with a preset relation, groups, scheduled tasks, tasks, previews). Inactive ones only with `withInactive`
  and `canManage`.
- **Needs attention:** `AutomationAttention::sections(user, app)` (`DAYS` = 7, `LIMIT` = 5; `canSee()` = `canManage`
  or `canMonitor`), Livewire `AutomationMonitor`.
- **UI:** `AutomationPage` (slug `automation`, tabs via `?view=`), widget `AutomationStartWidget` (dashboard and page,
  `page`), component `x-automation-tile`, CSS `.saft-automation-*` in `PanelAppearance`. Menu `automation.overview`
  (migration 170), visible through `ProcessPermissions::seesOverview()`. Filter `process_definition_id` in
  `ListProcessInstances`.
- **Tests:** `AutomationOverviewTest`, `AppAutomationsTest`, `DemoSeedersTest` (music school 1.15), browser
  `ProcessFlowsTest` (PRZ-63 to PRZ-67, PRZ-70).

**Start permission per group and matrix "Who may do what" (B-273/W4, no. 108).**

- **Check:** `ProcessPermissions::startSource(user, definition)` → `StartSource::Manage`, `Direct`
  (`processes.run.<key>`) or `Group` (`processes.group.<uuid>`, `ProcessDefinition::groupPermission()`), each via
  `AppPermissions::can` in the definition's app; `canStart`/`canStartForRecord` ask only this. Additive, no negation.
  `StartableDefinitions` also reads `process_group_id`, `ProcessGroupKeys` (scoped) the UUIDs – fixed number of
  queries.
  `seesList`/`seesProcesses` keep their answer per person and request in `StartableDefinitions::remember()` (“Runs”
  and “Overview” ask the same); `ProcessInstance` discards it on creation.
- **Group permission:** `ProcessGroup::START_PERMISSION_PREFIX`, `startPermission()`; `saved` creates it
  (`Permission::findOrCreate`), `deleted` deletes it; migration 171 for existing groups. `GrantablePermissions` allows it
  only for groups of the same app, `RoleForm::label()` shows "Start group: <name>", `appSpecific()` knows the prefix.
  `ProcessGroupsTable::deleteHint()` extends the delete confirmation.
- **Maintenance:** `StartRoles::grantable()`/`holders()`/`sync()` (only with `roles.update`, only roles of the app,
  then `ApprovalWatch::role()`); `StartRolesField::make(permission, help, hidden, group)` returns the choice
  `start_roles` (`dehydrated(false)`, `saveRelationshipsUsing`), the text for people without `roles.update` and the
  hint "via the group". Built into `ProcessDefinitionForm`, `ProcessForm` and `ProcessGroupForm`;
  `ProcessPatterns::grantableRoles()` uses `StartRoles::grantable()`.
- **Matrix:** `App\Processes\Overview\AutomationRights::build(app)` → `roles`, `sections` (groups, "Other",
  "Buttons on records" for rules with a start permission), per row `definition`, `kind`, `active`, `approved`,
  `effect`, `cells` (`start`: list of `StartSource`, `task`: from `ProcessFormat::taskRoles()`). `canSee()` = manage,
  monitor or `roles.view` in the app. Page `AutomationRightsPage` (slug `automation/rights`, no navigation), view
  `filament.pages.automation-rights` with `data-rights-*` markers; colours via CSS variables (`var(--success-600)`
  etc.), not via Tailwind classes the panel CSS does not contain.
- **Package:** `AppDefinition` exports group permissions only for included groups; `AppDefinitionValidator::roles()`
  requires a group of the package; `DefinitionAutomations::copyReferences()` moves `processes.group.<key>` to the new
  keys and sorts the permissions; `AppRemover` deletes the app's groups via the model.
- **Effect:** `ProcessDefinitionForm::effectLabel()` falls back to `CommandRegistry->get(...)->label()`; the names of
  the targets (process, report, menu, work, table) come from `App\Processes\EffectTargets`, one query per kind for the
  app.
- **Trace of the trial run:** `RuleTrace::mark()` remembers the place before an action, so its line comes before the
  lines of the rules it triggers.
- **Tests:** `AutomationStartRightsTest` (incl. query budget), `AppAutomationsTest`, `DemoSeedersTest` (music school
  1.16), browser `ProcessFlowsTest` (PRZ-74, PRZ-75, PRZ-78).

## Appendix A – Step-by-step guides

Chapters 1–18 describe each building block on its own. This appendix takes the nine most common tasks from an empty
file to a tested result. All examples come from the example plugin **Lager-Tafel** (stock board, `plugins/lager-tafel`).
Its code is covered by tests on PostgreSQL, MySQL and MariaDB, so the excerpts here run as shown. Table and field names
are those of the warehouse demo (German, e.g. `lager_artikel` = items, `menge` = quantity).

| Guide | Building block in the plugin | File |
|---|---|---|
| [A.1 Custom table view](#a1-custom-table-view) | Stock matrix: one row per item, one column per location | `src/Pages/Lagerspiegel.php` |
| [A.2 Custom edit form](#a2-custom-edit-form) | Stock board: transfer stock by drag and drop | `src/Pages/Lagertafel.php`, `resources/views/lagertafel.blade.php` |
| [A.3 Widget](#a3-widget) | Tile “Warehouse: stock by location” | `src/Widgets/StockByLocationChart.php` |
| [A.4 Action in an existing table view](#a4-action-in-an-existing-table-view) | Buttons in the items data view | `LagerTafelPlugin::dataActions()` |
| [A.5 Listeners](#a5-listeners) | Normalise and lock the item number | `src/Listeners/` |
| [A.6 Validation rules](#a6-validation-rules) | “Item number (warehouse demo)” | `src/ArticleNumber.php`, `LagerTafelPlugin::fieldRules()` |
| [A.7 Menu suggestions](#a7-menu-suggestions) | Stock matrix and stock board in the menu | `LagerTafelPlugin::menuSuggestions()` |
| [A.8 Scheduled tasks](#a8-scheduled-tasks) | Stocktaking reminder, report minimum stock | `src/Tasks/` |
| [A.9 Shipping a manual](#a9-shipping-a-manual) | User guide in four languages | `docs/manual/`, `LagerTafelPlugin::manuals()` |

**To try it:** load the warehouse demo (`php artisan db:seed --class=LagerDemoSeeder`), choose “Create menu entries”
for *Stock board* under **Administration › Application › Plugins**, then **Warehouse (demo) › Warehouse operations › Stock matrix** or **Stock board**. The
tests: `vendor/bin/phpunit --testsuite Plugins --filter LagerTafelTest`.

### Type-safe programming

Plugins run inside SAFT – otherwise a typo in a table or permission name only shows up in production. All examples
therefore follow the same rules:

- **`declare(strict_types=1);`** in every file, classes **`final`**, properties, parameters and return values **typed**.
- **Names as constants:** the plugin id (`LagerTafelPlugin::ID`), routes (`Lagerspiegel::ROUTE`), tables
  (`Warehouse::ARTICLES`) and the translation prefix (`private const string T = 'lager-tafel::tafel.';`). A wrong name
  is then an IDE error, not an empty result at run time.
- **Array shapes in PHPDoc** where PHP itself has no more precise type:
  `@return array<int, array<int, int>>` or `@return list<array{id: int, label: string, quantity: int}>`.
- **Convert values from records:** `getAttribute()` returns `mixed` – depending on the database, numbers may come as
  strings. Convert right away: `(int) $record->getAttribute('menge')`.
- **Business logic without reference to SAFT** goes into classes of its own (here `ArticleNumber`): easy to test, no
  database needed.
- **Keep read access in one place:** `Warehouse` encapsulates all queries on the warehouse tables. Pages, tile and
  listeners only call its methods; if a field name changes, there is one place to fix.

**Depending on another plugin:** the stock board books through `StockTransfer` of the plugin *Lager-Umbuchung* instead
of copying the procedure. Unlike SAFT itself, another plugin belongs in `require` of `composer.json`:

```json
"require": { "php": "^8.4", "filament/filament": "^5.0", "saft/lager-umbuchung": "^1.3" }
```

If *Lager-Umbuchung* is switched off, Lager-Tafel rests as well: `missingDependencies()` reports “Plugin Stock transfer
is switched off”, and the pages show the hint from A.1. The test for this uses `withoutPlugin()`:

```php
$this->withoutPlugin('lager-umbuchung', function (): void {
    Livewire::withQueryParams(['artikel' => $this->screw])->test(Lagertafel::class)
        ->assertSee('Plugin Lager-Umbuchung ist ausgeschaltet')
        ->assertDontSeeHtml('wire:sort:group-id');
});
```

### A.1 Custom table view

**What for:** SAFT's data view shows a table as it is defined in the table designer. A custom table view is worth it
when rows or columns are formed differently – here the *stock matrix*: one row per item, one column per location with
the stock, plus total and minimum stock. The location columns are created at run time. You **do not need** a custom
view for other columns, filters or sorting of the same table – the administration sets that up in the table designer or
with a report.

**Step 1 – create a page with a table** (`src/Pages/Lagerspiegel.php`). A Filament page with `HasTable` and
`InteractsWithTable`; start the address with the id, do not add it to the navigation yourself, check access with the
plugin's permission:

```php
final class Lagerspiegel extends Page implements HasTable
{
    use InteractsWithTable;

    public const string ROUTE = 'filament.admin.pages.lager-tafel.lagerspiegel';

    private const string T = 'lager-tafel::tafel.matrix.';

    protected static ?string $slug = 'lager-tafel/lagerspiegel';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<int, array<int, int>>|null stock per item and location, loaded once per request */
    private ?array $matrix = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(LagerTafelPlugin::ID.'.view') ?? false;
    }
```

**Step 2 – a hint instead of an error.** If tables of the warehouse demo or data permissions are missing, the page
shows a hint and no table. `content()` defines what the page shows; `EmbeddedTable` is the table:

```php
public function content(Schema $schema): Schema
{
    if (! $this->warehouse()->available()) {
        return $schema->components([Callout::make(__('lager-tafel::tafel.unavailable_title'))
            ->description(__('lager-tafel::tafel.unavailable').' '.implode('; ', $this->warehouse()->missing()))
            ->warning()]);
    }

    if (! $this->warehouse()->canRead()) {
        return $schema->components([Callout::make(__('lager-tafel::tafel.no_rights'))->danger()]);
    }

    return $schema->components([EmbeddedTable::make()]);
}
```

**Step 3 – query and columns.** The rows come from `Saft::table(…)->query()` – so data permissions apply, and records
in the recycle bin are excluded. Columns that exist in the table are ordinary `TextColumn`s with `searchable()` and
`sortable()`. Computed columns get their value through `state()`; the page loads the stock **once** for all rows
(`$this->matrix`), not one query per row:

```php
public function table(Table $table): Table
{
    $warehouse = $this->warehouse();

    if (! $warehouse->available() || ! $warehouse->canRead()) {
        return $table->records(static fn (): array => []);     // content() shows the hint
    }

    $locationColumns = [];

    foreach ($warehouse->locations() as $id => $label) {
        $locationColumns[] = TextColumn::make('lagerort_'.$id)
            ->label($label)
            ->state(fn (DynamicRecord $record): int => $this->stocks($record)[$id] ?? 0)
            ->numeric()
            ->alignEnd()
            ->color(static fn (int $state): ?string => $state === 0 ? 'gray' : null);
    }

    $hasMinimum = $warehouse->hasMinimum();

    return $table
        ->query(static fn (): Builder => Saft::table(Warehouse::ARTICLES)->query())
        ->defaultSort('artikelnummer')
        ->columns([
            TextColumn::make('artikelnummer')->label(__(self::T.'number'))->searchable()->sortable(),
            TextColumn::make('bezeichnung')->label(__(self::T.'article'))->searchable()->sortable()->wrap(),
            ...$locationColumns,
            TextColumn::make('gesamt')
                ->label(__(self::T.'total'))
                ->state(fn (DynamicRecord $record): int => array_sum($this->stocks($record)))
                ->numeric()->alignEnd()->weight('bold'),
            TextColumn::make('mindestbestand')->label(__(self::T.'minimum'))->numeric()->alignEnd()->sortable()
                ->visible($hasMinimum),
        ])
        // …
}
```

**Step 4 – filters and row actions.** A filter changes the query; here `Warehouse` returns the keys of the items below
minimum stock. The row action opens the stock board (A.2) for the item:

```php
        ->filters([
            Filter::make('unter_mindestbestand')
                ->label(__(self::T.'below_minimum'))
                ->toggle()
                ->visible($hasMinimum)
                ->query(fn (Builder $query): Builder => $query->whereKey($this->warehouse()->belowMinimum())),
        ])
        ->recordActions([
            Action::make('verteilen')
                ->label(__('lager-tafel::tafel.actions.board'))
                ->icon('heroicon-o-view-columns')
                ->iconButton()
                ->visible(static fn (): bool => Lagertafel::canAccess())
                ->url(static fn (DynamicRecord $record): string => Lagertafel::getUrl(['artikel' => $record->getKey()])),
        ]);
```

**Step 5 – add it to the menu and grant permissions:** menu suggestion (A.7), then in role management the permission
*Stock board: View stock matrix* and the data permissions *view* on items, locations and stock levels.

**Testing:**

```php
Livewire::test(Lagerspiegel::class)
    ->assertCanSeeTableRecords([$screw, $nail])
    ->assertTableColumnStateSet('lagerort_'.$north, 10, $screw->getKey())
    ->searchTable('Nagel')
    ->assertCanNotSeeTableRecords([$screw])
    ->searchTable('')
    ->filterTable('unter_mindestbestand')
    ->assertCanSeeTableRecords([$nail]);
```

**Pitfalls:**

- **Searching and sorting** only work for columns that exist in the table. Computed columns (`state()`) can be neither
  searched nor sorted – that would need the values in the database.
- **No query per row:** `state()` runs for every cell. Load additional data once into a property.
- **Relations** show the stored key in the table. If you need the label, load the key → label mapping once (like
  `Warehouse::locations()`) and output it in `state()`.
- `Saft::table()` throws an `AuthorizationException` without read permission. Check `can('view')` first and show a
  hint instead of letting the page fail.

### A.2 Custom edit form

**What for:** SAFT's form edits one record of a table. You need a form of your own when an operation changes several
records or tables at once or should be operated differently. The *stock board* shows one card per location with the
stock of an item. Dragging the stock onto another card asks for the quantity in a dialog; two stock movements are
booked in one transaction.

> A plugin does not replace the standard form of a table. A custom form is always a page of its own, opened by a menu
> entry (A.7) or a button in the data view (A.4).

**Step 1 – page with its own view** (`src/Pages/Lagertafel.php`). Drag and drop needs HTML of its own, hence a view from
the plugin (`view('lager-tafel::lagertafel')` is `resources/views/lagertafel.blade.php`):

```php
final class Lagertafel extends Page
{
    public const string ROUTE = 'filament.admin.pages.lager-tafel.lagertafel';

    private const string T = 'lager-tafel::tafel.board.';

    protected static ?string $slug = 'lager-tafel/lagertafel';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'lager-tafel::lagertafel';

    /** @var array{artikel?: int|string|null} form state (selected item) */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(LagerTafelPlugin::ID.'.transfer') ?? false;
    }

    /** Prefilled from the button “Distribute on stock board” (?artikel=…). */
    public function mount(): void
    {
        $this->form->fill(['artikel' => request()->integer('artikel') ?: null]);
    }
```

**Step 2 – form for the selection.** An ordinary Filament form; `live()` redraws the board as soon as an item is
selected:

```php
public function form(Schema $schema): Schema
{
    return $schema
        ->statePath('data')
        ->components($this->ready() ? [
            Select::make('artikel')
                ->label(__(self::T.'article'))
                ->options(fn (): array => $this->warehouse()->articles())
                ->searchable()
                ->live(),
        ] : []);
}
```

**Step 3 – data for the view.** Public methods of the page can be called in the view as `$this->…()`. `board()` returns
one card per location – also without stock, because you should be able to drag there:

```php
/** @return list<array{id: int, label: string, quantity: int}> */
public function board(): array
{
    if (($article = $this->article()) === null) {
        return [];
    }

    $stocks = $this->warehouse()->stocksOf($article);
    $cards = [];

    foreach ($this->warehouse()->locations() as $id => $label) {
        $cards[] = ['id' => $id, 'label' => $label, 'quantity' => $stocks[$id] ?? 0];
    }

    return $cards;
}
```

**Step 4 – drag and drop in the view.** Livewire 4 includes `wire:sort`; no additional JavaScript is needed. All cards
form one group (`wire:sort:group`) so that you can drag between them. Each card states its identifier
(`wire:sort:group-id`), the draggable element its key (`wire:sort:item`, here the source location):

```blade
<x-filament-panels::page>
    {{ $this->content }}

    @if ($this->article() !== null)
        <div class="lager-tafel-board">
            @foreach ($this->board() as $card)
                <x-filament::section :heading="$card['label']" compact wire:key="lager-tafel-card-{{ $card['id'] }}">
                    <div class="lager-tafel-drop"
                         wire:sort="drop"
                         wire:sort:group="lager-tafel"
                         wire:sort:group-id="{{ $card['id'] }}">
                        @if ($card['quantity'] > 0)
                            <div class="lager-tafel-item"
                                 wire:key="lager-tafel-item-{{ $card['id'] }}-{{ $card['quantity'] }}"
                                 wire:sort:item="{{ $card['id'] }}">
                                <x-filament::badge size="lg" icon="heroicon-m-cube">{{ $card['quantity'] }}</x-filament::badge>
                            </div>
                        @else
                            <span class="lager-tafel-empty" wire:sort:ignore>{{ __('lager-tafel::tafel.board.empty') }}</span>
                        @endif
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
```

**Styling:** SAFT ships the user interface with Filament's precompiled CSS. Tailwind classes from a plugin's views are
**not** included and have no effect. Use Filament components (`<x-filament::section>`, `<x-filament::badge>`,
`<x-filament::button>` …) and for the rest a `<style>` block in the view, prefixed with the plugin id and using
Filament's colour variables (`var(--gray-300)`, `var(--primary-500)`) so that dark mode fits:

```css
.lager-tafel-drop { min-height: 4.5rem; border: 2px dashed var(--gray-300); border-radius: .75rem; /* … */ }
.dark .lager-tafel-drop { border-color: var(--gray-600); }
```

**Step 5 – receive the drop.** On drop, Livewire calls the method named in `wire:sort` with the element's key, the
position and the identifier of the target card. The page does not book yet but opens a dialog:

```php
public function drop(int|string $item, int $position, int|string $target): void
{
    abort_unless(self::canAccess(), 403);                 // Livewire calls can be triggered without the UI too
    [$from, $to] = [(int) $item, (int) $target];

    if ($from === $to || $this->article() === null) {
        return;
    }

    $this->mountAction('transfer', ['from' => $from, 'to' => $to]);
}
```

**Step 6 – dialog and booking.** An action method `transferAction()` belongs to the page automatically. The arguments
from `mountAction()` are in `$arguments`; `maxValue()` prevents too large quantities in the dialog already:

```php
public function transferAction(): Action
{
    return Action::make('transfer')
        ->modalHeading(fn (array $arguments): string => __(self::T.'modal', [
            'from' => $this->warehouse()->locations()[(int) $arguments['from']] ?? '?',
            'to' => $this->warehouse()->locations()[(int) $arguments['to']] ?? '?',
        ]))
        ->modalSubmitActionLabel(__(self::T.'submit'))
        ->fillForm(fn (array $arguments): array => ['menge' => $this->available((int) $arguments['from'])])
        ->schema(fn (array $arguments): array => [
            TextInput::make('menge')
                ->label(__(self::T.'quantity'))
                ->integer()
                ->required()
                ->minValue(1)
                ->maxValue($this->available((int) $arguments['from'])),
        ])
        ->action(function (array $data, array $arguments): void {
            abort_unless(self::canAccess(), 403);
            $this->transfer((int) $arguments['from'], (int) $arguments['to'], (int) $data['menge']);
        });
}
```

The booking itself is done by `StockTransfer` of the plugin *Lager-Umbuchung* (two stock movements in
`Saft::transaction()`, see [chapter 17.1](#171-stock-transfer)). The page shows errors as notifications – including a
listener's rejection (`RecordRejected`) and violations of validation rules (`ValidationException`):

```php
try {
    $transfers->transfer((int) $this->article(), $from, $to, $quantity);
} catch (TransferRejected|RecordRejected $e) {
    Notification::make()->danger()->title($e->getMessage())->send();

    return;
} catch (ValidationException $e) {
    Notification::make()->danger()->title(__(self::T.'invalid'))->body(implode("\n", Arr::flatten($e->errors())))->send();

    return;
}
```

After the action Livewire redraws the page; the board shows the new stock.

**Testing:** a feature test cannot drag, but it can make the call Livewire makes on drop:

```php
Livewire::withQueryParams(['artikel' => $screw])->test(Lagertafel::class)
    ->assertSeeHtml('wire:sort:group-id="'.$south.'"')
    ->call('drop', (string) $north, 0, (string) $south)
    ->assertActionMounted(TestAction::make('transfer')->arguments(['from' => $north, 'to' => $south]))
    ->fillForm(['menge' => 11])
    ->callMountedAction()
    ->assertHasFormErrors(['menge' => 'max'])
    ->fillForm(['menge' => 4])
    ->callMountedAction()
    ->assertNotified();
```

**Pitfalls:**

- **`wire:key` with the content:** the browser moves the dragged element into the target card. A key that contains the
  quantity makes Livewire redraw it cleanly after the booking – also when the dialog is cancelled.
- **Check permissions twice:** in `canAccess()` and in every method that changes something (`drop()`, `action()`).
- **Operation without a mouse:** drag and drop does not work with the keyboard. Offer the same operation as a form as
  well – here the page *Transfer* of the plugin Lager-Umbuchung.
- **Changes to several tables** go into `Saft::transaction()` so that nothing is booked halfway.

### A.3 Widget

**What for:** a tile on the **dashboard** shows a figure or a chart without opening a page. The tile *Warehouse: stock
by location* sums up the stock of all items per location as a bar chart.

**Step 1 – create a class under `src/Widgets`.** SAFT finds it there by itself. Filament offers `StatsOverviewWidget`
(figures), `ChartWidget` (charts with Chart.js) and `TableWidget` (table) as a base. The interface `DashboardWidget`
provides the label for “Customize dashboard”:

```php
final class StockByLocationChart extends ChartWidget implements DashboardWidget
{
    protected static ?int $sort = 51;                     // order when first shown

    protected int|string|array $columnSpan = 1;           // half width; 'full' = wide area at the bottom

    protected ?string $maxHeight = '16rem';

    public static function dashboardLabel(): string
    {
        return __('lager-tafel::tafel.widget.label');
    }
```

**Step 2 – who sees the tile.** `canView()` checks the plugin's permission, whether the warehouse demo is there, and the
data permissions. Without this check the dashboard fails for everyone who lacks a permission:

```php
public static function canView(): bool
{
    $warehouse = app(Warehouse::class);

    return Lagerspiegel::canAccess() && $warehouse->available() && $warehouse->canRead();
}
```

**Step 3 – provide the data.** A `ChartWidget` returns data series and labels in Chart.js format:

```php
protected function getType(): string
{
    return 'bar';
}

/** @return array{datasets: list<array{label: string, data: list<int>}>, labels: list<string>} */
protected function getData(): array
{
    $warehouse = app(Warehouse::class);
    $totals = [];

    foreach ($warehouse->matrix() as $stocks) {
        foreach ($stocks as $location => $quantity) {
            $totals[$location] = ($totals[$location] ?? 0) + $quantity;
        }
    }

    $locations = $warehouse->locations();

    return [
        'datasets' => [[
            'label' => __('lager-tafel::tafel.widget.quantity'),
            'data' => array_values(array_map(static fn (int $id): int => $totals[$id] ?? 0, array_keys($locations))),
        ]],
        'labels' => array_values($locations),
    ];
}
```

**Using it:** after installation the tile appears on the dashboard of everyone for whom `canView()` is true. Everyone
can move or hide it under **Customize dashboard**. The administration does not need a separate permission for the tile
– it follows the plugin's permission.

**Testing:**

```php
$this->assertFalse(StockByLocationChart::canView(), 'Without the warehouse demo.');
$data = (fn (): array => $this->getData())->call(new StockByLocationChart);
$this->assertSame(['Nord', 'Süd'], $data['labels']);
$key = 'plugin:Saft.LagerTafel.Widgets.StockByLocationChart';                 // key on the dashboard
$this->assertSame('Warehouse: stock by location', Livewire::test(Dashboard::class)->instance()->cards()[$key]['label']);
```

**Pitfalls:**

- **Only on your own page:** `protected static bool $isDiscovered = false;` in the widget, `getHeaderWidgets()` or
  `getFooterWidgets()` on the page.
- **Expensive queries** run every time the dashboard is opened. Read all values with one query, not one per bar.

### A.4 Action in an existing table view

**What for:** a button in the data view of a SAFT table leads from there into your plugin – without the administration
having to set anything up. Lager-Tafel puts two buttons into the data view **Items**: *Stock matrix* above the table and
*Distribute on stock board* in every row.

**Step 1 – register the buttons in the plugin class.** `DataAction` names the table, the placement and a closure that
builds a Filament action:

```php
public function dataActions(): array
{
    return [
        new DataAction(Warehouse::ARTICLES, DataAction::TABLE, static fn (): Action => Action::make('lagerTafelSpiegel')
            ->label(__(self::T.'actions.matrix'))
            ->icon('heroicon-o-table-cells')
            ->color('gray')
            ->visible(static fn (): bool => Lagerspiegel::canAccess())
            ->url(static fn (): string => Lagerspiegel::getUrl())),
        new DataAction(Warehouse::ARTICLES, DataAction::RECORD, static fn (): Action => Action::make('lagerTafelVerteilen')
            ->label(__(self::T.'actions.board'))
            ->tooltip(__(self::T.'actions.board'))
            ->icon('heroicon-o-view-columns')
            ->iconButton()
            ->visible(static fn (): bool => Lagertafel::canAccess())
            ->url(static fn (DynamicRecord $record): string => Lagertafel::getUrl(['artikel' => $record->getKey()]))),
    ];
}
```

- `DataAction::TABLE` – above the table, next to “New” and “Export”.
- `DataAction::RECORD` – in every row, next to “Details”; closures receive the record as `DynamicRecord $record`.
- **Action names** with a prefix derived from the id (`lagerTafel…`) so they do not collide with actions of SAFT or
  other plugins.
- **Origin:** SAFT appends "From the plugin …" to the tooltip (your own tooltip stays first). Likewise, pages of the
  plugin carry the label "Plugin: …" below the title and dashboard cards below the card, scheduled task types the
  addition "(plugin …)". The assignment is made via the namespace of the classes; the plugin does not need to do
  anything.

**Step 2 – receive the target.** The page reads the prefill from the address, see `mount()` in A.2.

**Open a dialog instead of a page:** with `schema()` and `action()` instead of `url()` the button opens a dialog in the
data view – e.g. for a short input saved through `Saft::table(…)`. Then check the permission in `action()` as well.

**Testing** with `dataView()` from `PluginTestCase`:

```php
$this->dataView('lager_artikel')
    ->assertActionVisible(TestAction::make('lagerTafelSpiegel')->table())
    ->assertActionHasUrl(TestAction::make('lagerTafelVerteilen')->table($screw), Lagertafel::getUrl(['artikel' => $screw->getKey()]));

$this->actingWithPermissions(['lager-tafel.view', 'data.lager_artikel.view']);
$this->dataView('lager_artikel')->assertActionHidden(TestAction::make('lagerTafelVerteilen')->table($screw));
```

**Pitfalls:**

- **Hide or disable:** `visible()` for buttons a person may never use; `disabled()` for buttons that only do not work
  for this record (like “Transfer” without stock in the plugin Lager-Umbuchung) – that keeps the row buttons aligned.
- **Rows without a key** (e.g. from views) get no row actions.
- **If the plugin is resting** (missing tables or fields), its buttons do not appear.

### A.5 Listeners

**What for:** a listener enforces a business rule that applies **everywhere** records of a table are changed: in the
data view, on import, through the API and in scheduled tasks. A plugin page cannot do this – it only sees its own
input. Typical tasks:

| Task | Event | Example |
|---|---|---|
| Normalise or complete values | `RecordSaving` | item number in capitals |
| Reject a change that would be wrong across tables | `RecordSaving`, `RecordDeleting` | number locked once stock movements exist |
| Follow-up bookings in other tables | `RecordSaved`, `RecordDeleted` | stock movement books the stock (Lager-Umbuchung) |
| Notify | `RecordSaved` | minimum stock undercut (Lager-Umbuchung) |

You **do not need** a listener for checks of a single field (use a validation rule, A.6, or the table designer's rules)
or for deleting related records – SAFT rejects that by itself as long as records of other tables refer to them.

**Step 1 – set values** (`src/Listeners/NormalizeArticleNumber.php`). A listener is a class with `__invoke()` that
receives the event. In `RecordSaving` you change the record directly; computed fields then see the new value:

```php
final class NormalizeArticleNumber
{
    public function __invoke(RecordSaving $event): void
    {
        $number = $event->value('artikelnummer');

        if (is_string($number) && $number !== '') {
            $event->record->setAttribute('artikelnummer', ArticleNumber::normalize($number));
        }
    }
}
```

**Step 2 – reject** (`src/Listeners/LockArticleNumber.php`). `previous()` returns the value before the change,
`creating()` says whether the record is new. A `RecordRejected` stops the save; SAFT shows the message, on import as
an error of the row:

```php
final class LockArticleNumber
{
    private const string MOVEMENTS = 'lager_bewegungen';

    public function __invoke(RecordSaving $event): void
    {
        if ($event->creating() || ! Saft::hasTable(self::MOVEMENTS)) {
            return;
        }

        $before = ArticleNumber::normalize((string) $event->previous('artikelnummer'));
        $after = ArticleNumber::normalize((string) $event->value('artikelnummer'));

        if ($before === $after) {
            return;
        }

        // Read without permission check: the rule also applies to people who may not see stock movements.
        $used = Saft::table(self::MOVEMENTS)->withoutAuthorization()->query()
            ->where('artikel_id', $event->record->getKey())
            ->exists();

        if ($used) {
            throw new RecordRejected(__('lager-tafel::tafel.errors.number_locked', ['number' => $before]));
        }
    }
}
```

**Step 3 – register in the plugin class.** One `RecordListener` per table and event; several listeners for the same
event run in the order given:

```php
public function recordListeners(): array
{
    return [
        new RecordListener(Warehouse::ARTICLES, RecordSaving::class, NormalizeArticleNumber::class),
        new RecordListener(Warehouse::ARTICLES, RecordSaving::class, LockArticleNumber::class),
    ];
}
```

**Using it:** nothing to set up – after installation the listener takes effect immediately, for everyone. On the
**Plugins** page the administration sees which tables a plugin listens to.

**Testing:** listeners of an installed plugin are active in tests. Create test data that would have to break your own
rule with `$this->withoutPluginEvents(fn () => …)`. To test your plugin without the listeners of *one* other plugin,
switch off only that one with `$this->withoutPlugin('<id>', fn () => …)`.

```php
$item = Saft::table('lager_artikel')->create(['artikelnummer' => ' b-2001 ', 'bezeichnung' => 'Dübel']);
$this->assertSame('B-2001', $item->fresh()->getAttribute('artikelnummer'));

$this->expectException(RecordRejected::class);
Saft::table('lager_artikel')->update($screw, ['artikelnummer' => 'A-9999']);   // has stock movements
```

**Pitfalls:**

- **Permissions:** a listener runs with the permissions of the person saving. Where the rule must apply to everyone,
  read or write with `withoutAuthorization()` – and give the reason in a comment.
- **Endless loops:** a listener in `RecordSaved` that writes to the same table triggers itself again. Remember in a
  static property that you are writing (like `StockLedger::$writing` in the plugin Lager-Umbuchung).
- **Only reject what is wrong in business terms:** the rejection hits every data view and every import, even an entire
  import because of one row.
- **Demo data:** while the demo data is loaded, events for plugins are switched off.

### A.6 Validation rules

**What for:** a validation rule checks the value of **one field**, e.g. an IBAN or the format of an item number. Unlike a
listener it only applies where the administration selects it in the table designer – the plugin provides the rule, the
administration decides where it applies.

**Step 1 – the check without reference to SAFT** (`src/ArticleNumber.php`). That way it can be tested without a
database and shared with the listener (A.5):

```php
final class ArticleNumber
{
    private const string PATTERN = '/^[A-Z]-\d{4}$/';

    /** Normalise the spelling: remove spaces, capitals (“ a-1001 ” → “A-1001”). */
    public static function normalize(string $value): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $value) ?? $value);
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, self::normalize($value)) === 1;
    }
}
```

**Step 2 – register the rule in the plugin class.** `check` returns the error message, or `null` if the value is fine.
`types` determines for which field types the rule can be selected (`string`, `text`, `integer`, `decimal`):

```php
public function fieldRules(): array
{
    return [new FieldRule(
        name: 'artikelnummer',
        label: __(self::T.'rules.article_number'),
        types: ['string'],
        check: static fn (mixed $value): ?string => ArticleNumber::isValid((string) $value)
            ? null
            : __(self::T.'rules.article_number_invalid'),
        description: __(self::T.'rules.article_number_description'),   // appears in the table designer
    )];
}
```

**Step 3 – texts in all languages.** Label and message come from `lang/{de,en,fr,it}/tafel.php`. The label appears in
the table designer, the message at the field.

**Using it:** in the **table designer**, select “Item number (warehouse demo)” for the field *Item number* under
**Further checks**. The rule is stored as `lager-tafel.artikelnummer`. It then applies when entering data, on import
and through `Saft::table(…)`; it does not check empty values (that is what “required” is for).

**Testing:** in `createTable()` you select the rule like the table designer does:

```php
$this->createTable('lager_artikel', 'Artikel', [
    ['name' => 'artikelnummer', 'label' => 'Nummer', 'type' => 'string', 'options' => ['length' => 20],
     'validation_rules' => ['checks' => ['lager-tafel.artikelnummer']]],
    // …
]);

$this->expectException(ValidationException::class);
Saft::table('lager_artikel')->create(['artikelnummer' => '1001', 'bezeichnung' => 'Falsch']);
```

**Pitfalls:**

- **Name:** lowercase letters, digits and hyphens; do not change it after the first installation, otherwise the fields
  lose their rule.
- **Keep checking and saving apart:** the rule does not change a value. If a different spelling should be stored, a
  listener does that (A.5). That is why `isValid()` checks the normalised value – “a-1001” passes, “A-1001” is stored.
- **If the plugin is missing or resting,** the rule is skipped; the table designer shows “not available” at the field.

### A.7 Menu suggestions

**What for:** SAFT's menu comes from the database and belongs to the administration. A plugin therefore does not add
itself but **suggests** entries; the administration adopts them with one click and can then move, rename or delete them
like any other entry.

**Step 1 – keep pages out of Filament's navigation:** in every page
`protected static bool $shouldRegisterNavigation = false;` (see A.1 and A.2).

**Step 2 – suggestions in the plugin class:**

```php
public function menuSuggestions(): array
{
    $group = ['de' => 'Lager (Demo)', 'en' => 'Warehouse (demo)', 'fr' => 'Entrepôt (démo)', 'it' => 'Magazzino (demo)'];
    $operations = ['de' => 'Lager führen', 'en' => 'Warehouse operations', 'fr' => 'Gestion de l’entrepôt', 'it' => 'Gestione del magazzino']; // submenu of the warehouse demo (since API 1.7)

    return [
        new MenuSuggestion(
            route: Lagerspiegel::ROUTE,
            label: ['de' => 'Lagerspiegel', 'en' => 'Stock matrix', 'fr' => 'Matrice des stocks', 'it' => 'Matrice delle giacenze'],
            icon: 'heroicon-o-table-cells',
            permission: $this->permissionName('view'),
            group: $group,
            sortOrder: 50,
            subgroup: $operations,
        ),
        new MenuSuggestion(
            route: Lagertafel::ROUTE,
            label: ['de' => 'Lagertafel', 'en' => 'Stock board', 'fr' => 'Tableau des stocks', 'it' => 'Tabellone delle giacenze'],
            icon: 'heroicon-o-view-columns',
            permission: $this->permissionName('transfer'),
            group: $group,
            sortOrder: 40,
            subgroup: $operations,
        ),
    ];
}
```

- **`route`** as a constant of the page – a typo shows up when checking (`saft:plugins --check` reports missing routes).
- **`permission`** through `permissionName()` – the entry only appears for people with this permission.
- **`group`** is found by a matching label in any language; if the group already exists (here from the warehouse demo and the plugin
  Lager-Umbuchung), the entries go into it, otherwise SAFT creates it. `null` = top level.
- **`subgroup`** (since API 1.7) puts the entry into a submenu of the group, here “Warehouse operations” of the warehouse
  demo; it is found or created the same way. System groups are found more reliably by their key (`groupKey`, `subgroupKey`, since API 1.14). Submenus appear in the sidebar with an arrow ›; a click opens
  their first page and expands them.
- **`sortOrder`** orders within the submenu; here after “Transfer” (30), in the order of the warehouse demo.
- **`label`** in all four languages (`de`, `en`, `fr`, `it`).

**Using it:** under **Administration › Application › Plugins** choose **Create menu entries** for the plugin, then grant the
permissions in **role management**. Adopting a second time creates nothing twice. If the plugin is removed, SAFT hides
its entries; under **Clean up** they can be deleted together with the permissions.

**Testing:**

```php
$suggestions = Saft::plugin(LagerTafelPlugin::ID)->menuSuggestions();
$this->assertSame([Lagerspiegel::ROUTE, Lagertafel::ROUTE], array_map(static fn ($s): string => $s->route, $suggestions));
$this->assertSame(['lager-tafel.view', 'lager-tafel.transfer'], array_map(static fn ($s): ?string => $s->permission, $suggestions));
```

**Pitfalls:**

- **One permission per purpose:** Lager-Tafel separates *view* (stock matrix, tile) and *transfer* (stock board) – so the
  administration can allow reading without allowing bookings.
- **Changing suggestions** does not affect entries already adopted; the administration adopts new suggestions with
  another click.

### A.8 Scheduled tasks

**What for:** a scheduled task does work on a schedule without anyone opening a page – checking, reminding, notifying,
synchronising data. The plugin provides the **kind** of task; the administration creates tasks of that kind under
**Administration › Operations › Scheduled tasks › New**, with parameters and schedule, and can start them right away with “Run now”.
Lager-Tafel brings two kinds:

| Kind | Parameters | Result |
|---|---|---|
| **Warehouse: stocktaking reminder** (`StocktakingReminderTask`) | Not counted for (days), default 90 | stock with goods whose last count is older or missing, in the run log |
| **Warehouse: report minimum stock** (`MinimumStockReportTask`) | – | notification in the bell to all active people with the permission *View stock matrix* when items are below minimum stock |

You **do not need** a task to react to individual changes – that is what listeners are for (A.5).

**Step 1 – create the class** (`src/Tasks/StocktakingReminderTask.php`). A kind implements `App\Tasks\TaskType` (since
plugin API 1.5). SAFT creates the class through the container, so no data belongs in properties:

```php
final readonly class StocktakingReminderTask implements TaskType
{
    private const string T = 'lager-tafel::tafel.tasks.inventory.';

    public const int DEFAULT_DAYS = 90;

    /** Identifier, stored with every task – start it with the plugin id and never change it. */
    public function key(): string
    {
        return 'lager_tafel_inventory_reminder';
    }

    public function label(): string
    {
        return __(self::T.'label');
    }

    /** true: the administration can create tasks of this kind under “New”. */
    public function creatable(): bool
    {
        return true;
    }
```

**Step 2 – parameters.** `parameterFields()` returns Filament fields; SAFT shows them in the task form as soon as the
kind is selected and fills them with their defaults. `describe()` is the short description in the list:

```php
public function parameterFields(): array
{
    return [
        TextInput::make('days')
            ->label(__(self::T.'days'))
            ->helperText(__(self::T.'days_help'))
            ->integer()
            ->minValue(1)
            ->maxValue(3650)
            ->default(self::DEFAULT_DAYS)
            ->required(),
    ];
}

public function describe(array $parameters): string
{
    return __(self::T.'describe', ['days' => $this->days($parameters)]);
}

/** @param  array<string, mixed>  $parameters  values from the form arrive as text */
private function days(array $parameters): int
{
    $days = $parameters['days'] ?? self::DEFAULT_DAYS;

    return is_numeric($days) ? max(1, (int) $days) : self::DEFAULT_DAYS;
}
```

**Step 3 – run.** `run()` runs **without a logged-in person** – through the scheduler or “Run now”. So read without a
permission check (here through `Warehouse::system()`, which uses `withoutAuthorization()`). The result is a
`TaskResult` with a message for the run log and figures; if the task cannot run right now, it throws `TaskSkipped` – the
run then counts as “skipped”, not as an error:

```php
public function run(array $parameters): TaskResult
{
    $warehouse = Warehouse::system();

    if (! $warehouse->available()) {
        throw new TaskSkipped(__('lager-tafel::tafel.tasks.unavailable', ['missing' => implode('; ', $warehouse->missing())]));
    }

    $days = $this->days($parameters);
    $due = $warehouse->stocksNotCountedSince(now()->subDays($days)->toDateString());
    // … build the names “item (location)”

    if ($names === []) {
        return new TaskResult(__(self::T.'none', ['days' => $days]), ['count' => 0]);
    }

    return new TaskResult(trans_choice(self::T.'found', count($names), [/* … */]), ['count' => count($names)]);
}
```

Any other exception makes the run **fail**; the message in the log is then generic, the details are in the application
log, and SAFT notifies the active super admins in the bell.

**Notify instead of only logging** (`MinimumStockReportTask`): the task itself decides who receives a notification –
here all active people with the plugin's read permission (super admins always have it):

```php
$recipients = User::query()->where('is_active', true)->orderBy('id')->get()
    ->filter(static fn (User $user): bool => $user->can(LagerTafelPlugin::ID.'.view'))
    ->values()
    ->all();

foreach ($recipients as $user) {
    Saft::notify($user, Notification::make()
        ->warning()
        ->title(trans_choice(self::T.'title', count($below), ['count' => count($below)]))
        ->body($list)
        ->actions([Action::make('open')->label(__(self::T.'open'))->url(Lagerspiegel::getUrl())]));
}
```

`Saft::notify()` delivers the notification immediately, without a queue worker (see [chapter 9](#9-accessing-data)).

**Step 4 – register in the plugin class:**

```php
public function taskTypes(): array
{
    return [StocktakingReminderTask::class, MinimumStockReportTask::class];
}
```

**Using it:** under **Administration › Operations › Scheduled tasks › New** the kinds appear in “Type”; choose parameters and
schedule, save. SAFT's scheduler (`php artisan schedule:run` via cron, see system administration) starts them at the
chosen time; “Run now” starts them immediately. If the plugin is switched off or resting, its tasks are skipped.

**Testing:** call `run()` directly – without a logged-in person, as in operation:

```php
$this->actingAsSuperAdmin();
$this->demoTables();
auth()->logout();                                          // scheduled tasks run without a logged-in person

$result = (new StocktakingReminderTask)->run(['days' => '30']);
$this->assertSame(['count' => 2], $result->data);

$this->expectException(TaskSkipped::class);                // e.g. without the warehouse demo
```

**Pitfalls:**

- **Identifier (`key()`)**: start it with the plugin id (`lager_tafel_…`) and do not change it after the first
  installation – it is stored with every task created.
- **Parameters arrive as text** from the form and come back as stored values. Convert them in `run()` and allow for
  missing values (older tasks, new parameters).
- **No person's permissions:** `Saft::table(…)` without `withoutAuthorization()` fails in `run()`. In turn, what the task
  writes to the log or sends is seen by someone who may not be allowed to see the data – choose recipients deliberately.
- **Long runs:** a run has no time limit. Process large amounts of data in chunks and keep the result short.

**Jobs instead of long runs (since API 1.10):** What a person triggers and what takes longer than a few seconds does
not belong in a task but in a **kind of job** (`SaftPlugin::workTypes()`). SAFT splits it into steps: `prepare()`
returns the initial state and the amount, `step()` processes one block and returns the new state, until
`StepOutcome::finished()`. The process may change between two steps (the person's browser, the scheduler) – everything
the next step needs is in the state. Each step runs as the person who started it; `WorkStep::remaining()` gives the
remaining seconds, `WorkStep::path('file.csv')` a path for a result file that the *Jobs* page offers for download for
24 hours (name in `finished(…, ['file' => …])`). If the kind writes records, it also implements `WritesRecords`: then a
step and its progress are one transaction. Start a job with `Saft::startWork('lager_tafel_inventory_count', ['location' => …])`,
as the signed-in person in their current app; the method returns the job's address – redirect there (`redirect($url)`
in an action), and the person sees the progress.

```php
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;

final class InventoryCountWork implements WorkType
{
    public function key(): string { return 'lager_tafel_inventory_count'; }

    public function label(): string { return __('lager-tafel::work.inventory_count'); }

    public function describe(array $parameters): string { return (string) ($parameters['location'] ?? ''); }

    public function prepare(array $parameters): WorkPlan
    {
        // Amount for the progress bar; null if unknown.
        return new WorkPlan(['after' => 0], Saft::table('lager_bestaende')->query()->count());
    }

    public function step(WorkStep $step): StepOutcome
    {
        $rows = Saft::table('lager_bestaende')->query()
            ->where('id', '>', $step->state['after'])->orderBy('id')->limit(500)->get();

        if ($rows->isEmpty()) {
            return StepOutcome::finished(__('lager-tafel::work.done'));
        }

        // … process the block; the cursor moves on.
        return StepOutcome::continue(['after' => $rows->last()->id], $rows->count());
    }
}
```

**Cleaning up, long steps, outward effects:** If a cancelled or failed job leaves something behind that should not
stay (half-created records, an intermediate table), the kind also implements `CleansUp`: SAFT calls
`abort($step, $status, $message)` with the last saved state (`$step->state`, parameters and the job's folder as in a
step) and the message the job ends with, before the job ends – also when a waiting job is cancelled, then with an empty state. Result files in the job's folder are
removed by SAFT itself afterwards. If a step cannot be
split and takes longer than a few seconds (a request to the AI), the kind implements `LongSteps` and names the maximum
duration in `stepSeconds()`: SAFT raises PHP's time limit for it, runs exactly one such step per call and leaves it to the
scheduler when the time limit cannot be raised in the browser. Whatever a step does outwardly (e-mail, call to a
service) belongs in `Saft::afterCommit(fn () => …)`: in a writing kind (`WritesRecords`) it runs only once the block has
been saved – a rolled-back block sends nothing. If "done / total" alone would mislead (two phases over the same rows), the
kind implements `DescribesProgress` and returns the text shown as progress while the job is open. If the bar should
count from 0 to 100 % per phase, it also implements `ReportsPhaseProgress` (since API 1.11): `phaseProgress($state,
$done, $total)` returns `[done, total]` of the current phase, or `null` for "done / total" over everything. SAFT's
import and bulk edit do so.

**Startable from runs and processes (since API 1.22):** If the kind also implements `DescribesParameters`, it can be
started in the form “Steps” with *Start job* and via `work.start`. `parameterSchema()` describes the parameters as
JSON Schema (types `string`, `integer`, `number`, `boolean`, `format: date` for a date, plus `enum`, `minimum`,
`maximum`, `default`, `title`, `required`); the form inputs come from it, and SAFT checks the values before the job is
created. `x-effect` at the top level says what the job does: `read`, `write` or `external`. Without it `external`
applies, and the check of a run warns as before an email. `authorizeStart($user, $appId, $parameters)` decides who
may start; SAFT asks it on a start as a person and on approval of a run for everyone, then with the parameters that
are fixed values in the definition (formulas like `today()` are not known there yet). With `as` the run gets
`@name.count` from the job's total and `@name.file` from `finished(…, ['file' => …])`.

```php
use App\Models\User;
use App\Work\DescribesParameters;

final class InventoryCountWork implements WorkType, DescribesParameters
{
    // … as above

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'x-effect' => 'write', 'required' => ['location'], 'additionalProperties' => false,
            'properties' => ['location' => ['type' => 'string', 'title' => 'Location']]];
    }

    public function authorizeStart(User $user, int $appId, array $parameters): bool
    {
        return $user->can('lager-tafel.count');
    }
}
```

### A.9 Shipping a manual

**What for:** a plugin brings functions that are not in SAFT's manuals. A shipped **user guide** appears as a tab of its
own in the **online help** (with contents and search) and is knowledge for the **help assistant** – it then also answers
questions like “How do I correct a stock level?” from your text and refers to its sections. Lager-Umbuchung and
Lager-Tafel each ship a manual.

**Step 1 – create the files:** one Markdown file per language in a folder of the plugin, here `docs/manual/`:

```
plugins/lager-tafel/docs/manual/
  de.md
  en.md        required – if the interface language is missing, its fallback chain applies, then English
  fr.md
  it.md
```

Structure of a file:

```markdown
# Stock board – user guide              ← omitted in the display (the tab carries the title)

## Overview                             ← levels 2 and 3: contents and anchors
…
## Stock matrix
…
```

- Write for the **users**, in the terms of the interface (menu entries, buttons, fields as in the respective language),
  with procedures as numbered steps.
- Name the **permissions** a function needs – the help assistant passes them on.
- Links within the manual point to the anchors of its headings, links to SAFT's manuals to their file and anchor – as
  in SAFT's own manuals.

**Step 2 – register in the plugin class:**

```php
public function manuals(): array
{
    return [new Manual(
        id: 'manual',
        title: ['de' => 'Lager-Tafel', 'en' => 'Stock board', 'fr' => 'Tableau des stocks', 'it' => 'Tabellone delle giacenze'],
        path: 'docs/manual',
        permissions: $this->permissionNames(),      // visible with one of these permissions; [] = for everyone
    )];
}
```

- **`id`**: lowercase letters, digits, hyphens; part of the anchors (`plugin-lager-tafel-manual-stock-matrix`) – do not
  change it after the first delivery, otherwise references in stored answers of the assistant break.
- **`permissions`**: whoever has one of these permissions sees the manual. Lager-Umbuchung lists, besides its own
  permission, the data permissions *view* on stock movements and stock levels – so the manual is also visible to people
  who only record movements.
- If the plugin is resting or switched off, its manual disappears from online help and assistant.
- **App (B-107):** if all tables from `requiredTables()` are in one app, the plugin belongs to it; its manual then only
  appears while that app is the current one. Plugins without tables apply to all apps.

**Step 3 – check:** `php artisan saft:plugins --check lager-tafel` reports “Manual “manual” in de, en, fr, it” or missing
files. Then look at the tab under **Documentation**.

**Testing:**

```php
$this->actingWithPermissions(['lager-tafel.view']);
$this->get(route('filament.admin.pages.documentation'))->assertSee('data-doc-tab="plugin-lager-tafel-manual"', false);
```

**Pitfalls:**

- **Only levels 2 and 3** form the contents; another level 1 in the text appears as a normal heading.
- **Size:** the help assistant sends the manuals a person sees in full. Keep the manual concise and factual – background
  for developers belongs in the plugin's `README.md`.
- **Validation rules** are additionally described with `description:` on `FieldRule`
  ([chapter 12](#12-formula-functions-and-validation-rules)): the description appears in the table designer and in the
  data model, even without a manual.
