# SAFT XT – Architecture

**English** · [Deutsch](ARCHITECTURE.de.md)

As of: 21 December 2026 (acceptance 0.19: end notice after a wait point goes to the person of the instance, addendum to no. 86), 16 December 2026 (B-272/W1 start by hand at the record with a dialog, parameter types "person" and choice list, "Workflows" section at the record: no. 104), 15 December 2026 (B-265/E1 and E2 form of a view on a menu entry, "read-only" in the write path, view per person, bulk edit and import with the editable fields: no. 103), 15 December 2026 (B-284 undo after renaming a field, mapping via the field history: no. 102, addendum to no. 28, 50 and 98), 15 December 2026 (B-270 notice at the end of a piece follows the state of the instance, none at wait points: addendum to no. 86), 15 December 2026 (B-288 button "Create with assistant" removed: addendum to no. 100), 15 December 2026 (B-051 P6b.2b reviewing requests in a conversation, explaining runs, copy for everyone with derived effect: no. 101, addendum to no. 66, 69 and 83), 15 December 2026 (B-051 P6b.2a assistant for processes, shared base of the form assistants, "Create with assistant": no. 100, addendum to no. 69, 81 and 99), 15 December 2026 (B-142 P5.1 rules, runs and processes in the app package, only the approved version: no. 97), 14 December 2026 (B-051 P6a.2b P4 commands in proposals, e-mails with limit 0, rights per step: no. 96, addendum to no. 91 to 95), 14 December 2026 (B-051 P6a.2a processes from words, actor after wait points, "run until": no. 95, addendum to no. 53, 65, 66, 83, 86, 88, 90 and 91), 14 December 2026 (B-142 P4.4 structure commands for reports and menu entries, `ReportStore`, undo of what was created: no. 94, addendum to no. 49, 50, 51, 71, 84, 91 and 92), 14 December 2026 (B-142 P4.3 starting work with `export.start`, `import.start`, `work.start`, waiting for a work item, `DescribesParameters`: no. 93, addendum to no. 33, 49, 50, 53, 61, 84, 86, 91 and 92), 14 December 2026 (B-142 P4.2 files and reports as commands `file.attach`, `file.detach`, `report.run`, attachments to `mail`, run without a selection: no. 92, addendum to no. 50, 52, 53, 84 and 91), 13 December 2026 (B-142 P4.1 emails as command `mail`, sending documents, sensitive commands in one place, hold points: no. 91, addendum to no. 50, 51, 53 and 84), 13 December 2026 (B-142 P3.4b control of processes, permission *Processes: monitor*, retry step, undo including subprocesses, protection of running versions: no. 90, addendum to no. 50, 60, 83 and 86–89), 13 December 2026 (B-142 P3.4a repeating, subprocesses, sets and schedule in processes: no. 89, addendum to no. 86 and 87), 13 December 2026 (B-142 P3.3 people in processes, block `human`, "My tasks", `task.create`: no. 88, addendum to no. 51, 53, 64, 83 and 86), 12 December 2026 (B-142 P3.1 processes as the third kind, waiting for time, task type "Continue processes": no. 86, addendum to no. 48, 49 and 83), 12 December 2026 (B-261 forms from building blocks per block type, "Steps" form of runs: no. 84, addendum to no. 69 and 80), 12 December 2026 (B-225 immediate approval check, paused instances: no. 83, addendum to no. 49), 12 December 2026 (B-142 P2.4 button of a rule and personal rule: no. 82, addendum to no. 51, 78–81), 11 December 2026 (B-258 assistant for rules in the rule editor, stricter checker for reject/set: no. 81, addendum to no. 69, 78, 80), 11 December 2026 (B-020 Z4 person tables `me()` and `has_role()` in restrictions: no. 77, addendum to no. 38 and 40), 11 December 2026 (B-245 content of document templates from the template assistant in “Design app”: no. 76, addendum to no. 71), 11 December 2026 (B-241 test data step in “Design app”: no. 75, addendum to no. 71), 11 December 2026 (B-239 values of child records as a list in one column: no. 74), 11 December 2026 (B-242 empty values sort last: no. 73), 10 December 2026 (B-244 timeline in reports, rows link to their record: no. 72), 10 December 2026 (B-051 P6b.1b steps after the data model in design mode: no. 71, addendum to no. 70), 10 December 2026 (B-051 P6b.1a business concept and data model in design mode: no. 70, addenda to nos. 51, 53, 54, 57), 9 December 2026 (B-234 field of a parameter record, param(x).field: addendum to no. 63), 9 December 2026 (B-227 total and average in Assistant · Data: addenda to nos. 53, 62), 8 December 2026 (B-051 P6a.1a assistant runs: no. 65, addenda to nos. 50, 51, 53, 54, 57), 6 December 2026 (B-051 A1b Assistant · Data: addenda to nos. 53, 55, 57, 61, no. 62 “personal data” per table; B-215: no. 61; B-142 P1a.2 runs: addenda to no. 39, 47–49, 52, 53; decisions up to no. 62) · For: core development, plugin development, AI agents

This document describes how SAFT XT is built and why. It names the layers, the two database connections, the single
write path, the permission model, the extension points and background work, and ends with the architecture
decisions, numbered, dated and with their reasons. What users and administrators need is in the
[manuals](manual/README.md); how to write a plugin is in the [developer guide](manual/DEVELOPER_GUIDE.md). Larger
undertakings have a concept under `docs/concept/`; the decisions here summarise their outcomes.

## Contents

- [1. Principles](#1-principles)
- [2. Layers and directories](#2-layers-and-directories)
- [3. The two connections](#3-the-two-connections)
- [4. Metadata and records](#4-metadata-and-records)
- [5. The write path](#5-the-write-path)
- [6. Reading and permissions](#6-reading-and-permissions)
- [7. Extension points](#7-extension-points)
- [8. Background work](#8-background-work)
- [9. Portability and quality assurance](#9-portability-and-quality-assurance)
- [10. Decisions](#10-decisions)

## 1. Principles

SAFT XT is a metadata-driven database application framework on Laravel 13, FilamentPHP v5 (Livewire 4) and PHP 8.4.
Business applications are configured rather than programmed: tables, fields, formulas, validation rules, menus,
roles, reports, document templates and tasks are data. Only what cannot be configured is programmed, and then as a
plugin against a versioned API.

Five principles run through the code:

1. **One truth.** The database is authoritative; definitions (`saft-app/1`, `saft-schema/1`) are generated from it,
   never maintained the other way round.
2. **One way per job.** Structure changes go only through `DynamicSchemaService`, records are written only through
   the `RecordWriter`, background work runs only as a work item (`WorkType`). Architecture tests pin this down.
3. **Portable.** PostgreSQL, MySQL and MariaDB are equals; dialect-specific SQL lives only in dialect classes.
4. **Operation without special equipment.** Shared hosting with cron is enough; queue workers and Redis are optional.
5. **Machine-checkable.** Whatever can be stated as a rule is checked by a test or by static analysis, because with
   AI-assisted development the bottleneck is reviewing, not writing.

## 2. Layers and directories

From the outside in: interface (Filament, Livewire) → domain logic per topic (own namespaces under `app/`) →
models (Eloquent) → database. Domain logic never depends on the interface; Filament classes call services and hold
no rules themselves. The most important namespaces:

| Directory | Contents |
|---|---|
| `app/Models`, `app/Models/Base` | system tables as Eloquent models in the base-model pattern: `Base/*` is generated from the schema with Reliese and holds only columns, casts and relations; `Models/*` extends it with business logic, traits (`HasAuditLog`, `BelongsToApp`, `HasStableKey`, `HasTranslatedAttributes`) and scopes. `DynamicRecord` is the generic model for table designer data and connected tables |
| `app/DynamicData` | table designer and records: schema (`Schema`, `Ddl`, `TableDefinition`, `SchemaVerifier`), write path (`Write`), formulas (`Formula`), field and table rules (`Rules`, `Validation`), files (`Files`), import and export, copying, cascade, delete guard, permissions (`DataAccess`, `DataPermissions`), interface building blocks (`Ui`: form, table and action builders) |
| `app/Services/DynamicSchemaService.php` | the only way to change the structure of designer tables: metadata and DDL with a lock per table and reconciliation after errors |
| `app/ExternalData` | table connector: external connections at runtime (`ConnectionRegistry`, `ext_<id>`), schema inspection and comparison, type mapping, snapshots (`Snapshots`) |
| `app/Reports` | reports: definition, resolution, query building (`ReportQuery`, `ReportExpression`), query dialects, presentation, export, links |
| `app/Apps` | apps (business bracket): current app, permissions per app, interfaces between apps, definition and change plan (`Definition`, `Update`), AI app designer (`Designer`), moving, removing |
| `app/Documents` | document templates: rendering (PDF, DOCX), letterhead, QR bill, merging, mailing, building blocks for batch runs |
| `app/Plugins` | plugin registry, lifecycle, dependencies, plugin permissions and menus, developer context; `Plugins/Api` is the guaranteed API (`Saft`, `DataTable`, events, `ApiManifest`) |
| `app/Work`, `app/Jobs` | work items (background work in steps): contract, runner, service, drivers; `Jobs/AdvanceWork` is the queue driver |
| `app/Tasks` | scheduled tasks: contract `TaskType`, registry, runner, schedule, system tasks under `Types` |
| `app/Auth` | sign-in: modes local/SSO/hybrid, SSO drivers (OIDC, SAML), role mapping, two-factor, "view as role" (`RoleSimulation`) |
| `app/Policies` | Laravel policies of the system resources, mapped to permissions `<prefix>.<action>` |
| `app/Navigation` | menu tree from the `menus` table, filtered by permissions |
| `app/Filament`, `app/Livewire` | interface: resources, pages, widgets, actions; own Livewire components (detail table, progress of a work item, AI help) |
| `app/Ai`, `app/Help`, `app/Documentation` | AI connection (Anthropic), AI help with knowledge sources, online help from the manuals |
| `app/Database` | backup and dumper (where raw SQL lives), numbered migration creator |
| `app/Exceptions` | `BusinessRuleException` (domain, with code), classification of database errors, presentation for the interface |
| `plugins/*` | bundled plugins as Composer packages with their own tests (test suite `Plugins`) |
| `database/migrations`, `database/settings` | one number sequence `0001_01_01_0000NN_…` across both directories |
| `docs/concept`, `docs/manual` | concepts per undertaking; manuals, which are also the online help |

Translations live under `lang/<language>/` for every available language from `config/locales.php` (today de, en, fr,
it); every interface string has a key. Which of them an installation offers and which is the default are app settings
(no. 36). The manuals for users, FAQ and administration exist in the four mandatory languages, the technical ones in
German and English.

## 3. The two connections

SAFT always works with at least two database connections, even when both point to the same server:

| Connection | Contents | Configuration |
|---|---|---|
| **Main connection** (`DB_CONNECTION`) | system tables: users, roles, permissions, menus, table designer metadata (`custom_tables`, `custom_fields`), reports, apps, document templates, tasks, work items, activity log (`activity_log`), notifications, plugin system tables | Laravel default |
| **`app_data`** | the physical tables of the table designer, the snapshot copies (`ds_…`) and the counters of the number sequences (`saft_number_sequences`); PostgreSQL: schema `app_data`, MySQL/MariaDB: separate database `<name>_app_data` | `config/dynamic_data.php`; own user, host and password possible (`DB_APP_DATA_*`), recommended for production |
| **`ext_<id>`** | connected external tables (table connector), configured at runtime per connection, credentials encrypted, "read only" enforced at database level | table `database_connections`, `ConnectionRegistry` |

`DynamicDataNamespace` is the entry to the namespace: connection, DDL dialect and qualification of table names. Table
names are globally unique (one namespace for all apps); the table designer suggests the app's prefix.

Consequences: there is **no distributed transaction** between the main connection and `app_data` (different servers
are allowed). The write path therefore opens one transaction on each connection and commits the data first
(section 5). DDL is not transactional on MySQL/MariaDB; `DynamicSchemaService` reconciles after an error, and
`app-data:verify` checks metadata against the physical tables.

## 4. Metadata and records

A designer table exists twice: as metadata (`CustomTable` with `CustomField`s on the main connection: name, labels
per language, field types, options, formulas, field and table rules, app) and as a physical table in `app_data` with
`id`, business columns, `created_at`/`updated_at`, `created_by`/`updated_by` and `deleted_at` (recycle bin).
Connected tables have metadata only; their structure comes from the external database (`SchemaInspector`,
`ExternalTypeMapper`).

`DynamicRecord` is **one** Eloquent model for all these tables. It is bound to a definition through
`forTable(CustomTable)` or `forTableName()` (a registry per process: `$fillable`, casts, connection, key type, soft
deletes only where the column exists). Eloquent keeps creating new instances internally; the registry keeps them
configured. Every place that **reads** through this model is listed in `tests/Fixtures/read-sites.json` with a reason
(section 6).

Field types (`FieldType`) define how a value is stored, validated, displayed, imported, exported and treated in
reports; formulas (`Formula/Parser`, `Evaluator`) are evaluated in PHP with decimal arithmetic and translated to SQL
for reports. The formula language is specified in [`FORMULA_SPEC.md`](concept/FORMULA_SPEC.md); a conformance table
runs against both evaluation paths on all three databases.

## 5. The write path

Records are written exclusively through `App\DynamicData\Write\RecordWriter` (`create`, `update`, `save`, `delete`,
`forceDelete`, `restore`, `batch`). Every outermost call:

1. opens a transaction on the data connection (`app_data` or `ext_<id>`) and one on the main connection;
2. on changes checks the **version** (`WriteOptions::expectedVersion`, `RecordVersion` from `updated_at` or from the
   original values read for connected tables without timestamps) with `lockForUpdate()` and throws
   `StaleRecordException` if someone saved in the meantime;
3. runs the **before phase** (`WritePhases`): read-only? → view (`ViewWriteGuard`, no. 103) → protected documents → database defaults or "copy from",
   creating user in user fields (no. 40) and sequential numbers → assign or protect number sequences → **rules before**
   (`RuleEngine`, no. 78) → plugin event `RecordSaving` (numbers must not differ afterwards) → computed fields →
   `created_by`/`updated_by`; on delete the delete guard → rules before → `RecordDeleting`;
4. writes the record;
5. runs the **after phase**: sums in master records → reconcile files → **rules after** (commands, no. 79) →
   `RecordSaved`; on delete the delete guard before, sums, rules after and `RecordDeleted` after;
6. logs on the main connection (`activity_log`, with `causer` and origin `via` from `WriteOptions::origin`);
7. commits the data, then the main connection. If a phase fails, both roll back, including the log, notifications
   and plugin system tables.

Nested calls (sums, plugins in events, `batch()`) run in the same transaction; `WriteContext` holds the active
options per process. **Effects on the outside** (e-mail, webhooks, notifications to people) are registered with
`WriteContext::afterCommit()` or `Saft::afterCommit()` and run only after the commit of the outermost operation; a
rolled-back operation leaves no e-mail behind.

`WriteOptions` says who writes (`ui`, `plugin`, `import`, `copy`, `document`, `recompute`, `seed`, `numbering`, `bulk`, `work`,
`direct`),
whether plugin events and log entries per record are wanted, which version is expected and whether the person
overwrites deliberately ("Save anyway", recorded in the log). `DynamicRecord::save()`/`delete()` outside the writer
**forward to it**, so that old code, seeders and plugins still get the transaction; application code calls the writer
explicitly, because only then are the options visible (architecture test 3).

**Restore exception** (no. 34): the job “Restore app” reconciles the tables of an app with an app backup and writes
raw values with the query builder, without phases, in the transaction of its step. Architecture test 5 checks raw
writes into `app_data` outside the writer against a list of justified exceptions.

Structure changes follow the same idea on the metadata level: `DynamicSchemaService` is the only way to create,
change and remove tables and fields; it takes a lock per table, checks existing values (required, type change,
uniqueness, table rules), writes metadata and DDL through the dialect and creates the permissions
`data.<table>.<action>` alongside.

## 6. Reading and permissions

**Permissions** are Spatie permissions, bundled by roles. There are three families:

| Family | Pattern | Assignment |
|---|---|---|
| System resources | `<prefix>.<action>` with the actions `view_any`, `view`, `create`, `update`, `delete` and more, e.g. `users.update`, `work.view_any` | migrations; policies under `app/Policies` map Filament abilities onto them |
| Records of a designer table | `data.<table>.<action>` with the actions `view`, `create`, `update`, `delete`, `export`, `import` | created and removed with the table (`DataPermissions`); checked through `DataAccess::allows()` |
| Plugins | `<plugin-id>.<action>` | declared by the plugin (`SaftPlugin::permissions()`) |

The **super admin** is the system role `super-admin`; whether a person has it is decided solely by
`User::isSuperAdmin()` (queries: `User::superAdmins()`). It receives all permissions through `Gate::after`; a policy
that explicitly returns `false` applies to it as well. An architecture test forbids any other detection by role name,
because "view as role" (`RoleSimulation`) would otherwise have gaps: there an administrator sees the interface with
the permissions of a role, and every check must see the simulated roles, including in the background.

**Apps** are the business bracket (concept [`APPS.md`](concept/APPS.md)): every table, menu, report, role and task
belongs to exactly one app. The app determines what a person sees (navigation, dashboard, lists, AI context); access
is still governed by permissions. Roles belong to an app, except the system roles `super-admin` and `benutzer`;
whoever has a role of an app sees the app (`CurrentApp`). References between apps exist only through **explicitly
shared interfaces** (`AppInterfaces`): single tables with selected fields, read-only, and as long as another app uses
them, a contract (no deleting, renaming, withdrawing). An app can be exported as a definition `saft-app/1`, installed
as a package and updated through a change plan (three-way comparison, classified safe/delicate/destructive).

**Permissions end at the app** (B-187 A1, no. 60, concept [`APP_ADMIN.md`](concept/APP_ADMIN.md)): every permission
belongs to one of three classes in `App\Apps\PermissionScopes` – **app permissions** (table designer, table
connector, menus, roles, reports, table links, documents, tasks, work, parts of "Apps", data permissions, plugin
permissions), **system permissions** (users, sign-in, settings, database connections, plugins, installing, logs) and
**personal permissions** (own widgets, AI help). `AppPermissions` checks app permissions against the app of the object:
a role with an app grants them only for objects of its (active) app, a profile (role without app, no. 35) and a
directly given permission for all apps and for objects without an app. Policies use the trait `ChecksAppPermissions`,
lists `AppPermissions::scope()`, form pages `StoresInPermittedApp` (check against the resulting, also derived app,
`DerivesAppId`). System permissions take effect only through a profile. An architecture test forbids
`can('<app permission>')`; the inventory `tests/Fixtures/app-scoped-models.json` requires the security cases of
`AppBoundaryTestCase` for every model with an app. What a person may give a role is decided by
`GrantablePermissions` (B-187 A2): in a role of an app only permissions of that app, never system permissions;
installer and update discard system permissions from roles of a package. Which roles a person may assign to others and
take away is decided by `AssignableRoles` (B-187 A3) via the app permission `roles.assign` in the role’s app: profiles
only centrally, *super-admin* only by the super admin; the “Members” tab and the user form check every change on the
server.

**Reading** records is protected at the level of table and action (`data.<table>.view`) and can be restricted to
rows per role: row-level access (concept [`ROW_ACCESS.md`](concept/ROW_ACCESS.md), B-020, nos. 37–41, since v0.12.0)
acts as the global scope `RowAccessScope` on `DynamicRecord` and through `RowFilter::apply()` at query-builder read
sites. For this, every read site is listed in `tests/Fixtures/read-sites.json` with a classification: `person` reads on
behalf of the signed-in person (data view, detail tables, choosing links, documents, export, files, plugin API with
authorization), `system` implements SAFT's own rules and must see all records (sums, uniqueness, sequential numbers,
delete guard, snapshots, recomputation), `none` does not read. An architecture test keeps the list complete.

## 7. Extension points

Everything that extends an installation hangs on a named contract and is registered in a configuration list or by
the plugin. Core classes are created through the container.

| Extension | Contract | Registration |
|---|---|---|
| **Plugin** | `App\Plugins\SaftPlugin` (permissions, menu suggestions, required tables, pages, resources, widgets, manuals) | Composer package under `plugins/` or from its own repository with a `PluginServiceProvider`; dormant when dependencies are missing |
| **Plugin API** | `App\Plugins\Api\*` (`Saft`, `DataTable`, events, `RecordListener`, `DataAction`, `FormulaFunction`, `FieldRule`, `DashboardWidget`, `Manual`) and the contracts marked `@api` | `ApiManifest` lists the guaranteed classes; `PluginApiContractTest` compares signatures with `plugin-api.json`; own version number (1.13), plugins state the version they require |
| **Scheduled task type** | `App\Tasks\TaskType` (`key`, parameter fields, `run()` without a person) | `config/tasks.php` or `SaftPlugin::taskTypes()` |
| **Work type** | `App\Work\WorkType` (`prepare()`, `step()`), optionally `WritesRecords`, `CleansUp`, `LongSteps`, `DescribesProgress` | `config/work.php` or `SaftPlugin::workTypes()`; started with `WorkService` or `Saft::startWork()` |
| **Formula function** | `App\Plugins\Api\FormulaFunction` (name, arguments, evaluation in PHP; blocked for SQL when not translatable) | `SaftPlugin::formulaFunctions()` |
| **Field validation rule** | `App\Plugins\Api\FieldRule` | `SaftPlugin::fieldRules()` |
| **Action in the data view** | `App\Plugins\Api\DataAction` | `SaftPlugin::dataActions()` |
| **Reaction to changes** | `RecordListener` for `RecordSaving`/`RecordSaved`/`RecordDeleting`/`RecordDeleted`, inside the transaction; `RecordRejected` rejects | `SaftPlugin::recordListeners()` |
| **Database dialect** | `App\DynamicData\Ddl\DdlDialect` (structure) and `App\Reports\Dialects\QueryDialect` (reports) | `config/dynamic_data.php` `dialects`, `QueryDialectResolver` |
| **External database** | `App\ExternalData\ConnectionDriver` with schema inspection and type mapping (PostgreSQL, MySQL/MariaDB, SQL Server) | `ConnectionRegistry` |
| **SSO** | `App\Auth\Sso\SsoDriver` (OIDC, SAML) | `SsoDriverRegistry` |
| **AI provider** | `App\Ai\ChatClient` | `AiConfig` |

Plugins use the API only: records through `Saft::table()` (`DataTable`, with authorization, `withoutAuthorization()`
for background work), writing goes through the writer. A plugin's permissions, routes and translations carry its
`id` as prefix. The **developer context** (`saft:plugin-context`) generates `AGENTS.md`, `api-reference.md`,
`schema.md` and `schema.json` for an installation, so that external developers and AI agents work against the
matching API and business tables.

## 8. Background work

SAFT knows two forms of work outside a request, neither requiring a queue worker:

**Scheduled tasks** (`ScheduledTask`, `TaskRunner`) run at points in time: `tasks:run-due` in cron every minute
(without a cron service the web cron, no. 58) executes due tasks, logs every run, prevents duplicate runs and
notifies the super admins on failure and recovery.
System tasks (backup, pruning of files, snapshots, runs, work items, sessions and activity log, demo reset) come
out of the box; plugins contribute types.

**Work items** (`work_items`, concept [`FOUNDATION_2.md`](concept/FOUNDATION_2.md) §6) are long operations of a
person, split into **resumable steps**: `prepare()` determines state and quantity in the first step, after that a
driver calls `step()` until the type reports "finished". The process may change between two steps; everything the
next step needs is in the state (JSON) or in the work item's folder (`storage/app/private/work/<uuid>`). Every step
runs as the starting person in their app, with the simulated roles if started under "view as role". Three drivers
call the same `WorkRunner::advance()` with a time budget and a cache lock per work item:

| Driver | When | Budget |
|---|---|---|
| Browser (`WorkProgress`, polling every 2 s) | while the starting person keeps the page open; `startAndAdvance()` finishes small quantities within the request | `WORK_BROWSER_BUDGET`, `WORK_INLINE_BUDGET` |
| Scheduler (`work:run`, cron every minute) | always; takes over abandoned work items based on the heartbeat | `WORK_SCHEDULER_BUDGET` |
| Queue (`AdvanceWork`) | only with `WORK_DRIVER=queue` and a queue connection other than `sync`; the job re-queues itself with a 2 s pause | `WORK_QUEUE_BUDGET` |

Additions to the contract: `WritesRecords` runs step and progress in one `RecordWriter::batch()` transaction (data
and cursor are one unit), `LongSteps` allows exactly one indivisibly long step per call (AI requests), `CleansUp`
tidies up on failure or cancellation (import takes back created records, snapshot discards the copy),
`DescribesProgress` supplies the progress text. Results (files) are available for download for 24 h; the system task
`work_prune` tidies hourly. Today export, data import, documents, snapshots, recomputation of computed fields,
number backfill, bulk edit, app backup and the AI app designer run as work items.

## 9. Portability and quality assurance

- **Three databases as equals:** PostgreSQL 16, MySQL 8, MariaDB; CI runs the feature tests on all three, the
  browser tests before a release. No dialect-specific raw SQL outside `DynamicData/Ddl`, `Reports/Dialects` and
  `Database` (architecture test 1 with a justified exception list).
- **Languages:** Available languages and their formats only through `AppLocale` or `config/locales.php`; active
  languages, default language and number format in documents are app settings (`AppLocale::active()/default()`),
  missing texts follow a fallback chain (`AppLocale::chain()/pick()`); texts in `lang/`, translatable values always as
  `{language: text}`; guard rails for the remaining stages in no. 36.
- **Static analysis:** Larastan level 5 (`composer analyse`), baseline for the existing code that may only shrink
  (`StaticAnalysisBaselineTest`); own CI job before the tests. Target level 7 by 1.0.
- **Architecture tests** (`tests/Unit/ArchitectureTest.php`): raw SQL, super admin detection, write path, raw writes into `app_data`, no lookup by a label in a fixed language (`label->de`, no. 6), read
  sites, app permissions never through `can()` alone (no. 60), no `wire:confirm` in views (no. 68). Also `AppScopedModelsTest` (inventory of models with
  an app and their security cases), `MigrationNamingTest` (one gapless number sequence across `database/migrations` and
  `database/settings`), `PluginApiContractTest` (API contract), `FormulaSpecTest` and `FormulaConformanceTest`
  (formula language), `ManualStructureTest` (manuals and this document: anchors, same outline per language).
- **Code style:** Pint with preset `laravel` and `declare_strict_types`; run Pint after `code:models`, because Reliese
  allows no custom template.
- **Tests:** suites `Unit`, `Feature`, `Plugins` (PHPUnit, one configuration per database), browser tests with Dusk
  against a dedicated database (`SAFT2_dusk`), test list `docs/test/SAFT_Manuelle_Testfaelle.xlsx`. A
  `TestDatabaseGuard` prevents runs against the development database.
- **Security:** security headers, 2FA, HIBP check, encrypted credentials with masked log, SAML replay protection,
  host and name patterns against DSN injection, "read only" at database level; reports via `SECURITY.md`.

## 10. Decisions

Numbered architecture decisions with date, decision, reason and consequences. What applied before the architecture
review of 23 November 2026 is marked "since the beginning" (November 2026); the concepts under `docs/concept/`
contain the discussion. New decisions are appended here, not rewritten; a superseded one is marked "superseded by
no. n".

1. **Metadata and data separated** (since the beginning). System tables and table designer metadata live on the main
   connection, the physical tables in the `app_data` namespace with its own connection. *Why:* a dedicated database
   user with rights only on `app_data`, backup and verification per namespace, separate databases possible at
   hosting providers. *Consequence:* no distributed transaction (no. 10).
2. **Base-model pattern** (since the beginning). System tables as `Models/Base/*` (Reliese, generated from the
   schema) and `Models/*` (business logic). Designer tables have no model of their own but the generic
   `DynamicRecord` with a registry. *Why:* schema updates never overwrite logic; tables come into being at runtime.
3. **Portability through dialect classes** (since the beginning, test since 23 November 2026). Eloquent and query
   builder everywhere; dialect-specific SQL only in `DynamicData/Ddl`, `Reports/Dialects`, `Database`. *Why:* three
   equal databases, CI on all of them; metadata-driven systems do not tolerate creeping dialect.
4. **Operation without a queue worker as the normal case** (since the beginning; work items 24 November 2026).
   Shared hosting with cron is enough; worker and Redis are optional. *Why:* the target group is small installations.
   *Consequence:* background work as resumable steps with interchangeable drivers (no. 19).
5. **Apps as the business bracket** (B-107). Every object belongs to exactly one app; roles per app; access derived
   from roles; references between apps only through shared interfaces, read-only; table names remain globally
   unique. *Why:* several business applications in one installation without mutual interference; packages and AI
   need a clear boundary.
6. **The database is authoritative, the definition is generated** (B-107). `saft-app/1` and `saft-schema/1` are
   exports, not sources; updating runs through a change plan with three-way comparison and classification instead
   of overwriting. *Why:* no second truth; make destructive changes visible.
   *Addendum (07.12.2026, B-217, EdElling/SAFT-XT-planung#167):* If an object of the package is missing by its key, the
   plan matches by name (table, field, role of the app; menu by path). An unbound object of the same name is taken over
   (step “adopt”: assign the key, data and references stay, differences as a conflict). If it does not fit (different
   type, different target table, options against the data) or a table name belongs to another app, the plan is blocked
   and nothing is run. Role names outside the app keep getting the prefix. Fresh installs unchanged.
7. **Plugin API as a contract** (since the beginning). Guaranteed classes in the `ApiManifest`, contract test against
   `plugin-api.json`, own version number, required tables as a contract, plugins dormant when dependencies are
   missing. *Why:* plugins by external developers and AI agents must be able to rely on signatures.
8. **Permission names bound to the table name** (23 November 2026). `data.<table>.<action>` stays; renaming tables
   remains excluded. *Why:* readable in the log, plugins name tables by name (`requiredTables`); a migration to
   stable keys would cost effort without benefit as long as renaming is not allowed.
9. **Super admin only through `User::isSuperAdmin()`** (23 November 2026). No `hasRole()` and no comparison of
   role names elsewhere; justified exception `RoleSimulation::canSimulate()`. *Why:* "view as role" must apply
   everywhere; architecture test 2.
10. **One transaction on each connection, data first** (23 November 2026). The writer opens transactions on the data
    connection and the main connection, commits the data, then the main connection; if a phase fails, both roll
    back. *Why:* log, notifications and plugin system tables belong to the operation; there is no distributed
    transaction. *Residual risk (accepted):* data committed, commit of the main connection fails, log entry missing.
11. **`RecordWriter` as the only write path** (23 November 2026). Interface, import, plugin API, copying, documents
    and work items call it with `WriteOptions`; `DynamicRecord::save()`/`delete()` forward instead of throwing.
    *Why:* rule engine (B-142), row-level access (B-020) and number ranges (B-135) presuppose an atomic write unit;
    forwarding instead of throwing keeps existing code, seeders and plugins running. Architecture test 3.
12. **Activity log stays on the main connection** (23 November 2026). No second log table in `app_data`. *Why:* one
    log for system and data, Spatie standard; the transaction from no. 10 covers it.
13. **Optimistic locking** (23 November 2026). Version from `updated_at` (designer tables) or from the original
    values read (connected tables without timestamps), checked with `lockForUpdate()` in the writer; message
    "changed in the meantime by …" with "Reload" and "Save anyway" (overwriting is recorded in the log); also for the
    edit pages of the administration. *Why:* no pessimistic locks on shared hosting without Redis; both buttons
    because users need the choice.
14. **Formula language as a specification with a conformance table** (23 November 2026). `FORMULA_SPEC.md`,
    conformance cases as JSON against PHP evaluation and SQL translation on three databases; PHP is the reference,
    deviating SQL is adjusted or the function is blocked for SQL. *Why:* the same formula as a field and as a report
    column must yield the same result; row-level access will become a third evaluation path.
15. **Larastan level 5 with a shrinking baseline** (23 November 2026). Start at level 5, baseline for the existing
    code, a test checks that it only gets smaller; target level 7 by 1.0. *Why:* with AI-assisted development
    reviewing is the bottleneck; level 6 would have produced too large a baseline at the start.
16. **Migrations numbered sequentially, not squashed** (23 November 2026). `0001_01_01_0000NN_<name>.php`, one
    number sequence across `database/migrations` and `database/settings`; `make:migration` assigns the number. *Why:*
    date prefixes from the future broke the order; squashing would carry more risk than benefit with three databases
    and data migrations. *Consequence:* installations before 0.6.0 are set up afresh (there are no productive ones).
17. **`strict_types` through Pint** (23 November 2026). Rule `declare_strict_types` in `pint.json`, also for the base
    models. *Why:* Reliese 1.x allows no custom template.
18. **Pruning the activity log as a task, deletion concept as its own undertaking** (23 November 2026). Task type
    `activity_prune` (days per log name, default 365, sign-ins 90), inactive out of the box with a hint on the
    dashboard. *Why:* the log grew without limit; retention per table needs business decisions per app.
19. **Work items: one system table, resumable steps, three drivers** (24 November 2026). `work_items` with
    parameters, state (cursor), progress, heartbeat and cancel mark; `prepare()` in the first step; the budget belongs
    to the driver, the step sees `remaining()`; no status "stuck" (the next driver takes over based on the heartbeat,
    after three takeovers without progress the work item counts as failed); every step runs as the starting person
    with their simulated roles. *Why:* one model instead of one per feature; export, import, documents, snapshots,
    designer and later runs, outbox and backup build on it.
20. **Writing work items: step and progress in one transaction** (24 November 2026). `WritesRecords` runs the step
    in `RecordWriter::batch()` and stores the cursor in the same transaction of the main connection. *Why:* after an
    abort no block may be written twice or halfway. *Residual risk* as in no. 10: the block runs once more.
21. **Import in blocks with rollback** (24 November 2026). Check phase over the whole file, then blocks with their
    own transaction; created IDs are recorded, `CleansUp::abort()` takes them back on failure or cancellation. *Why:*
    one transaction over everything would hold long locks on MySQL, a staging table would be more effort; behaviour
    remains "all or nothing".
22. **Limits with defaults instead of prohibitions** (24 November 2026). Export 500,000 rows, import 100,000,
    documents unlimited, snapshots 1,000,000; `0` lifts a limit. *Why:* protect disk space under
    `storage/app/private/work` without restricting installations with their own server.
23. **Queue driver only on request** (24 November 2026). The job `AdvanceWork` is active with `WORK_DRIVER=queue`
    and a queue connection other than `sync`; otherwise browser and scheduler drive. *Why:* an accidentally
    configured worker must not change behaviour; whoever has a worker gets shorter pauses and relieves the browser.
24. **Read-site inventory** (24 November 2026). Every read site through `DynamicRecord::forTable()`/`forTableName()`
    is listed in `tests/Fixtures/read-sites.json` with reason and classification `person`/`system`/`none`;
    architecture test 4. *Why:* the row-level access scope (B-020) must know where it applies and where it is
    explicitly switched off; a forgotten site would be a data leak.
25. **Metadata once per request, query budget in tests** (26 November 2026). Tables with their fields, a table's
    details, dependent computed fields, document templates and the person's column selection are read by the core
    through the scoped service `CustomTableLookup` (`byName()`, `remember()`); saving or deleting a `CustomTable`,
    `CustomField`, `ReportLink` or `DocumentTemplate` clears it. `CurrentApp` is scoped as well. `QueryBudgetTest`
    sets an upper limit of queries for the page and the click of the master-detail view (warehouse demo). *Why:* on
    shared hosting every query costs a round trip to the database host (Strato about 2.2 ms); the cascade queried the
    same metadata again for each detail table (B-150: click 58 → 32, page 101 → 47 queries). *Consequence:* whoever
    writes metadata bypassing the model (query builder) must call `CustomTableLookup::forget()`; records are
    deliberately not cached.
26. **Number sequence counters next to the data** (26 November 2026, B-135). Field type "number sequence": the before
    phase of the `RecordWriter` assigns the number on create from the table `saft_number_sequences` (field, period,
    group, last value; primary key over the three columns) in the `app_data` namespace, locked in the same transaction
    as the record; no write path changes an assigned number (origins `import` and `seed` may bring numbers and raise the
    counter). `NumberSequences::ensureTable()` creates the table with the first field of this type; the prefix `saft_`
    is reserved for designer tables and skipped by `app-data:verify`. *Why:* on the main connection a failure between
    the two commits (no. 10) could leave a record with a number but without a raised counter; every further assignment
    would then fail on uniqueness. A migration would be lost with the namespace on `migrate:fresh`. A missing counter
    row is created by an upsert instead of after a `SELECT … FOR UPDATE`, whose gap lock caused deadlocks on MySQL
    with concurrent creation. *Consequence:* no foreign key to `custom_fields`; `DynamicSchemaService` and the demo data
    reset delete counters themselves; `NumberSequenceConcurrencyTest` checks parallel processes on all three databases.
    *Addendum N3 (26 November 2026):* with "Assign when" (`assign_when`, a formula without computed fields and sums)
    the same before phase assigns the number only **after** `RecordSaving` and before the formulas, on the first save
    with the condition true, also on update – same lock, same transaction. A changed pattern raises the counters to the
    highest existing matching number.
    *Addendum N4 (26 November 2026):* with a group (`group_field`, an active required select field, and `group_codes`,
    value → code) the counter row counts per **code** (column `grp`), not per value: reading a number back (import,
    conversion, counters) thus yields the group from the number itself, choices with the same code deliberately share a
    counter, and duplicates are impossible. The group at the time of assignment applies; a later change leaves the
    number as it is. Codes of removed choices stay in the options.
27. **Bulk edit: trial run instead of a lock, journal instead of one transaction** (27 November 2026, B-133). The job
    `bulk_records` first checks all selected records by really saving them per block through `RecordWriter::trial()`
    (all phases, plugin listeners, number sequences, change log) and rolling back on both connections (savepoints;
    `afterCommit()` effects are discarded). Only when all pass does it write in blocks with their own transaction, each
    record with the version from the check phase (optimistic lock, no. 13), and records the old values in a journal in
    the job's folder before the commit; if a block fails or the person cancels, `CleansUp::abort()` writes the old
    values of the finished blocks back without plugin events. Origin `bulk`, identifier `run` = `bulk:<uuid>`. *Why:*
    "all or nothing" as in the import (no. 21), without one transaction over thousands of records with long locks on
    MySQL; the trial run also checks plugin rules unknown to `RecordChecker`, and a bulk edit remains no way around the
    rules. *Residual risk:* whoever changes a record between write and revert keeps their state (entry in the system
    log); a number assigned in the write phase through "Assign when" stays (gap as with deletion).
28. **Undo: header as index, values from the change log, raw values in the change log** (27 November 2026, B-133 S3).
    Every successful bulk action (change, delete, restore, undo) creates a header in `bulk_changes` in the same
    transaction as its last block: identifier `run`, app, table, person, kind and details per field, keys of the changed
    records. The old values are not stored there but in the change log (no. 12); the undo reads them per block through
    the index `(subject_type, subject_id)` and filters by `run`. It is itself a job `bulk_records` with all checks and
    plugin events; records where a field of the bulk edit has changed since or that no longer pass a check stay and are
    reported (not "all or nothing"). For this, `DynamicRecord` logs **raw values** as stored in the database, old and new
    in the same form; Spatie used to pass new date values on in UTC. The task `activity_prune` deletes headers with the
    same retention. Other people's bulk actions can be undone by those with `activity_log.view`. *Why:* kind and details
    of a bulk edit are not in the change log and `work_items` are pruned; grouping by `properties->run` would run without
    an index and see failed runs; a copy of the old values would be a second truth. *Consequence:* without a change log
    (`ACTIVITYLOG_ENABLED=false`) there is no undo; entries from before 0.8.1 with UTC dates are converted to the
    application time zone by `LoggedValue` (requires an unchanged `APP_TIMEZONE`).

    *Addendum (15 December 2026, B-284, EdElling/SAFT-XT-planung#278):* the header and the log name fields by their
    name at the time. Undo maps them to today's field via the field history; a renamed field goes back, a deleted
    or inactive one is named with the reason (no. 102).

29. **Bulk actions from plugins without a header, connected tables without bulk edit** (27 November 2026, B-133 S4).
    `DataAction::BULK` (plugin API 1.11) is a Filament `BulkAction` receiving the selected records; SAFT only provides
    the frame (single key, not with the trash filter, limit `APP_DATA_BULK_MAX`, clear the selection afterwards). It
    writes with origin `plugin`, without a `run` identifier, without a header in `bulk_changes` and without “Undo”;
    business processes over many records run as plugin jobs (`Saft::startWork()`). Connected tables get no bulk edit,
    but they do get “Export selection”. *Why:* plugin runs write to other tables, create records and send messages;
    `bulk_changes` belongs to one table and only reverts field values. The general header per identifier with undo is
    designed by the run log of the rule engine (B-142 R3b, RULES.md §8.7, AI_AGENTS.md V7); a solution of its own would
    be a second one. For connected tables the trial run (no. 27) does not roll back without transactions (MyISAM) or with
    triggers that act outside, deleting is final, and triggers distort the comparison of the undo. *Consequence:* plugin
    bulk actions cannot be undone via “Recent bulk edits” (manuals); `DataTable::updateMany()` (B-179) and connected
    tables (B-180) stay in the backlog.

30. **Readable history, technical log; undo per entry as an ordinary edit** (28 November 2026, B-174, B-173,
    HISTORY.md). History, widgets and the activity log show entries of records with field labels and values as in the
    application (`LoggedChanges`, linked records with their current name, one query per target table, read site
    `scope: person`); raw values stay stored (no. 28). An entry “updated” can be undone per field (`HistoryUndo`):
    selectable are active form fields except computed ones, number sequences, files, read-only fields and keys of
    connected tables; fields changed since are not ticked, those already reverted are greyed out (compared with
    `LoggedValue::same()`). Writing uses `RecordChecker`, `RecordWriter`, origin `ui`, the version at opening and
    `WriteOptions::reverting()` → `properties.reverts`; without a `run` identifier and without a header. Right: *Edit*,
    also for other people's entries, connected tables included. *Why:* an undo is functionally an edit with known
    values; whoever may edit could enter them by hand. A separate write path or a header as for bulk edits would add
    nothing that the checks and the version do not already secure. *Consequence:* only the last 25 entries in the
    history can be undone; if someone saved in between, SAFT reports it without “Save anyway”.

31. **System columns by name instead of field id; people as ids in the query, names afterwards; one meaning of
    “empty”** (28 Nov 2026, B-158, B-183, EMPTY_FILTER_SYSTEM_FIELDS.md). Created/changed at and by are not fields of
    the table designer. In a report definition a system column is `field: 0` with `system: "created_at"` (editor
    reference `":created_at"`, app definition `field: null` with `system`); it exists on every designer table of the
    report, not on connected tables and not behind an interface. For “by”, the query reads, groups and filters the
    **user id**; `ReportResult` fills in the names afterwards via `UserNames` (once per request), into the same
    key → display map that relation fields use. A complete grouped result is sorted by name in PHP; in a list the
    column cannot be sorted. Filters of kind `person`: specific users, empty, not empty and `is_me` (the person
    running the report); the app export omits filters with user ids. “Empty” means the same in the filters of the data
    view (`EmptyFilter`) as `is_empty` in reports: NULL, and for text, number sequences and selects also the empty
    string; required fields of designer tables do not have the filter. *Why:* users live on the main connection, data
    in `app_data` (no. 1, different servers allowed); a join in the query would not be portable. An invented field id
    would be a nameless special case wherever field ids are read. One meaning of “empty” makes the filter definition
    for jump links (AI_AGENTS.md V5) a mere translator later. *Consequence:* user names are not sent to the report
    assistant; no new read site (reports read with the query builder), no migration, plugin API unchanged.

32. **Expired sessions are cleaned up by a system task, not Laravel's lottery** (28.11.2026, B-177). The lottery in
    `config/session.php` is set to `[0, 100]`; the system task `sessions_prune` (hourly, switched on out of the box)
    deletes according to `SESSION_LIFETIME`. With the `database` driver it reads the ids of expired sessions in chunks
    of 500 and deletes by primary key (`id IN … AND last_activity <= ?`); a chunk that hits a deadlock
    (`DatabaseErrorType::Concurrency`) is retried up to three times. With the `file` driver it calls Laravel's file
    cleanup; drivers whose sessions expire on their own (redis, memcached, cookie, array) report “skipped”. *Why:* the
    lottery's cleanup (`DELETE … WHERE last_activity <= ?`) first locks a range via the `last_activity` index, while
    writing a session first locks the row; with this reversed order MySQL/MariaDB occasionally reported a deadlock
    (SQLSTATE 40001) and an arbitrary request ended with error 500 – catching it would only help the cleaning request,
    not the writing one. Deleting by primary key takes no range lock, and nobody writes expired sessions any more.
    *Consequence:* without cron, expired sessions remain (harmless, Laravel no longer reads them); no new `.env`
    variable, no read site, plugin API unchanged. A test with parallel processes is deliberately missing: the error
    occurred at random, and such a test would mostly pass with the old way too.

33. **App lock in the write path, with token and expiry** (28.11.2026, B-141 W1, BACKUP_RESTORE.md §4.2). During an app
    backup (job `app_backup`, format `saft-appdata/1`) the app is read-only: `AppLock` sets `apps.locked_kind`,
    `lock_token`, `locked_at` and `locked_until` with the query builder, but only once no job of the app is open that
    writes to its tables (`WritesRecords`, snapshots excluded). The before phase of the `RecordWriter` reads the lock
    once per outermost write with `sharedLock()` on the app row (`WriteContext::once()`); setting the lock updates the
    same row and therefore waits until running writes have committed. Writes are rejected with a
    `BusinessRuleException` (code `apps.locked`), as are structure changes through `DynamicSchemaService`, new writing
    jobs in `WorkService` and tasks of the app (skipped). The token lives in the job's state; every step extends the
    lock by 10 minutes, `CleansUp` releases it on failure or cancellation, without extension it expires, and the backup
    then fails instead of delivering a mixed state. *Why:* a job runs in steps of different processes, there is no read
    transaction across all steps (no. 19); a lock in the UI only would let plugins, jobs and the plugin API through; a
    binding to the job id is not possible because `WorkStep` (plugin API) does not know its job, and a lock without
    expiry would stay after an aborted process. *Consequence:* one more query per write (not per read, `QueryBudgetTest`
    unaffected); recomputing computed fields (`RecordWriter::persist()`) does not check the lock, computed fields are
    not part of the backup; plugin API unchanged, plugins see the rejection as a `BusinessRuleException`. The restore
    (W2) extends the lock with “fully locked”.

34. **Restoring an app reconciles, past the RecordWriter, without phases** (28.11.2026, B-141 W2, BACKUP_RESTORE.md
    §6). The job `app_restore` locks the app completely (`AppLock` kind `restore`, reading too: `DataAccess` and reports
    report “restore running”), checks at a fixed state, backs up the current state (kind `before_restore`) and then
    reconciles as a stream: the backup's JSON Lines sorted by `id` against the table sorted by `id`, fields by their
    uuid. `AppDataReconciler` writes raw values with the query builder (`insert`, `update` per `id`,
    `whereIn('id')->delete()`) in the transaction the runner opens for `WritesRecords` through `RecordWriter::batch()`,
    each step in a savepoint: delete first (new since the backup, so unique values are free), then insert and update,
    then relations within the app, then `record_files`. No defaults, no number assignment, no plugin events, no e-mails,
    no log entry per record; afterwards one entry per table (`data_restored`, run `restore:<uuid>`), computed fields
    recomputed, id counters (`DdlDialect::ensureIdentityAtLeast()`) and number sequences only raised, event
    `AppDataRestored` after the commit. If a writing step fails, the same job restores the backup “before restore” with
    the same procedure; if that fails too, the app stays locked (`restore_failed`, `app:restore --recover`). *Why:* The
    state of the backup has already passed all checks; phases would change values (defaults, number sequences, copy
    from) and trigger rules and notifications that already reacted to that state back then. Reconcile instead of
    replace because `nullOnDelete` would empty references of other apps when deleting and re-creating; references from
    outside to records that would be deleted are an obstacle, references to missing records outside are emptied. No
    work tables and no swap via DDL (decision 8 of the concept). *Consequence:* origin “restore” is the only write path
    without phases; architecture test 5 allows raw writes into `app_data` only in the write path, the dialects, the
    seeders and listed exceptions (among them `AppDataReconciler`); undo in the history (no. 30) and for bulk changes
    (no. 28) is blocked for entries before a restore; no new read site (reads use the query builder); plugin API 1.12;
    no migration.
35. **Roles without an app are profiles; super admin and default role are protected** (05.12.2026, B-186,
    EdElling/SAFT-XT-planung#12; refines no. 5). A role belongs to one app or to none. Without an app (`app_id` empty,
    `Role::isProfile()`) it is a profile: it applies in all apps (`CurrentApp`, `AppPermissions`) and contains only
    app-wide permissions and permissions of plugins without an app – no data permissions, no row restrictions, no
    hidden menu entries. The form removes them when a profile is saved (`Role::removeAppRightsFromProfile()`, with a
    warning); copying without a target app takes over only the function permissions. Whether a role is a profile
    depends on its app, not its name; only `super-admin` and the configured default role are protected (no delete, no
    rename; `SystemObjects::protectedRoles()`), and any role can be chosen as default role. In the model, a role created
    without stating an app still goes to the only app (seeders, plugins); passing `app_id = null` explicitly (form,
    copy) creates a profile. *Why:* several user profiles next to `benutzer` (dashboard, widgets, help) without a
    detour through an app; data permissions in a profile would apply in every app and widen access. *Consequence:*
    `SystemObjects::roles()`/`isSystemRole()` are gone; the choices for default role and SSO mapping show the app
    after the name; no migration, plugin API unchanged.
    *Addendum (05.12.2026, B-220, EdElling/SAFT-XT-planung#173):* separated in the UI: `RoleResource` shows only roles
    with an app (app required, selection without “System”), `ProfileResource` the profiles (form without app selection,
    central administration only, menu entry `admin.access.profiles`). Switching happens only explicitly: “Copy as
    profile” (`copyAs($name, null)`) and “Convert into a role of an app” (removes system permissions). Role choices
    (user form, default role, SSO mapping, “View as role”) are grouped into “Profiles” and “Roles”, the latter with the
    app in brackets (`Role::groupedOptions()`). Data model and permission checks unchanged.
36. **Languages from one list, one fallback chain, open storage** (29.11.2026, EdElling/SAFT-XT-planung#78,
    I18N.md). Available languages come with a SAFT release: an entry in `config/locales.php` (formats, `bcp47`, number
    notation for import, name and hint for the AI, fallback) and complete texts in `lang/`, checked by a test. Active
    languages and the default language are app settings. If content is missing, the language's chain applies, then
    the default, then any (`AppLocale::chain()`); the same rule for content, manuals and AI, interface texts need no
    chain because they are complete. Translatable values are `{language: text}`; languages an installation does not
    know are kept. System menus are found by `menus.system_key`, their texts are in `lang/*/menus.php`, stored labels
    override them. Reports become translatable, roles and tasks stay single-language, document templates per language
    are a separate project. Mandatory manual languages stay de, en, fr, it and de, en; a new language may come without
    a manual. “Add language” translates content with AI as a proposal to review. Sorting by language happens in PHP
    (`Collator`), not in the database. *Why:* A new language should need no code, migration or data structure; today
    there are three fallback rules, language lists in constants and menus found by their German text. *Consequence:*
    From now on no new language list in code (always `AppLocale`), no constants with translations, no lookup by
    `label->de` (existing system menus excepted until E2), new translatable values as `{language: text}` without a
    column or form field per language, new menus in migrations with texts in all available languages until E2; these
    guard rails live only here, other documents refer to no. 36. Plugin API 1.13 names no fixed list
    (`Saft::locales()`, `Manual::LANGUAGES` deprecated); `saft-app/1` stays, the name suffices in one language. Stages
    E1–E6 as sub-issues of #78.
    *Addendum (29.11.2026, planning v0.12.0):* Plugin API 1.13 goes to row-level access (B-020 Z2, no. 37); the
    contracts of this decision (E3) come with **1.14**.
    *Addendum (29.11.2026, review I18N.md 13.2):* Plain texts (value lists, rule messages, connected tables) are
    converted once to `{default: text}` by E1 before the default language becomes changeable; afterwards only objects
    are written, and changing the default changes no meaning. `locales_active` is filled once with the available
    languages and is never empty; a new language of a release is switched on explicitly. The language of a person is
    determined in one place by `AppLocale::forUser()` (mails, notifications, work items); `SetLocale` skips inactive
    candidates. Saving translatable values follows one rule (`HasTranslatedAttributes`, `Translations::merge()`):
    shown languages replace, languages not shown are kept (E3).
    *Addendum (05.12.2026, E3 implemented, EdElling/SAFT-XT-planung#81):* `Translations::clean()` checks only the form
    of the key (`Translations::LOCALE_PATTERN`); unknown languages survive saving, installing and exporting
    (`app.source_locale` as a hint). The saving rule lives in two places and nowhere else:
    `HasTranslatedAttributes::setAttribute()` for columns, `Translations::merge()` for subtrees in JSON (choice lists
    by value, rule messages by the position of the stored rule). Plugin API **1.14**: `Saft::locales()`,
    `defaultLocale()`, `localeChain()`, `MenuSuggestion::$groupKey`/`$subgroupKey`, `Manual::LANGUAGES` deprecated.
    Online help and plugin manuals pick the file through `AppLocale::chain()`. New guard rail: whoever stores
    translatable values calls `Translations::clean()` and leaves merging to the trait or `Translations::merge()`; no
    filter on available or active languages when saving.
    *Addendum (29.11.2026, E1 implemented, EdElling/SAFT-XT-planung#79):* Active languages (`locales_active`), default
    language (`locale_default`) and number format in documents (`document_number_region`, null = as the language) are
    app settings; the scoped holder `LocaleSettings` reads them once per request and catches a missing table. The
    single rule "chain, then any" is `AppLocale::pick()`; `HasTranslatedAttributes` hooks it in via `normalizeLocale()`.
    Only choice lists had plain texts (migration 108). The app name must exist in one language (pulled forward from
    E3). `regions.CH` carries `bcp47` and `number_format` so that DOCX and import need no mappings in code.
    *Addendum (29.11.2026, E2 implemented, EdElling/SAFT-XT-planung#80):* System menus carry `menus.system_key`
    (`SystemMenus`, texts in `lang/*/menus.php` under `system`; migration 109 maps the existing rows by route or, one
    last time, by `label->de` and removes only texts equal to the literals of the old migrations). Per language the
    stored text is shown, otherwise the one from `lang/`; an own label applies only in its language. Groups without a
    key (plugins, demos) are found by `Menu::matchesLabel()` through a match in any language; sorting happens in PHP
    (`Menu::sortByLabel()`). `saft-app/1` gains `menus[].system_key` additively, the export includes the texts of all
    available languages, the installer keeps only deviations. *Consequence:* New menus in migrations only with
    `system_key` and without texts (text in `lang/*/menus.php`, `SystemMenusTest`); the exception "existing system
    menus until E2" is gone, architecture test 6 checks `label->de` in `app/` and `database/seeders`.
37. **Row-level access as a default scope, exceptions from the read-site inventory** (29.11.2026, B-020,
    EdElling/SAFT-XT-planung#23, ROW_ACCESS.md). Restrictions per role and table (system table `row_restrictions`,
    *view* and *change*) are read once per request by the scoped service `RowAccess`; several roles are combined with
    or, a role with the permission and without a restriction admits all. Enforcement for Eloquent is the global scope
    `RowAccessScope` on `DynamicRecord`, for query-builder read sites `RowFilter::apply()` per table or alias
    (reports: base in `WHERE`, joins in the `ON` condition). It is active as soon as a person is signed in, also in
    the steps of their work items and in plugin listeners. Exceptions (`withoutRowAccess()`) are exactly the read sites
    with `scope: system` in `read-sites.json`; the inventory gets a part for query-builder read sites on `app_data` and
    connected databases, architecture test 4 checks `system` ⇔ exception. A restriction that cannot be translated
    admits nothing; a field used by one cannot be removed. Paths only within one connection. `activity_log.view` stays
    the permission for the whole log; shared tables are read by other apps unfiltered until Z5; the label of a linked
    record that is not visible is shown, not linked. *Why:* A restriction that must be switched on everywhere is
    forgotten somewhere; as a default, the exception must be justified, and the inventory from no. 24 already is the
    list of exceptions. Reports read past the model (no. 31), a scope alone would leave them open. Filtering in PHP
    would falsify counts, pages and sums. `activity_log` is on the main connection (no. 12) and cannot be filtered by
    visibility in `app_data`. *Consequence:* +1 query per request (`QueryBudgetTest`); plugin API 1.13:
    `DataTable::query()`/`find()` filtered while `authorizing` is on, direct queries via `DynamicRecord` as well;
    business logic that needs all records uses `withoutAuthorization()`. A security test per `person` read site
    (meta test), on all three databases. “View as role” gets a person (`work_items.simulated_user_id`). Accepted and in
    the admin guide: sums in the master, “value already taken” and the delete guard also see records that are not
    visible.
    *Addendum (29.11.2026, review):* `withoutGlobalScopes()` without an argument also removes the row scope and is
    forbidden on `DynamicRecord` queries (architecture test); allowed are `withoutGlobalScope(SoftDeletingScope::class)`
    and `withoutRowAccess()`. `RowAccess` keeps the restrictions per key of person, simulated roles, simulated person
    and app, not simply per request; `WorkRunner::within()` switches the key along. When a plugin listener reads a
    table that is restricted for the person, the system log gets a notice once per request, plugin and table: the
    filtered result is the safe default, but a wrong result instead of a message when business logic needs all records
    (`withoutAuthorization()`). `read-sites.json` allows several classifications per file with a count per `scope`
    (list `person`, label of linked records that are not visible `system`).
    *Addendum (30.11.2026, Z2b implemented, EdElling/SAFT-XT-planung#89):* `withoutRowAccess()` is a local scope on the
    model (typed for Larastan). Without the *view* permission on the table the scope does not filter
    (`RowAccess::forScope()`, Z2b-i): the entry points check the table permission as before, row access only restricts
    roles that have the permission – otherwise, for example, the choice of a relation would find nothing when the role
    may not view the target table; `master()` stays strict. Architecture test 4 compares the calls of
    `withoutRowAccess()` per file with the sum of `system` sites, architecture test 7 also forbids
    `newQueryWithoutScopes()` outside the model (there only for the writer's version check; the phase in Z3a checks the
    permission itself). Connected tables without a key can be restricted (“none” becomes `0 = 1` on any column,
    Z2b-a′). A record in `?sel=` that does not exist or is not visible gives 404 when the address is called, both alike
    (Z2b-d). The +1 query per request applies to every person with roles, also without restrictions; the measurement
    with 50,000 records and two roles with paths costs about 20–25 ms on all three databases, `whereExists` per role is
    not needed.
    *Addendum (30.11.2026, Z2c part A implemented, EdElling/SAFT-XT-planung#90):* `RowFilter::apply($query, $table,
    $alias)` is the counterpart of the scope for the query builder, with the same rule (`forScope()`). Reports call it
    in `ReportQuery::current()` per alias (base in `WHERE`, joins in the `ON` condition); excepted are tables behind an
    interface (unfiltered until Z5) and the join that only fetches the label of a relation field – it is now always a
    join of its own, so the label stays as in the list. **Deviation from the decision of 29.11 on snapshots:** paths and
    `master()` in the restriction of a connected table do not go to the live master but to its snapshot (the same as in
    the report, otherwise the latest; without one not fulfilled), because the master lives on another connection than
    the copy in `app_data` (`SnapshotSources`, Z2c-c). If a column is missing in the snapshot, the restriction lets
    nothing through for its role (Z2c-d). `read-sites.json` has a `query_builder` part; architecture test 8 checks
    `person` ⇔ `RowFilter::apply()`, architecture test 4 also counts `forMorphType()` (subject of a log entry, `person`).
    *Addendum (30.11.2026, Z2c implemented, EdElling/SAFT-XT-planung#90):* Plugin API 1.13: `DataTable::records()` is
    the one read site of the plugin API (filtered while the permission check is on, otherwise `withoutRowAccess()`); a
    key that is not visible is “not found” for `update`, `delete`, `version` and the file methods. The notice for
    listeners comes from the scoped `PluginListenerScope` (stack of plugin ids, `PluginRegistry::listen()`), which
    `RowAccessScope` asks when the rule is not “all” – once per plugin and table, without another query. The meta test
    is a unit class of its own (`ReadSiteCoverageTest`, attribute `#[CoversReadSite]`), not an architecture test:
    architecture tests check the app code, the meta test checks the tests. All `person` read sites were already
    filtered after Z2b; part B only added their security tests. The pages of the example plugin Musikschule-Planung keep
    reading without row access until EdElling/SAFT-XT-planung#138 (comment in the code).
    *Addendum (30.11.2026, Z2d implemented, EdElling/SAFT-XT-planung#91):* The *view* restriction can be formulated in
    the role form per table of the app (`RowRestrictionFields`: formula input as in the table designer, shortcut
    `master(…)`, summary in words from `RowFilterSummary`, test count from `RowRestrictionProbe` via
    `RowAccess::ruleForPerson()` – the one rule for another person, two `system` read sites –, hints for fields without
    an index and for `activity_log.view`). The data view and every restricted detail table show “Restricted view (role
    …)” from `RowAccess::restrictingRoles()` without another query. “View as role and person”: `RoleSimulation`
    carries the person (`saft.simulated_user`, `work_items.simulated_user_id`, migration 111) through the request and
    jobs; the key of `RowAccess` has it as its third part, `user()` is the chosen person under the view, otherwise
    empty. `Role::copyAs()` copies the restrictions along. The plugin API stays at 1.13.
38. **Restriction as a third evaluation path of the formula language** (29.11.2026, B-020, ROW_ACCESS.md §4.2). The
    `RowFilterCompiler` translates the JSON tree of a formula into query-builder calls: fields, system columns,
    comparisons, `and`/`or`, empty, paths over several levels as `whereIn(fk, subquery)`, `exists()` as `whereExists`;
    values of the person (`user()`, later `me()`, node lists) as fixed values. No raw SQL, no dialect code. FORMULA_SPEC
    gets the context “row access” in the function matrix with empty rule and conformance cases on three databases; the
    `FormulaCheck` admits only this subset. `user()` exists only in the row-access context (later rules), not in
    computed fields. The parser learns paths over several levels, allowed only in this context for now. *Why:* the same
    language as formulas, rules and number sequences (no. 14); the query builder keeps the translation portable; a
    stored computed value must not depend on who saved. *Consequence:* sums, text functions with dialect differences,
    plugin functions and paths across connections are not allowed in restrictions.
    *Addendum (29.11.2026, review):* The JSON tree of a restriction refers to fields by their ID; the formula text is
    produced by the `Printer` for display. Renaming therefore costs nothing, also across paths and `exists`; changing
    the type of or deactivating a field in use is blocked like removing it. Subqueries in paths read including the
    trash (the assignment still holds), only the filtered table observes `deleted_at`. New “like master table”: a
    detail table takes over the restriction of its master via the relation (`whereIn(fk, filtered master)`) instead of
    repeating the path as a formula of its own.
    *Addendum (30.11.2026, Z2a implemented, EdElling/SAFT-XT-planung#88):* `row_restrictions` (migration 110) with
    `view_filter`/`change_filter` (not `view`, a reserved word in MySQL), model `RowRestriction` with audit log; an empty
    tree means no restriction, if both are empty the row is removed. `RowFilterAnalyzer` checks the subset
    (FORMULA_SPEC section 13), `RowFilterTree` holds the tree with field IDs, `RowFilterCompiler::prepare()` resolves it
    against the metadata and returns a condition for the query builder. Compared with the concept: **no number
    sequences** (text, collation), **no fixed IDs** of users and records (valid in one installation only; persons only
    with `user()`, relations only as a path, `master()` or `isblank()`), **no field against field**, empty only as
    `isblank(x)` (`= ''` is always 0 under the empty rule), choice values spelled as stored, dates as `'YYYY-MM-DD'`.
    `exists(child, condition[, relation])` with the relation as third value. Cycles through `master()` also count across
    `exists()` (the child records decide visibility). `RowAccess` (scoped) returns the `RowRule` per table and action;
    the key of person, simulated roles, simulated person and app is built from the current state on every call, so it
    changes with `WorkRunner::within()` without any change there. Without a person all (scope off), direct permissions
    of the user like a role without restriction, an invalid restriction closes only its role. Flushed when a role or a
    restriction is saved and with `CustomTableLookup::forget()`. `RowRestrictionUsages` blocks removing, deactivating,
    changing the type and the target of a relation of fields in use, and dropping a table that another one names in
    `exists()`; tab “Used in” with the area “Restriction”. User fields stay blocked in field formulas. No effect on read
    sites and the write path yet; no new read site, plugin API unchanged.
39. **A phase in the RecordWriter checks change, create and delete** (29.11.2026, B-020 Z3, ROW_ACCESS.md §6.1). The
    “row access” phase checks before (change, delete, restore, right after “read only?” and the app lock) the stored
    state and after (create, change, right after the write, before the sums) the new state, each with a query
    `whereKey(id)` and the restriction inside the transaction; changed relations must point to visible records.
    Rejection as `BusinessRuleException` (codes `row_access.denied`, `row_access.left_view`). The phase applies to
    origins on behalf of a person; exempt are nested writes of the phases, system origins and
    `WriteOptions::withoutRowAccess()` (plugin API after `withoutAuthorization()`). *Why:* The writer is the only write
    path (no. 11); import, bulk edit (trial run), undo and plugins get the check without a mechanism of their own. The
    query checks exactly what reading filters instead of evaluating the formula a second time in PHP. A person cannot
    push a record out of their own view; hand-overs are done by a role without a restriction. *Consequence:* +1–2
    queries per write, +1 per changed relation; import fails per block with rollback (no. 21); plugin API without a
    new signature.
    *Addendum (29.11.2026, review):* Grouping: per role *view* ∧ *change* applies; combined with or are only the
    roles with the respective permission, separately for `update` and `delete`. Test in Z3a.
    *Addendum (30.11.2026, Z3a implemented, EdElling/SAFT-XT-planung#92):* The phase is `RowWriteGuard`, the rule
    `RowAccess::forWrite()`: if the person lacks the permission of the action altogether, the phase does not filter –
    as when reading (Z2b-i), the entry points check the table permission, not the writer. Restoring checks like
    changing, permanent deletion like deleting. The link target follows the view of the choice (`forScope()` of the
    target table, code `row_access.target_hidden`), not when copying (the copy takes over the original's ID). Without
    a unique key and with a restriction the write is rejected. Every origin with a signed-in person is checked except
    `recompute`, `seed` and `numbering`; the option is called `WriteOptions::withoutRowAccessCheck()` (not
    `withoutRowAccess()`, which architecture test 4 counts as a read site) and is inherited via `nested()`. It is set
    for totals in the master, the rollback of an import and `DataTable` after `withoutAuthorization()`. If the rule is
    “all”, the phase costs no query.
    *Addendum (01.12.2026, Z3b implemented, EdElling/SAFT-XT-planung#93):* The *change* restriction is a second field
    “Change and delete only if …” in the role form for each table with a *Create*, *Edit* or *Delete* permission;
    summary and test count (“Of these, changeable”) cover both trees, the app definition carries it as
    `row_access[].change`. `ChangeableRecords` shows the Edit, Delete and Restore buttons only on records of the
    `forWrite()` rule: without a query if the rule is “all” or `RowAccess::changesAllVisible()` holds (every role with
    *view* has the action's permission without a *change* restriction – the list then only shows changeable records);
    otherwise **one** query per page over the keys of the loaded page, memoized per `writeSignature()` so that Edit and
    Delete share it when the same roles have both permissions. *Why:* a button that only leads to a rejection after the
    click confuses; the phase remains the check, the buttons are convenience. One query per row would not be bearable
    with 100 rows. *Consequence:* +1 query per page only with a *change* restriction (`RowAccessButtonsTest`), one read
    site `system`.
    *Addendum P1a.2* (06.12.2026, B-142, EdElling/SAFT-XT-planung#176): An approved run writes with origin `process`
    as the actor **declared effect** (no. 49). `WriteOptions::process($run, true)` switches off the row access phase
    for it, because the rights come from the approval and not from the person starting it; the command checks table
    permission and approval against the declaration. Only the `ProcessRunner` may act this way
    (`ArchitectureTest::test_only_the_process_runner_acts_with_a_declared_effect`). When a command acts ad hoc on
    behalf of a person (`Saft::command()`, later the assistant), the phase applies unchanged. Validation rules,
    required fields and plugin events apply to runs as well.
40. **Field type “user” like the person system columns; minimum version in the app definition** (29.11.2026, B-020
    Z1, ROW_ACCESS.md §4.3, §10). A user field stores the user ID as an integer with an index, without a foreign key
    and without a join; names are filled in by `UserNames` after the query (no. 31), import by e-mail, export with the
    name, default “me”, filters as for the system columns. `created_by`/`updated_by` stay immutable and say who wrote;
    the user field says whom the record belongs to. `saft-app/1` stays and grows additively: field type `user` (never
    values), `roles[].row_access` with fields by their uuid, `app.saft_min` as the minimum SAFT version; a changed
    restriction is sensitive when updating. *Why:* `users` is on the main connection, the data in `app_data` (no. 1).
    The system columns are no assignment: courses are created by the office, responsibilities change, import and bulk
    edit set the executing person. Without a minimum version an older installation would silently lose the
    restrictions of a definition. *Consequence:* When a user is deleted the ID stays (“deleted user”); from 0.12 on the
    validator rejects definitions with a higher `saft_min`. Trees (Z6) likewise store the node in a column of its own
    per tree, not in JSON.
    *Addendum (29.11.2026, review):* Only active users with a role of the table's app can be chosen (no. 5); a stored
    value outside is still shown. The filter of the system columns stays as before.
    *Addendum (29.11.2026, Z1a implemented, EdElling/SAFT-XT-planung#86):* Field type `user` as `unsignedBigInteger`
    with index `cf_<id>_idx` via `CustomField::needsIndex()`, never unique, not sortable, searchable by name
    (`UserNames::idsMatching()`); no type change to or from `user`, not even with an empty column. The “me” default
    (`prefill_me`, `MeDefault`) is set by `WritePhases` on create after “copy from” into an empty field, for every
    origin with a signed-in person; the form shows it beforehand. “Copy from” works only from another user field and
    excludes `prefill_me`. Choosable (`UserChoices`) are the active users with a role of the app **and the signed-in
    person**, because the write path sets that person anyway; checked in the form, in the write path only with Z1b.
    `UserNames::name()` shows deleted users as “deleted user (#5)”, also for the system columns. The entry “(me)”
    (`EmptyFilter::ME`) applies to the filters of user fields **and** of the system columns “created/changed by”. Excel
    and CSV export already show the name; import mapping, reports and document fields leave user fields out until Z1b,
    formulas reject them (until Z2a). No migration, no new read site, plugin API unchanged (`FieldType` is not in the
    `ApiManifest`).
    *Addendum (30.11.2026, Z1b implemented, EdElling/SAFT-XT-planung#87):* One notion of “person”:
    `SystemFields::isPerson()` covers the system columns and user fields; reports (kind `person`, names after the query,
    groups by name, lists not sortable by it, filters specific/`is_me`/empty), export and description take the same path,
    the AI assistant gets the type, never names. Import by e-mail, otherwise “Name (e-mail)” or the unique name, only
    among the users the form offers (`UserChoices::candidates()`); an export can thus be imported again, an inactive or
    deleted user cannot. With `references` (plugin API, bulk edit, undo) `RecordChecker` requires an existing user for a
    changed value, without a role in the app; `hasDefault()` knows `prefill_me` with a signed-in person. Documents:
    `{{field}}` name, `{{field.email}}` e-mail (`UserValue`). App definition: filters on specific users are dropped,
    `app.saft_min = 0.12.0` only with user fields; the validator compares with `max(saft.version,
    AppDefinition::SAFT_MIN_USER_FIELDS)` so that own exports are valid before `saft.version` is bumped. AI: type `user`
    in the proposal schema without prefill (no further property because of the grammar limit). Backup: `user` as an
    integer; restore without prefill (no. 34). No migration, no new read site, plugin API unchanged.
    *Addendum (30.11.2026, Z2d implemented, EdElling/SAFT-XT-planung#91):* `roles[].row_access = [{table, view,
    formula}]` in `saft-app/1`: the table by its uuid, the *view* tree with `field_key`, `path_keys`, `master_key`,
    `exists.table_key`/`via_key` instead of ids (`RowFilterKeys`), the formula text for readability only;
    `app.saft_min = 0.12.0` as soon as a role has restrictions. The validator checks the keys against the definition,
    `AppInstaller::rowRestrictions()` translates them into ids and recompiles the tree against the created table – an
    invalid tree aborts the installation, otherwise the role would silently see everything; a copy remaps the keys with
    the map from `newKeys()`. In the change plan a changed `row_access` is risky, the executor replaces the role's state.
41. **Text in restrictions ignoring case, via the dialect** (01.12.2026, B-020 Z3c, EdElling/SAFT-XT-planung#139,
    ROW_ACCESS.md §4.2, FORMULA_SPEC §13). Single-line text and number sequences are allowed in restrictions, only with
    `=` and `<>`. The comparison ignores upper and lower case and is otherwise exact (accents, trailing spaces,
    ß ≠ ss), the same on all databases: `QueryDialect::whereTextEquals()` – PostgreSQL `lower()` on both sides, MySQL
    and MariaDB `LOWER()` and a byte comparison, because the column's collation would otherwise skip accents and
    trailing spaces. An empty text counts as blank like choice fields. This replaces “no text or number sequence
    fields” from the addendum to no. 38 (Z2a-a, Z2a-a′). *Why:* restrictions often name the label of a lookup table
    (`course_type.label = 'Single 45'`); without text one would have to fall back on the relation via fixed ids, which
    Z2a-k excludes. Ignoring case matches what users expect; exact otherwise, so that PostgreSQL, MySQL and MariaDB
    return the same records. *Consequence:* raw SQL for the comparison lives in `Reports/Dialects` (no. 3); a new
    dialect must provide `whereTextEquals()` and pass the conformance cases. In the field, report and bulk edit
    contexts, `=` on text stays exact – conformance cases differing only in case run only in the `row` context. Text
    comparisons use no index (hint in the role form); a value no record has yields the hint “check the spelling”
    (`RowFilterTextCheck`, read site `system`), not an error, because an app has no data yet when it is installed.
42. **Today comes from PHP, never from the database** (01.12.2026, B-184, EdElling/SAFT-XT-planung#17, FORMULA_SPEC
    §14). `today()` is the date in the application's time zone (`APP_TIMEZONE`). Reports put it into the query as a
    fixed literal per run (`QueryDialect::dateLiteral()`), never `CURRENT_DATE`; a bulk edit fixes it at the start in the
    work's parameters. `days_between(a, b)` counts calendar days (only the date), in SQL via `QueryDialect::daysBetween()`
    (PostgreSQL difference of two `date` values, MySQL and MariaDB `DATEDIFF`). In computed fields and in the condition of
    a number sequence `today()` is blocked, `days_between` is allowed. A calculated list column of a report can be
    filtered (number comparisons on the rounded value). *Why:* the database's session time zone often differs from the
    application (UTC at web hosts); date and time fields are stored without a time zone in the application's time, with
    `CURRENT_DATE` the wrong date would apply after midnight, and tests could not stop the clock. A stored result with
    `today()` would be wrong from the next day; a nightly recalculation would write versions and log entries every night
    and still be out of date until it runs. *Consequence:* new dialects provide `dateLiteral()` and `daysBetween()` and
    pass the date cases of the conformance table; whoever builds `now()` (B-167) follows the same rule. “Overdue” is a
    report with a filtered calculated column, not a stored field. No migration, no new read site, plugin API unchanged
    (the names `days_between` and `today` are blocked for plugin functions).
43. **Formulas have a result type: number or date** (1 December 2026, B-167, EdElling/SAFT-XT-planung#69,
    FORMULA_SPEC §4 and §14). The `FormulaAnalyzer` determines the type *number*, *date* or *date and time* of every
    formula and records it in the stored tree (`'type'` on nodes with a date value); `ReportExpression::type()` does the
    same for reports. In PHP a date is the text `YYYY-MM-DD[ HH:MM:SS]` and compares as text. New are `add_days(date, n)`
    (n rounded half away from zero, the time of day is kept, empty outside 1000–9999) and `now()`, which, like `today()`
    under no. 42, comes from PHP; `min`, `max`, `coalesce` and `if` take values of one type, the aggregates `min`/`max`
    work on date fields. The target decides what fits: the result type of a computed field (new: *date*, *date and
    time*), the field type in a bulk edit, a number in a figure from values and in the condition of a number sequence; a
    formula with a time of day into a date is an error, not a truncation. When the result type of a computed field
    changes between number and date, `DynamicSchemaService` recreates the column and recalculates. Reports filter a column
    with a date result like a date field; periods relative to today (until/from today, weeks, next month/next year, next N
    days) are filters that apply from PHP on every run. *Why:* due dates, deadlines and “first to last lesson” are date
    calculations; without a type every place (storing, SQL, display, filters) would have to guess, and a silently
    truncated date or a fixed date of today in a saved report would be an invisible error. *Consequence:* new dialects
    also provide `dateTimeLiteral()` and `addDays()` and pass the cases with `type` in the conformance table. Text as a
    result (B-203) builds on the type record. No migration (the result type is in the options), no new read site, plugin
    API unchanged (the names `add_days` and `now` are blocked for plugin functions).
    *Addendum (4 December 2026, B-206, EdElling/SAFT-XT-planung#154):* The table assistant and the AI app designer
    propose computed fields with a date result. In the proposal schema the result type is not a new property (limit of
    the provider's grammar, as in no. 40, addendum Z1b) but two further values of the type, `computed_date` and
    `computed_datetime`; `TableProposalSchema::toFormField()` turns them into the type *Computed* with `result`. The
    instructions name `days_between`, `add_days`, `min`/`max` across child dates and the ban on `today()`/`now()`
    (no. 42). `FormulaCheck` now checks every proposal with `FormulaAnalyzer::assertResult` against its result type; a
    date in a number or the other way round goes into the correction round instead of failing only on creation.
    *Addendum (4 December 2026, B-205, EdElling/SAFT-XT-planung#153):* The report assistant proposes filters on
    calculated list columns (no. 42, B-184), again without a new property in the schema: an entry of the `filters` list
    with `ref` `#n` points to the n-th row; `ProposalSchema::toState()` attaches it to that row as `filter`, as the
    designer does. If it does not fit (no calculated row, a second filter, a value or figure, a grouped report), it
    stays and goes into the correction round; operator and value are checked as in the designer by
    `DefinitionResolver::checkExpressionFilter()` (number: `EXPRESSION_OPERATORS`, date: the operators of a date field).
    In the current state sent to the model the filter appears as `#n` again, so it survives follow-up requests.
44. **Fields of the master record in formulas: one level, kept up to date in the write path** (3 December 2026, B-166 E1,
    EdElling/SAFT-XT-planung#147, FORMULA_SPEC §15). A computed field reads a field of the linked master record with
    `relation.field`; the first part is the relation field, the node is stored with names (`master`, `master_field`,
    `master_table`). One level only; several levels through a computed field in the intermediate table. Only designer
    tables as master, in another app only shared fields, no computed fields in a tree; `FormulaAnalyzer` checks cycles
    across all tables. Reading ignores row access and includes the recycle bin. When a field that is read changes, the
    `Recalculator` updates the records pointing to the master after saving (`TableDefinition::$followers`): up to 500
    immediately through the `RecordWriter` (logged like sums), above that as the work “Recalculate computed fields” after
    the commit (not logged, like after a formula change). After a formula change the work also recalculates the tables
    that read fields of the changed table. *Why:* values such as the fee of the course type in the course should be
    filterable in the data view and follow the master record; “Copy from” only copies once. Paths over several levels
    would have to be resolved backwards along chains on every change; a chain of computed fields uses the same update per
    step. The limit of 500 keeps a request short without making small changes wait for a queue worker. *Consequence:*
    bulk edits and reports (E2, as a join) and rules (B-142) adopt the notation. New read site in the `Recalculator`
    (scope `system`), no migration, plugin API unchanged.
45. **Fields of the master record in bulk edits and reports: with the person's row access** (4 December 2026, B-166
    E2, EdElling/SAFT-XT-planung#148, FORMULA_SPEC §15). The formula of a bulk edit reads `relation.field` on behalf of
    the person who starts it: without the *view* permission on the master table the check rejects the formula, a master
    record hidden by row access reads as empty (record unchanged, “no value”). With a relation to the same table, a
    field that the same bulk edit changes is an error. Reports get no notation of their own: a field of the master
    record is a field with a path (LEFT JOIN) and follows row access like every column (no. 37). *Why:* unlike a
    computed field, which an administrator creates and which is a property of the record (no. 44, without row access),
    the person writes the formula of a bulk edit or report; without row access they could copy values of hidden records
    into visible fields. In a tree the result would depend on the order of the blocks, against “all formulas see the
    values before the change” (BULK_EDIT §12 question 7). *Consequence:* new read site in `BulkFormula` (scope
    `person`), master records loaded per block in advance (`BulkChange::prepare()`); aggregates over child tables still
    read without row access in bulk edits. No migration, plugin API unchanged. The picker in the dialog comes with the
    formula editor (B-209).
46. **One component for formula inputs, functions from the matrix per place** (4 December 2026, B-209 E1,
    EdElling/SAFT-XT-planung#158, FORMULA_SPEC §1). Formulas are entered in the `FormulaEditor`: compact in the form,
    with “Editor” a dialog with building blocks (search, groups, explanation), a running check with the result type and,
    in bulk edits, the result for the first selected record. What is offered is described per place by a
    `FormulaContext`; the functions follow from `FormulaContextKind::functions()`, which `FormulaSpecTest` compares with
    the function matrix. The editor only writes the formula; checking and saving stay where they were. *Why:* the forms
    assembled blocks, buttons and checks on their own, the bulk edit had no picker, and a new function had to be added
    by hand at every place – with the risk of offering it where the matrix forbids it. A dialog instead of the blocks
    below the field keeps the forms narrow. *Consequence:* E1 converts computed fields and bulk edits; E2 (#159) converts
    reports (the `[…]` notation stays), row access and “Assign when” and removes `formula-picker.blade.php`. No new JS
    dependency, no migration, plugin API unchanged. *Addendum E2* (4 December 2026, #159): done as planned, with three
    new kinds `Report`, `ReportCalc` (no date functions) and `RowAccess`; operators and the source of explanations per
    kind (`operators()`, `tipPrefix()`), plugin functions only where PHP computes. In row access each of the two
    conditions has its own editor, and the check shows the condition in words; the function explanations in reports are
    those of computed fields.
    *Addendum B-267* (12 December 2026, EdElling/SAFT-XT-planung#248): the dialog has an AI help ("formula from
    words", "explain formula") that takes its guide from the `FormulaContext` (no. 85).


47. **One command catalogue for rules, processes, agent, plugins and API** (4 December 2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §5; implemented from P1a). Whatever rules, processes, the AI agent,
    plugins and later REST and MCP do in the business application is a **command** from a registry
    (`config/commands.php`, `SaftPlugin::commands()`): key, input and output schema, effect class (read, write data,
    structure, external), permission check, trial run, undo, data level. One executor runs them all: records through the
    `RecordWriter` (no. 11), structure through models with policies; external effects after the commit. The AI triggers
    operations only through a validated process definition, never through a single writing command. *Why:* the actions
    of rules and the tools of the agent were two catalogues of the same capabilities; every further caller would have
    added a third. Permissions, row access, trial run and undo in one place. *Consequence:* origins `process` and
    `assistant` in `WriteOptions`; the tool layer from AI_AGENTS.md V2 is derived from the catalogue; plugin API minor
    version for `Saft::command()` (P1a) and `commands()` (P7).
    *Addendum P1a.1* (6 December 2026, EdElling/SAFT-XT-planung#175, part 2): contract `App\Commands\Command`,
    registry `config/commands.php` (`CommandRegistry`), `CommandExecutor` (check input with defaults, `authorize()`,
    `run()`, check output against the output schema), enums `Effect`, `TrialMode`, `UndoMode`, `DataLevel`, reading
    commands `record.search`, `record.get`, `record.count`, `record.statistics` on the selection (no. 52) and
    `Saft::command()` (API 1.15). Schemas are checked by an own `SchemaValidator` for a subset of JSON Schema, without a
    new dependency; other keywords are an error. Three deviations: (1) `authorize(array $input, CommandContext)` instead
    of `authorize(Actor, …)`; until P1a.2 only the signed-in person acts (`CommandContext::person()`), the actor
    “declared effect” comes with runs. (2) `record.statistics` only takes a *fully translatable* selection
    (`commands.selection_not_translatable`) because it computes in the database; figures over a post-filter come with
    a job. (3) `Saft::command()` has no trial parameter yet and returns the output as an array, not `CommandResult`; the
    parameter comes as an optional minor parameter with the writing commands (P1a.2). `record.search` checks at most
    `APP_DATA_BULK_MAX` candidates in the post-filter (0 = no limit); above that the total is `null` and `at_most` the
    upper bound, as with `record.count`.
    *Addendum P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Writing commands `record.create`, `record.update`,
    `record.delete`, `record.restore` and `notify` via the `RecordWriter` or after the commit,
    `Saft::command($command, $input, trial:)` with a trial run (API 1.16). Two deviations: (1) A command key may stand
    without a family (`notify`), as listed in PROCESSES.md §5.2; the family is an outline, not a must. (2) Figures
    over a post-filter as a job are deferred (B-224, EdElling/SAFT-XT-planung#179); `record.statistics` stays with
    fully translatable selections. *Why:* An artificial family name (`message.notify`) would only have lengthened the
    key. The job for figures needs an answer to how the assistant waits for the result; that belongs to A1.
    *Addendum P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): New commands `record.update_where` (fixed values in
    all records of a selection) and `document.generate` (document from a template of the app, optionally filed in the
    file field), also via `Saft::command()` (API 1.18). Deviations: (1) `record.create_each` is not a command of the
    catalogue but a step of the runner that executes `record.create` per child and `record.update` for `then`; so every
    record written is in the journal and the undo with a known command. (2) Set commands have a hard limit
    `PROCESS_SET_MAX` (default 200), checked before the first write; above it the hit fails without writing
    (PROCESSES.md question 25). (3) `document.generate` does not send; sending follows with outbound notifications
    (P4). *Why:* A command of its own for `create_each` would have had to calculate values per child from a second
    context and carry its own undo rules. A set command runs in the transaction of one hit; without a limit it would
    hold it for any length of time.

48. **Processes are data made of blocks; the instance waits, work runs one segment** (4 December 2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §6–7; implemented from P1a). Rules, runs and processes are definitions
    `saft-process/1` (kind `rule`, `run`, `process`) made of blocks (command, decision, selection, for each match,
    preview, human, wait, sub-process) with conditions and values in the formula language, versioned in system tables
    and validated by the `ProcessValidator` before every save, install, proposal and execution. Every execution is an
    **instance** with state, variables, position and step log; it is bound to its version. A segment up to the next
    wait point runs as work (no. 19); waiting happens in the instance, which is woken by the task type “Continue
    processes”, by subscriptions in the writer or by a completed step in “My tasks”. Rules run immediately in the
    transaction of the save and have no instance. *Why:* processes must be stored, validated, generated by the AI and
    edited in a form; as code (Durable Workflow) this is impossible, as BPMN it would be too big. A waiting state in
    `WorkItem` would keep idle work open and need a second mechanism. *Consequence:* no queue worker needed (no. 23);
    schedules and wake-up times without an open page need cron or the web cron (B-117).
    *Addendum P2.1* (11 December 2026, EdElling/SAFT-XT-planung#235): The kind `rule` is implemented, for now only the
    before phase with `reject` and `set` (no. 78); rules live in the same system tables but have neither an instance
    nor a start permission.
    *Addendum P2.2* (11 December 2026, EdElling/SAFT-XT-planung#237): after phase with commands, chains and trial
    (no. 79).
    *Addendum P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Implemented is the kind `run` with the blocks
    `select`, `preview`, `foreach`, `command` and `if`, system tables `process_definitions`, `process_versions`,
    `process_instances` and `process_steps` (migrations 118–121), `ProcessValidator`, `ProcessService`,
    `ProcessRunner` and the job `ProcessWork` (“Run” in the interface). A new version is created only when the JSON
    changed (`ProcessDefinition::revise()`); the key is fixed after creation because the permission
    `processes.run.<key>` depends on it. A definition has at most **one open instance** (waiting, running, paused);
    the only exception is the later kind `process` (PROCESSES.md §8.4). Deviations: (1) Fields of the master record
    (`link.field`) are rejected in process formulas because under no. 45 they would read with a person's row access,
    while a run acts with a declared effect; they come once no. 49 is implemented for reading across links (P2). (4)
    The key of another record in a command is called `record`, because `id` is the key of the block. (6) A database
    error on a hit (e.g. a duplicate value) is a hit error with code `database`, not an abort of the run. (7) When a
    limit (`limits`) is reached, the hit stays open and the instance “paused”; “Resume” is then hidden
    (`ProcessInstance::stoppedByLimit()`), because it would pause again at once. (9) Runs are in the system menu
    “Automation › Runs” at the top level (`automation`, `automation.runs`, migration 123), not under Administration,
    because users with “Start run” need them too; this creates the place “Automation” from no. 51. (10) A parameter
    has an optional `label` per language for the start dialog and the summary. *Why:* A second open instance would
    process the same hits twice; a lock per definition is simpler than locks per hit. A database error usually
    concerns one record, not the run. Waiting without a deadline stays for now (B-223, EdElling/SAFT-XT-planung#178;
    implemented, see addendum B-223).
    *Addendum P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): `as` on the `foreach` names the hit (`@name`), like
    `as` on `record.create` names the record created. A parameter of type `record` is a record of a table of the app,
    chosen in the start dialog from what the person starting sees, and in formulas its key; it has no default, so the
    schedule skips such a run. A `document.generate` block with `collect` (`pdf`, `zip`) puts each document in the
    instance's folder and combines the parts of the finished steps before *Done* into one collection file
    (`process_instances.files`, migration 131); it is cleaned up with the jobs. *Why:* The instance is the header of
    the execution (no. 50); its results belong to it and not to a job whose result file goes after 24 hours.
    *Addendum B-223* (07.12.2026, EdElling/SAFT-XT-planung#178): A waiting (preview) or paused instance expires. On
    entering `waiting` or `paused` the runner sets `process_instances.expires_at` (migration 132) from
    `limits.expire_hours` (1–720) or the default in the app settings (24 hours, settings migration 134); existing waiting
    instances got “now + 24 hours” on update. After that it no longer counts as open (`openInstance()`), is shown as
    “Expired” in the lists and is cancelled: by the system task “Cancel expired runs” (`process_expire`, hourly, migration
    133), without cron at the next start, when the instance page opens, or on an attempt to confirm or resume it (refused
    with `processes.expired`). Cancelling writes a log line with its own code (`processes.preview_expired`,
    `processes.paused_expired`) and tells the person who started it, without one (scheduled run for everyone) the
    managers, and if wanted (setting) always the managers too. No reminder before expiry (decided 07.12.2026). *Why:* A
    forgotten preview blocked the run for everyone indefinitely; only the starter and the managers could cancel it. A
    waiting preview has processed nothing yet, so a restart loses nothing; resuming a paused instance after days would
    work with stale versions from the preview. The lock per definition (above) stays; only “open” gets a deadline.
    *Addendum P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): The kind `process` is implemented, at first with the
    blocks `command`, `if`, `wait` (`until`, `for`), `fail` and `end` at any depth and a manual start (no. 86). The
    instance waits with `wake_at`, woken by the task type “Continue processes”; the lock per definition and the
    expiry (B-223) do not apply to processes. `process_waits` and `human_tasks` follow with P3.2 and P3.3.

49. **Stored definitions act with a declared effect and an approval, ad hoc the person acts** (4 December 2026,
    B-142, EdElling/SAFT-XT-planung#146, PROCESSES.md §5.4; implemented from P1a, read sites from P2). Ad hoc (by
    hand, agent proposal) every command checks the person's table permissions and row access. A stored rule or process
    declares its effect (command per table); whoever approves it must hold these permissions, and at run time the
    declaration is checked, not the triggering person. Conditions and selections of stored definitions read without the
    triggering person's row access, but only on the declared tables; these read sites are listed with `scope: system`
    in `read-sites.json` (no. 37). Validation rules of the target table always apply; writes go only to tables of the
    own app. *Why:* with the triggering person's permissions follow-up actions would mostly be useless (sales without
    write permission on deliveries); without any check (`withoutAuthorization()`) every definition would run with
    unlimited permissions. The approval turns the effect into a deliberate, logged decision. *Consequence:* `user()` is
    the triggering person, empty without a person; `has_role()` and `me()` one implementation with Z4 for row access
    and processes. Approvals are checked on changes to roles, permissions and accounts and on every start; an invalid
    one deactivates the definition and pauses running instances until it is approved again.
    *Addendum P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Approval (`ProcessApproval::approve()`) requires
    *Processes: manage* (app permission `processes.manage`, migration 122) and every permission of the declared
    effect; it is checked at **every start** (`problem()`: person active, permissions, effect, data model). An invalid
    approval deactivates the run and notifies the managers. Deviation from no. 49: so far it is checked only at the
    start, not already on changes to roles, permissions and accounts, and an instance already running runs to its end.
    Whoever has *Processes: manage* or the per-definition permission *Start run: <name>* (`processes.run.<key>`, in
    the role form in the app's permission list) may start. Deviations: (2) `user()` and `has_role()` do not yet exist
    in the process context (with Z4 and P2). (5) Reading is declared in the effect as `record.search` per table, also
    for tables in paths and `exists()` of the selection; the validator derives this and requires the declaration. The
    preview shows the person starting only hits they can see under their row access; the others appear as a number,
    are processed and cannot be deselected (decision 06.12.2026). *Why:* The declared effect is the limit of what a
    run may touch, for reading too. Making hits the person cannot see deselectable would mean showing their values;
    hiding them would mean doing something the person does not know about.
    *Addendum P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): A run for everyone also starts by schedule (task
    type `process_start`, origin `schedule`) with the declared effect and without a person; the approval is checked as
    at every start. Deviation from PROCESSES.md §8.5: by schedule the preview does not become a `human` step “Approve”
    (that comes with P3); `schedule.preview` decides instead: `wait` (default) holds the instance and tells the
    management, `skip` runs through without confirmation. Whoever may control the instance may confirm. *Why:* Without
    `human` there is no other waiting point; the instance already is the place where confirming happens.
    *Addendum P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): `document.generate` renders with the declared effect
    without a person and without row access (`RecordContext` in system mode); approval therefore requires *Documents:
    generate* and the read permission on every table the template can reach (`TemplateFields::reachable()`). The
    collection file may be downloaded by whoever manages the app's runs, and by the person who started only if no hit
    was hidden from them (policy `download`). *Why:* The documents contain what the effect may read; giving the file
    to a person from whom hits were hidden would show them their values.
    *Addendum B-223* (07.12.2026, EdElling/SAFT-XT-planung#178): With `schedule.preview: wait` the same waiting time
    applies (no. 48); the notification “waiting for confirmation” gives the date on which the instance expires, and the
    same people are told when it expires. The next date cancels an expired instance itself and starts again; if the
    waiting time is longer than the interval between dates, it skips the start while the instance is still waiting.
    *Why:* Without a deadline an unconfirmed scheduled run blocked all following dates.
    *Addendum B-225* (12.12.2026, EdElling/SAFT-XT-planung#180): The deviation from P1a.2 is fixed. Approvals are
    checked right after changes to roles, permissions, accounts, apps and the data model, open instances are paused
    until approved again, and the ProcessRunner checks before every piece (no. 83).
    *Addendum P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): A process for everyone acts like a run with the
    declared effect. After a wait point the piece runs **without a person**, whoever woke it (task, page without
    cron, “Continue now”); the activity log then has no `causer` (no. 86 item 5). For ad hoc instances question 34
    stays open until P6a.2.

50. **The instance is the header per run ID; one undo work for all** (4 December 2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §7.6; implemented in P1b). Every instance carries the run ID `run`
    (`process:<uuid>`, `assistant:<uuid>`) and is the header for log and undo across several tables: old values from
    the activity log as in bulk edits (no. 28), created records to the recycle bin, attached files detached, generated
    documents and assigned numbers (no. 26) stay with a notice, commands without undo are reported. `bulk_changes`
    stays the header of bulk edits (no. 28, 29); the undo work is shared. *Why:* no. 29 assigned the general header per
    run ID to the run log of B-142; a separate table next to the instance would be a second truth about the same
    execution.
    *Addendum P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): The undo is one shared **work** `UndoWork` with the
    sources `BulkUndo` and `ProcessUndo` (`UndoSource`, `UndoLog`), not an instance of its own: the run's instance
    carries the result (`undone_at`, `undone_by`, `undo_result`, status `undone`, migration 129) and can be undone again
    if records stayed. The undo acts like the run (declared effect or the owner). Supplement to P1a.2: the instance's
    protocol shows each line in plain text from the summary (`ProcessSummary::stepTexts()`, `ProcessStepsTable`); code
    and field stay stored, never values. *Why:* An undo instance would need a definition and version that do not exist;
    the work already has progress, cancelling and restart.
    *Addendum P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): Created documents stay where they are (collection
    file, download), with a note; one filed in a record is detached because filing is a change of the file field with
    the run's ID. The undo orders the records by their earliest step so that children created with
    `record.create_each` go back before their master record. `UndoLog` skips computed fields – for bulk edits too –
    because they change with every change of a child and would otherwise leave every master record standing as
    “changed since”.
    *Addendum P6a.1a* (8 December 2026, EdElling/SAFT-XT-planung#196): For assistant runs (no. 65) the run ID
    `assistant:<uuid>` is that of the first run of a sequence; every next step (stage B, no. 51) writes under it.
    `ProcessUndo` undoes all members together on the first run (`ProcessInstance::chainIds()`); a later member has no
    undo of its own. *Why:* Undoing one member alone would leave following steps that build on its values; the header
    per run ID is exactly the bracket for that.

    *Addendum (15 December 2026, B-284, EdElling/SAFT-XT-planung#278):* fields renamed since the run go back under
    their current name; what no longer exists or is inactive is named by the confirmation, the message and
    `undo_result.lost_fields`. The records of a deleted table count as "no longer exists" (no. 102).
    *Addendum (31 December 2026, B-275/E1, EdElling/SAFT-XT-planung#260):* if the instance has lost its definition because someone deleted
    it, no declared effect applies any more: undoing a personal run keeps to the row access of the person even then.
    Before, it reset records the person may no longer see.

51. **One assistant, two modes: data and design; personal objects belong to the person** (4 December 2026, B-051,
    B-142, AI_AGENTS.md §13, PROCESSES.md §5.4 and §11; implemented from P6). The AI agent has **one runtime**
    (provider contract, tool loop, session with turns as work, budget, audit, validator, proposal as data) and one
    name in the interface, “Assistant”, with a visible mode. The **data** mode works on records of an existing app and
    on the person's **personal objects**: own report (also on the dashboard), own run or process with a schedule, own
    notification. The **design** mode works on what takes effect for everyone: tables, fields, roles with row access,
    menus, shared reports, document templates, stored rules, runs and processes with a declared effect (no. 49); it
    writes no records and works at data level 0. The boundary is therefore not content versus structure but “takes
    effect for me” versus “takes effect for everyone”. Each app has two permissions, granted through roles
    (*Assistant: work with data*, *Assistant: design the app*); the permission decides whether a mode is available, the
    **place** decides which one applies (business application, or table designer, role form, editors, “Automation”,
    app designer). A session has exactly one mode; its tools are strictly separated, commands of effect class
    `structure` do not exist in data mode, not even for people who could run them by hand. A **personal definition**
    is the third case next to no. 49: stored, with an owner (like `reports.owner_id`), it runs **as its owner** with
    the owner's table and row permissions at run time (`scope: person`), also on a schedule, without a declared
    effect; the mandatory limits of an agent proposal apply to every run, messages to the outside only up to a limit
    per app (default 0), `user()` is the owner, and it rests while the account is deactivated. “Provide for everyone”
    is a **request** that the app's administration reviews and approves in design mode. Rules come out of data mode
    only as a request; the exception is the **personal notification** (event, condition, “notify me”), which changes
    no data and only reports what the owner may see under row access. Model and provider are chosen along a chain, the
    most specific setting wins: tool or assistant → mode → app (later) → installation; the maximum data level follows
    the chosen provider. A proposal is built as a **draft in steps** that SAFT keeps in the session and validates
    after every step. Execution follows a complete approval (level A) or goes step by step with an approval per
    writing step (level B); an approved frame within which the agent works on its own (level C) is deferred. The
    existing assistants (tables, reports, document templates, app designer, help) stay as forms with their own
    permissions and additionally become tools of design mode with their stage; the app designer becomes its top level
    and works through the areas of an app one after another (APPS.md §7.1). *Why:* the two activities differ in
    subject, write path, actor, approval and undo (data through the run ID, no. 50; structure mostly not). A single
    agent would have a large tool list with a lower hit rate, and a user session could propose structural changes
    through a misunderstanding or injected text. Without the personal definition, “let routine tasks run
    automatically” would stay with the administration; with a declared effect in users' hands, saving would be a
    privilege escalation. A rule takes effect on every save by every person; a “personal” rule would be design for
    everyone or table behaviour that differs per person. Lean models have proved themselves for individual assistants
    but not for the app designer; the choice therefore belongs to the tool, not the installation. The draft in steps
    needs no overall schema as a grammar and gives the model verifiable feedback per building block. *Consequence:*
    the tool registry filters by mode, then by permission, data level and capability profile; the `ProcessValidator`
    rejects `structure` commands in proposals of data mode; an architecture test ensures that this mode never reaches
    the actor “declared effect”. The task type “start process” starts personal definitions as work of the owner
    (no. 19); `TaskType` stays without a person. `process_definitions` gets owner and “shared” following the pattern
    of reports. Whoever has no mode of the agent works with the forms as today. A “system” mode (users, roles,
    backup) stays deferred; personal document templates are a separate topic (B-212, EdElling/SAFT-XT-planung#162).
    *Addendum A1a* (6 December 2026, EdElling/SAFT-XT-planung#189): Data mode is built. The permission `assistant.data`
    (*Assistant: work with data*) applies per app (prefix `assistant.` in `PermissionScopes::APP`, area “Assistant” in
    the role form, migration 126); `assistant.design` follows with design mode. Sessions (`assistant_sessions`,
    `assistant_messages`) belong to person and app; another mode or another app does not open them
    (`app-scoped-models.json`, stage `person`). The chat is a second tab in the window behind **?** next to the help and
    so takes up the side panel from B-211 (EdElling/SAFT-XT-planung#161); the assistants of the three forms follow in
    v0.16.0. Besides the permission, the AI main switch applies. Deviation: old sessions are not deleted by a task of
    their own but by the system task of the help conversations with the same period (renamed “Clean up help
    conversations and assistant sessions”).
    *Addendum P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): Personal runs are implemented, still without the
    assistant: permission `processes.own` (*Processes: own automations*, migration 130), `PersonalProcesses` (create,
    save, copy), checker in mode `personal` (limit `max_records` required, `notify` only to `starter`, no effect), runner
    and undo with `CommandContext::forPersonal()`, schedule via `ProcessSchedule` (action “Schedule” of the owner
    without `tasks.*`; paused when switched off, deleted with the run). Deviations: (1) Saving a transient definition as
    a personal one (“save for me”) follows only with the assistant (P6a.1); the saving path `PersonalProcesses` exists.
    (2) There are no notifications to the outside yet; `notify` goes only to the person who started the run.
    (3) Decision 5 (07.12.2026): whoever manages the app's runs sees personal runs (JSON, instances, protocol), may
    cancel, switch off and copy them, and the owner is told (`ProcessNotices`); only the owner may change, start,
    confirm and undo. If the owner's account is deactivated or the permission is missing, a scheduled start is skipped
    with a reason. *Why:* Support and an emergency stop need sight and switching off; changing would mean acting in the
    owner's name.
    *Addendum P6a.1a* (8 December 2026, EdElling/SAFT-XT-planung#196): The data mode proposes runs (no. 65). The
    **draft in steps** lives in `assistant_sessions.draft` (selection and a `foreach` with the steps per hit), set via
    the tools `draft_select`, `draft_step` and `draft_check` and proposed with `propose_process`; after each step the
    checker answers with path and code. Built are stage A (plan, approve once) and stage B (`after`: next step after a
    finished run of the same session, with its own approval, only after the previous one has ended); stage C stays
    deferred. The `ProcessValidator` checks in proposal mode as for personal runs (no effect, `notify` only to the
    person) and additionally requires `select` first, without `schedule`, `params`, `effect`, `limits` and `preview`.
    Only `assistant.data` is needed; `processes.own` is only needed for saving. Deviations: (1) “Save for me”, request
    and selection card follow with P6a.1b (EdElling/SAFT-XT-planung#197); saving a finished run as a run is B-228
    (#199, later). (2) Notifications to the outside do not exist in proposals; the limit for them (PROCESSES.md §11)
    is dropped until then. (3) The assistant may only pause (`process_pause`); resuming, cancelling and undoing are done
    by the person on the instance page.
    *Addendum P6a.1b* (8 December 2026, EdElling/SAFT-XT-planung#197): **Save for me** is a button of the person on
    the page of one of their own assistant runs, not a tool of the model and not on the card in the chat (user
    decision 8 December 2026). `PersonalProcesses::fromInstance()` turns the definition of the instance into a
    personal run: name and description from the dialog, limit `max_records` required (default: the approved or
    proposed one), optionally a `preview` block after the selection, parameters “Record” required without a default
    (the start dialog asks for them), origin in `source_instance_id` and in the change log (`saved_from`). A replaced
    proposal cannot be saved, from a sequence only the one step; *Own automations* is required. From the personal run
    the owner makes the **request for everyone** (no. 66), optionally right when saving. B-228
    (EdElling/SAFT-XT-planung#199) has thereby been absorbed into #197; suggesting parameters when saving remains open
    (#199, later).
    *Addendum B-211* (8 December 2026, EdElling/SAFT-XT-planung#161): The assistants of the three forms now talk in the
    docked panel next to the editor; their conversation is a session in mode `design` (no. 67).
    *Addendum B-228* (9 December 2026, EdElling/SAFT-XT-planung#199): On **saving, SAFT suggests fixed values as
    parameters**, without AI, from the definition (`ParamSuggestions`). Candidates are comparisons of exactly one field
    (also across a relation or inside a function such as `coalesce(mahnstufe, 0)`) with a fixed value in the selection
    and in conditions of `if`, and values of `record.create`/`record.update` consisting of a literal only; the type
    follows the field (date, number, yes/no, text for text and choice fields). Never: keys, `id`, relations, user and
    file fields, literals inside calculations, placeholders, the conditions of `record.update_where` and
    `record.create_each`. The same field with the same value becomes one parameter. A **fixed date becomes relative**
    to the start of the instance (`started_at`, no. 48), against which the proposal's `today()` was measured too:
    `'2026-11-09'` with a start on 9 December 2026 becomes the default `add_days(today(), -30)`; only fixed dates are
    preselected. The person chooses in the dialog and gives label and default (a formula without fields, checked
    before saving); SAFT inserts `param(name)` in place and leaves the rest of the formula as it is. Chosen parameters
    are required except yes/no and carry their default, which a schedule uses. A **“record” parameter gets no default**
    from the conversation, since the definition would otherwise contain a key (no. 53); such a run still does not start
    on a schedule, and the dialog says so. A request (no. 66) takes the parameters along with the version. *Why:* A
    saved run with a fixed cut-off date is wrong at its next start, and values such as an amount or a status could
    only be changed in the JSON. Without AI it works at every data level, is testable and needs no conversation;
    everything needed is in the definition. A choice list for parameters of choice fields is B-236
    (EdElling/SAFT-XT-planung#210). *Consequence:* `PersonalProcesses::fromInstance(…, $params)`, `saved_from` names
    the parameters. No migration, no format change, plugin API unchanged at 1.19.
    *Addendum B-233* (9 December 2026, EdElling/SAFT-XT-planung#204): The **design** mode has its first assistant with
    tools, the assistant for runs on the pages of a run (no. 69). It designs the run in the editor; a personal run
    stays personal with its limit, a run for everyone needs approval like any other.
    *Addendum P6b.1a* (10 December 2026, EdElling/SAFT-XT-planung#208): The top level of design mode is built, the
    page **Design app** with the step data model (no. 70); it replaces the app designer “Design with AI”. The
    permission `assistant.design` (*AI assistant: design the app*) applies per app (migration 139); a new app still
    needs `apps.design`. The app's business concept is a knowledge source of every step of design mode and of the
    report assistant. Deviation: the app designer does not work on the areas of an app through the forms of the other
    assistants as tools, but has its own tools per step (`model_*`).

52. **One selection language: the formula condition, pre-filter in the database, post-filter in PHP** (4 December
    2026, B-142, PROCESSES.md question 22, FORMULA_SPEC §16; implemented in P1a). Wherever a **set** of records is
    determined (`select` in runs and processes, the commands `record.count`, `record.search`, `record.update_where`,
    deep links), the condition is a formula in the new context “selection”. Counting, preview, execution and deep
    link take the same condition; the agent does not count through a `ReportDefinition`. The condition is split at its
    top-level `and` terms: translatable terms go into the query through the query builder (pre-filter), the
    `Evaluator` computes the others on the pre-filtered set (post-filter). PHP stays the reference (no. 14); the
    pre-filter must never exclude a record that PHP would match, and a conformance test checks on all three databases
    that the mixed path yields the same as pure PHP. Every selection has a **class** that validator and interface
    show: *fully translatable* (count in one query, deep link into the filtered data view), *mixed* (“at most n”
    immediately, exact as work) or *PHP only* (as work); for the last two the deep link shows the frozen hit list of
    the instance. Translatable is the subset of row access (no. 38) plus: constant parts are computed beforehand
    (`param()`, `today()`, `now()`, `add_days()` on constants, `@name.field`), calculated fields count as columns,
    field against field for number and date. Arithmetic, `if`, aggregates with a comparison, text and plugin
    functions stay post-filter. **Text** is compared without distinguishing upper and lower case in all condition
    contexts (row access, selection, rule, process), otherwise exactly (no. 41); calculated fields, bulk edits and
    reports stay exact. When a person acts (ad hoc, personal definition, no. 51), paths and `exists` of the condition
    are filtered by that person's row access as well; for definitions for everyone `scope: system` applies on the
    declared tables (no. 49). Aggregates in the post-filter are blocked for persons until B-210
    (EdElling/SAFT-XT-planung#160) solves the same for bulk edits. The **deep link** is a temporary filter
    “selection” of the data view following the pattern of `BulkChangeFilter` (`?bulk=`), with the condition in words;
    the condition is not translated into the Filament state per field. Conditions on **one** record (`if`, `wait
    when`, rules) are still computed by the `Evaluator`. *Why:* there were four representations of a selection
    (formula, row access tree, report filters, data view filters) with different meanings: `<>` with an empty side is
    false in the formula, the report filter “not equal” includes empty values; text equality was exact, case
    insensitive or by collation. “The agent counts 27” and “the preview shows 27” must be the same. PHP only would be
    a full scan and would allow neither counting in a conversation nor deep links; the whole language to SQL would
    need raw SQL per dialect for comparisons, `if` and rounding, and plugin functions could never work; report filters
    know neither `or` nor `exists`. Without row access in paths, counts would allow conclusions about records that
    are not visible. With one text rule, `select` and `if` judge alike within one process. *Consequence:*
    FORMULA_SPEC gets the context “selection” with a matrix column and conformance cases before anything is built;
    the translator grows out of the `RowFilterCompiler`, whose `row` cases keep passing, with an immediate feature
    run on three databases. The validator names the term that cannot be translated and, where possible, the rewrite
    (`faellig_am < add_days(param(stichtag), -30)` instead of `days_between(…) > 30`; a calculated field instead of an
    aggregate). New read sites with `scope: person` or `system`. Report filters stay as they are. The filter
    definition from AI_AGENTS.md V5 is dropped; an “advanced filter” for users on the same filter is a separate topic
    (B-213, EdElling/SAFT-XT-planung#163).
    *Addendum P1a.1* (6 December 2026, EdElling/SAFT-XT-planung#175): selection built as planned (`SelectionAnalyzer`,
    `SelectionQuery`, `SelectionFilter` under `app/DynamicData/Selection`, mode “selection” in `RowFilterAnalyzer` and
    `RowFilterCompiler`), with five deviations. (1) `isblank()`, `exists()`, `user()` and paths over more than one
    step exist **only in the pre-filter**; if one of them is in a term that PHP computes, the selection is invalid.
    The `Evaluator` does not learn them: `user()` could not work in PHP anyway, because user fields are blocked in
    formulas; the `row` cases remain the reference for these building blocks. (2) Values of a **choice field** are
    compared without case and set to the stored spelling (`status = 'OFFEN'` filters `offen`); otherwise such a
    condition would fall into the post-filter and the deep link would not work. Row access keeps the exact value.
    (3) The **deep link** carries the formula in the address (`?where=<formula>`, `DynamicDataPage::urlFor(…,
    where:)`), without a migration. It only opens *fully translatable* selections; for the others the page reports
    term and reason and shows the saved state until there are frozen hit lists of the instance (P1a.2). (4)
    **Counting** with a post-filter is exact immediately as long as the pre-filter yields at most `APP_DATA_BULK_MAX`
    records, above that “at most n”. (5) `param()` and `@name.field` come with runs (P1a.2). Terms with arithmetic
    name arithmetic as the reason (previously, misleadingly, the type of the field on the other side, in row access as
    well).
    *Addendum P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): `param()` and `@name.field` are fixed parts and go
    into the pre-filter. `select` freezes the hits with their version in the instance (counted exactly, also with a
    post-filter; the run rejects more than `APP_DATA_BULK_MAX`). The jump link for frozen hits is `?process=<uuid>`
    (`ProcessHitsFilter`, `DynamicDataPage::urlFor(…, process:)`), a temporary filter like `?bulk=`, with the person's
    row access. Deviation (11): A card with an instance always leads to the frozen list, even for a fully translatable
    selection, because after processing the condition would hit other records (for the dunning run, no longer the
    invoices just reminded). New fields without a value are compared as empty, as in any formula (`isblank(field) or
    …`). The music school demo shows this with its dunning run (app 1.10, `MusikschuleDemoSeeder::dunningRun()`).
    *Addendum B-226* (6 December 2026, EdElling/SAFT-XT-planung#190): Negation only as `notexists(child, condition[,
    relation])` (`whereNotExists`, otherwise like `exists()`), no general `not()`: in SQL `NOT (amount > 5)` would drop
    records with an empty amount, while by the empty rule it is true; a `not()` would need an empty-safe translation of
    every comparison and a PHP side for the post-filter. `isblank(file_field)` means “no file attached” (`whereNull`;
    empty file fields are stored as `NULL`, as in the filter “Without files”); any other use of a file field is an
    error, also in the post-filter (code `FormulaException::FINAL`). Both only in a selection, not in row access:
    visibility by the absence of files or child records is not required. The data assistant knows both; the message for
    `count(child)` names `exists`/`notexists` as the way out.

53. **One result, centrally derived views; the card is a reference** (4 December 2026, B-142, B-051, PROCESSES.md
    §5.1 and questions 23, 24, AI_AGENTS.md §5.2; contract from P1a, projector and cards in the chat from P6a). A
    command (no. 47) returns **one** complete result according to its output schema and never filters itself. From
    it SAFT derives the views in one place: **process** (everything, for variables and the next step), **model**
    (only properties up to the maximum data level), **person** (a card) and **log** (counts, codes, references, no
    values; `process_steps` and session). The **data level is stated per property in the output schema**; a central
    projector produces the model view. A property without a level counts as level 3, a test requires the level for
    every command; record keys are level 3. The data level of a command is the lowest level from which it gives the
    model anything at all. A **card** consists of kind, title and a **reference** (selection per no. 52, record,
    instance, report definition, file of a work item); SAFT resolves it when displaying, with the person's current
    permissions and row access, and runs actions on the card (open in the data view, export, save as report) with the
    person's permissions. The card kinds are a **closed set**, rendered by SAFT: number, hit list, record, choice,
    preview before → after, report, file, instructions with links, instance, error; the model never writes HTML,
    plugin commands use these kinds. The same cards show the preview of a run and the instance page. In the chat
    every tool result gets an **ID**; the model refers to it in its answer, SAFT inserts the card, an unknown ID is
    dropped (like `HelpAssistant::checkLinks()`), intermediate steps stay in the step display. When the person picks a
    record on a choice card, the model only learns that a choice was made and gets an **opaque reference** that it
    puts into the definition as a parameter of kind “record”; SAFT binds it to the key on approval. **Errors** follow
    the same contract: the person sees the messages per hit, the model the code of the `BusinessRuleException`, field
    name and count. Towards the outside, **MCP counts as a model channel** (projector with data level), **REST as the
    person's program** (full output with the person's permissions). *Why:* “only the person sees the hits” was a
    principle without a contract. One level per command is too coarse: `record.search` returns count and rows; at
    level 1 the command would not exist for the model at all, although the person should see the list. If every
    command filters itself, a new or a plugin command will forget it; level 3 without a stated level makes forgetting
    harmless. A copy of the hits in the history would later show deleted or no longer permitted records and would
    need a retention period already at level 1. Free rendering by the model would mean the data has to pass through
    the model. With the opaque reference, “the definition contains no keys” stays true and “Müller's invoice” still
    works at level 1; with error codes the agent can repair a failed proposal. *Consequence:* `CommandResult` carries
    the output per schema and the description of the card; `outputSchema()` states the level per property. Session
    and step log contain no record values up to level 2; the retention period for sessions concerns level 3 only. An
    old chat shows today's state in cards; numbers stay those of the time. The threshold for small counts
    (AI_AGENTS.md question 1) has its one place in the projector. Custom card kinds for plugins and “writing only
    through a proposal” for external agents (PROCESSES.md question 30) stay open until P7.
    *Addendum (4 December 2026):* the closed set of card kinds includes the **change plan** for structural changes
    in design mode (safe, delicate, destructive, no. 6), not only “before → after” for records. The runtime from A1
    carries both modes; the requirements of design mode are listed in AI_AGENTS.md §13.8.
    *Addendum P1a.1* (6 December 2026, EdElling/SAFT-XT-planung#175, part 2): the output schema names the level under
    `x-data-level` on **every** property, including `items` and `additionalProperties`; `dataLevel()` is the smallest
    level in it, and `CommandOutputSchemaTest` checks both for every registered command (so instead of “no level means
    level 3” at run time, no property is without a level at build time). `CommandResult` carries output and card; the
    card (`Card`, `CardKind` with the whole closed set) is a value object without UI, `Card::url()` resolves the
    reference with the current permissions: jump link `?where=` only for a fully translatable selection, otherwise
    `null` until the frozen hit list (P1a.2). `record.search` and `record.count` return the card hit list, `record.get`
    the card record, `record.statistics` none. Projector and threshold for small counts come with A1 and B-215 as
    planned (decided in no. 61, implemented with A1 part 2).
    *Addendum P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Cards `Card::preview()` and `Card::instance()`;
    `Card::url()` leads to the instance page or, with a selection, to `?process=` (no. 52, deviation 11). The
    **protocol** view is `process_steps`: per hit and block command, state, duration and on errors code and field,
    **never values** (decision 06.12.2026); `ProcessStepMessage` derives the person's message from the code. The
    **summary** of a run in sentences (`ProcessSummary`) is another view of the same definition: description first,
    selection “by a condition” with the exact condition collapsed, fixed values and parameters with their label; the
    start dialog shows the same sentences. Conditions fully in words are B-222 (EdElling/SAFT-XT-planung#177).
    Deviation (8): In part 1 `ProcessDefinition` was in `app-scoped-models.json` with a test method; since part 2
    `ProcessDefinitionBoundaryTest` checks it through the resource (no. 60).
    *Addendum A1a* (6 December 2026, EdElling/SAFT-XT-planung#189): The projector is not built yet. The tools of the
    first stage (`schema`, `pages`, `validate`, `ask_user`) are not commands of the catalogue but views for the model on
    the data model, the menu and the check result; they return no record values and therefore stay outside the
    `ApiManifest`. So far the only form of reference in the answer is the page link `[text](page:KEY)`: `KEY` is the
    short key of a menu entry of the person (`PersonMenu::key`), `DataAssistant::html()` inserts path and label, unknown
    keys and links to the outside become text. Cards via identifiers, jump links and the threshold from no. 61 come with
    A1b.
    *Addendum A1b* (6 December 2026, EdElling/SAFT-XT-planung#191): The projector is `App\Commands\ModelView` and
    applies to every tool that calls a command of the catalogue (`CommandTool`; today `record_count` and
    `record_statistics`, with `_` because the provider allows no dots in tool names). Properties without a schema are
    dropped. **Cards via identifiers:** SAFT gives every tool result with a card an identifier (`c1`, `c2`, … per
    session), writes it at the front of the result for the model and keeps the card with the exact number in the
    metadata of the result block, which never go to the provider. The model puts `[[card:c1]]` into the answer;
    `DataAssistant::html()` shows the card with `Card::url()` and the permissions at the time of display, an unknown
    identifier is dropped. The jump link `?where=` exists only for a fully translatable selection, otherwise the card
    shows a note without a link; `Card::url()` resolves `?process=` since P1a.2, cards from runs appear in the
    assistant only once it proposes runs (P6a). The assistant does not offer `record.search` and `record.get` to the
    model yet; their rows are level 3.
    *Addendum P6a.1a* (8 December 2026, EdElling/SAFT-XT-planung#196): Cards of the kind **instance** now appear in the
    chat: `propose_process` and `process_status` return a card that SAFT shows with today's state as a badge and the
    link “Review and approve” or “Open run”. The model addresses a run only by the identifier of its card
    (`RunReference` resolves `c1`, `c2`, … within the session), never by the UUID – the opaque reference of this
    decision. Errors from the trial run and `process.status` reach the model as code, field and count (PROCESSES.md
    question 24); only the person sees the message per hit, because it can contain values. Counts pass through the
    projector with the threshold (nos. 61, 62). If a turn ends at a limit, its cards are shown below the message
    (addendum to no. 57).
    *Addendum P6a.1b* (8 December 2026, EdElling/SAFT-XT-planung#197): New card kind **selection**
    (`Card::selection()`) from the tool `choose_record` (table, condition, question; level 1, the model only learns
    the count through the projector). The tool ends the turn like a follow-up question (`AgentLoop::ENDS_TURN`). The
    card shows at most 20 hits (`RecordChoices::LIMIT`) with the same label as the selection “Record” in the start
    dialog, read with the person's permissions at display time; a choice is only possible on the card the last turn
    ended with, and only for a hit the card shows now. The choice becomes a message of the person with the opaque
    reference **`rN`** (`RecordReference`, sequential per session); table and key are kept in `TextBlock::$meta`,
    which never goes to the provider. **Flowing back as a parameter:** `draft_select` sets a reference as a parameter
    of the type `record` (`params: [{name, label, ref}]`, at most three), and the condition compares a link field with
    `param(name)`. The definition contains no key; the binding parameter → reference is kept in the draft and bound
    when proposing (addendum to no. 65). Deviation: the parameter only compares links (no. 63); the selection language
    has no “exactly this one record” (comparison with `id`).
    *Addendum B-227* (9 December 2026, EdElling/SAFT-XT-planung#198): `record.statistics` now returns a **hits** card
    (title “Figures in …”, jump link as for `record.count`). Besides the number, a card can carry **exact figures**
    (`ToolOutcome::$figures`: label, value, decimals; stored in the session history like the number);
    `record_statistics` shows the count and, per number field, total and average. Like the number, the figures never
    go to the model.
    *Addendum P6b.1a* (10 December 2026, EdElling/SAFT-XT-planung#208): The **change plan** card
    (`CardKind::ChangePlan`) comes from `propose_model` (no. 70). Below the proposal SAFT shows what will be created
    (“2 tables, 5 fields”); for an existing app the page shows the planned steps, which may only add.

54. **The model translates, SAFT executes; what is approved is a frozen object** (4 December 2026, B-051,
    AI_AGENTS.md §5.1 and §9 proposals 1 and 5; already true for the existing assistants, for the agent from A1).
    Language models produce **definitions in SAFT's closed languages**: formula, selection (no. 52), process
    definition (no. 48), structure and report definition (`saft-schema/1`, `saft-app/1`, `ReportDefinition`, document
    template). SAFT validates every definition completely against the data model, resolves it with the actor's
    permissions and executes it through the existing paths (no. 11, `DynamicSchemaService`). Nothing is executed
    because the model says so: the agent calls reading commands directly, everything that changes something comes
    only from a validated definition (no. 47). What the person approves is a **frozen object** with definition,
    limits and validation result: in data mode the instance in state `proposed` (no. 50), in design mode the proposal
    in the form or the change plan (no. 6). Nothing is ever executed from the conversation history; every change is a
    new proposal with a new approval. *Why:* a closed, verifiable language replaces trust in a model's output; for the
    same reason the report assistant produces no SQL. “Propose first, then act” becomes a property of the
    architecture, not of the prompt. Audit, undo, approval by third parties and external agents need an object that
    no longer changes after approval. *Consequence:* what the languages cannot express does not come into being in a
    conversation but as a command of the core or of a plugin (PROCESSES.md question 43). No tool accepts SQL, Eloquent
    calls or code.
    *Addendum P6a.1a* (8 December 2026, EdElling/SAFT-XT-planung#196): The frozen object in the data mode is the
    instance in the state `proposed` (no. 65) with definition, frozen hits, limit and check result including the trial
    run. A correction in the conversation is a new proposal; the open one of the same session becomes `replaced`. The
    person confirms sensitive commands (`record.delete`, `record.update_where`) step by step, `max_records` is
    mandatory. Deviation: the method of the proposal contract is called `ProposalType::propose()` instead of `apply()`.
    It only creates the frozen object and returns the card; applying happens only with the person's approval
    (`ProcessService::approve()`). *Why:* `apply()` suggested that the proposal type executes something – exactly what
    this decision rules out.
    *Addendum P6b.1a* (10 December 2026, EdElling/SAFT-XT-planung#208): The frozen object of the data model step is
    the **proposal in the session** (`AppModelProposal`): draft, hash and the signature of the change plan (kind,
    action, label per step). It is applied only while the hash matches the draft; when extending, the plan is
    computed again before applying and compared with the signature, and a difference (“stale”) aborts. The person
    applies it with **Create app** or **Apply additions** as a job (no. 70).

55. **Data levels: what a model may see** (4 December 2026, B-051, AI_AGENTS.md §5.2 and §9 proposal 2; implemented
    from P1a.1 in the output schema, from A1 in the projector). Four levels: **0** metadata (schema, rules,
    permissions, menu, manuals, definitions), **1** plus statistics (counts, fill rates, value ranges, distributions,
    result of a preview as numbers), **2** plus choice values and sample formats, **3** records and files. The
    default is level 1; level 2 is the existing setting “transmit values of choice fields” (`ai_send_choices`);
    level 3 is off by default. The **maximum level belongs to the provider entry**, capped by an upper limit per
    installation; per app it later follows the chain from no. 51. By default level 3 exists only for a provider
    marked as local; a super admin can explicitly enable it for a cloud provider, with a notice naming provider and
    region (`ai_inference_geo`) and with a retention period for sessions. The level is enforced in one place: per
    property in a command's output schema and in the projector (no. 53); a command above the maximum level does not
    exist for the model. Design mode works at level 0 (no. 51). *Why:* the promise “never records to the model” stays
    the default without ruling out level 3 for a local model; one tool layer with levels instead of two architectures
    “with” and “without” data. On the provider rather than the installation because data mode with a local model at
    level 3 and design mode in the cloud at level 0 should be possible side by side. Enabling instead of forbidding
    because some organisations have a contractually secured cloud provider; the decision should then be deliberate
    and visible. *Consequence:* up to level 2 sessions contain no record values (no. 53); prompt caching works fully,
    the surface for injected text stays small. Fuzzy search in free text, explaining a record and reading documents
    need level 3. The threshold for small counts at level 1 needs a “personal data” marker (B-215,
    EdElling/SAFT-XT-planung#165; decided in no. 61). New settings go into the table of the sysadmin guide.
    *Addendum A1b* (6 December 2026, EdElling/SAFT-XT-planung#191): Until the maximum level per provider entry (B-052)
    the maximum level of data mode is 1, with `ai_send_choices` 2 (`DataProfile`). At level 0 `record.statistics`
    returns only the tables; `min`/`max` are field values (`x-field-value`), distributions level 2. The threshold is the
    setting `ai_personal_threshold` (default 5) under the AI settings, in the database like all settings of the
    assistants; per no. 62 the marker is per table.

56. **The assistant acts as the person; the command checks permissions** (4 December 2026, B-051, AI_AGENTS.md §9
    proposal 3; implemented from A1). Every command the assistant calls runs as the operating person in their app,
    with their table and row permissions (nos. 37, 39) and with the simulated roles under “view as role”. The model
    has no permissions of its own; no prompt changes what is allowed. The check happens in the command
    (`authorize()`, no. 47), never in the tool loop and never through an instruction to the model.
    `withoutAuthorization()` and `withoutRowAccess()` are forbidden under `app/Ai` (architecture test). There is no
    special rule for the **super admin**: the assistant acts as the person, so for a super admin with all
    permissions, as by hand; whoever does not want that works under “view as role”. *Why:* permissions must not
    depend on how a prompt is worded. A separate rule for super admins would be a second place that recognises the
    role (no. 9) and a deviation from “acts as the person” that would have to be justified anew at every read site.
    *Consequence:* the read sites of the commands called by the assistant are listed with `scope: person` in
    `read-sites.json` (no. 24). The actor “declared effect” (no. 49) is closed to data mode (no. 51). Every call is
    recorded in the session log with person, command and a short form of the result.
    *Addendum A1a* (6 December 2026, EdElling/SAFT-XT-planung#189): The tools read with the permissions of the person,
    also in role simulation: tables through `DataAccess::current` and `PersonSchema`, the menu through `PersonMenu`
    (both extracted from the help assistant and still used there); a table without read permission is `unknown_table`
    for the model. `ArchitectureTest::test_the_assistant_never_bypasses_permissions` forbids switching off permissions
    or row permissions under `app/Ai`. The session log is the blocks in `assistant_messages` (tool call and result); the
    interface shows the steps from them. A1a adds no read sites through `DynamicRecord`.

57. **SAFT drives the tool loop; the provider sits behind a neutral contract** (4 December 2026, B-051,
    AI_AGENTS.md §5.6, §7, V1 and part of §9 proposal 9; implemented from A1). The loop “model → tools → model” runs
    in SAFT (`app/Ai`), not at the provider: between the calls permissions are checked (no. 56), limits are counted
    (turns, tool calls, tokens) and results are projected (no. 53). A hosted agent service of a provider that
    executes tools itself is not used. The provider is an implementation of the contract `AgentClient` with a
    **provider-neutral message model**: blocks for text, tool call, tool result, document and image are part of it
    from the start, even if the first implementation does not use the last two. Every turn is work (no. 19,
    `LongSteps`); the session waits, not the work. *Why:* permissions, transaction, log, data level and approval live
    in SAFT; whoever does not drive the loop cannot enforce them. Installations run through different access paths
    (direct, Bedrock, Vertex) and later locally; a provider's service would tie all of them to it. Document and image
    blocks in the contract cost nothing now and save the rebuild for level 3 later (no. 55). *Consequence:* a second
    driver for local models (OpenAI-compatible), a capability profile per model and a suitability test are thereby
    possible but not yet decided; they belong to B-052 (EdElling/SAFT-XT-planung#48). Local processing of documents
    (AI_AGENTS.md §9 proposal 8) also stays open. The loop must cope with a text answer instead of a tool call; the
    input of every tool call is validated against the schema before the command runs.
    *Addendum A1a* (6 December 2026, EdElling/SAFT-XT-planung#189): Built as described in `App\Ai\Agent`: blocks,
    `AgentMessage`, `AgentReply`, contract `AgentClient` with `AnthropicAgentClient` (direct, Bedrock, Vertex). A turn
    is the work `AssistantTurnWork` (`assistant_turn`); every step is one model call with the tools after it
    (`AgentLoop::step`). Limits in `config/ai.php` under `agent`: at most 8 model calls and 20 tool calls per turn, the
    last 10 questions as history; no `.env` variable. The `SchemaValidator` checks the input; errors go to the model as
    a tool result with a code (`invalid_input`, `unknown_tool`, `forbidden`, the code of the `BusinessRuleException`). A
    text answer ends the turn, as does `ask_user` with a question; refusal, a truncated answer and provider errors
    become an error message in the session that does not go into the history. The daily limit counts a turn as one
    request; a token budget per session and a model per tool follow with A1b.
    *Addendum A1b* (6 December 2026, EdElling/SAFT-XT-planung#191): **Token budget per session**
    `ai_session_token_budget` (default 200,000, input and output together, 0 = no limit), checked before every question
    and before every model call (`AgentLoop::overBudget()`); after that the person starts a new session. Instead of a
    model per tool there is a **model per assistant** (B-128, EdElling/SAFT-XT-planung#34): `AiPurpose` (help, reports,
    tables, document templates, app designer, data), setting `ai_models`, empty = the general model; every client gets
    its purpose through `withPurpose()`. A model per tool would have discarded the provider's cache within a turn. The
    activity log names model, tokens and the number of tool calls (`werkzeuge`) per turn; every tool result carries its
    duration in the metadata.
    *Addendum P6a.1a* (8 December 2026, EdElling/SAFT-XT-planung#196): The limit is **12 model calls** per turn
    (`agent.max_model_calls`, no `.env` variable); tool calls stay at 20. The last allowed call is made with
    `AgentClient::turn(…, answer: true)`: the model must answer and may not call a tool (in the Anthropic client
    `tool_choice: none`); the tools are still sent because the history contains calls and the cache needs them. If a
    turn still ends at a limit, the chat shows the message and below it the cards of the turn; the person continues in
    the same conversation. *Why:* In a live test (8 December 2026) 8 calls were not enough to draft, check and propose
    a run, and a turn ended at the limit left the person without an answer although cards had already been produced.
    *Addendum B-233* (9 December 2026, EdElling/SAFT-XT-planung#204): The loop works the same for every profile; the
    profile names its purpose (`AgentProfile::purpose()`, for model and log), the assistant for runs has
    `AiPurpose::Processes`. `ToolRegistry` selects by mode and the tool's `available()`.
    *Addendum P6b.1a* (10 December 2026, EdElling/SAFT-XT-planung#208): The profile `AppModelProfile` (purpose
    `AiPurpose::AppDesigner`) sends at most two cached system blocks (instructions; context with the state of the app
    and the business concept) and the draft uncached, so that together with the tools the provider's limit on cache
    markers holds. Applying is a job of its own (`app_model_apply`, `LongSteps`), not part of the turn; its long step
    allows for `AI_DESIGNER_TIMEOUT` per translation request.

58. **The web cron is one more trigger, not a mechanism of its own** (5 December 2026, B-117). For hosting without
    a cron service, an external service calls `/web-cron`. The address does the same as the cron entry:
    `TaskRunner::runDue()`, then `work:run` – with a time budget below `max_execution_time` (`TimeLimit`) after which
    no further task starts. It runs without a session, is protected by a token from `.env` (without a token it does
    not exist), accepts calls only at the minimum interval and answers with numbers only. *Why:* schedules and
    wake-up times (no. 48) should also apply on webspace without cron; a second flow beside `TaskRunner` and
    `WorkRunner` would have needed its own locks, its own log and its own heartbeat. *Consequence:* a call counts as
    a run of the scheduler (heartbeat). Tasks remain indivisible: a task that takes longer than the web server's time
    limit belongs in a work item (no. 19) or on the console. New task types must not rely on running in the cron
    process without a time limit.
59. **The web cron can be set up in the interface; `.env` remains the default** (5 December 2026, B-218, adds to
    no. 58). Token, time budget and minimum interval are in the global settings (`AppSettings`, the token
    encrypted); `App\Tasks\WebCronConfig` is the one place that determines the effective value: switched on and with
    a token, the token of the interface applies, otherwise `WEB_CRON_TOKEN`; empty values fall back to
    `WEB_CRON_BUDGET` and `WEB_CRON_MIN_INTERVAL`. The token is created only by the action "Generate token" (48
    random characters), is visible once afterwards and never reaches the form again. The permission of the global
    settings applies (`settings.app.update`), not one of its own. *Why:* webspace without cron often has no SSH
    access either, so no convenient way to `.env`; a permission of its own or "super admin only" would be a special
    rule beside the SMTP password and the AI key, which the same people already set. *Consequence:* "off" in the
    interface only switches off the token of the interface; a `WEB_CRON_TOKEN` in `.env` then still applies, and the
    page says so. Changes are in the activity log of the settings, the token masked. Time and result of the last
    call are kept in the cache (like the heartbeat), not in the database.
60. **A role acts in its app; system permissions only in a profile** (5 December 2026, B-187 A1,
    EdElling/SAFT-XT-planung#170, APP_ADMIN.md §3–§5 and §9; adds to nos. 5 and 35). Every permission belongs to one of
    three classes (app, system, personal), recorded in `App\Apps\PermissionScopes`; a permission without a class
    makes a test fail. App permissions are never checked with `can()` alone but through `AppPermissions` against the
    app of the object: a role with an app grants them only for objects of its app, as long as it is active, a profile
    for all apps (including inactive ones) and for objects without an app, a directly given permission everywhere.
    Enforcement is in three places per kind of object: policy (trait `ChecksAppPermissions`, dependent objects inherit
    the app of their parent), list query (`AppPermissions::scope()`, a foreign object ends in 404) and saving against
    the resulting, also derived app (`StoresInPermittedApp`, `DerivesAppId`); changing the app requires the
    permission in both apps, as does "Move to another app". System permissions take effect only through a profile and
    are in no role with an app; the conversion (migration 115) splits existing roles into the role and a profile
    `<role>-system` with the same members and SSO mappings. Whoever manages the roles of an app edits and grants only
    what belongs to this app; the boundary is the app, not the single permission (A2). User accounts stay central;
    roles are assigned with the app permission `roles.assign` (A3). Connecting tables additionally requires the system
    permission `database_connections.view` until connections can be released per app (A6). *Why:* hand administration
    over to the department without privilege escalation; until now Spatie counted every permission of every role in
    all apps. *Consequence:* architecture test against `can('<app permission>')` with a shrinking exception list
    (roles until A2, page "Apps" until A4), inventory `tests/Fixtures/app-scoped-models.json` with a meta test and
    security cases (`AppBoundaryTestCase`), with several apps app permissions apply only in the app of the role (note
    in the system log and the release notes); plugin API unchanged.

61. **“Personal data” per field; the threshold for small counts sits in the projector** (6 December 2026, B-215,
    EdElling/SAFT-XT-planung#165, AI_AGENTS.md §5.2 and question 1; adds to nos. 53 and 55; implemented with A1
    part 2, v0.15.0). The marker is set **per field** (`custom_fields.is_personal`), also for connected tables; a
    table counts as **personal** when at least one of its active fields is. The system columns (created/updated by)
    do not count. Whoever may edit the structure of the table sets the marker, in the table designer next to the
    field description (B-172); the table assistant and the app designer propose it, fields of type "user" are
    preset when created, the demo apps are marked. In `saft-schema/1` and `saft-app/1` it is the optional key
    `personal: true` per field (additive; older versions ignore it). It is enforced in **one** place, the projector
    of the model view (no. 53): (1) for a personal table the model sees a count from 1 up to below the
    **threshold** as "fewer than n"; 0 and counts from the threshold on stay exact. This applies to every count of
    records, so also to fill rate, number of distinct values and distribution in `record.statistics` and to the
    numbers of a preview. (2) Value ranges (`min`, `max`) of a personal field count as level 3 for the model and are
    dropped below it. The threshold is a **setting** in the AI settings (database, not `.env`), default 5, 0 turns
    it off. The person always sees the exact number on their card. The output schema of a command marks counts with
    `x-count` and field values with `x-field-value`; the command names the table in the result and still never
    filters itself. *Why:* per table would be too coarse, because the smallest value of a date of birth reveals a
    person even among many records; per field alone would leave open when counts are protected. One source (the
    field) instead of two markers avoids contradictions. 0 stays exact because "no booking without a receipt" is the
    most common useful answer. A setting rather than a fixed value because organisations have different
    requirements. *Consequence:* the threshold reduces the risk, it does not anonymise: differences between several
    counts can still reveal single values; the administrator and sysadmin guides say so. `x-count` and
    `x-field-value` belong to the command contract; the plugin API gets a new version with the implementation.
    Migration for `custom_fields.is_personal`. The marker is the basis for a later deletion concept (no. 18) and
    for notes on export and in the portal; neither is part of this decision.
    *Addendum* (6 December 2026, EdElling/SAFT-XT-planung#191): Changed before release: the marker is per table, and a
    condition that reads a marked table counts too (no. 62). Threshold, place in the projector, `x-count`,
    `x-field-value` and the *consequence* on anonymisation still apply.

62. **“Personal data” per table; the condition counts too** (6 December 2026, B-215, EdElling/SAFT-XT-planung#165 and
    #191; replaces the per-field marker of no. 61, threshold and projector stay; implemented with A1b, v0.15.0). The
    **table** is marked (`custom_tables.is_personal`), in the table designer with the table settings and for connected
    tables in the form of the connection. A new table with a field of type “User” is marked unless stated otherwise;
    when someone adds the first such field in the table designer, SAFT switches the marker on with a notice (switching
    it off stays possible). Import, app update and assistants set it only explicitly. In `saft-schema/1` and
    `saft-app/1` it is the optional key `personal` of the table; `false` appears only for a table with a field of type
    “User”, so that the default does not switch it on when reading in. The table assistant proposes it when creating a
    table, the app designer per table; for an existing table the person changes it in the form (the schema of the
    changes is at the grammar limit of the provider). The projector (no. 53) treats an output as personal when its
    table (`table`) **or a table the condition reads** (`reads`: targets of paths, `exists()`/`notexists()`, fields of
    the master record and summaries in the post-filter) is marked or unknown. Then every count (`x-count`) from 1 to
    below the threshold becomes “fewer than n”, and **every** field value (`x-field-value`) counts as level 3. *Why:*
    a table of people consists almost only of personal fields (names, addresses, social security number, date of
    birth); marking them field by field is laborious, and a forgotten field opens a gap that nobody notices. What the
    per-field marker allowed more finely, such as min/max of a harmless field like “entry date”, the model does not
    need: the person sees the numbers on their card. Without `reads` a condition would bypass the threshold:
    “enrolments whose student is called Meier” counts in a harmless table but reveals as much as a count of students.
    *Consequence:* `record.count`, `record.search` and `record.statistics` return `reads` (level 0,
    `SelectionAnalyzer::touchedTables()`); a command that counts records of a table must name it in `table` or
    `reads`; an output without `table` counts as personal. Plugin API 1.17 has `DataTable::isPersonal()`, no list per
    field. Migration 127 creates `custom_tables.is_personal`; no. 61 was not released, so there is no carry-over from
    fields. The threshold still only reduces the risk (no. 61, *consequence*).
    *Addendum B-227* (9 December 2026, EdElling/SAFT-XT-planung#198): `record.statistics` returns the total (`sum`) and
    the average (`avg`) of the filled values for integer and decimal fields, level 1 and `x-field-value` like
    `min`/`max`. For personal output (table or `reads`) the model therefore **never** sees them, not even from the
    threshold on: a total over few records reveals single values, and a rule “visible from the threshold on” would need
    a new keyword in the command contract (new plugin API). The person sees the values on the card. They are computed
    like min/max with the query builder on the person's selection, not through the `ReportRunner`.

63. **A link may be compared with a fixed key in a selection** (7 December 2026, B-142 P1b.2,
    EdElling/SAFT-XT-planung#194, FORMULA_SPEC §16). In the context “selection” (no. 52), `link = value` and
    `link <> value` are allowed when the value is a fixed key: a number, a non-empty text or an expression that becomes
    one beforehand (`param(semester)` of a `record` parameter, `@rechnung`). It is translated into the pre-filter like
    a comparison on the link's column; in row access and computed fields such a comparison stays rejected. *Why:*
    Runs work with “the enrolments of this semester” or “the invoices of this customer”; going through a field of the
    master record (no. 44) or a helper column would be awkward and impossible for `@name`. In row access the key of
    another table is not a stable property of a role; there comparisons stay on fields. *Consequence:*
    `RowFilterAnalyzer` and `RowFilterCompiler` know the kind link only in selection mode; via `Saft::command()` this
    applies from API 1.18. No migration.
    *Addendum B-229* (9 December 2026, EdElling/SAFT-XT-planung#200): **The record itself** can be fixed in a
    selection too: `id = param(x)` or `id <> param(x)`, but **only with a parameter of the type “Record” from the same
    table**; there is no key typed by hand (`id = 5`), neither in the data view, in commands nor in row access.
    `ProcessScope::bind()` marks the bound value of such a parameter with its table (`ProcessScope::RECORD_MARK`);
    `RowFilterAnalyzer` accepts `id` only with this mark, any other use is a final error (no post-filter).
    `RowFilterCompiler` compares the key column of the table (`keyColumn()`), inside `exists()` the one of the child
    table. It is not possible in the condition of `record.update_where`, because that goes to the command as text
    (`processes.record_key_update_where`). Messages name a term as written, never with a bound key. *Why:* A routine
    for exactly one record (“cancel this invoice”) could neither be proposed nor saved. The key stays opaque (no. 53):
    it only comes from a choice of the person in the start dialog or on a selection card, whose visibility SAFT checks
    on start or approval. *Consequence:* No migration, plugin API unchanged at 1.19.

    *Addendum B-234* (9 December 2026, EdElling/SAFT-XT-planung#205): A fixed part can also be **a field of a parameter
    of the type “Record”**, also over several links: `param(schueler).rechnung_an`, `param(schueler).rechnung_an.ort.name`
    (at most 5 members, every one but the last a link, within one connection, no file field). It works wherever
    `param(x)` works: selection, `if`, values of commands, placeholders `{{param(x).field}}`; not in defaults of
    parameters. `ProcessScope` reads the path once per run and binds the value like `param(x)`, no subquery; the
    selection stays fully translatable. If the path ends on a link, only its key is bound, marked with the target table
    (`RECORD_MARK`): `kontaktperson = param(schueler).rechnung_an` per no. 63, `id = param(schueler).rechnung_an` on the
    table of the contact persons. `param(x).id` is the same as `param(x)`. **Rights:** If a person acts (proposal,
    approval and execution of a proposal, personal run, no. 56), SAFT reads every record along the path with their row
    access; one they cannot see is reported by the run as an error naming the path as written (on proposal for the run,
    on execution for each hit). A run for everyone reads without row access, but the checker derives reading
    (`record.search`) of the parameter's table and of every table the path reads, and the effect must declare it
    (no. 49). **Empty:** An empty link along the way or an empty field gives an empty value; a comparison with it is
    never met, `<>` included (FORMULA_SPEC section 5). To that end an empty text `''` counts as empty in the
    `Evaluator`; before, `link <> param(x)` with an empty parameter was true for every record in the post-filter. Notes
    on post-filter terms name them as written, never with the value read. *Why:* The assistant found the recipient on the
    chosen pupil but could not address that record and let the person choose it a second time. Reading once instead of a
    subquery keeps one way for all places (no. 52, fixed parts) and needs no new SQL; row access follows the same rule as
    the selection itself (no. 52). Treating an invisible record as “empty” would pretend 0 hits or clear a field in
    values. *Consequence:* New read site in `ProcessScope` with `scope: person` and `system`. No migration, plugin API
    unchanged at 1.19.

    *Addendum B-259* (1 January 2027, no. 119): If a person acts, they also need the *view* permission for every table
    of the path. Until now SAFT only checked row access, which does not filter without the table permission.

64. **Only `Bell` writes to the bell, own links as a path** (7 December 2026, B-221, EdElling/SAFT-XT-planung#174).
    Notifications in the bell are stored only by `App\Support\Bell::send()`: immediately, without a queue worker, and
    every action link that points to the own address (host from `APP_URL` or the current request) is stored without
    scheme and host, with its full path. Foreign addresses stay. Plugins go through `Saft::notify()`, which uses
    `Bell`. *Why:* work, tasks and runs build their addresses outside a browser request from `APP_URL`. If it is wrong
    or the address changes later, a stored absolute link leads nowhere (Strato demo, 5 December 2026). A path applies
    to the address under which SAFT is currently open. `getUrl(isAbsolute: false)` at each call site was not enough:
    plugins build their links themselves, and Laravel removes a subdirectory only within a request. *Consequence:*
    architecture rule 11 (`tests/Unit/ArchitectureTest.php`) allows `notifyNow()`, `toDatabase()` and
    `sendToDatabase()` only in `Bell`. E-mails still build their addresses from `APP_URL`; it must be exactly the
    public address (sysadmin guide). Notifications already stored stay unchanged. The plugin API stays 1.18 (signature
    of `Saft::notify()` unchanged). No migration.

65. **A proposal of the assistant is an instance without a definition** (8 December 2026, B-051 P6a.1a,
    EdElling/SAFT-XT-planung#196, PROCESSES.md §11 and questions 35–37; extends nos. 48, 50, 51 and 54). What the
    assistant proposes as a run in the data mode does not become a definition with a version but an **instance that
    carries its checked definition itself**: migration 135 adds `definition`, `assistant_session_id`, `parent_id`
    (first run of a sequence), `proposal` (check result, trial run, sensitive steps) and `approved_at` to
    `process_instances`. The instance starts in the state `proposed` with frozen hits and a suggested limit
    `max_records`; new are the end states `rejected` (discarded) and `replaced` (replaced by a newer proposal of the
    same session), plus the origin `assistant` with the run ID `assistant:<uuid>`. The proposal has no parameters, no
    schedule, no preview and no declared effect; the approval with deselection is the preview (PROCESSES.md
    question 36). Without approval it expires after 24 hours. Only the person it is meant for may approve, discard,
    resume and undo it, and the instance runs as that person (no. 56); whoever manages the app's runs sees it, pauses
    it and cancels it. A next step (stage B) points with `parent_id` to the first run of the sequence, writes under its
    run ID and is only undone together with it as a whole. *Why:* A definition has a name, versions, an approval with
    declared effect, a start permission and a place in the list; for a one-off run from a conversation all of that
    would be empty or misleading, and every correction in the chat would create a version. The instance already has
    hits, counters, a protocol, the header for undo (no. 50) and expiry (addendum to no. 48); the runner only reads the
    definition from the instance instead of the version. Separate states for discarded and replaced keep the lists
    honest without deleting proposals that are needed for tracing (PROCESSES.md question 37). *Consequence:*
    `ProcessInstance::isAdHoc()` distinguishes the cases; policy, runner, undo and expiry ask for it. The interface
    shows these runs in the tab “Assistant runs” next to the runs with a definition; “Pause” applies to every running
    instance. A successful run cannot yet be saved as a definition (“save for me” in P6a.1b,
    EdElling/SAFT-XT-planung#197; “Save as run” B-228, #199). Plugin API 1.19 with the commands `process.status` and
    `process.pause`.
    *Addendum P6a.1b* (8 December 2026, EdElling/SAFT-XT-planung#197): A proposal may now have parameters after all,
    but only of the type “Record” from a selection card (addendum to no. 53; the checker refuses others with
    `proposal_param`). `draft_check` and `propose_process` resolve the references of the draft to keys;
    `ProcessService::propose()` checks them as in the start dialog and stores them in the instance's `params`, which
    its page shows with today's label. **Approval checks every bound record again** with the person's permissions; if
    the person no longer sees it, SAFT refuses with `processes.param_invalid`. A successful run can be saved as a
    personal run (addendum to no. 51); the instance page then names “Saved as”. Plugin API stays 1.19.
    *Addendum B-229* (9 December 2026, EdElling/SAFT-XT-planung#200): If the run is about exactly the chosen record,
    the assistant chooses it on the table of the run and writes `id = param(x)` (addendum to no. 63); for records that
    link to it, the link stays. The prompt and the description of `draft_select` say so.
    *Addendum (31 December 2026, B-275/E1, EdElling/SAFT-XT-planung#260):* An instance without a definition no longer comes only from the assistant; permission and run ID follow the origin. See no. 117.

66. **A request turns a personal run into a copy for everyone; no table of its own** (8 December 2026, B-051
    P6a.1b, EdElling/SAFT-XT-planung#197, PROCESSES.md §11; adds to nos. 49 and 51). The owner of a personal run
    requests that it applies to everyone (`ProcessRequests::request()`, action “Request for everyone”, or right when
    saving from an assistant run). The request lives **on the definition**: migration 136 adds to
    `process_definitions` the columns `request_status` (`open`, `accepted`, `declined`, `withdrawn`),
    `request_version` (the version in force when requesting, **frozen**), `request_note`, `requested_at`,
    `request_reply`, `request_decided_by`, `request_decided_at` and `request_result_id`, plus `source_instance_id` for
    the origin in an assistant run. At most one request per run is open; only a valid version can be requested.
    Whoever manages the runs of the app learns about it in the bell and decides: **accept** creates a copy of the
    requested version as a draft for everyone (`PersonalProcesses::copy(…, personal: false, version: …)`, inactive,
    without effect, like “Copy” from P1b.1); effect and approval follow the existing path (no. 49). **Decline**
    requires a reason. The owner learns the decision in the bell and can withdraw the request until then. The personal
    run stays unchanged in every case. Every step is in the change log of the definition (`requested`,
    `request_withdrawn`, `request_accepted`, `request_declined`). *Why:* A request is a state of a run, not a thing
    with a life of its own; a table `process_requests` would bring permissions, a list and clean-up for at most one
    open entry per run, and the history is in the log anyway. The frozen version prevents what the administration is
    reviewing from changing after the request. A copy instead of a conversion leaves the owner their run and requires
    the full approval with declared effect for the run for everyone, which a personal run never had. *Consequence:*
    `ProcessRequests` (request, withdraw, accept, decline), section “Origin and request” on the run's page, filter
    “Open requests” in the list, notifications via `ProcessNotices` and `Bell` (no. 64). Until the design mode (P6b.2)
    the administration reviews by hand in the form. Plugin API unchanged at 1.19.
    *Addendum B-229* (9 December 2026, EdElling/SAFT-XT-planung#200): A saved run with `id = param(x)` keeps the
    parameter without a key and asks for the record at every start; a request takes it over as it is, and the run for
    everyone asks in the start dialog.
    *Addendum P6b.2b* (15 December 2026, EdElling/SAFT-XT-planung#284): the copy for everyone is no longer created
    without an effect. `PersonalProcesses::copy()` derives the effect from the steps for a copy for everyone (accepting
    a request and "Copy as draft for everyone") when the document declares none, as the form "Flow" and the form
    assistants do (no. 69, 84). *Why:* a personal run declares no effect; the copy therefore showed two check errors
    nobody had caused, while the review assistant reported the run "as a run for everyone without errors". Approval
    confirms the effect as before (no. 49); the copy is neither approved nor active by this. On request the request
    is reviewed in a conversation (no. 101).

67. **The form assistants talk in a docked panel next to the editor; their conversation is a session in the design
    mode** (8 December 2026, B-211, EdElling/SAFT-XT-planung#161; addendum to no. 51). The assistants for reports,
    tables (create and adjust) and document templates show their conversation as a chat in a panel to the right of the
    editor, not in the panel behind **?**: the proposal lands in the page's editor, which stays visible and usable next
    to it. The panel belongs to the page (trait `ChatsWithAssistant`), because only the page holds the editor state and
    can apply a proposal; **Assistant** button in the header, from 1280 px next to the content, below that overlaying it
    and closed after an applied proposal. Help and the data assistant behind **?** open modally on top, the panel stays
    open. After a question, **Yes, do it** or an empty field counts as agreement; the send button is then called
    **Reply**. In the data assistant this only applies to questions without given answers. The conversation is an
    `AssistantSession` in mode `design` with the context `{assistant, subject}` (no. 51, AI_AGENTS.md §13.8 requirement
    1), without a migration; the history for the model and a proposal not yet applied are kept in the draft. For a
    saved subject the page loads the person's last conversation again; when creating it starts afresh and passes to the
    new subject on the first save (report, template). *Why:* In the form the dialog was not recognisable as a history,
    after a question the request and earlier steps were missing, and an empty “Adjust” meant as agreement gave an
    error message (test of 4 December 2026). The modal panel behind **?** would have locked the editor, and a separate
    component would have had to read and change the page's state through events. The session in the design mode saves
    a store of its own and makes the conversation available after reloading and in browser tests from stored messages.
    *Consequence:* The assistants themselves (`ReportAssistant`, `TableAssistant`, `TemplateAssistant`) and their
    permissions stay unchanged; they keep running without a tool loop (no. 57) and only become tools of the design
    mode with their stage. Sessions in mode `design` appear in no session list; cleanup is done by the system task for
    help conversations. Plugin API unchanged at 1.19.
    *Addendum B-233* (9 December 2026, EdElling/SAFT-XT-planung#204): The assistant for runs uses the same panel
    (trait `AssistsProcessDefinition` over `ChatsWithAssistant`), but with the tool loop as a job; the panel polls every
    2 seconds while a turn is running. Session context `{assistant, subject, personal}` (no. 69).
    *Addendum B-252* (11 December 2026, EdElling/SAFT-XT-planung#229): Questions offer **answer buttons** in the form
    assistants too, as in the chat. The answer schemas of `ReportAssistant`, `TableAssistant` (both) and
    `TemplateAssistant` have `options` as a required array of strings (no `null`, so that `ProposalSchema::MAX_UNIONS`
    holds); `AiConversation::options()` cleans them (at most 4, the first is the suggestion), and the instruction
    `AiConversation::OPTIONS_INSTRUCTION` asks for them instead of "(a) … or (b) …" in the text. The answers travel via
    `FormAssistantTurn::$options` into `meta.options` of the message and are therefore back after a reload; the answers
    of `ask_user` (runs, design an app) are stored there too. Below the open question the panel shows them as buttons
    (`answerAssistant()`), **Yes, do it** only without answers; an empty field then counts as the first answer.
    `report_draft` and `template_draft` pass the answers on to the design assistant, which asks them with `ask_user`.
    *Why:* With equivalent ways "Yes, do it" could not choose, and the model asked the same again (acceptance of #213).
    Plugin API unchanged.
    *Addendum B-267* (12 December 2026, EdElling/SAFT-XT-planung#248): the AI help in the formula editor is
    deliberately not a docked panel but an input line in the dialog of the editor, without a session (no. 85).


68. **Confirmations before an effect are asked in the SAFT dialog, never in the browser's window** (9 December 2026,
    B-230, EdElling/SAFT-XT-planung#201). A button that asks before deleting, cancelling or discarding is a Filament
    action with `requiresConfirmation()`: heading as a question (`modalHeading`), the consequence in one sentence
    (`modalDescription`), texts in all languages. Livewire components outside a Filament page include
    `HasActions`/`HasSchemas` for this and put `<x-filament-actions::modals />` into their view; an action per row of a
    list gets the row as an argument (`($this->deleteDraftAction)(['id' => …])`). The method that has the effect is
    private, so that no call bypasses the confirmation. `wire:confirm` is forbidden in `resources/views` and in the
    plugins' views (architecture test). *Why:* The browser's window shows the server's address as its title (e.g.
    “localhost:8000”), buttons in the browser's language instead of the person's, and looks unlike any other dialog;
    criticised twice in the acceptance of v0.16.0 (finding B4, runs 4d6f4e2, then #201). *Consequence:* Converted are
    cancelling a job (`WorkProgress`), deleting a conversation in help and the data assistant (shared action
    `ConfirmsConversationDelete`) and deleting a draft in the app designer. Plugin API unchanged at 1.19.
    *Addendum B-266* (31 December 2026, EdElling/SAFT-XT-planung#247): Every plain confirmation is a yes/no question. The
    heading reads “Do you want to …?” (de „Soll … werden?“, fr « Voulez-vous … ? », it «Vuole …?»), the buttons are
    **Yes** and **No**. `AppServiceProvider::confirmWithYesAndNo()` sets the buttons centrally for every action with
    `requiresConfirmation()`, including Filament's delete, restore and detach and those of plugins; their questions are
    in `lang/vendor/filament-actions`. Dialogs with input, a choice or a preview (undo, removing an app, deleting a
    connection with tables) are not a question: heading without a question mark, the button names the deed, next to
    “Cancel”. The button on the run is still called “Cancel”. *Why:* The dialog “Cancel run?” showed “Cancel” and
    “Confirm” side by side, and “Cancel” meant the opposite of the button that opens it. *Consequence:*
    `ArchitectureTest::test_confirmations_are_yes_no_questions` requires a heading of its own for
    `requiresConfirmation()`. Plugin API unchanged.

69. **The assistant for runs works in the editor of the run: design mode, data level 0, apply instead of proposal**
    (9 December 2026, B-233, EdElling/SAFT-XT-planung#204; adds to nos. 51, 57 and 67). On “Create run”, “New personal
    run” and “Edit run” there is the button **Assistant** with the panel from no. 67. It needs the new permission
    `processes.assistant` per app (**AI assistant: Runs**, migration 137), the page's permission and the main switch;
    nobody changes another person's personal run. Each turn is the job `assistant_turn` (no. 57) with the profile
    `ProcessFormProfile` (mode `design`, purpose `AiPurpose::Processes`) and the same draft tools as the data assistant
    (`draft_select`, `draft_step`, `draft_check`, `schema`, `validate`, `ask_user`), plus `draft_params`. The draft
    starts from the run as it is in the editor and can be edited **completely**: steps are found by their ID, also
    inside conditions and their “else” branch (`parent`, `branch`), parameters by their name. The model sees only
    **data level 0**: names of tables and fields the person may see, choice values per the setting as in the data
    assistant, no records and no counts. SAFT shows hits and the trial to the person below the draft; without a value
    for a parameter there is no trial (`trial_skipped`). **Apply** puts the draft into the editor; it is saved with
    **Create** or **Save**, and a run for everyone then needs approval of the new version (no. 49). A run for everyone
    gets its effect derived, a personal run stays without effect and keeps its limit. **Undo** restores the editor from
    before applying. If the person changes the run in the editor, the next question starts from that state. *Why:*
    Building runs meant writing JSON so far; the data assistant only proposes one-off runs. In the editor the proven
    path (check, version, approval) stays unchanged; the assistant is just another way to fill the editor. Data level 0
    is enough for designing and keeps personal data away from the provider. *Consequence:* New classes
    `ProcessFormAssistant`, `ProcessFormProfile`, `DraftParamsTool`, `FormDraftSelectTool`, trait
    `AssistsProcessDefinition`; in design mode `RunProposal` checks like the form. Plugin API unchanged at 1.19.
    *Addendum P6b.2b* (15 December 2026, EdElling/SAFT-XT-planung#284): on request the assistant for runs explains
    the run in words and changes nothing (no draft tool, nothing waits for "Apply"), like the assistants for rules
    (no. 81) and processes (no. 100 item 7). Only the system text of `ProcessFormProfile` and the intros in the dock
    were extended.

70. **Business concept and data model in design mode: page “Design app”, frozen proposal, extending only adds**
    (10 December 2026, B-051 P6b.1a, EdElling/SAFT-XT-planung#208, APPS.md §7.1; adds to nos. 51, 53, 54 and 57). The
    page **Design app** (`app-design`) replaces “Design with AI”. It is the top level of design mode (no. 51) for a
    **new app** (button “Design a new app” on the Apps page, permission `apps.design`) and for an **existing app** (row
    action “Design”, new app permission `assistant.design`, *AI assistant: design the app*, plus creating tables in the
    app). It shows the steps (today only “Data model”; reports, roles, menus and document templates follow with
    P6b.1b), the business concept, for a new app the drafts, the preview or the planned steps, and the conversation in
    the docked panel (no. 67). Decided on 10 December 2026:
    1. The **business concept** is Markdown text, typed or converted from a `.md`, `.txt` or `.docx` file, at most
       60,000 characters (rejected above that, never cut silently). Every save is a new **version** (`app_concepts`,
       migration 138); the original file is stored under `documents/concepts` and so is part of the backup. For a new
       app it belongs to the session and passes to the app when it is created. PDF follows later.
    2. The business concept is **not** part of `saft-app/1`; it stays in the installation where the app is designed.
    3. The business concept goes as a **cached block** into every step of design mode (today the data model and the
       assistant for runs, with P6b.1b reports, roles, menus and templates) and into the **report assistant**, there
       only when the person has `assistant.design` in the current app. It is acted on only when asked, one report per
       request; where both differ, the state of the database wins.
    4. Step 1 has **no report wishes** any more; new tables go into the app's menu group automatically. If the person
       asks for reports, roles or menus, the assistant points to the later step and to the report assistant and does
       not change the draft unasked. `DraftReports` and `AppDesignerReportsWork` stay without a trigger until P6b.1b.
    5. Migration 140 turns open drafts in `app_drafts` into sessions; empty drafts are dropped, created ones stay for
       their reports, open jobs of the removed types are ended with a note.
    6. A **session** is seen only by its person; the **business concept belongs to the app** and can be read and
       replaced by everyone with `assistant.design` in that app.
    7. **Extending only adds**: new tables (relations also to existing tables of the app) and new fields on existing
       tables. Changing and removing stay in the table designer. The additions are local adjustments
       (`ChangeExecutor`, `package: false`, no new baseline); a later update of the app keeps them. The message names
       what is new (“App extended: 2 tables, 1 field.”), not the technical steps.
    8. Migration 139 gives `assistant.design` to every app role that has `custom_tables.assistant`. A new app still
       needs `apps.design`.
    The model works at **data level 0** with the tools `model_app`, `model_table`, `model_field`, `model_check` and
    `propose_model` (profile `AppModelProfile`, purpose `AiPurpose::AppDesigner`), table by table instead of in one
    large answer; after each tool the checker (`DraftCompiler`, when extending `compileExtension` and `ChangePlanner`)
    answers with the problems. `propose_model` freezes the checked draft (`AppModelProposal`: draft, hash and signature
    of the change plan in `assistant_sessions.draft`); if the draft or the app changes afterwards, the proposal is no
    longer open or is “stale” and is not applied. **Create app** or **Apply additions** starts the job
    `app_model_apply` (`AppModelApplyWork`): first check again and translate (only new labels, `AI_DESIGNER_TIMEOUT`
    applies per request), then install or run the plan (with a backup first). The new app is active, has a business
    role with all permissions, and the person switches into it; if translation fails, it is created untranslated with
    a note. In the conversation the assistant names the button as on the page. *Why:* The app designer rewrote the
    whole app in one answer (up to 32,000 tokens, minutes per turn, schema too large for a grammar); steps with
    checkable building blocks are faster and give the model feedback per block. The business concept describes the
    intent once for all steps instead of explaining it again in each conversation; as a cached block it costs little
    in later turns. Only adding needs neither conflicts nor data checks; changing and removing already have a path
    with confirmations in the table designer. Local adjustments instead of a new baseline, because the additions do
    not come from a package. The concept in the report assistant only with `assistant.design`, because otherwise it
    would reach, through the AI, people who may not read it on the page. *Consequence:* Removed are
    `AppDesignerPage`, `AppDesigner`, `AppDesignerTurnWork`, `AppDesignerCreateWork`, `DesignerSchema` and
    `DesignerResult`; `DraftCompiler`, `DraftTranslator` and `DraftReports` stay. New classes `AppConcepts`,
    `ConceptImporter`, `AppModelProfile`, `AppModelAssistant`, `AppModelProposal`, `AppModelApplyWork`, the tools under
    `App\Ai\Tools\Model` and `AppDesignPage`; `app_concepts` is listed in `app-scoped-models.json`. Migrations 138 to
    140, plugin API unchanged at 1.19. Open: PDF as business concept (B-237, EdElling/SAFT-XT-planung#211) and the business concept in the
    app package (B-238, #212), both later; steps 2 to 5 (P6b.1b, #209).
    *Addendum P6b.1b* (10 December 2026, EdElling/SAFT-XT-planung#209): steps 2 to 5 are implemented (no. 71); item 4
    now applies only to the data model step, `DraftReports` and `AppDesignerReportsWork` are removed (migration 141).
    The `ChangePlanner` compares the hidden menus of roles by the menus' keys: a renamed or moved group changes no
    role, not even on an update from a package.

71. **Steps after the data model in design mode: reports, menus, roles and document templates as entries in the app
    definition, only permitted plan steps** (10 December 2026, B-051 P6b.1b, EdElling/SAFT-XT-planung#209, APPS.md
    §7.1.3; adds to nos. 54, 60 and 70). After the data model, the page **Design app** (no. 70) has the steps
    *Reports*, *Menus*, *Roles* and *Document templates*. Decided on 10 December 2026:
    1. **Order:** data model first; the other steps can be chosen freely once the app exists, also for installed or
       hand-built apps (before a new app is created: “after creating”). Step 6 *Actions* (runs) follows with P6b.3 (v0.19.0, part of P6b.2 until 13 Dec 2026) and
       is shown as “follows” on the page (`DesignSteps::LATER`).
       *Addendum* (17.12.2026, no. 111): it is called *Automation*, comes after the roles; `DesignSteps::LATER` is gone.
    2. **A profile per step** (`DesignSteps::PROFILES`) with its own small tool list: `report_draft`/`report_remove`,
       `menu_set`/`menu_remove`, `role_set`/`role_remove`, `template_set`/`template_remove`, plus `design_check` and
       `propose_design` in each. Common base `DesignStepProfile`: design mode, **data level 0**, purpose
       `AiPurpose::AppDesigner`, one cached knowledge block of app, description, tables, business concept and the
       step's knowledge (`stepKnowledge` with the `AgentContext`, e.g. the permissions the person may grant); the draft
       goes along uncached.
    3. **One session** per person, app and step, context `{assistant: app_design, step, subject}`; the page opens the
       latest. Every turn is the job `assistant_turn` (no. 57). No new permission: `assistant.design` plus the
       permission the step needs by hand (`DesignStep::permission()`: `reports.create`, `menus.update`, `roles.create`,
       `documents.manage`).
    4. **Applying** is the job `app_model_apply` with the parameter `step` (`AppPartAssistant`): check again, compare
       the plan with the frozen one, translate new and renamed menu entries, then `DesignStep::authorize()` and run the
       plan with a backup as a **local adjustment** (`package: false`, as no. 70, item 7).
    5. **One proposal type** `AppPartProposal` for all steps: the draft is a list of entries; the step (`DesignStep`)
       inserts them with `merge()` into the definition `saft-app/1` built from the database (`AppDefinition::build`)
       and reports problems; the `ChangePlanner` computes the way there, and every plan step must pass the step's
       `allows()`. `summary()` names what is created (“2 reports”). Entries, hash and plan signature are frozen
       (no. 54); if the plan no longer fits after the app changed, nothing is applied.
    6. **Menus:** new groups (only with `menus.create`), move entries of the app (marked as sensitive in the plan),
       reorder, rename and change the icon. Not: delete, deactivate, change target or permission, menus of other apps.
       System menus such as “Reports” can only be moved and reordered. Entries are placed into a **gap** between their
       neighbours; only without a gap are the siblings renumbered. At most three levels, no empty new group. Hidden
       menus of roles get the new paths.
    7. **Roles:** only **new** roles and **never members**, with rights per table, business rights from the allow list
       `RolesStep::FUNCTIONAL` (plus the permissions of the app's runs and plugins), hidden menus and row access for
       viewing and changing (checked as in the role form). Every permission goes through `GrantablePermissions`
       (no. 60), when proposing and again when applying (`RolesStep::authorize`). A name already used in the
       installation is a problem, not a silent prefix. Read access to a shared table of another app is written by
       `merge()` under `requires`. Permissions to design and administer and changes to existing roles stay with the role
       form, people with the member management.
    8. **Nothing unasked:** the assistant builds nothing from the business concept that the person does not ask for;
       for a general question (“Which roles does the app need?”) it suggests first and lets the person choose.
    9. **Reports:** `report_draft` has the report assistant build each report and checks it as in the editor; the
       model only gets a summary. At most five per proposal, created as shared, with an entry in the app's “Reports”
       submenu (created if missing). Only adding; existing reports stay unchanged.
    10. Migration 141 removes `app_drafts`; `DraftReports` and `AppDesignerReportsWork` are gone, open jobs “Create the
        app's reports” are ended with a note.
    11. **Reach of reports:** a report follows relations only to the one record (n:1). Child tables are listed as
        `children` in the `FieldCatalog`; the hint `DesignStepProfile::REPORT_DIRECTION` also applies to the data
        model, so that no assistant promises reports across detail tables.
    12. **Document templates** only as an **inactive shell**: name, base table, skeleton from `TemplateSkeletons`
        (empty, letter, invoice, data sheet as in the form), file name and storage field; recipient from the skeleton,
        e-mail empty. An empty skeleton gets `<p></p>` because the definition requires content. The person writes the
        text and activates the template in the template editor, with its assistant if they wish.
    13. **Last applied:** on applying, the proposal stays in the session with its time (`last`); without a draft the
        preview shows it for reference, without plan and button (templates with a link into the editor). The Menus
        step shows today's menu tree instead.
    *Why:* One proposal type with the definition as the common language reuses the proven path of update and extension
    (plan, backup, local adjustment) instead of a write path per step; `allows()` limits what the AI may change in one
    place that can be tested. Roles without members and templates inactive, because the person should grant access
    and sending deliberately. Templates only as a shell, because content is better written in the editor with preview
    and its own assistant. Permissions checked twice, because they can be lost between proposal and applying.
    *Consequence:* New classes `DesignStep`, `DesignSteps`, `ReportsStep`, `MenusStep`, `RolesStep`, `TemplatesStep`,
    `DesignStepProfile` with `AppReportsProfile`, `AppMenusProfile`, `AppRolesProfile`, `AppTemplatesProfile`,
    `AppPartProposal`, `AppPartAssistant` and the tools under `App\Ai\Tools\Design`. Migration 141, plugin API
    unchanged at 1.19. Open: a list of child values in one cell (B-239, EdElling/SAFT-XT-planung#213), a test data step
    (B-241, #215, implemented in no. 75) and template content from the template assistant (B-245, #219, implemented in no. 76, replaces point 12 and
    `template_set` in point 2).

72. **Timeline (Gantt) as a display of its own in HTML/CSS, for lists only; rows of a list link to their record**
    (10.12.2026, B-244, EdElling/SAFT-XT-planung#218).
    1. **Display:** `gantt` in `ReportDefinition::VISUALS`. `GanttData` computes the position of the bars (start and
       width in % of the window, ticks, weekends, today) in PHP; the Blade view only draws; light, dark and print via
       CSS. No new npm or Composer dependency, no Chart.js.
    2. **Definition:** in `visual` the field keys `start`, `end` (required), `marker`, `color`, plus `colors`
       (value → colour from `ChartData::PALETTE`, which gets dark red `#991b1b` as its eleventh colour for this),
       `scale` (`week`, `month`, `quarter`) and `compact` (columns of the dashboard card, empty = the first). The fields
       need not be shown columns; they are in `fields`, not in `show`. `ReportQuery` reads them in addition,
       `ReportResult` puts them into the rows but not into the columns: table and export stay the list.
    3. **Check:** `visualReason()` allows `gantt` only for lists (no groups, values or cross table); `checkGantt()`
       requires start and end, date fields without a period for start, end and marker, a choice, number, yes/no or text
       field for the colour, colours from the palette and `compact` from the shown columns.
    4. **Gaps:** without start and end, and with the end before the start, into the list below the chart (“check
       dates”); only a start gives an open bar until today (if the start is after today, until the end of the window),
       only an end a marker. A bar ending after the marker is overdue. Date/time is shown by day.
    5. **View:** scale and start can be switched (`ViewReport::$ganttScale`/`$ganttFrom`, in the address as `scale` and
       `from`); the dashboard card is compact (chosen columns, bars, no switches, full width). The limit stays
       `reports.max_rows`.
    6. **Link to the record:** the query of a list reads `t0.id`; `ReportResult::$recordIds` keeps the id per row apart
       from the rows so that export and assistants do not get it. `ReportPresenter` builds the link with
       `DynamicDataPage::urlFor()` for bars and table rows. Not for grouped tables, not for base tables from a data
       snapshot and not in the editor preview.
    7. Editor (`DesignerState::$gantt` with field references, “Timeline” bar), report assistant (`ProposalSchema`
       `gantt`) and thereby also Design app; in the app package `saft-app/1` the timeline travels unchanged because it
       refers to field keys of the report, not to ids.
    *Why:* Chart.js from Filament only passes JSON options through; a time axis would need a date adapter (new
    dependency) and JS callbacks, colour per value and links would be awkward, Mermaid offers too little control. A
    calculation in PHP can be tested without a browser. The id apart from the rows because rows go to export and AI.
    *Consequence:* New class `GanttData`, no migration, plugin API unchanged at 1.19. Later if needed: lanes, holidays
    from a table, start plus duration, export as PDF or image.

73. **Empty values always sort last, ascending and descending, in reports and lists** (11.12.2026, B-242,
    EdElling/SAFT-XT-planung#216).
    1. **Rule:** NULL comes last in every sort, regardless of direction and database. There is no per-column choice
       ("empty first/last").
    2. **Dialect:** `QueryDialect::orderByEmptyLast()`; PostgreSQL `column ASC|DESC NULLS LAST`, MySQL/MariaDB
       `column IS NULL` before `column ASC|DESC`. The column may be an output alias: PostgreSQL allows aliases in
       ORDER BY only on their own, hence no portable expression `CASE WHEN … IS NULL` before the value.
    3. **Places:** `ReportQuery::orderBy()` (sort levels, default for groups, display columns of relations),
       `ReportResult::sortByPersonNames()` (group without a person last), the sortable columns of `DynamicTableBuilder`
       (also the default sort and relations via `field__label`); the crosstab already put empty values last. Connected
       tables without a query dialect (SQL Server) keep the database's order (`QueryDialectResolver::tryFor()`).
    *Why:* MySQL/MariaDB put NULL first when ascending, PostgreSQL last; the same report looked different per database
    (acceptance of #209, "without start" on top). Empty values at the end read best in both directions; a per-column
    choice would need definition, editor, assistant and list without a recognised need.
    *Consequence:* Visibly changed: PostgreSQL descending and MySQL/MariaDB ascending. No migration, plugin API
    unchanged (`QueryDialect` is not in the manifest). New places that sort use `orderByEmptyLast()`.

74. **Values of child records as a list in one column: one subquery per column, lists only** (11.12.2026, B-239,
    EdElling/SAFT-XT-planung#213).
    1. **Definition:** a report field with `child` (an active relation field of a child table pointing to the base
       table); `path` then leads onwards from the child table like any path, child step and path together at most three
       levels. In the editor `~<child>/<path>:<field>`, in the app package `child` as `table.field`.
    2. **Limits:** the child table is an active designer table of the same app (no connected table, no interface), the
       way back only via relation fields (not `report_links`). Only as a column of a list – not in groups, values,
       crosstabs, filters, formulas or the timeline; at most five such columns. Filters “has a child with …” (#226
       B-249), grouped reports (#227 B-250) and the other sources (#228 B-251) are separate topics.
    3. **Query:** one correlated subquery per column (`selectSub`) on the child table with its own aliases, no join in the
       main query – rows and sums never multiply, not even with several child tables. Child table and the tables of its
       path without deleted records and with the person's `RowFilter::apply()`; labels of a relation field without row
       access as in no. 37.
    4. **Dialect:** `QueryDialect::listAggregate()` (PostgreSQL `string_agg`, MySQL/MariaDB `GROUP_CONCAT` with
       `group_concat_max_len` 1 MiB while the report runs) sorts by the stored value, drops empty values and separates
       with the control character U+001F; `listParts()` joins display fields with U+001E.
    5. **Display:** `ReportResult` splits, formats each value as in a column (number, date, choice, yes/no, person,
       display fields), removes repetitions and caps at `reports.list_values` (20) with “… (+n)”; the cell is text joined
       by “, ”. Without children it is empty and sorts last as in no. 73.
    *Why:* a list per parent record with the values of its children (“OU: Finance, Building”) was only possible with the
    child table as base (one row per child). A join would have multiplied rows and sums; one subquery per column stays
    portable and keeps the effect within the cell. PHP removes repetitions because `DISTINCT` in `string_agg` ties the
    ordering to the text (numbers would then sort as text).
    *Consequence:* no migration, plugin API unchanged (`QueryDialect` is not in the manifest). A new query dialect
    provides `listAggregate()` and `listParts()`. Second read site of `ReportQuery` in `tests/Fixtures/read-sites.json`.
    The report assistant knows the `~` reference; its response schema keeps within the provider's limit of 16
    properties with unions (`ProposalSchema::MAX_UNIONS`; the timeline uses empty strings instead of null for that).

75. **Test data in the step "Test data" of "Design app": an own path next to the change plan, SAFT computes order and
    links, the AI only invents values, marked and removable permanently** (11.12.2026, B-241,
    EdElling/SAFT-XT-planung#215, APPS.md §7.1.3; addendum to no. 71). Decided on 11.12.2026:
    1. **Own path:** records are not part of the definition `saft-app/1`; the step is not a `DesignStep` and does not go
       through `ChangePlanner`/`ChangeExecutor`. On the page it follows *Document templates* (`TestDataService::STEP`), as
       a **form** without conversation: tables with checkbox and number, a hint for the AI.
    2. **SAFT computes order and reasons** (`App\Apps\TestData\TestDataPlanner`): targets of links first; if a circle
       remains, only required links count, a circle of them blocks (`CYCLE`). A table is blocked without the permission
       *create* (`NO_RIGHT`), with records other than test data, also in the recycle bin (`HAS_RECORDS`), or with a
       required link without target (`NO_TARGET`). There is no "draft app" flag.
    3. **SAFT sets the links:** links point to test data of the target, otherwise to existing records the person can see
       (master data of a lookup table, tables of other apps), spread evenly; person fields get the starting person,
       number sequences come from the `RecordWriter`, computed fields and files stay empty.
    4. **Data level 0:** the AI (`App\Ai\Design\TestDataAssistant`, purpose `AppDesigner`) sees app, tables, fields with
       required, limits and choices, table rules, business concept and the hint – never records, not even the targets of
       the links. Response schema without unions: `{rows: [{values: [{field, value}]}]}`, `field` as `enum`, `value`
       always text; SAFT converts and checks as for the import (`RecordImporter::convert`, `RecordChecker`). One
       correction round; then the valid rows stay, the others are skipped and reported.
    5. **One write path:** work `test_data` (`TestDataWork`), per block of at most 25 rows two steps (AI, then writing),
       every record in a savepoint via `RecordWriter::create()` with `WriteOptions::testData($run)`: origin `test_data`,
       run `testdata:<uuid>`, plugins, change log and row access as by hand. Limits: default 10, at most 50 per table and
       300 per pass.
    6. **Marking:** `app_test_data` (run with hint and summary) and `app_test_data_records` (table, key), migration 142.
       The list of a table and the record show the hint "test data".
    7. **Removing:** work `test_data_remove` (`TestDataRemoveWork`) deletes the remembered test records of the app
       **permanently** (`forceDelete`, also from the recycle bin and also edited ones), dependent tables first; if a real
       record points to a test record, the `DeleteGuard` keeps it and it is reported. Master data that were linked to
       stay untouched. No `UndoWork`: it returns to the state before the change (recycle bin, changed ones stay) and
       needs the change log.
    8. **Permissions:** `assistant.design` in the app and *create* per table (checked at the start and in every step);
       removing with *delete* per table, also without AI. No new permission.
    *Why:* test data make reports, templates and runs of a new app testable without exposing or mixing real data.
    Order, links and amounts are rules SAFT computes safely; a conversation would only have added cost. Master data as
    targets because lookup tables almost always hold real values. Deleted permanently because test data need no recycle
    bin and edited ones would otherwise remain.
    *Consequence:* new classes `TestDataPlanner`, `TestDataService` (under `app/Apps`, because the planner counts all
    records and `withoutRowAccess()` is forbidden under `app/Ai`), `TestDataAssistant`, `TestDataWork`,
    `TestDataRemoveWork`, models `AppTestData`, `AppTestDataRecord`; two read sites in `tests/Fixtures/read-sites.json`.
    Plugin API unchanged at 1.19 (`WriteOptions` is not in the manifest). A "test data" icon per list row is a separate
    topic.

76. **Document templates in the step "Document templates" of "Design app" with content from the template assistant,
    still inactive; the design model only sees a summary** (11 December 2026, B-245, EdElling/SAFT-XT-planung#219,
    APPS.md §7.1.3; addendum to no. 71, replaces point 12 and `template_set` in point 2). Decided on 11 December 2026:
    1. **Tool `template_draft`** instead of `template_set`: name, base table, description (up to 1500 characters) and
       optionally the file field. It calls `TemplateAssistant::propose()` with `checkPermission: false` (the permission
       of the step, `documents.manage` and `assistant.design`, is checked); the same name in the draft rebuilds from the
       current state. Question and problem go back to the model as with `report_draft` (no. 71, point 9). The design
       model puts the business concept into the description; the template assistant only sees the description and the
       placeholder catalogue (data level 0).
    2. **E-mail parts:** the answer schema of the template assistant has `email_to`, `email_subject`, `email_body` as
       text (`""` = no e-mail; no unions, `ProposalSchema::MAX_UNIONS`), filled only when sending is wanted and checked
       with the `TemplateChecker`. In the template editor, too, the form takes over non-empty e-mail parts; "Undo"
       restores them. `email_reply_to` and the QR bill stay with the editor.
    3. **Draft entry** `{name, table, description, file_field, recipient, body, file_name, email_*, note}`, content at
       most `TemplatesStep::MAX_BODY` (20,000) characters. `merge()` checks content and e-mail again with the
       `TemplateChecker`; entries without `body` (older drafts) get the skeleton as before.
    4. **Never the content to the design model:** the tool and `draftText()` only pass on `contentSummary()` (recipient,
       number of placeholders, sections, e-mail) and the note of the template assistant.
    5. **Templates stay inactive** (`allows()` unchanged); they are checked and activated in the editor with a sample
       record. The page shows a summary, the note and the collapsible source per template, no PDF preview, because a new
       app often has no records yet.
    6. **Cost:** one request of the template assistant per `template_draft` (at most one correction inside), logged
       under "documents" and counted in the shared daily limit.
    *Why:* the proven template assistant with its check and correction round writes the content better than a second
    path in the design model; the content stays out of its context so each round stays small and cheap. Inactive,
    because sending and effect should only be released after checking with a real record. Mask guardrails (MASKS.md
    §11) kept: step following the `DesignStep` pattern, definition `saft-app/1` unchanged, additions only.
    *Consequence:* new class `TemplateDraftTool`, `TemplateSetTool` is removed; view `filament.partials.app-design-item`.
    Plugin API unchanged at 1.19.

77. **Person tables in restrictions: `me('table')` and `has_role('Name')` as fixed values per person, only in the
    row access context** (11.12.2026, B-020 Z4, EdElling/SAFT-XT-planung#142, ROW_ACCESS.md §4.2, §4.3; addendum to
    no. 38 and no. 40). Decided on 11.12.2026:
    1. **`me('table'[, 'user_field'])[.field]`** appears only on the right of a comparison, with `=` or `<>`. The table
       is a designer table of the same app as the restricted table; if it has several user fields, the second argument
       is required. With a field it compares a field of the same kind (relations to the same table, persons with
       persons), without a field the record itself with a relation to the person table. At most one field follows
       `me()` (no paths for now).
    2. **Resolved as a fixed list:** one query per person and reference (`PersonRecords`, read site `scope: system`,
       without the recycle bin), held in `RowAccess` like the rules and flushed with them. `=` becomes `whereIn`, `<>`
       `whereNotIn` with a set value; text without case through the dialect (no. 41). Several own records combine with
       OR; no record, an empty value or no person (view as role without person, console) → not met. The hint “empty
       without person” (B-198) also applies to `me()`.
    3. **`has_role('Name')`** is a condition on the person's roles or, under “View as role”, the simulated ones. Roles
       of the table's app are allowed; the tree names the **role ID** (renaming is free), a deleted role makes the
       restriction invalid (closed, no. 37). Translated as `whereNotIn(x, [])` or `whereIn(x, [])` (1 = 1 or 0 = 1), so
       that `or` holds, without raw SQL.
    4. **Not in the selection** (no. 52) and not in field and report contexts; `has_role()` in rules follows with P2
       (RULES.md) on the same basis. *Addendum 11 December 2026 (P2.1, no. 78):* In rules, `has_role('Name')` is a fixed
       value per execution from the roles of the writing person in the app of the table; the rule names the role
       (case-insensitive), an unknown role is a validation error.
    5. **App definition:** `me.table_key`, `user_field_key`, `field_key` and `role_key`; the validator requires roles of
       the same definition; installing and updating create all roles first and then the restrictions; `app.saft_min` is
       `0.18.0` (`AppDefinition::SAFT_MIN_PERSON_TABLES`) as soon as a restriction names one of them.
    6. **Person attributes from SSO** (ROW_ACCESS.md §13 question 5): not now; `me()` covers them with app data.
    *Why:* Region, department or branch are business data of the app and belong in its tables, not in user management.
    As fixed values the list stays a single query and the field's index stays usable; the role does not need to see the
    person table for this. Roles by ID like fields (no. 38). Mask guardrails (MASKS.md §11): nothing on field or table,
    `saft-app/1` only extended.
    *Consequence:* new class `PersonRecords`, building blocks “Own record” and “Roles of the app” in the role form,
    `RowFilterAnalyzer::ROW_ONLY`; `me` and `has_role` no longer reserved; conformance cases with own record and roles.
    No migration; plugin API unchanged.
78. **Rules before run in the write path after the numbers and before the plugins; their functions become fixed values
    before the formula is compiled** (11 December 2026, B-142 P2.1, EdElling/SAFT-XT-planung#235, RULES.md §4, §5, §7;
    addendum to no. 48, no. 49 and no. 77). Decided on 11 December 2026:
    1. **Definition:** A rule is a `saft-process/1` definition with `kind: rule` in `process_definitions` (new
       `custom_table_id` and `sort_order`, migration 143). For rules the `ProcessValidator` hands over to the
       `RuleValidator`: trigger `on: record` with `table` (designer table of the own app), `events` from `created`,
       `updated`, `deleted`, `fields` only with `updated`, condition `when`; `phase` is `before` (`after` follows with
       P2.2); blocks `reject` (message, also per language, with `{{…}}`) and `set` (writable fields, not on delete). The
       effect is `record.update` on the base table (for `set`) and `record.search` on every table read; in P2.1 a rule
       does not read tables of other apps. Approval sets `custom_table_id`. Rules have no start permission and no
       instance; `ProcessService` refuses a start, lists, schedules and roles only see runs (`ProcessDefinition::runs()`).
    2. **Place in the writer:** `WritePhases` calls the `RuleEngine` after defaults, "copy from", sequential numbers
       and number sequences and before `RecordSaving` and the formulas; on delete after the delete guard and before
       `RecordDeleting`. If the table has rules, SAFT computes the computed fields first (answer to PROCESSES.md
       question 28, first part): conditions see current values, `changed()` also works for computed fields. Rules run
       before the plugins, so a plugin sees the values set and can still reject.
    3. **Rule formula context:** `RuleScope` replaces `changed(field)`, `old(field)`, `isblank(field)`, `user()` and
       `has_role('Name')` with fixed values before compiling; user fields of the record become their key as a number,
       so that `owner = user()` works. Afterwards the usual path of computed fields or bulk change computes (`today()`
       and `now()` allowed, because a value set is a one-off). `relation.field` and aggregates are read by the
       `Recalculator` without row access as for computed fields (no. 45); no new read site is created, the tables read
       are part of the declared effect.
    4. **Execution:** per table in the order `sort_order`, then key; blocks one after the other, later blocks and rules
       see values set. `reject` throws `BusinessRuleException` with code `rules.rejected` and the name of the rule, a
       formula error at run time `rules.failed`; both roll back the whole change. `RuleRegistry` (scoped, flushed when
       a definition is saved) holds the rules per table.
    5. **Approval:** Whether the approval still holds (`ProcessApproval::problem()`) is checked by the engine on the
       first execution per request; if it does not, the rule becomes inactive and the app's managers get a message,
       the change goes on without the rule. The immediate check on changes to roles and accounts is B-225 (question 17).
    6. **Log `rule_runs`** (migration 144, `app_id`): in P2.1 only "rejected" and "error". `RuleLog` (scoped) collects
       the rows and writes them after the writer's outermost transaction, also after a rollback; a trial (`trial`)
       discards them. A transaction of the caller around the writer rolls them back as well.
    7. **Without rules:** `WriteOptions::$rules` or `withoutRules()`; the origins `seed`, `recompute` and `numbering`
       never run rules. Connected tables have no rules.
    *Why:* Before the plugins and formulas a rule sits where a default sits too: its value counts for everything after,
    and a rejection costs nothing. Fixed values instead of new nodes keep the formula analyzer, evaluator and translator
    unchanged. Logging outside the transaction shows exactly the rejections that would otherwise vanish without trace.
    *Consequence:* New classes under `App\Processes\Rules`, model `RuleRun`, resource "Automation › Rules" (menu,
    migration 145) with editor, validation result, summary and approval as for runs. No new read site; plugin API
    unchanged. After phase, chains, trial and rule graph follow with P2.2, the "If … then" form with P2.3.

79. **Rules after run catalogue commands in the save transaction; follow-ups inherit the identifier of the triggering
    write, chains end after five levels** (11 December 2026, B-142 P2.2, EdElling/SAFT-XT-planung#237, RULES.md §6, §7,
    §10.1; addendum to no. 47, no. 49, no. 63 and no. 78, PROCESSES.md questions 27 and 28). Decided on 11 December 2026:
    1. **After phase:** `phase: after` with `command` blocks: `record.create` (target table of the own app, values as
       formulas, optionally `unless_linked: <relation>` – created only if no record of the target table points to this
       one yet; the relation is set), `record.update` on the **master record** via a relation field (`record`) or on
       **children** via a relation (`children`, `via`, optionally `where`; internally `record.update_where`, limit
       `commands.set_max`) and `notify` (to `starter`, a role or a user field, placeholders `{{…}}`). `reject` and
       `set` do not exist after, commands not before; `record.delete` and sets from queries stay excluded in rules.
       The effect names `record.create`, `record.update`, `notify` and `record.search` of the tables read.
    2. **Place in the writer:** `WritePhases` calls `RuleEngine::after()` after the sums and the file sync and before
       `RecordSaved`, or on delete after the propagation and before `RecordDeleted` (not on permanent delete). The
       commands run through the `CommandExecutor` with the context `CommandContext::forRule()` (actor "declared
       effect", no. 49; in the architecture test only in `RuleActions`): rights from the approved effect, no row access
       of the person (`WriteOptions::rule()`, answer to question 28, second part), validation rules of the target
       table always. If a command fails, the whole change rolls back (`rules.failed` with the rule's name);
       notifications go out after the commit.
    3. **Chains:** `RuleChain` (scoped) counts the depth per outermost write; the maximum depth is fixed in
       `config/commands.php` (`rule_chain_max_depth`, 5, no environment variable). Beyond it the engine stops with
       `rules.chain_depth` and rolls back. The same rule runs only once per record in a chain (cycle). `rule_runs`
       gets `chain_id` and `depth`. The **rule graph** (`RuleGraph`) warns on validation if other active after rules
       lead back to the base table through their write targets; this is not forbidden.
    4. **Reading via relations in runs** (rest of question 28): `relation.field` in values, conditions and
       placeholders of runs for everyone is read by the `Recalculator` without row access; the table is part of the
       declared effect as `record.search`. Personal runs, assistant proposals and the post-filter of a selection
       rejected it at first; no. 119 (B-259) decides it for them.
    5. **Undo** (question 27): Changes by rules inherit `run` of the triggering write and carry `rule` (definition, key,
       version) in the log. `ProcessUndo` and `BulkUndo` take these follow-ups along (`UndoLog::ruleFollowUps()`),
       before their own entries; the undo itself runs without rules. "Undo" in a record's history (B-173) is an
       ordinary save and runs rules. Notifications cannot be undone; the summary says so.
    6. **Log:** The history shows "(by rule "Name")" for such entries; runs stay unmarked.
    7. **Trial:** `RuleTrial` runs the version in the editor (also unapproved, `RuleRegistry::trying()`) with a record
       the person can see, in `RecordWriter::trial()` – "created" as a copy, "updated" with field and value, "deleted";
       all rules of the chain run along, and at the end everything is rolled back. Only with *Processes: manage* and
       the declared rights (as for approval). The result is a trace in words (`RuleTrace`) without record values;
       `rule_runs` gets nothing, notifications do not go out.
    *Why:* A follow-up change in the same transaction can never be left half done; the catalogue already brings
    validation, rights and logging. A fixed depth and cycle detection keep chains finite without forbidding cycles that
    make business sense. If the follow-up inherits `run`, an undo is complete.
    *Consequence:* New classes `RuleActions`, `RuleChain`, `RuleGraph`, `RuleTrace`, `RuleTrial`, action "Trial" in the
    editor; `WriteOptions::$source`, `CommandContext::ORIGIN_RULE`, `UndoLog::ruleFollowUps()`; read sites in
    `RuleActions` (system), `RuleTrial` and the action (person). No migration; plugin API unchanged. The "If … then"
    form and the latest executions follow with P2.3, the trigger `manual` with P2.4.

80. **The "When … and … then" form is a view of the JSON document; required fields set by a rule are checked by the
    write path after the rules; "Recent runs" show `rule_runs` without values** (11.12.2026, B-142 P2.3,
    EdElling/SAFT-XT-planung#239, RULES.md §4.1, §7.5, §7.6, §10.1; addendum to no. 78 and no. 79).
    Decided on 11.12.2026:
    1. **Form as a view:** `RuleDocumentForm` maps a `kind: rule` document to the form state (`state()`) and back
       (`document()`); both ways yield the same document. When: table, phase, events, fields; And: condition in the
       formula editor (context `FormulaContextKind::Rule` with `changed`, `old`, `isblank`, `user`, `has_role` and the
       aggregates); Then: before `reject` and `set`, after `record.create` (with `unless_linked`), `record.update` on
       the master record or children (`via`, `where`) and `notify`. Template "Field switches to value"
       (`switchesTo()`: `changed(f) and f = 'v'`). Every input rewrites the JSON through `SyncsRuleDocument`, the
       `ProcessValidator` derives the effect; an input in the JSON fills the form. What the form cannot represent
       (unknown keys or blocks, blocks of the other phase, values of the wrong type) locks it; then only the JSON
       applies. Changing the phase with steps asks first, because the steps are dropped. The summary is unchanged.
    2. **Required fields after the rules:** `RuleRegistry::setsOnCreate()` names the fields an active before rule sets
       with `set` on creation. The form does not require them on creation (hint "Set by the rule … on saving"),
       `RecordChecker::hasDefault()` and `check()` treat them as preset (import, commands, plugin API). After the
       before rules `RuleEngine` checks the required fields and rejects empty ones with `rules.required`. Without rules
       (`WriteOptions::withoutRules()`) required fields apply as before. The validator warns with
       `rules.required_set` if the rule does not run on creation, and with `rules.required_set_condition` if a
       condition can skip the setting.
    3. **Detailed log:** `process_definitions.log_verbose` (migration 146) additionally writes `executed` and `skipped`
       (condition false) to `rule_runs`. On creation `RuleLog` fills in the key after the insert. "Recent runs"
       (`RuleRunsRelationManager`, for everyone allowed to edit the rule) shows outcome, trigger, record (linked only
       with read access to the table), person, time, chain, version, duration and message, never record values. The
       system task `rule_runs_prune` (migration 147, daily 03:35, 30 days) prunes the log.
    4. **Import without rules:** The import dialog offers "Do not run rules" if the table has active rules and the
       person has *Processes: manage* for the app; the work `record_import` then reads `rules: false` and writes with
       `WriteOptions::import()->withoutRules()`. The required-field check follows the switch.
    *Why:* One document as the single truth keeps validator, approval, versions and assistant unchanged; the form only
    makes the common case easy. Only after the rules does the write path know whether a required field really stays
    empty. The log without values shows that and why a rule ran, without spreading personal data.
    *Consequence:* New classes `RuleDocumentForm`, `RuleWhenThenForm`, `RuleFormulaContexts`, `SyncsRuleDocument`,
    `RuleRunsRelationManager`, `RuleRunsPruneTask`; `FormulaContextKind::Rule`, `RuleRun::SKIPPED`. Migrations 146 and
    147. No new read site; plugin API unchanged. The trigger `manual` follows with P2.4.

81. **The assistant for rules works in the rule's editor like the one for runs: design mode, data level 0, one rule
    per page, apply into the JSON** (11 December 2026, B-258, EdElling/SAFT-XT-planung#236, RULES.md §10.2; addendum
    to no. 69, 78 and 80). Decided on 11 December 2026:
    1. **Button and permission:** "Create rule" and "Edit rule" have the **Assistant** button with the dock from no. 67
       and the answer buttons (B-252). It needs the same permission as for runs, `processes.assistant`, now **AI
       assistant: Automation** (for runs and rules; no migration), plus the permission of the page and the main switch.
       The model in the AI settings is likewise called "Automation" (`AiPurpose::Processes`).
    2. **Turn and tools:** Each turn is the work `assistant_turn` (no. 57) with the profile `RuleFormProfile` (context
       `{assistant: rules, subject}`). Tools: `rule_trigger` (table, events, fields, condition, phase, name,
       description; changing the phase removes the blocks of the other phase), `rule_step` (add, replace, remove a
       block by its id) and `rule_check`, plus `schema`, `validate` and `ask_user`. Every tool returns the check result
       of the `RuleValidator` with path and code; the model fixes an error once, if it remains it tells the person. The
       model sees **data level 0** only, no record and no trial run (that needs a record; the person runs it on the
       page).
    3. **One rule per page:** The draft (`assistant_sessions.draft`, type `process.rule`, `RuleDraft`) starts with the
       rule in the editor; changes by hand and in the "When … then" form count. If one block needs a different
       condition than the rule, the assistant describes the second rule and points to "Create" in the list instead of
       building it here (it would replace the first).
    4. **Apply:** puts the rule into the JSON, without name and description and with the derived effect; the "When …
       then" form follows from it (no. 80). When creating, it fills empty name, description and key (from the name).
       **Undo** restores JSON, form, name, description and key. Below the draft SAFT shows the check, warnings and the
       summary without AI. Saving is done with **Create** or **Save**; the rule takes effect only after approval. The AI
       never saves or approves.
    5. **Explain:** On request the assistant explains the rule in more detail and changes nothing; the summary stays
       without AI (RULES.md §10.1).
    6. **Collapsed:** "When … and … then" and "JSON" are collapsed on the pages of a rule, also when creating.
    7. **Stricter checker (addendum to no. 78):** Blocks `reject` and `set` only know `id`, `block` and `message` or
       `values` (`RuleFormat::REJECT_KEYS`, `SET_KEYS`); any other key, such as a condition per block, is the error
       `processes.unknown_key`. Before, it passed silently and had no effect (found with the AI probe).
    *Why:* Rules from words are the most frequent wish for automation; in the editor, check, version and approval stay
    unchanged, the assistant only fills the document. One permission for runs and rules because both are process
    definitions and the page requires *Processes: manage*. The stricter checker prevents a rule from acting differently
    than it looks.
    *Consequence:* New classes `RuleFormAssistant`, `RuleFormProfile`, `RuleDraft`, `RuleTriggerTool`, `RuleStepTool`,
    `RuleCheckTool`, trait `AssistsRule`; what is shared with runs lives in `LoopFormAssistant` and
    `AssistsWithAgentLoop` (`ProcessFormAssistant` and `AssistsProcessDefinition` build on them). Both profiles name the
    button "Apply" in the language of the person. No migration, no new read site; plugin API unchanged.

82. **The button of a rule is a rule without saving; the personal rule only sends "Message to me"** (12 December 2026,
    B-142 P2.4, EdElling/SAFT-XT-planung#242, RULES.md §4.1, §10, PROCESSES.md question 40; addendum to no. 51,
    78–81). Decided on 11 December 2026, labels after the acceptance on 12 December 2026:
    1. **Trigger `manual` (question 40):** A button is a rule with `trigger.events: ["manual"]`, not a run without
       preview (background, instance, one transaction per hit) and not a process with `@record` (needs wait points).
       `manual` stands alone, without `fields`, with `phase: after` and the same commands as after saving; `when` is the
       precondition per record (`changed()` false, `old()` the stored value, `user()` the person clicking). Starting a
       run with a "record" parameter from the row remains a separate topic.
    2. **Execution (`RuleButton`):** one click is one writer transaction over all selected records, all or nothing
       (`rules.failed` with the name of the rule), at most `APP_DATA_BULK_MAX` records, loaded with the row access of
       the person (read site `scope: person`); hidden rows do not take part. Each click has an id `rule:<uuid>` as
       `run`, inherited by the consequences; the button is level 1 of the chain. With `manual`, `rule_runs` always
       records "executed" and "skipped". Undo per click does not exist yet (follow-up issue).
    3. **Permission and place:** permission per rule `processes.run.<key>` as for runs ("Run rule: name" in the role
       form), created by `ProcessPermissions::sync()` for approved button rules. The button is shown to whoever may
       manage or has the permission and sees the table: as row action and bulk action in the data view and in detail
       tables (`RuleButtonActions`), not in the trash, with a confirmation in the SAFT dialog (no. 68) including the
       summary and the count. The trial run knows the mode "button"; form and assistant know the event.
    4. **Personal rule (no. 51):** a rule with `owner_id`, events `created`/`updated` with `fields` and `when`, phase
       after, exactly one block `notify` to `{"owner": true}`, without effect and without approval. The checker in mode
       `personal` only admits this form; condition and placeholders read only fields of the record itself.
       `PersonalRules` saves like `PersonalProcesses`: permission *Own automations* (`processes.own`) and *view* on the
       table, every valid version applies at once, at most 20 per person and app (`commands.personal_rules_max`).
    5. **Execution of the personal rule:** `RuleEngine::after()` evaluates the condition with the owner as `user()`,
       writes nothing, does not count towards the chain and never blocks saving (an error goes to `rule_runs`). After
       the commit `PersonalRuleNotifier` checks as the owner (switching the person like `WorkRunner::within`): account
       active, permission, table and row visible (read site `scope: person`), then `Bell::send` with a path link
       (no. 64). The owner's own changes notify nothing. Per rule at most 5 single messages, then one summary message
       with a link to the table; counted per request or work, not per outermost write (each record of an import is a
       write of its own). No trial run, no demo data, no `withoutRules()`.
    6. **Resting and deleting:** Without the permission, without view on the table or with an inactive account the rule
       rests; the list names the reason. When the account is deleted, SAFT deletes its personal rules (otherwise
       `owner_id` would be null and the rule one for everyone). *Replaced by no. 116:* only on permanent deletion.
    7. **Interface:** "Automation › Rules" is also visible with *Own automations*; the owner sees her personal rules,
       the management all of its apps with badge and filter and may view and switch off others' rules, only the owner
       changes them. The button is called **"Personal rule …"**, the action **"Message to me"** with the hint that own
       changes and records not visible notify nothing; in rules for everyone the action is called **"Message to …"**.
       The rule assistant does not appear on personal rules; it knows the roles of the app and points to the personal
       rule for "me". Personal rules are not exported.
    *Why:* The button needs neither preview nor background, but approval, permission and chain like every rule; one
    transaction per click is understandable for the person. The personal rule applies without approval and must
    therefore be narrow: change nothing, only notify the owner, only what she may see. The acceptance showed that
    "Notify me" as a name promises more than the rule keeps (own changes); hence the same terms as in rules for everyone
    and the hint at the action. Reminders by date are runs with a schedule, not rules.
    *Consequence:* New classes `RuleButton`, `RuleButtonActions`, `PersonalRules`, `PersonalRuleNotifier`;
    `RuleFormat::MANUAL`, `OWNER`; `RuleValidator` with mode `personal`; two new read sites with `scope: person`. No
    migration; plugin API unchanged. Follow-up issues: undo per click, proposal in data mode and trial run for personal
    rules, message to specific persons (B-262, EdElling/SAFT-XT-planung#243).

83. **Approvals are checked right after a change; open instances wait for the new approval** (12 December 2026,
    B-225, EdElling/SAFT-XT-planung#180, PROCESSES.md question 17, RULES.md §7.4; addendum to no. 49).
    1. **Triggers (`ApprovalTriggers`):** a permission removed from a role or person, a role removed (spatie events,
       `permission.events_enabled`), a role or permission deleted (members before deleting), an account deactivated or
       deleted, an app deactivated, a table or field deactivated, renamed, changed in type or deleted. Granted
       permissions and roles trigger nothing. Permissions and roles change only through spatie's methods; the forms
       for roles and persons, which save via `sync()` past spatie, report themselves after saving (architecture test,
       rule 12).
    2. **Check (`ApprovalWatch`, scoped):** The triggers report persons and apps; after the response (`defer()`, also
       on an error) the collector checks the affected runs and rules for everyone (active, approved version, without
       `owner_id`) once per definition with `ProcessApproval::problem()`. For persons these are the definitions whose
       current version they approved, in all apps; for apps and the data model all definitions of the app.
    3. **Effect (`ProcessApproval::invalidate()`):** only on the change from active to inactive, under a row lock:
       reason in `process_definitions.approval_problem`, open instances held, for rules a row in `rule_runs` (outcome
       `invalidated`, trigger `approval`, reason as message), notification to the app's managers via `Bell::send` with
       a path link (no. 64) and the number of paused instances. Later checks (start, RuleEngine, runner) do not report
       the same approval again.
    4. **Hold (`ApprovalHold`, `process_instances.approval_hold`, migration 148):** A running instance becomes
       "paused", a waiting one stays before the preview, a paused one stays paused; log row `~approval` with code
       `processes.approval_invalid`. `ProcessService` refuses confirming and resuming (`processes.approval_hold`);
       cancelling works. The waiting time (B-223) keeps running. The `ProcessRunner` checks before every piece and
       holds, even without a trigger (e.g. permissions via a plugin).
    5. **New approval:** If the same version is approved again, the hold ends; resuming or confirming is done by hand.
       If another version is approved, held instances of the old version are cancelled (`processes.approval_replaced`,
       notification to the person who started it).
    6. **Scope:** Personal runs and rules (no. 51) have no approval and stay dormant as before; assistant runs (no. 65)
       act as the approving person and are not affected.
    7. **Interface:** column "Active" with a warning sign and the reason, section "Approval invalid" on the page of the
       run or rule, states "Paused: approval invalid" and "Waiting (approval invalid)" on the instance.
    *Why:* A run whose approval nobody stands behind any more should not go on until the next start. Checking after
    the response does not hold the person up: an app has a few to a few dozen definitions, and a change usually
    affects few approving persons; a work (`WorkType`) would be too much because start, RuleEngine and runner catch the
    case anyway if the check fails. Resuming by hand because time passes and data changes between hold and approval.
    *Consequence:* New classes `ApprovalWatch`, `ApprovalTriggers`, `ApprovalHold`; migration 148;
    `RuleRun::INVALIDATED`, `RuleRun::APPROVAL`; `ProcessInstance::HELD`/`HELD_WAITING` for display only; architecture
    test rule 12. No new permissions; plugin API unchanged.
    *Addendum P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): An instance held at a wait point for time is not
    woken; `wake_at` stays. If the same version is approved again, it continues **by itself** on the next pass of the
    task once the time is over (deviation from item 5: at a wait point for time there is nobody to resume). Paused
    instances are still resumed by a person (no. 86 item 7).
    *Addendum P6b.2b* (15 December 2026, EdElling/SAFT-XT-planung#284): the hint "Approval invalid"
    (`ApprovalProblemSection`) checks the approval of the current version again when shown
    (`ProcessApproval::problem()`). When the reason no longer applies (permission returned, table active again), it
    says "The reason no longer applies: 'Approve version N again' makes the approval valid again" instead of "Check
    the rights …". The definition still stays switched off until a person approves again (item 5 unchanged);
    `approval_problem` remains the reason of the switch-off.

84. **Forms for rules and runs consist of building blocks per block type; the "Steps" form of a run is a view of the
    JSON** (12 December 2026, B-261, EdElling/SAFT-XT-planung#241, PROCESSES.md §12, RULES.md §10.1; addendum to no. 69
    and no. 80). Decided on 12 December 2026:
    1. **One building block per block type, in two layers.** `App\Processes\Forms` maps blocks of `saft-process/1` to
       the state of a form and back (`BlockPart`: `SelectPart`, `PreviewPart`, `ForeachPart`, `IfPart`, `CreatePart`,
       `UpdatePart`, `ChildrenPart`, `DeletePart`, `NotifyPart`, `SetPart`, `RejectPart`); the registry `BlockParts`
       maps lists of blocks at any depth, `BlockIds` keeps ids stable and unique.
       `App\Filament\Support\ProcessBlocks` holds the fields per block; they only know the host (`BlockHost`,
       `RunHost`), not rule or run.
    2. **Rules and runs share create, change, notify and the values.** What differs is an option of the block:
       `unless_linked` versus `as`, table and record always or optional, the recipients. `RuleDocumentForm` and
       `RuleWhenThenForm` have been moved onto them, with unchanged state, document and behaviour.
    3. **"Steps" form** (`RunDocumentForm`, `RunStepsForm`, `SyncsRunDocument`) for runs for everyone and personal
       runs: parameters → selection (table, filter, sort order) → preview → per hit change, create, delete, notify,
       plus `if` with commands in "then" and "otherwise". Every input rewrites the JSON, the `ProcessValidator` derives
       the effect (personal: none); an input in the JSON and "Apply" of the assistant fill the form. `key`, `name`,
       `description`, `trigger`, `schedule`, `limits` pass through unchanged.
    4. **The whole form is locked** by unknown keys at root, parameter or block, a shape other than `select` →
       [`preview`] → `foreach`, commands without a block (`record.create_each`, `record.update_where`,
       `document.generate`, `record.restore`), `if` inside `if`, a preview or loop over another set. Then the JSON
       applies. The mapping itself carries any depth; only the form sets the limit.
    5. **Formula editor:** filter in the selection context, conditions and values with the functions of bulk change,
       plus the groups "Parameters" (`param(x)`) and "Variables" (`@name`); checked with `ProcessExpressions` and a
       `ProcessScope` built from the form as in the checker. No new `FormulaContextKind`, no new set of functions.
    6. **Display:** the section and its four parts are collapsed and carry a short note; steps and parameters are
       collapsed and name the essentials, a new entry is open.
    *Why:* The block editor of P5 needs exactly these building blocks; built per block type instead of as a fixed
    sentence, the form causes no extra work later, P5 adds nesting, free order and the blocks of P3. The document as
    the single truth keeps format, versions, checker, approval (no. 49, 83), summary and assistant (no. 69) unchanged.
    Locking the whole form is unambiguous; locking step by step belongs to P5.
    *Consequence:* New classes under `App\Processes\Forms` and `App\Filament\Support\ProcessBlocks`, `RunBlockHost`,
    `RuleBlockHost`, `RunFormulaContexts`, `RunStepsForm`, traits `SyncsDocumentForm` and `SyncsRunDocument`;
    `ProcessValidator::ROOT_KEYS` is public. No migration, no new permission, no new read site; plugin API unchanged.

85. **The AI help for formulas sits in the formula editor: an input line in the dialog, a guide built from the
    formula context, data level 0** (12 December 2026, B-267, EdElling/SAFT-XT-planung#248, FORMULA_SPEC.md §1,
    AI_AGENTS.md §13.7; addendum to no. 46 and no. 67). Decided on 12 December 2026:
    1. **Place:** "formula from words" and "explain formula" belong to the `FormulaEditor` (no. 46), not to another
       assistant. They therefore apply at every place that uses the editor (computed field, "assign when", row
       restriction, reports, bulk change, "When … and … then" of rules, "Flow" of runs), without changes at the
       call sites.
    2. **Form (deviation from no. 67):** a line "Describe what the formula should do" with the button **Suggest** in
       the dialog of the editor, no docked panel. The editor is a dialog itself (in bulk change a dialog within a
       dialog); the docked panel belongs to the page and would lie underneath. The help is one question with one
       answer, not a conversation: no `AssistantSession`, no history; the current formula is sent along so that
       "change it so that …" works.
    3. **Flow:** within the request, not as work. There is no tool loop (no. 57 concerns that), but one call with a
       fixed JSON answer through `AiConversation` and at most **one correction round**: the check is
       `FormulaContext::check()` of the place, the error message goes back once. Only a formula that passes the check
       is shown; otherwise the formula in the editor stays unchanged and the person sees the reason. A question from
       the model (missing field, unclear detail) appears as text below the line. Time limit `AI_TIMEOUT`, description
       at most 1000 characters, daily limit of the person; every request is in the change log (event `assistant`,
       area `formulas`).
    4. **The AI never saves:** the suggestion stands in the dialog, below it the check and the example as before and
       a sentence in words as long as the formula is the same. **Previous formula** restores the state before the
       suggestion. The formula reaches the form only with "Apply"; saving happens at the place as before.
    5. **Guide from the context:** `App\DynamicData\Formula\FormulaGuide` builds the guide for the model from the
       `FormulaContext`: notation per kind (`syntax()`), operators and functions from
       `FormulaContextKind::operators()`/`functions()` with the explanations of the buttons in English
       (`functions()`) and the building blocks of the place as they are to be inserted (`blocks()`). Reports thus get
       `[Label]` and ";", the row restriction its subset, runs `param(x)` and `@name`; a place without fields says
       so. The parts are cut so that the table, report and rule assistants can later use them instead of their own
       texts; they have not been switched.
    6. **Data level 0:** the model sees names, labels, data types and field descriptions (B-172), the current
       formula and the person's description, plus the fixed hint text of the empty place. Never records, never the
       example of the place. Stored values of choice fields only with the setting "Transfer values of choice
       fields"; the building blocks carry them and the field description as separate entries
       (`FormulaContext::facts()`).
    7. **Permission and model:** app permission `assistant.formulas` (**AI assistant: Formulas**, migration 149),
       checked in the app of the place (`FormulaContext::$appId`), without one in the current app; in addition the AI
       must be set up and the main switch on. If one is missing, the line and "Explain formula" are missing and the
       editor looks as before. Purpose `AiPurpose::Formulas` ("Formulas" under "Model per assistant"). Language and
       form of address through `AppLocale::aiLanguage` (B-246).
    *Why:* Formulas require technical understanding at every place; bulk change, row restriction and "assign when"
    had no assistant a help could attach to. In the editor one implementation serves all places, and the check of the
    place already exists. A permission of its own because these places share no assistant permission. A guide from
    the function matrix instead of hand-written texts per assistant keeps model and checker together: a new function
    appears in the guide with its entry.
    *Consequence:* New classes `FormulaGuide`, `App\DynamicData\Assistant\FormulaAssistant`, `FormulaSuggestion`,
    view `formula-editor-ai`; `FormulaContext` building blocks with `type`, `description`, `values`. No new `.env`
    variable, no new read site; plugin API unchanged. Open: bulk change from one sentence in Assistant · Data and
    switching the existing assistants to `FormulaGuide`.

86. **Processes are the third kind of definition; a wait point for time is a wake time on the instance, and waking
    happens without a person** (12 December 2026, B-142 P3.1, EdElling/SAFT-XT-planung#250, PROCESSES.md §6.2, §7.3,
    §7.4, §15, questions 34 and 44; addendum to no. 48, 49 and 83). P3 is cut into four stages (P3.1 time, P3.2
    events, P3.3 people, P3.4 repeat, subprocess, control); decided for P3.1 on 12 December 2026:
    1. **Kind `process`:** blocks `command`, `if`, `wait`, `fail`, `end` at any depth, manual start with parameters
       (`trigger.on: manual`). The record of the process is a parameter of type `record` (`param(x).field`, B-234).
       The validator rejects `select`, `foreach`, `preview`, `human`, `repeat`, `call`, a schedule and
       `limits.expire_hours` with a pointer to their stage; `wait` in rules and runs stays rejected, as do
       `record.create_each` and `document.generate` with `collect` in processes. There are no personal processes and
       no processes from the assistant (P6a.2, P6b.2).
    2. **`wait`:** exactly one of two. `until` is a formula resulting in a date or a point in time (a date wakes at
       00:00), `for` is `{ "minutes" | "hours" | "days": n }` from reaching the wait point. If the time is not in the
       future, the wait point does not stop (journal line `processes.wait_elapsed`). `when`, `on`, `timeout` come
       with P3.2.
    3. **One piece, one transaction:** `App\Processes\ProcessFlow` runs from the position to the next wait point or
       to the end, through `RecordWriter::batch()` on both connections; commands, step journal and the new state of
       the instance are written together. If a command fails, the piece is rolled back and the instance is “failed”.
       The **position is a path** in the tree (`[2, "else", 0]`), so that a wait point can sit in a branch. `today()`
       and `now()` apply per piece, not from the start. Variables (`as`) survive wait points. Commands are still
       executed by the `ProcessRunner` (`runBlock()`), which alone creates the actor (architecture test rule 10); the
       carrier stays `ProcessWork`, no new `WorkType`.
    4. **Waking:** `process_instances.wake_at` (migration 150), no table of its own. The system task **Continue
       processes** (`process_resume`, migration 152) runs every 5 minutes (`Frequency::EveryMinutes`, system tasks
       only, not selectable) and executes the next piece of every due instance right away
       (`ProcessService::wakeDue()`). Without cron the web cron takes over (#54); without either, the list of
       processes, the page of a process and the instance page wake on opening, for at most
       `ProcessService::WAKE_ON_PAGE_SECONDS`. Nothing is woken while the app is locked (no. 33) or the approval is
       not valid (no. 83). **Continue now** skips the remaining waiting time, only with *Processes: manage*, with a
       confirmation in the SAFT dialog (no. 68).
    5. **Who acts (question 34, part stored definitions):** the declared effect; after a wait point without a person,
       whoever wakes. The result does not depend on whether the task, a page or the administration woke the instance.
       `user()` and `has_role()` do not exist in the formula context of runs and processes; the effect shows only in
       the missing `causer` in the activity log.
    6. **Several instances, no expiry (question 44):** a process runs several times side by side; the lock “already
       running” (no. 48) applies to runs only. A wait point sets no `expires_at`, and a paused instance of a process
       does not expire either. If a piece stops while nobody is watching (failed or paused at a limit), the starting
       person, if active, and the administration of the app get a notification with a path link
       (`ProcessNotices::stoppedUnattended()`, no. 64).
    7. **Approval (no. 83):** a waiting instance is held and not woken. Same version approved again: it continues by
       itself once the time is over. Another version: cancelled as before. Without a hold an instance finishes with
       its version (PROCESSES.md §7.5).
    8. **Interface:** an entry of its own **Automation › Processes** (`ProcessResource`, system menu
       `automation.processes`, migration 151) with a list (column “Open instances”), a form (JSON with check result,
       summary in sentences and effect), approval and start. No “Steps” form (no. 84 stays reserved for runs; the
       building blocks for `wait` come with the block editor of P5). The instance page is that of the runs: “Waiting
       until …”, no counters, no undo (`ProcessInstancePolicy::undo` is false for processes until P3.4). No new
       permission: *Processes: manage* and per definition `processes.run.<key>`, in the role form “Start process:
       name”.
    *Why:* Waiting for time needs no subscription, only a wake time; creating `process_waits` now would fix P3.2
    before its questions (18, 29) are decided. A task type instead of a call of its own keeps background work with
    one mechanism; five minutes, because “hourly” would be too coarse for `for: 2 hours`. Without a person after the
    wait point, because otherwise chance decides whose rights a piece runs with. No expiry, because expiry protects
    runs from the lock per definition, which does not exist here, and a process would lose its state after weeks.
    JSON only, because a process needs nesting and free order, that is, the block editor of P5.
    *Consequence:* New classes `ProcessFlow`, `App\Tasks\Types\ProcessResumeTask`,
    `App\Filament\Resources\Processes\*`; `ProcessService::wake()`/`wakeDue()`, `ProcessInstance::WAITING_TIME`
    (display only), `ProcessFormat::PROCESS`; migrations 150 to 152. Example “Rechnung nachfassen” in the seeder of
    the music school. `RecordChoices::labelOf()` shows the key instead of a 403 on the instance page without read
    access (also applied to runs). No new `.env` variable, no new permission, no new read site; plugin API unchanged.
    Open: P3.2 to P3.4.    *Addendum B-270* (15 December 2026, EdElling/SAFT-XT-planung#254, PROCESSES.md §7.3, §15): the job of a piece
    always ends as "done", whatever the state of the instance; the bell therefore said "'Run' is done" at a wait
    point, before the preview and after a failure too (only when the piece ends without a browser: queue or
    scheduler). Now the job type decides on the notice: optional interface `App\Work\ConcludesItself`
    (`conclusion(WorkItem): ?Notification`, not in the `ApiManifest`), which `ProcessWork` passes on to
    `ProcessNotices::pieceConcluded()`; the `WorkNotifier` still sends through `Bell` (no. 64), only to the starting
    person and only when they were not watching. By the state of the instance, with name and link to the instance:
    done, failed, paused ("Process '…' is …" or "Run '…' is …"); a run before its preview says "is waiting for the
    preview to be confirmed" with the number of hits and the expiry. **No notice:** at a wait point of a process
    (time, record, task, job, subprocess; volatile instances too), for a scheduled preview
    (`waitingForConfirmation()`), for a hold of the assistant (`AdHocActor::notify()`), on cancel and expiry, and for
    instances nobody started knowingly (on save, from a rule, as a subprocess; there `stoppedUnattended()` alone
    decides, item 6 and no. 90 unchanged). In the list "Jobs" the type is called "Run or process". *Why:* waiting is
    not a result, and one notice per piece would be noise with `repeat`; a task announces itself. No migration, no
    new permission, plugin API unchanged.
    *Addendum acceptance 0.19* (21 December 2026, finding B3): after a wait point the notice never arrived. The piece
    runs there without a person (no. 86 item 4) and right in the request (`ProcessService::reopen()` →
    `startAndAdvance()`, "watched"), so the `WorkNotifier` found neither recipient nor reason. Now
    `ConcludesItself::recipient(WorkItem)` names the recipient – for `ProcessWork` the person of the instance, not that
    of the job – and `reopen()` reports a piece that ends in the request as under the scheduler: nobody watches after a
    wait point, not even whoever completed the task or wrote the record. If the last piece of a process has already put
    something into the person's bell ("Reminder: …", "Payment deferral approved"), "is done" is left out; failed,
    paused and the result of a run always come. Plugin API unchanged (interface not in the `ApiManifest`).

87. **A process can run for a record: start on save or from a rule after the commit, waiting for a record through a
    subscription that the write path marks** (12.12.2026, B-142 P3.2, EdElling/SAFT-XT-planung#251, PROCESSES.md
    §6.2, §7.3, §15, questions 18 and 29, RULES.md §5; addendum to nos. 33, 34, 48, 79, 82, 83 and 86). Decided on
    12.12.2026:
    1. **Process for a record:** `trigger: { "on": "record", "table": … }` on a designer table of its own app. The
       record is read fresh in every piece as `@record` and is the hit of commands without `table`/`record`;
       `as: record` is rejected. The instance carries it (`record_table_id`, `record_key`, migration 154). If it no
       longer exists (deleted, recycle bin), the instance ends “cancelled” (`processes.record_gone`). Such a process
       cannot be started by hand.
    2. **Start on save (short form):** with `events` (`created`, `updated`), plus `fields` and `when` as for rules
       (`changed()`, `old()`); `deleted` is rejected. `App\Processes\ProcessTriggers` evaluates in the after phase,
       after the rules; an error in the condition rolls the save back and names the process
       (`processes.trigger_failed`). Required parameters need a default, because nobody enters them.
    3. **Start from a rule:** command `process.start` in the after phase (`process`, `params` as formulas over the
       triggering record), only for an approved process of the same app that is attached to the rule's table; not on
       deletion, not in personal rules. The rule's effect names it as
       `{ "command": "process.start", "process": "<key>" }` (`DeclaredEffect::toDocument()`); whoever approves needs
       *Processes: manage*. A process that is not active is skipped, the save succeeds. The button of a rule
       (`manual`, no. 82) can start it too. The rule assistant does not propose `process.start`.
    4. **After the commit:** both ways queue the start through `WriteContext::afterCommit()`
       (`ProcessService::startForRecord()`); if the write rolls back or is a trial run, nothing starts. The first
       piece runs immediately, also inside running work (import, bulk change, run), with the declared effect of the
       process; `causer` is the person who saved, and they need no start permission. After the first wait point
       nobody acts (no. 86 item 5). An error on start does not fail the write that is already committed.
    5. **At most one open instance per process and record;** a further start is dropped silently. **Depth:** a start
       from a piece of an instance is one level deeper (`process_instances.depth`); above
       `commands.rule_chain_max_depth` (5) the triggering write fails with `processes.start_depth`, like a rule chain
       that is too deep (no. 79). The validator warns when a process changes the table it is attached to
       (`processes.trigger_self`).
    6. **`wait when`:** condition on a record – that of the process or `record` (`@name`, `param(x)`). It reads only
       fields of that record, including calculated ones (sums over child records); paths, `count()` and `exists()`
       are rejected, because only changes to this one record wake. `timeout` (formula or duration) is optional, the
       validator warns without it; with `on_timeout` its branch runs when the deadline is reached, without it the
       instance fails and the management is notified. If the condition already holds, the wait point does not stop
       (`processes.wait_met`). **Continue now** goes on as if it were met.
    7. **Subscription and waking:** table `process_waits` (migration 153), one row per waiting instance with table and
       key. `WritePhases::afterSave()`/`afterDelete()` and `RecordWriter::persist()` (recalculated values) report
       every written record to `App\Processes\ProcessWaits`. The list of tables with subscriptions is cached: without
       a subscription on the table a write costs no query, otherwise one UPDATE (`touched_at`) per record in the
       transaction of the write; after the commit the condition is rechecked immediately
       (`ProcessService::recheck()`). The piece that subscribes locks the record and creates the row in the same
       transaction; because the two connections commit one after the other, the `ProcessRunner` rechecks once after a
       new subscription. The task “Continue processes” catches up on marked subscriptions, reconciles the list and
       removes subscriptions of finished instances (`heal()`): conditions are states, one check too many never
       hurts. The deadline is stored in `wake_at` and wakes like a wait point for time.
    8. **Connected tables (question 18):** the validator rejects `trigger.on: record` and `wait when` on tables of
       the table connector; SAFT does not notice changes in the external database. Wait for time instead and check
       with `if` afterwards.
    9. **Lock, restore, update (question 29):** while an app is locked, nothing starts or wakes (no. 33); if it is
       locked between commit and start, the instance is dropped. After a restore (no. 34) open instances stay and
       continue with the restored data: all subscriptions of the app are marked and rechecked, the management is
       notified (`ProcessNotices::restored()`). Changes to the data model are handled by no. 83 unchanged.
    10. **Notifications:** if an instance started on save or from a rule stops, only the management of the app is
        told, not the person who saved.
    11. **Interface:** summary with trigger, wait point, deadline and the deadline's branch; no “Start process” on a
        process for a record, column “Record” in the instances; instance page with “Waiting for …, until … at the
        latest”, “Record” and “Started by” (since no. 118 “Origin”); state “Waiting for record” (display only). In the rule form the building
        block “Start process” (`StartPart`, `StartFields`, no. 84).
    12. **Button of a rule (addendum to no. 82):** if the rule ran for no record, SAFT shows a warning with the
        reason instead of the success message: the description of the rule, and only without a description the
        condition verbatim; on partial execution the same reason is added to the success message.
    *Why:* a start inside the transaction of the save would let a process run for a record that does not exist after
    a rollback, and would lengthen every save by a piece. A subscription per record instead of checking all waiting
    instances on every write keeps the write path cheap; restricting the condition to fields of the one record makes
    “who wakes” decidable, and calculated fields cover sums over children. One instance per record prevents repeated
    saving from stacking instances. The mark in the transaction of the write survives an abort after the commit.
    *Consequence:* new classes `ProcessTriggers`, `ProcessWaits`, `ProcessWait`, `App\Processes\Forms\StartPart`,
    `App\Filament\Support\ProcessBlocks\StartFields`; `ProcessService::startForRecord()`/`recheck()`,
    `ProcessInstance::WAITING_RECORD`, `RULE`, `RECORD`; migrations 153 and 154. Two read sites in `ProcessFlow`
    (scope system, `tests/Fixtures/read-sites.json`). Example “Zahlung überwachen” with a rule and button in the
    seeder of the music school. No new `.env` variable, no new permission; plugin API unchanged. Open: P3.3 and
    P3.4.
88. **A process can wait for people: block `human` with a task in “My tasks”; afterwards the process acts with its
    effect, `causer` is whoever completed it; to-dos without waiting through `task.create`** (13.12.2026, B-142 P3.3,
    EdElling/SAFT-XT-planung#253, PROCESSES.md §6.2, §6.4, §7.2, §7.3, §7.7, §10, §15, questions 26 and 34; addendum
    to nos. 51, 53, 64, 83 and 86). Decided on 12.12.2026, implemented on 13.12.2026:
    1. **Block `human`** (only in kind `process`, any depth): `kind` `approve` (approve or reject with a comment) or
       `input` (`fields` with the schema of `params`: name, type, label per language, required, default,
       `table`/`display` for “record”). `to` as for `notify`: `starter`, `role` (a role of the app) and `user` (a
       formula resulting in a person ID, for instance a field of type “user” on the process's record, no. 40);
       `title` (required) and `text` per language with placeholders, filled in when the task is created. `timeout`
       and `on_timeout` as for `wait when` (formula or duration, same validator); `due` from the first draft of §6.4
       is dropped. Rules and runs still reject `human`.
    2. **Result as a variable:** with `as`, `@name.approved` (true/false) and `@name.comment` are readable, for
       `input` `@name.<field>` with the field's type (variable kind `task` in `ProcessScope`); it survives wait points
       like `as` on commands.
    3. **Assignment:** a role stays dynamic (whoever has it in the app sees the task, also someone who gets it later);
       `starter` and `user` are resolved to people when the task is created (table `human_task_users`). Visible and
       completable only for active members of the app (no. 60) and, if the task is attached to a record, only with
       read access to it (table and row access through `RecordChoices::labelOf()`); a task that is not visible
       answers with 404. The app's management (*Processes: manage*) sees and completes every open task. Whoever
       completes first completes for everyone (row lock). If nobody is found, the piece fails (`tasks.no_assignee`)
       with a notice per no. 86 item 6 (replaced by no. 115: the task is created anyway). A task carries a record only in a process for a record (no. 87); a “record”
       parameter only appears in the text.
    4. **Deadline:** stored as `wake_at` of the instance and `due_at` of the task. With `on_timeout` the task becomes
       “expired”, the branch runs, then execution continues after the block. Without `on_timeout` the instance does
       **not** fail: the assignees and the management (people with *Processes: manage*, not the super admin as such)
       receive one reminder, the task stays open and shows as overdue in the list; the instance keeps waiting without
       a deadline. Without `timeout` the validator does not warn.
    5. **Who acts after the step (question 34, addendum to no. 86 item 5):** completing starts the next piece
       immediately, with the declared effect of the process; `causer` is the person who completed it, as for a start
       on save (no. 87 item 4). After the next wait point nobody acts again. The person decides through the input,
       not through permissions; the result still does not depend on who wakes. If the management completes instead of
       the assignees, it is the `causer`. `notify` with `to.starter` notifies the person who started the instance,
       also when the piece runs without a person or through someone else (before, the notice after a wait point went
       to nobody). For ad-hoc instances question 34 stays open until P6a.2.
    6. **Question 26:** (a) `human` and `wait` stay forbidden in `foreach`; a wait point per hit would be a subprocess
       (`call`, P3.4). (b) Command **`task.create`** without waiting: kind “to-do” (only “Done”), `to`, `title`, `text`
       as for `notify`, reference to the hit or the process's record, `timeout` as a deadline (one reminder through
       "Continue processes" when it is reached, `HumanTasks::remindDue()`). In rules (after phase only), runs (per hit)
       and processes; declared in the effect like `notify`, counts against `limits.max_notifications`, nothing is
       created in a trial run, not undoable; in personal definitions only to the owner (no. 51). The assistants do not
       propose it yet (P6a.2).
    7. **Control:** when an instance ends (cancelled, failed, finished), its open tasks become “cancelled”. **Continue
       now** does not exist at a task; the management completes it instead. Completing in a locked app is rejected
       (no. 33). If the approval is invalid (no. 83), completing stores the result, and the instance continues on its
       own with a due wake time after the same version is approved again.
    8. **Interface:** system menu **My tasks** after the dashboard (`my_tasks`, migration 157, no permission on the
       entry, no counter, in `SystemObjects::routes()`), list across all apps with filter open/done, title, app,
       record, deadline (overdue in red) and assignment; a page per task with text, record, process and the buttons
       “Approve”/“Reject” with comment, the fields of the description or “Done”. `App\Filament\Support\ParamInputs`
       builds the fields from the same description as the start dialog (MASKS.md §11 guard rail 4). **Widget “My
       tasks”** (at most 10 open ones by deadline, count in the heading), personal permission `widgets.my_tasks`,
       granted by migration 158 to all roles and profiles with `widgets.my_changes`. Instance page: status “Waiting
       for task” (display only), “Waiting for: title, to …, deadline …” with link, log line “approved/rejected/entered
       by …” without values (no. 53). In the form of rules and runs the building block “Task for …”.
    9. **Bell (addendum to no. 64):** “New task” to everyone who could complete it at that moment, after the commit;
       “Deadline reached” for the reminder; generic titles, the task's title appears in the body only when it carries
       no record (the bell does not check row access); path link to the task's page. No notice on completion.
    10. **Change log:** `HumanTask` with `LogsActivity`; the result is logged, it is the evidence of the decision; the
        causer is the person who completes.
    *Why:* one vocabulary for deadlines (`timeout`/`on_timeout`) keeps validator and form simple. A decision should
    not be lost just because it comes late; hence a reminder instead of failure without `on_timeout`. With the
    process's effect after the step, permissions stay predictable, and the `causer` still shows who decided.
    `task.create` now, because table, page, widget and bell are the same, and example 3.1 from AI_AGENTS.md becomes
    possible without an app table. 404 instead of 403, so that someone else's task does not reveal its existence.
    *Consequence:* new tables `human_tasks` and `human_task_users` (migrations 155, 156), model `HumanTask` (base model
    pattern), service `App\Processes\HumanTasks`, command `App\Commands\Tasks\TaskCreate`,
    `App\Filament\Resources\MyTasks\*`, `App\Filament\Widgets\MyTasksWidget`, `ParamInputs` (extracted from
    `StartProcessAction`, read site moved there); `ProcessInstance::WAITING_TASK`, `ProcessService::continueAfterTask()`,
    `ProcessFlow::deadline()`; migrations 157 and 158. Example “Zahlungsaufschub” (input by the starting person,
    approval by the role “Musikschule” with a deadline; since Musikschule 1.17 by the role “Schulleitung”, B-299) in the seeder of the music school. New personal permission
    `widgets.my_tasks`, no new `.env` variable; plugin API unchanged. Open: P3.4. The notice “is done” at wait points
    is fixed with B-270 (addendum to no. 86).
    *Addendum (17.12.2026, B-298/E1, EdElling/SAFT-XT-planung#302):* Point 3 “A task carries the record only in a
    process for a record” no longer applies: `human` and `task.create` name their record with `record` (no. 110).
89. **Processes repeat steps (`repeat`), call subprocesses (`call`), work through sets (`select`/`foreach`) and start
    on a schedule** (13 December 2026, B-142 P3.4a, EdElling/SAFT-XT-planung#256, PROCESSES.md §6.2, §6.5, §7.2,
    §7.3, §7.4, §7.7, §15, question 28; addendum to no. 86 and 87). Decided and implemented on 13 December 2026:
    1. **`repeat`** (only in the kind `process`, any depth): `steps`, `until` (condition, required), `max` (default
       10, at most 100), `on_max`. `until` is checked **after** each pass, so there is at least one. When `max` is
       reached, `on_max` runs and then the block after `repeat`; without `on_max` the instance fails
       (`processes.repeat_max`) with a notice as in no. 86 item 6. Wait points inside a pass are allowed; the current
       pass is kept in the position (`loops`). Each pass logs its blocks separately: `process_steps.hit` carries the
       passes of the enclosing repetitions (`mahnen:2`); therefore `select` and `foreach` are not allowed inside a
       repetition (`processes.repeat_block`).
    2. **Read records again after a command:** After each command in a piece, the `ProcessScope` forgets the records
       read for parameters and variables (`forgetRecords()`); later blocks and `until` see the new state, as with
       `@record` (no. 87). Otherwise a repetition without a wait point would never see its own changes.
    3. **`call`:** starts a process saved for everyone in the same app (`process`, key), with `params` as formulas as
       in `process.start` (no. 87) and, for a process for a record, with `record` (without `record`, the caller's hit
       or record of the same table). `wait` (default true) makes the caller wait until the subprocess ends; `as`
       provides `@name.done`, `@name.status` and `@name.started`, no variables of the subprocess. If a subprocess
       that is waited for does not end as “done”, the caller fails (`processes.call_failed`), unless
       `on_error: continue`. The validator requires the called definition to have a current version, rejects cycles
       over the current versions (`call_cycle`) and derives `process.start` into the effect; approval therefore needs
       *Processes: manage*, as for rules.
    4. **Subprocess as an instance:** origin `call`, `caller_id` (migration 159), the caller's depth plus 1 with the
       limit from no. 87 (`processes.start_depth`), the caller's person. It is created in the caller's transaction and
       runs after the commit (`ProcessService::driveCalled()`) with **its own** declared effect and limits (the `call`
       part of question 28; personal processes do not exist yet). An error there leaves the caller's piece intact.
       When the subprocess ends, the model wakes the waiting caller at once (`calledEnded()`); if it cannot run (app
       locked, approval invalid), it gets a due wake time. If an open instance already runs for the record, `call`
       starts no second one: log entry “already running” (`processes.call_running`), `started` false, no waiting.
    5. **Cancelling:** Cancelling the caller cancels the subprocess it waits for, with its own subscriptions and tasks
       (`processes.messages.caller_cancelled`). Subprocesses not waited for keep running. **Continue now** does not
       exist while waiting for a subprocess.
    6. **`select`/`foreach` in processes:** `foreach` stands directly after its `select` in the same list (otherwise
       `process_foreach_position`); `do` contains only `command`, `if` and `call` without waiting (question 26,
       `foreach_block`, `call_wait_foreach`). Both run as separate segments outside the piece's transaction: `select`
       stores the hits in `hits`, `foreach` has one transaction per hit like runs (`on_error`, counters
       “processed”/“failed”, resuming after a time limit at the position `hit`). No preview.
    7. **Schedule:** The task type “Start process” also starts processes (origin `schedule`, without a person). It
       skips only while an instance started by the schedule is open; manually started ones do not count. Processes for
       a record have no schedule (`tasks.results.process_record`).
    8. **Interface:** status “Waiting for subprocess” with the link “Open subprocess”; under details “Called by” or
       “Subprocesses”; the line “Per hit: … processed · … with errors” after a `foreach`; the schedule on the page of a
       process without a record; the summary describes `repeat` and `call`.
    *Why:* `until` after the pass matches “again, until …” in business language and needs no empty first pass. The
    result of a subprocess as a state keeps the boundary between definitions clear; both exchange values through
    records. Creating the subprocess in the caller's transaction makes the link between them atomic; running its first
    piece after the commit keeps errors of one away from the other. One transaction per hit as in runs, so that an
    error does not roll back the whole set.
    *Consequence:* `ProcessFormat::REPEAT`/`CALL`, `App\Processes\ProcessCalls`, `ProcessExpressions::param()`,
    `ProcessScope::forgetRecords()`, `ProcessRunner::selectInProcess()`/`foreachInProcess()`, `ProcessFlow::segment()`;
    `ProcessDefinition::startTarget()` as the only lookup of the target of `call` and `process.start` (WORKFLOWS.md §9
    guardrail 11; a subprocess for a record carries it, guardrail 4); `ProcessInstance::CALL`, `WAITING_CALL`, `caller()`, `callees()`; migration 159. Example “Offene Rechnungen
    überwachen” (selection, “Zahlung überwachen” per invoice without waiting) in the seeder of the music school. No new
    read site, no new permission, no new `.env` variable; plugin API unchanged. Open: P3.4b (*Processes: monitor*,
    retry step, undo for processes including subprocesses, usages of versions, rest of question 44).

90. **Control of processes: permission *Processes: monitor*, retry step, undo including subprocesses, protection of
    running versions** (13 December 2026, B-142 P3.4b, EdElling/SAFT-XT-planung#264, PROCESSES.md §7.5, §7.6, §7.7,
    §12, §15, question 44; addendum to no. 50, 60, 83 and 86–89). Decided and implemented on 13 December 2026:
    1. **Permission *Processes: monitor*** (`processes.monitor`, app permission, migration 160): whoever has it sees
       the instances of all runs and processes for everyone in the app, pauses, resumes and cancels them, retries a
       step and undoes them; they read the definitions without changing, approving or starting them. Not included:
       **Continue now** at a wait point (skips what the definition demands; stays with *manage*), completing other
       people's tasks, and the collected file of a run (documents without row access). Personal runs and assistant
       runs stay with their owner and the managers.
    2. **Permissions in one place** (WORKFLOWS.md §9 guardrail 7): viewing, controlling, cancelling, retrying and
       undoing an instance is decided by `ProcessPermissions` (`canViewInstance()`, `canControlInstance()`,
       `canCancelInstance()`, `canRetryInstance()`, `canUndoInstance()`, `instanceScope()`); `ProcessInstancePolicy`,
       pages and services only ask there. The policy deliberately has no `viewAny`, so that the page of one's own
       instance stays open to everyone who sees it.
    3. **Whoever only saved does not control:** with the origin `record`, `rule` or `call` the triggering person does
       not count as the starting person (`ProcessPermissions::started()`); they see the instance, managers and
       monitors control it. The origins are a list on the model (`ProcessInstance::ORIGINS`, guardrail 1).
    4. **List “Monitoring”** (*Automation › Monitoring*, system menu `automation.monitoring`, migration 162):
       instances of the apps in which the person manages or monitors, with the app selection and the filters state
       (default: open and failed), kind, origin and person; no tabs per kind (guardrail 8).
    5. **Retry step** (`ProcessService::retry()`), kind `process` only: when the instance failed because of an error
       in a step (command, formula, rule, database) or a failed subprocess. Not after `fail`
       (`ProcessInstance::FINAL_ERRORS`), a deadline without `on_timeout`, a repetition without `on_max`, a deleted
       record, a cancellation or an undo. The failed piece was rolled back; it runs again from the last wait point,
       in a `foreach` from the failed hit. It acts with the declared effect, the `causer` is whoever retries (as in
       question 34). App locked or approval invalid: refused. The failed log line stays; the new attempt logs under
       `process_steps.attempt` (migration 161, part of the unique key; counter `retries` of the instance). If a
       caller waited for the failed subprocess, the retry happens at the caller, which starts a new subprocess
       (`processes.retry_at_caller`). Runs do not get the button: resuming after `on_error: pause` exists, and a new
       start processes nothing twice.
    6. **Undo for processes** (addendum to no. 50): at a finished, failed or cancelled instance, once all its
       subprocesses have ended too. One pass undoes the instance and all subprocesses
       (`ProcessInstance::treeIds()` via `caller_id`, all levels, with and without waiting), each with its own run
       id (`UndoSource::runs()`, `UndoLog::logged()` with several ids), backwards in the order of writing. Offered
       only at the topmost instance. The actor is the declared effect. What stays and is reported: notifications,
       documents, assigned numbers, tasks and to-dos, processes started via `process.start` (instances of their own,
       undoable on their own).
    7. **Protection of running versions** (PROCESSES.md §7.5, `ProcessVersionUsages`, since no. 98 `ProcessUsages`): a field or table cannot be
       deleted while a version with open instances uses it, even an older one than the current
       (`tables.errors.used_by_open_instances`). Only deactivated things are deleted, and deactivating already
       invalidates the approval (no. 83). So the check asks the `ProcessValidator`: the version is invalid now and
       would be valid if the field or table were active (`CustomTableLookup::pretending()`, without saving).
       Deactivating, changing the type and renaming stay with no. 83.
    8. **Notification** (rest of question 44, addendum to no. 86 item 6): all active persons with *monitor* in the
       app also learn about a piece that failed or paused unattended (`ProcessPermissions::overseers()`); if the
       starting person is no longer active, only managers and monitors.
    *Why:* whoever looks after flows in operation should be able to intervene without being allowed to change
    definitions; the separation from *manage* keeps approval (no. 49) with few people. Retrying from the last wait
    point is possible because a piece is one transaction: nothing happened halfway. The attempt in the key of the log
    keeps the history of the error instead of overwriting it. Undoing at the topmost caller prevents a half state
    between caller and subprocess. Deleting is not reversible, deactivating is; so only deleting is blocked.
    *Consequence:* `ProcessPermissions::MONITOR`, `ProcessService::retry()`, `ProcessInstance::retryProblem()`,
    `attempt()`, `awaitedByCaller()`, `treeIds()`, `ProcessFormat::blockKind()`, `ProcessUndo::runs()`,
    `App\Processes\ProcessVersionUsages` (since no. 98 `ProcessUsages`), `ListProcessInstances`; migrations 160–162; the permission in the
    `RolesAndPermissionsSeeder`, the entry in the `MenuSeeder`. The undo reads the app per instance (guardrail 11),
    exceptions for ad-hoc instances hang on `isAdHoc()` (guardrail 10). No new read site, no new model, no new
    `.env` variable; plugin API unchanged. Open: the general usages in the table designer (renaming follows, tab
    “Used in”) with P5; control by the agent via commands with P6a.2.

91. **Emails as command `mail`, sending documents, sensitive commands in one place, hold points** (13.12.2026,
    B-142 P4.1, EdElling/SAFT-XT-planung#268, PROCESSES.md §5.1, §5.2, §6.5, §15, questions 5, 9, 25; addendum to
    no. 50, 51, 53 and 84). Decided and implemented on 13.12.2026:
    1. **Command `mail`** (`App\Commands\Messages\Mail`, effect `external`, trial `describe`, undo `none`): to the
       person who started or saved, a role of the app, people from a field of type person and addresses
       (`to.address`, text with placeholders, several separated by commas, e.g. `{{kontaktperson.email}}`). Subject
       and text as one text or per language; people get their language, addresses the default language of the
       installation (`AppLocale::pick()`). Plain text (`App\Mail\ProcessMail`), sender from the settings, name from
       the letterhead of the app, optional reply-to address. Sent after the commit (`WriteContext::afterCommit()`),
       not in a trial. No valid address is an error of the hit (`commands.mail_no_address`; without a recipient
       see no. 115). Output `recipients`
       (level 1) and `sent` (level 0), no addresses.
    2. **`document.generate` with `send: true`:** the document as an attachment to the address of the template, with
       subject and text of the template, via `DocumentMailer` (no second sending path; with a declared effect without
       the person check). If the template has no address, the validator rejects it (`document_no_mail`). Output
       `sent`.
    3. **Permissions:** new app permission *Emails: send* (`mail.send`, migration 163, seeder, role proposals of
       “Design app”); for documents the existing *Documents: send*. Declared effect `mail` (no table) or
       `document.send` (base table of the template); the approving person needs the permission
       (`ProcessApproval::missingRights()`), otherwise the approval becomes invalid (no. 83).
    4. **Limits:** `limits.max_mails` per instance counts addresses (`ProcessBudget::MAILS`); when reached, the
       instance pauses. Personal runs and processes send `mail` only to their owner and send no documents (no. 51);
       personal rules still know only one `notify`. Proposals of the assistant contain neither `mail` nor `send`
       (`proposal_mail`) until P6a.2 brings the mandatory limit.
    5. **Sensitive in one place:** `App\Commands\CommandRisk::sensitive()`: effect `external` or `structure` without
       undo, except `notify` (stays in SAFT); `document.generate` only with `send`. From this follow the checkboxes in
       proposals (`ProcessService::risky()`), the note “Goes outside, cannot be undone” in the summary and the hold
       points.
    6. **Hold points in the validator** (warnings, SAFT inserts nothing): in a process at a sensitive command not
       preceded on its path by a `human` of kind `approve` (`processes.hold_point`), except before the first wait
       point of a process started by hand; in a run that sends sensitively without a preview or on a schedule without
       confirmation (`processes.hold_point_run`). Rules get no warning.
    7. **Failure after the commit:** The records stand; nothing is sent again. In a run or process the log row gets
       the code `commands.mail_failed` (its status stays done so that resuming does not send again), and the bell
       reports it once per instance to the starting person and to monitoring (`ProcessNotices::mailsFailed()`). For a
       rule the message goes to the person who saved (`MailFailures`, `ProcessNotices::mailsFailedForPerson()`).
    8. **Undo** (rest of question 9, addendum to no. 50): Sent emails and documents do not block; they remain and are
       counted in the confirmation and the result (`ProcessUndo::mails()`).
    9. **Interface** (addendum to no. 84): building block “Email to …” (`MailPart`, `MailFields`) in “Flow” and
       “When … and … then” with “Address from field” (fields with an email address, also through a link,
       `BlockTables::mailFields()`) and collapsible help. “When … and … then” is divided like “Flow” into collapsed
       parts with a short summary (`FormPart`). In the role dialog the function permissions stand in two groups:
       general permissions and permissions of this app (runs, rules, processes, plugins of one app,
       `RoleForm::appSpecific()`). `document.generate` with `send` stays in the JSON.
    *Why:* What goes out cannot be fetched back; so one place decides what is sensitive, and all interfaces and checks
    ask there. Sending after the commit prevents emails about changes that were never saved. A failure afterwards is
    reported and not retried, because sending again to the other recipients would duplicate.
    *Consequence:* `Mail`, `ProcessMail`, `MailFailures`, `CommandRisk`, `CommandContext::withMailFailure()`,
    `ProcessFormat::MAIL`/`DOCUMENT_SEND`, `RuleFormat::MAIL`, `MailPart`, `MailFields`, `FormPart`; migration 163;
    the permission in the `RolesAndPermissionsSeeder`. Plugin API 1.20 (`mail` and `document.generate` with `send`
    via `Saft::command()`). No new read site, no new model, no new `.env` variable. Deviations from the plan: no
    validator warning without a mail server (the failure is reported at run time), no row in `rule_runs` for rules.
    Open: files and reports (P4.2), starting works (P4.3, question 25), structure commands (P4.4).

92. **Files and reports in runs and processes, run without a selection** (14 December 2026, B-142 P4.2,
    EdElling/SAFT-XT-planung#269, PROCESSES.md §5.2, §6.3, §7.6, §8.2, §15, question 45; addendum to no. 50, 52, 53,
    84 and 91). Decided and implemented on 14 December 2026:
    1. **`report.run`** (`App\Commands\Reports\ReportRun`, effect `read`, no trial run and no undo): a saved report
       of the app by its stable key (`uuid`, scope `Report::keyed()`; a value that is not a UUID matches none),
       optionally `format` (`xlsx` by default, `csv`, `none`) and `limit`. Output: columns with their data level, rows
       with names instead of keys, count, `truncated` and, in a run or process, a file like the export of the result
       page (`ReportExporter`) in the instance folder (`processes/<uuid>/reports/<block>.<format>`,
       `ProcessFiles::REPORT`; downloaded and attached under the report title). With `as: name` the result becomes the variable `@name` with `@name.count` and
       `@name.file` (`ProcessScope::withReport()`); the path stays internal and survives waiting for the preview to
       be confirmed. The instance page offers the file for download, with the rights of collected files (no. 63).
       Card “report” (`Card::report()`).
    2. **Rights of `report.run`:** A person runs a report they can see and may run, with their row access. With a
       declared effect (entry `report.run` with the key under `report`) only **shared** reports of the app, without
       row access (`ReportRunner::runDeclared()`, `ReportQuery` with `rowAccess: false`, as in no. 49); the approving
       person must be allowed to run it (`ProcessApproval`). If the report is gone at start or no longer shared, the
       step fails (`commands.unknown_report`); the validator rejects a report that is not shared
       (`report_not_shared`).
    3. **Data level per column** (addendum to no. 53, 62): new keyword `x-column-levels` in the output schema; the
       projector (`ModelView`) keeps or drops cells by the level of their column. Counts and measures (sum, average,
       minimum, maximum) level 1, measures over personal data as field values, group values of a choice field or a
       date bucket level 2, everything else level 3. The result is personal if any table involved is (`reads`). The
       log stores only the count and the file name.
    4. **`file.attach`** (`App\Commands\Files\FileAttach`, effect `write`, trial run `real`, undo `change_set`): to
       the file field of a record, from exactly one source: `report: "@name"` (file of a report from the folder of the
       running instance) or `from: {table, record, field, name?}` (files of another record of the app, copied; a copy
       of a generated document is an ordinary file). Up to `max_files`; with `replace: true` the new files replace the
       existing ones, otherwise a full field is an error (`commands.file_field_full`). File kinds and size follow the
       field options.
    5. **`file.detach`** (`FileDetach`, the same): all uploaded files of a field or those named `name`. Generated
       documents (B-124) stay and are counted as `kept`.
    6. **Rights of `file.*`** as `record.update`: permission on the table and row access, or an entry of the declared
       effect per table; for `from` also reading the source. Target and source only in the own app (WORKFLOWS.md §9
       guardrail 11). Written as a change of the file field through the `RecordWriter`.
    7. **Parking detached files** (addendum to no. 50): When a change with origin `process` or `assistant` that is
       not an undo removes a file from a file field, `RecordFiles::sync()` does not delete it but keeps it with the
       run key in `record_files.detached_run` (migration 164); this also covers `record.update` emptying a file field.
       Undo restores the field value and reassigns the parked file; confirmation and result name it (“come back”,
       `ProcessUndo::files()`). `FilePruner` keeps parked files as long as the instance exists. The UI, import and
       bulk edit delete as before.
    8. **`mail` with attachments** (addendum to no. 91): `attach: ["@name", …]`, only report files from the folder of
       the running instance, read after the commit. Together at most `commands.mail_attach_max_mb` (10, deliberately
       without an `.env` variable); above that the step fails before sending
       (`commands.mail_attachment_too_large`).
    9. **Where:** in runs and processes, personal ones included (there `mail` still goes only to the owner). Not in
       rules: there is no instance for the file there; the rule validator does not know the commands.
    10. **Run without a selection, steps “First”** (addendum to no. 52, 84): blocks before the first `select` run once
        before the selection (report, email, message, task, attach a file to a record from a parameter, condition). A
        run may have no `select` at all; it then consists of these blocks only, such as “every Monday a report by
        email to the management”. A run with a selection still needs a `foreach` (`foreach_missing`);
        `select_missing` is gone.
    11. **UI** (addendum to no. 84): in the form “Flow” the part “First” (`RunDocumentForm::first()`, `RunBlockHost`
        with `first`), the switch “Select records and process each hit” in “Selection” (hides “Preview” and “For each
        hit”), the blocks “Run report” (`ReportRunPart`, `ReportFields`), “Attach file” (`FileAttachPart`), “Remove
        file” (`FileDetachPart`, `FileFields`) and “Attachments” in the block “Email to …”. Report variables are
        available in formulas and placeholders (`{{@name.count}}`, `RunFormulaContexts::reports()`). Processes use the
        JSON until P5.
    *Why:* A report is the one description of a list (MASKS.md §11 guardrail 9); as a command it needs no second
    export and no sending of its own, the attachment goes through `mail` and `afterCommit()`. Only the declared effect
    reads without row access, and only shared reports the approving person may run themselves. Parking files instead
    of deleting them keeps undo complete without changing the other write paths.
    *Consequence:* `ReportRun`, `FileCommand`, `FileAttach`, `FileDetach`, `RecordFiles::copyTo()`/`storeFrom()`,
    `Report::keyed()`, `ProcessFiles::REPORT`, `ProcessFormat::REPORT_RUN`/`FILE_ATTACH`/`FILE_DETACH`,
    `LoggedValue::writable()` (undo wrote values of JSON fields back double-encoded, also from the history of a
    record; fixed); migration 164. Plugin API 1.21 (`report.run`, `file.attach`, `file.detach` via
    `Saft::command()`). No new read site, no new model, no new permission, no new `.env` variable. Deviations from
    the plan: there is no “commands” limit, so `report.run` counts against none; attachments to `mail` only from the
    running instance, not via `Saft::command()` outside one; “First” and the run without a selection were added. Open: parameters or an extra filter for `report.run`
    (question 45), values of a report in the text of an email, usages of the report in the table designer (P5), the
    assistant tool (P6a.2).
93. **Starting work in runs and processes** (14 December 2026, B-142 P4.3, EdElling/SAFT-XT-planung#270,
    PROCESSES.md §5.2, §6.2, §7.2–§7.4, §7.6, §8.2, §15, question 25, AI_AGENTS.md V14; addendum to no. 33, 49, 50,
    53, 61, 84, 86, 91 and 92). Decided and implemented on 14 December 2026:
    1. **Three commands, one pattern** (`App\Commands\Work\StartsWork`): `export.start`
       (`App\Commands\Data\ExportStart`, table, condition `where`, fields, format xlsx/csv), `import.start`
       (`ImportStart`, target table and a file from the file field of a record of the app, `from: {table, record,
       field, name?}`) and `work.start` (`WorkStart`, key of the type and `params`). The work item is created inside
       the caller's transaction (`WorkService::open()`) and only kicked after the commit (`WorkService::kick()` via
       `WriteContext::afterCommit()`), never across the transaction (no. 33). The command never waits itself; output
       is key, status, count (for an export the expected rows) and file. Trial mode `describe`: the export counts,
       nothing is created. No new mechanism: export (`ExportWork`), import (`RecordImportWork`) and "take
       snapshot" (`SnapshotRefreshWork`) are the existing types.
    2. **Describing parameters** (`App\Work\DescribesParameters`, plugin API 1.22): `parameterSchema()` (JSON Schema
       in the subset of the command catalogue, `format: date` for a date) and `authorizeStart(User, appId,
       parameters)`. Only types with this interface can be started (`WorkRegistry::startable()`); others start only
       from their own UI or `Saft::startWork()` (`commands.work_not_startable`). `x-effect` at the top level says
       `read`, `write` or `external`; without it `external` applies and `work.start` is then sensitive
       (`CommandRisk`, addendum to no. 91). `App\Work\OpensItself` (internal) for core types that create their work
       item themselves. `WorkParams` maps the schema to parameter types of the form and checks fixed values.
    3. **Rights** (addendum to no. 49): As a person, as by hand: export enabled in the master data and
       `DataAccess::canExport()` with the person's row access; import enabled, table not connected, `canImport()` and
       reading the source; work via `authorizeStart()`. With a declared effect per entry (`export.start`/
       `import.start` with the table, `read` for the import's source, `work.start` with the type key under `work`),
       only tables of the own app; the export then reads without row access (as no. 92). The approver needs the rights
       as by hand or passes `authorizeStart()` with the parameters that are fixed values in the definition
       (`ProcessApproval::missingRights()` with the document). An export not enabled in the master data is an
       authorization error, not a business rule.
    4. **Waiting for a work item** (addendum to no. 86): With `wait: true` the instance becomes `waiting` at a wait
       point `{wait: 'work', work: id}` with a subscription `process_waits.work_item_id` (migration 165). The end of
       every work item fires `App\Work\WorkFinished` (`WorkRunner`); `ProcessWaits::workEnded()` wakes the instance
       like a sub-process (`ProcessService::workEnded()`, driven as work "process" within the work). In a run only
       directly under "First" (`work_wait_position`), in a process everywhere except per hit of a set
       (`work_wait_foreach`). Cancelling the instance cancels the awaited work. `wakeDue()` needs one more query.
    5. **Result** (addendum to no. 92): With `as: name` the variable `@name` with `done`, `status`, `count` and
       `file` (`ProcessScope::withWork()`). Without waiting `done` is false and `count` the state at the start. An
       awaited export is copied into the instance's folder (`processes/<uuid>/works/<block>[_<hit>].<ext>`,
       `ProcessFiles::EXPORT`); `mail` attaches it, `file.attach` puts it into a file field, the instance page offers
       it for download. If the work fails, the step fails (`processes.work_failed`), unless `on_error: continue`.
    6. **Import and undo** (addendum to no. 50): An import from a run or process writes with origin `import`, the
       instance key and logging (`WriteOptions` with `run`, row access only as a person); validation rules always
       run. Undo finds the created records via the key in the log (`UndoLog::imported()`) and moves them to the
       trash. An import counts against the definition's "records" limit: the work receives the rest as `max_rows`, a
       bigger file fails before the first write (`import_too_large`), the count is charged after the end. Undo does
       not reverse exports and other work; confirmation and result name them ("remain as they are").
    7. **Where:** in runs (personal and shared) and processes; not in rules, which run in the write path and have no
       instance to wait in. The assistant gets `work.start` with P6a.2.
    8. **UI** (addendum to no. 84): parts "Export data" (`ExportStartPart`), "Import data" (`ImportStartPart`) and
       "Start work" (`WorkStartPart`) with `WorkFields`, only directly in the part "First". Parameters of a work
       appear by type: text and number as a value, date and yes/no as a formula (the formula language has no date or
       boolean literals). The instance page shows "Waiting for work" with a link to the work; the bell still also
       reports "… is finished" (`WorkNotifier`).
    *Why:* Whatever takes longer than a request is work (principle); a run starts it instead of exporting or
    importing itself, and waits as for a sub-process. The type describes its parameters and decides on the start
    itself, so plugins can join without the core knowing their rights. Without a statement a work counts as
    "external", because the core cannot see what it does.
    *Consequence:* `DescribesParameters` (`@api`), `OpensItself`, `WorkFinished`, `WorkRegistry::startable()`,
    `WorkService::open()`/`kick()`, `WorkParams`, `ProcessFormat::EXPORT_START`/`IMPORT_START`/`WORK_START`,
    `ProcessBudget::remaining()`, `UndoLog::imported()`, `ProcessFiles::EXPORT`, `SnapshotService::open()`; migration
    165. Two new read sites (`ExportStart` and `ExportWork`, each person and system). Plugin API 1.22. No new model,
    no new permission, no new `.env` variable. Storage: files to import and exports to keep live by convention in a
    table of the app with a file field (e.g. "Import files"); named storage locations and external interfaces together
    with REST are B-282 (EdElling/SAFT-XT-planung#271). Deviations from the plan: undo of an import goes through the
    log instead of a list of its own; the parts sit only directly under "First"; the count of `work.start` is not a
    count of records (without `x-count`, no. 61). Open: work in the assistant's tool (P6a.2), schedule of a work
    without a run, named storage locations (B-282).
94. **Structure commands for reports and menu entries** (14 December 2026, B-142 P4.4, EdElling/SAFT-XT-planung#272,
    PROCESSES.md §5.2, §6, §15, question 13; addendum to no. 49, 50, 51, 71, 84, 91 and 92). Decided and implemented on
    14 December 2026:
    1. **Five commands, effect `structure`:** `report.create` (`App\Commands\Reports\ReportCreate`: as a copy of a
       report of the app `from` or with a complete `definition`, name, description, `shared`), `report.update` (name,
       description, `shared`, definition), `report.delete`, `menu.create` (`App\Commands\Menus\MenuCreate`: label as
       text or per language, target report, table or none for a group, group, icon, position; without a group the
       app's “Reports” group) and `menu.update` (label, group, icon, position). Trial run `describe`; data level 0.
       Templates and scheduled tasks are deferred (decision F1 a, B-283, EdElling/SAFT-XT-planung#273; keys then
       `schedule.*`, because `task.create` is taken).
    2. **One write path per object** (no second path): `App\Reports\ReportStore` (`check()`, `create()`, `update()`,
       `delete()`, `duplicate()`) is used by the editor, “Duplicate” and the commands; the definition is resolved
       before saving, with a person including their read rights, with a declared effect only for validity
       (`ReportRunner::resolveDeclared()`). Menu entries are written through `MenuForm::normalize()` like the form;
       placement (`App\Navigation\MenuSort`: gap between neighbours, otherwise renumber the siblings, at most three
       levels, no cycles) is shared with the “Menus” step of “Design app”. “Design app” keeps creating its reports as
       part of a change plan (no. 71).
    3. **Who may do what** (addendum to no. 49 and 51): As a person by policy or app permission (*Reports: create*,
       rights on the report, *Menus: create* or *edit*). A personal run and the assistant in data mode
       (`CommandContext::personal()`) know only `report.*`, never create shared reports and only change or delete
       their own unshared ones (`commands.personal_structure`); never menus. With a declared effect only entries of the
       effect (`report.create` with the base table, `report.update`/`report.delete` with the report, `menu.create`
       without a target, `menu.update` with the entry), only objects of the own app; reports created this way are
       always shared and belong to the approving person (`CommandContext::$approver`). Approval requires that person's
       rights (`ProcessApproval::missingRights()`). Not in rules.
    4. **Deleting while in use** (decision F3 a): `report.delete` refuses with `commands.report_in_use` as long as a
       menu entry points to the report or another active run or process of the app names it with `report.run` or
       `menu.create` (`App\Reports\ReportUsages`); dashboard cards go with it (cascade).
    5. **Undo** (question 13, decision F4 a, addendum to no. 50): new mode `UndoMode::Remove`. The step journal keeps a
       fingerprint of the content fields of what was created (`App\Processes\StructureUndo`, without sort order, which
       moves when others are placed). Undo deletes what is unchanged, in reverse order (the menu entry before its
       report); changed objects and a menu entry with children remain and are named, as is what the instance changed
       or deleted. Change and delete have `undo: none` and are sensitive (`CommandRisk`, no. 91): warning from the
       check, sentence in the summary. No recycle bin for administrative objects. In passing: an undo without records
       completes at once (`UndoWork::advance()`).
    6. **Variables:** `report.create` with `as` yields `@name.report` (key) and `@name.title`, `menu.create`
       `@name.menu`; `menu.create` can point to a report just created with `report: '@name'`. Placeholders in name,
       description and label; keys of existing objects are fixed (`structure_fixed_key`).
    7. **User interface** (decision F2 a, addendum to no. 84): building blocks under “First”: “Create report” (as a
       copy), “Change report” (name, description), “Delete report”, “Create menu entry” and “Change menu entry”
       (`ReportCreatePart` … `MenuUpdatePart`, `StructureFields`). A complete definition and `shared` stay with the
       JSON or the assistant and lock the form. A personal run offers no menu blocks.
    *Why:* The command catalogue is meant to control the whole business application (PROCESSES.md §1, goal 1); the
    assistant (P6a.2), plugins and later MCP and REST (P7) need reports and menus through the same checked path with
    rights, trial run and undo. A shared write path keeps editor and command from drifting apart. The fingerprint makes
    “unchanged” verifiable without versioning administrative objects.
    *Consequence:* `ReportStore`, `ReportUsages`, `MenuSort`, `StructureUndo`, `ReportStructureCommand`,
    `MenuStructureCommand`, `UndoMode::Remove`, `CommandContext::personal()`/`$approver`, `Menu::keyed()`,
    `ProcessFormat::STRUCTURE_COMMANDS`/`PERSONAL_STRUCTURE`. Plugin API 1.23 (the five commands via
    `Saft::command()`). No migration, no new permission, no new read site, no new `.env` variable. Deviations from the
    plan: only reports and menus (F1 a); no mandatory hold point, the check warns as for `mail` (no. 91). Open:
    templates and scheduled tasks (B-283), the assistant's tool (P6a.2), usages in the table designer (P5).
95. **Processes from words: waits, steps for people and deadlines in proposals of the assistant, actor after wait
    points, "run until"** (14 December 2026, B-051 P6a.2a, EdElling/SAFT-XT-planung#274, PROCESSES.md §6.5, §11, §15,
    questions 31 and 34; AI_AGENTS.md §13.3, §13.5; addendum to no. 53, 65, 66, 83, 86, 88, 90 and 91). Decided and
    implemented on 14 December 2026:
    1. **Processes as proposals:** The assistant in data mode proposes processes as well as runs (`propose_process`
       with kind `process`; new tool `draft_process` with name, description and parameters from chosen records,
       `draft_step` with the branches `then`, `else`, `steps`, `on_max`, `on_timeout`). Allowed are `wait` (time,
       record with deadline), `human` and `task.create` only to the person herself, record commands, `notify` to the
       person, `call`, `repeat`, `fail`, `end`. The validator checks in `proposal` mode like a process: manual only
       (`proposal_trigger`), no schedule and no declared effect, recipients only the person (`proposal_to`). The trial
       (`ProcessTrial`) runs the first piece up to the first wait point and rolls back (`waiting` in the result); hits
       are not frozen. The instance is ad hoc (definition on the instance, `isAdHoc()`), as for runs of the assistant
       (no. 65).
    2. **Hold points mandatory** (question 31 in part, addendum to no. 91): A sensitive step (`CommandRisk::sensitive()`
       or `record.delete`/`update_where`) after a wait point needs a `human` step with `approve` to the person before
       it (`proposal_hold_point`, an error instead of a warning). What runs before the first wait point is covered by
       the approval and its checkboxes.
    3. **Actor after wait points** (question 34, decision F1): An ad-hoc instance keeps acting as its person after
       every wait point, with her permissions and row restrictions at the time of the piece, whoever wakes it
       (`ProcessService::reopen()`). Before every piece `App\Processes\AdHocActor::problem()` checks: account active,
       permission *AI assistant: work with data* in the app (`ProcessPermissions::canActAdHoc()`), "run until" not reached.
    4. **Hold instead of failing** (decision F2, addendum to no. 83 and 86): If something is missing, SAFT holds the
       instance via `approval_hold` (reasons `run_until`, `actor_inactive`, `actor_rights`): a waiting one stays at its
       wait point, a running one goes to "paused". The person and the managers of the app learn of it in the bell
       (`Bell`, path link); the task type "Resume processes" holds instances whose run time is over
       (`AdHocActor::holdExpired()`), without cron the instance page on opening. Display "Paused: run time or
       permission" (`ProcessInstance::HELD_ADHOC`). Cancelling is always possible.
    5. **Mandatory limit "run until"** (§11, decision F2): column `process_instances.run_until` (migration 166). The
       approval of a process requires it, default and maximum 30 days from today (`AdHocActor::MAX_DAYS`,
       `processes.run_until_invalid`). Only the person extends or continues (`ProcessService::extend()`), again at most
       30 days from today and only with a valid permission; a held instance then continues or is woken when its wait
       point is due.
    6. **Limits** (decisions F3, F4, F5): Steps for people and tasks go only to the person. `call` only to processes
       for all that the person may start (`ProcessService::assertCallable()` on proposal and approval, `ProcessCalls`
       without declared effect at run time, `processes.call_start`). No "Save for me" for processes; personal
       processes are a separate later topic.
    7. **Notices without AI** (question 31, decision F6): Hold, failure and end are reported by bell and instance page
       with fixed texts; the assistant summarises only on request (`process_status`).
    8. **`task.create` stays in SAFT** (addendum to no. 88 and 91, from the live probe): Like `notify`, `task.create` is
       not sensitive (`CommandRisk::INSIDE`): no checkbox, no hold point, no sentence "Goes outside". Checkboxes of
       other sensitive commands name the label of the command (`processes.ui.proposal.risky_step_command`).
    9. **Usages** (addendum to no. 90): A field or table needed by an open, approved ad-hoc instance cannot be deleted
       (`ProcessVersionUsages::usingAdHoc()`, since no. 98 `ProcessUsages`, `tables.errors.used_by_adhoc_instance`).
    10. **User interface** (addendum to no. 65 and 66): Instance page with the trial up to the wait point, field "Run
        until" in the approval, line "Runs until … at the latest", button "Extend run time" or "Continue" (only the
        person). The list of the assistant's instances is called "From the assistant", has a column and filter "Kind"
        and appears as a tab above "Runs" and "Processes" (`RunListTabs`, `?from=runs|processes`). The card in the chat
        shows the hold and "Open process".
    11. **Two buttons in the header** (addendum to no. 53, from the acceptance): "?" opens only the help, a separate
        button with a star "Assistant · Data" (each with its permission); the shared window with two tabs is gone,
        and so is the tab "AI assistant" on the Documentation page (the same help; earlier conversations via
        "Conversations" in the window; a reference jumps to the section via `hashchange`).
    *Why:* Many wishes in a conversation are about later ("remind me", "when paid", "ask me first"). An ad-hoc process
    covers them without the person having to request a process for all. Because it keeps running on its own for days
    after the approval, it needs a fixed person, a deadline and a question before sensitive steps; holding instead of
    failing lets the person decide instead of losing work.
    *Consequence:* `AdHocActor`, `DraftProcessTool`, `ProcessService::extend()`/`assertCallable()`,
    `ProcessPermissions::canActAdHoc()`, `ProcessInstance::HELD_ADHOC`, `ProcessValidator::proposalKeys()`/
    `heldCommand()`, migration 166. No new permission, no new read site, no new `.env` variable, plugin API unchanged.
    Deviations from the plan: P6a.2 is split into two stages; the P4 commands in proposals (e-mail, reports, files,
    work) follow with P6a.2b. Open: personal processes; questions 35 and 37 unchanged (no. 65).
    *Addendum (31 December 2026, B-275/E1, EdElling/SAFT-XT-planung#260):* The actor after a wait point, “Run until” and holding apply to every one-time instance; the permission checked follows the origin (`actor_own_rights`). The tab is called “One-time”, the state “Waiting for approval”. See no. 117.

96. **Processes from words: P4 commands in proposals, e-mails with a limit, rights per step** (14 December 2026,
    B-051 P6a.2b, EdElling/SAFT-XT-planung#275, PROCESSES.md §11, §15, question 16; AI_AGENTS.md §13.3; addendum to
    no. 91, 92, 93, 94 and 95). Decided and implemented on 14 December 2026:
    1. **P4 commands in proposals:** The assistant in Data mode proposes runs and processes with `mail`,
       `document.generate` with `send`, `report.run`, `file.attach`, `file.detach`, `export.start`, `import.start`,
       `work.start` (also with waiting) and own, unshared reports (`report.create`, `report.update`,
       `report.delete`); `menu.*` stays rejected (no. 94). The rejection `processes.proposal_mail` is gone.
    2. **Recipients** (decision F1): An e-mail of a proposal goes to the person (`to: {starter: true}`), to persons from
       a field (`user` as a field path, also `param(x).field` or `@name.field`) or to addresses from a field (`address`
       only from placeholders `{{…}}`). Rejected are roles (`proposal_mail_role`), written addresses and persons
       (`proposal_mail_field`) and `reply_to` (`proposal_mail_reply_to`); attachments go only to the person
       (`proposal_mail_attach`). So the model writes no address it would have guessed from level-2 data.
    3. **Limit `max_mails` with default 0** (question 16, decision F2): If a proposal sends (`ProcessFormat::sends()`),
       it carries `max_mails: 0`. The approval requires at least 1 (`processes.mails_zero`, field error on "Send at
       most this many emails"); the person sets the number deliberately. The limit counts recipients, as in runs for
       all (no. 91). Once reached, the instance stops (`ProcessInstance::stoppedByLimit()`).
    4. **Rights at the approval** (decision F3): The approval checks the person's rights for sending, sending
       documents, export, import and work like a declared effect (`ProcessApproval::missingRights()`, only these
       entries, `processes.errors.proposal_rights`), plus `authorizeStart()` of the job.
    5. **Jobs only reading** (decision F4): `work.start` in a proposal only for kinds with `x-effect: read`
       (`proposal_work_effect`); `import.start` stays allowed because it writes with undo into the recycle bin
       (no. 93) and `max_records` applies.
    6. **Right per step after a wait point** (addendum to no. 95): If the person lacks a right for a step after a wait
       point (such as *Emails: send*), the instance does not fail but stops via `approval_hold` with the reason
       `actor_step_rights` (`AdHocActor::STEP_RIGHTS`, `AdHocActor::waited()`); the piece is rolled back, the message
       names the step (`processes.messages.adhoc_step`), without a journal row, so that the next attempt after
       "Continue" writes the same row. Before the first wait point the approval covers the rights.
    7. **Trial without effect outside** (decision F5): The trial sends nothing, starts no job and keeps no file: it
       deletes the instance's files afterwards, files from `file.attach` are remembered by `TrialFiles` and deleted
       after the rollback. It counts the e-mails (recipients, 1 per document) and names the files that would be made
       (`trial.mails`, `trial.files` with kind, name and rows). The model sees the number of e-mails at level 1
       without threshold (a count of recipients, no personal reference) and the files with their row count after the
       threshold.
    8. **Tool `app_objects`** (decision F6): Level 0, Data mode: reports the person may run (key, name, table, own),
       active document templates (with "can send"), startable jobs with effect and parameters, tables with export or
       import. Label "Read the objects of the app".
    9. **Usages** (addendum to no. 94): An open, approved ad-hoc instance keeps the reports it names
       (`ReportUsages::of()` with `exceptRun`); `report.delete` of the same instance is exempt.
    10. **User interface** (decision F7, addendum to no. 65): The instance page of a proposal shows in the trial the
        number of e-mails ("Nothing was sent.") and the files ("the trial run does not keep them"); sensitive steps
        have their own sentence with subject and recipients or template or report (`risky_mail`,
        `risky_document_send`, `risky_report_update`, `risky_report_delete`); the approval has the field "Send at most
        this many emails" with default 0 and help.
    *Why:* "Send me the report" and "remind in 14 days" are the most frequent wishes beyond changing records. Sending
    cannot be undone; therefore the person sets the number, the recipients come from fields instead of the model, and
    the trial shows what would be made without anything going out.
    *Consequence:* `AppObjectsTool`, `TrialFiles`, `ProcessFormat::sends()`/`sendingDocuments()`,
    `ProcessService::assertProposalRights()`, `AdHocActor::STEP_RIGHTS`/`waited()`, `ProcessBudget::exhausted()` only
    for a limit above 0. No migration, no new permission, no new read site, no new `.env` variable, plugin API
    unchanged. Deviations from the plan: the reason is `actor_step_rights` instead of `actor_rights`, because the
    step's right is missing, not the assistant's; the step is named in the message instead of the journal. P6a.2 is
    complete.
    *Addendum (31 December 2026, B-275/E1, EdElling/SAFT-XT-planung#260):* Limit and rights per step also apply to “Run once” without AI. See no. 117.

97. **Rules, runs and processes in the app package** (15 December 2026, B-142 P5.1, EdElling/SAFT-XT-planung#276,
    PROCESSES.md §7.5, §15; APPS.md; WORKFLOWS.md §9 guardrails 8, 9, 11; CONFIG_PERSPECTIVE.md §8 guardrail 4;
    MASKS.md §11 guardrail 7). Decided and implemented on 15 December 2026:
    1. **Part `automations`** in `saft-app/1`, selectable like reports: per definition `key` (UUID of the definition),
       `name` (business key), `kind`, `label` and `description` per language, `sort_order`, `log_verbose` and
       `document` (`saft-process/1` without `key`). Only definitions of the app without an owner and not from the
       assistant. `saft_min` 0.18.0 as soon as the part contains definitions. The validator rejects an unknown kind and
       a document in another format; the `ProcessValidator` checks the content against the created app.
    2. **Only the approved version** (user decision): the package takes the version that runs; a definition without
       approval stays out, the export dialog names it. A newer draft does not change the export.
    3. **References as in the rest of the package:** tables and fields by name, reports and menus by key, roles
       (`to.role`) and templates by name, `call` and `process.start` by business key. If a role gets another name on
       installing, `to.role` follows it – also in the stored baseline and in the package when planning, so that the
       update sees no local change.
    4. **Installed inactive and not approved** (no. 49): version 1 with the package's document, created after reports and
       menus and before the roles, so that the start permissions `processes.run.<name>` exist when the roles receive
       them. Check errors are notes (calls of processes of the same package without approval do not count).
    5. **Business key unique across the installation** (user decision): if it exists in another app, this is an
       obstacle, when installing and when updating. A copy puts the prefix in front (`<prefix>_<name>`) and rewrites
       tables, calls, keys of reports and menus, start permissions of the roles and the parameter of scheduled tasks
       "Start process".
    6. **Updating** (object kind `automation`, user decisions): compared are `label`, `description`, `sort_order`,
       `log_verbose` and `document`; the current state is the **latest** version, so that a taken-over draft not yet
       approved does not count as a local change. A changed document becomes a draft through
       `ProcessDefinition::revise()`, the approved version keeps running. If a definition is missing from the package,
       it is deactivated (preselected); deleting is a destructive step, blocked while instances are open. A definition
       with the same business key in the app is taken over (B-217).
    7. **"Design app" without automations:** the assistant · design builds its state with `AppDefinition::designParts()`,
       so that a draft in SAFT does not appear as a difference in the plan.
       *Addendum* (17.12.2026, no. 111): applies to all steps except *Automation*, which builds the state with the
       automations in their latest version.
    8. **Music school 1.13:** runs, processes and rule of the demo come with the app definition including the start
       permissions of the role "Musikschule"; the seeder only approves them (called ones first). Older installations
       take over the definitions created by the seeder through the business key when updating.
    *Why:* automation is part of a business application; without it a package carries only half the app, and every
    installation would have to rebuild runs and processes by hand. The approved version is the checked one; it is still
    installed without approval because rights, people and data of the target installation differ.
    *Consequence:* `DefinitionAutomations`, `AppDefinition::SAFT_MIN_AUTOMATIONS`/`designParts()`, object kind
    `automation` in `ChangePlanner`, `ChangeExecutor`, `ChangeStep::EXECUTABLE`. No migration, no new permission, no new
    read site, no new `.env` variable, plugin API unchanged. Deviations from the plan: the comparison uses the latest
    instead of the approved version (point 6); role names are stored with this installation's names also in the
    baseline (point 3). Open: block editor (P5.3); usages in the table designer see no. 98.
98. **Usages of rules, runs and processes in the table designer** (15 December 2026, B-142 P5.2,
    EdElling/SAFT-XT-planung#277, PROCESSES.md §7.5, §15; CONFIG_PERSPECTIVE.md §8 guardrails 3 and 4; WORKFLOWS.md §9
    guardrails 1, 6, 8, 10, 11; MASKS.md §11 guardrails 1, 7; extends no. 90). Decided (go on 15 December 2026, all
    questions as recommended) and implemented on 15 December 2026:
    1. **The validator reports the references** (CONFIG_PERSPECTIVE guardrail 3); nothing is searched for in the text.
       During `ProcessReferences::collect()`, `ProcessExpressions` and `RuleExpressions` report every formula and every
       text with placeholders together with base table and `ProcessScope`; `FormulaReferences` reads the unbound tree
       (own fields, paths over links, child tables in sums and `exists()`, `@name.field`, `param(x).field…`,
       `me('t').field`). The validator reports field names outside formulas at its path (`trigger.fields[0]`,
       `steps[2].values`). Tables are added from the trigger and the derived effect.
    2. **What counts:** per definition of the app the current version, a newer draft version and older versions with
       open instances, plus open, approved transient instances. Personal definitions count; definitions of other apps
       do not (they only name tables of their app; B-107 blocks interface fields). The check treats the table and all
       its fields as active, so usages of deactivated fields appear too.
    3. **"Used in" tab:** one area "Rule, run, process" (not divided by kind, WORKFLOWS guardrail 8) with kind,
       versions, "personal" or "inactive" and the labels of the fields used in the order of the table; link to the
       rule, run, process or instance only with the right to view it.
    4. **Renaming in place:** SAFT writes a renamed field into all documents named in point 2, without a new version
       (addendum to PROCESSES §7.5: renaming is not a change of content; an instance runs to the end with its version and
       needs the new name). The approval stays because the effect (command and table) stays the same and table names
       are fixed; the activity log of the version records the change. Values under structure keys (`id`, `as`, `name` …)
       stay, as do fields of the same name in other tables and parameters. Formulas are printed anew from the tree. If a
       valid document became invalid, it stays unchanged and no. 83 applies.
    5. **Deleting:** blocked by the current version of a definition for everyone that is active or became inactive only
       through SAFT (`approvalInvalid()`), by versions with open instances and by transient instances (no. 90). Drafts,
       deliberately deactivated and personal definitions only warn (dialog "Delete field permanently"), so that a
       private definition cannot block deletion permanently.
    6. **Computed on demand, nothing stored:** a stored reference would become stale with every schema change.
    *Why:* whoever renames or deletes a field should see beforehand, not discover afterwards, that processes depend on
    it; until now renaming made every definition invalid (no. 83) and held waiting instances.
    *Consequence:* `App\Processes\References\ProcessReferences`, `FormulaReferences`, `ReferenceSet`,
    `ProcessReference`; `ProcessUsages` and `ProcessUsage` (replacing `ProcessVersionUsages`); `ProcessScope::paramTable()`;
    `TableUsage::AUTOMATION`; errors `tables.errors.used_by_definition`/`table_used_by_definition`. New blocks and
    commands report their field names (developer guide). No migration, no new permission, no new read site, no new
    `.env` variable, plugin API unchanged. Deviation from the plan: undo after renaming skips the field silently; this
    concerns the undo log in general and is B-284 (EdElling/SAFT-XT-planung#278). Measured with the demo data: about
    0.4 s per call of the tab (count and list once each).
    *Addendum (15 December 2026, B-284, EdElling/SAFT-XT-planung#278):* the change log is deliberately not carried
    along on rename (audit). Undo reads the rename from the log of the fields (no. 102).

99. **Block editor for processes and lock per step** (15 December 2026, B-142 P5.3a,
    EdElling/SAFT-XT-planung#279, PROCESSES.md §12, §15; WORKFLOWS.md §9 guardrails 1, 3, 6, 8; CONFIG_PERSPECTIVE.md §8
    guardrails 3 and 5; MASKS.md §11 guardrail 4; extends no. 84). Decided (go on 15 December 2026, all questions as
    recommended, `document.generate` gets its part now) and implemented on 15 December 2026; P5.3 is split into P5.3a
    (block editor) and P5.3b (gaps of the summary in sentences):
    1. **"Steps" form of a process** as a view of the JSON (`ProcessDocumentForm`, `ProcessStepsForm`,
       `SyncsProcessDocument`): parameters, trigger and a free list of steps in any order and nesting, with parts for
       all blocks of P3 (`wait`, `human`, `if`, `repeat`, `call`, `select`, `foreach`, `fail`, `end`) and the commands.
       Only the JSON is saved (no. 84).
    2. **Lock per step instead of for the whole form:** a block that no part shows completely becomes a locked step
       (`RawPart`, type `raw`): kept verbatim, movable and deletable. This also applies to runs and rules. The mapping
       only returns null if the shape does not fit: not a process, a run without the fixed shape (which the validator
       demands), not a rule. In processes, unknown parameters or an unknown trigger lock only their part. The form
       passes unknown root keys through.
    3. **Depth:** the registry passes itself into the branches (`inner()`, `writer()`), up to five levels
       (`BlockParts::MAX_DEPTH`); anything deeper is a locked step. This gives `if` inside `if` in runs as well. The
       schema of a step is built as a closure, only for existing steps.
    4. **Places from the validator, no rebuilt scope** (CONFIG §8 no. 5, WORKFLOWS §9 no. 6): the `ProcessValidator`
       records per path of a block which record applies there and what is visible (`ProcessValidation::$places`).
       `ProcessBlockHost` maps the state path of a field to the path in the document and takes formula context, record
       targets, sets and variables from there. A step the validator did not reach takes the place before it.
    5. **Choice of type per place** (`StepPlace`, `ProcessDocumentForm::types()`): offered is what the validator allows
       there (per hit only commands, condition and subprocess; inside a repetition no selection and no loop). In
       processes, selection and "Per hit" are two steps.
    6. **Trigger as a part with kinds** (`TriggerForm`, `TriggerFields`; WORKFLOWS §9 no. 1): today `manual` and
       `record`; another kind is another case in these two places.
    7. **Parameter rows once** (`ParamRows`, `ParamFields`; WORKFLOWS §9 no. 3, MASKS §11 no. 4): the same rows for
       `params` and for the values of a task (`human.fields`).
    8. **Part `document.generate`** (`DocumentPart`, `DocumentFields`) for runs and processes; `record.update_where`,
       `record.restore` and `record.create_each` stay locked steps (B-285, EdElling/SAFT-XT-planung#280).
    9. **The validator reports the references** (no. 98): a process built in the form appears in "Used in" without
       further ado because the form only writes the JSON; a test proves it.
    *Why:* processes could only be written as JSON, and a single unknown command locked the whole form of a run (as
    with the invoice run of the music school).
    *Consequence:* `App\Processes\Forms\{ProcessDocumentForm, RawPart, WaitPart, HumanPart, RepeatPart, CallPart,
    FailPart, EndPart, DocumentPart, Deadline, ParamRows, TriggerForm}`; `App\Filament\Support\ProcessBlocks\{FlowHost,
    FlowFields, DeadlineFields, DocumentFields, TriggerFields, StepPlace}`; `ProcessBlockHost`,
    `ProcessFormulaContexts`, `ProcessStepsForm`; `ProcessScope::describe()`; host methods with `?Component $at`. Texts
    `processes.ui.flow_form.*` falling back to `run_form`. No assistant on the process page (P6b.2). A text without a
    language becomes the text of the default language when the form writes it (as since no. 84). On the side: the
    validator reports a deactivated table of the app as `processes.inactive_table` instead of as foreign. No migration,
    no new permission, no new read site, no new `.env` variable, plugin API unchanged.

    *Addendum (15 December 2026, B-142 P5.3b, EdElling/SAFT-XT-planung#281, PROCESSES.md §12, §15; WORKFLOWS.md §9
    guard rails 1, 6, 8, 10; CONFIG_PERSPECTIVE.md §8 guard rail 5):* The summary in sentences has no gaps left. One
    place for plain text, `SummaryText`, shared by `ProcessSummary` and `RuleSummary`: tables, fields, parameters
    (including `param(x).field`), choice values and fixed values by their label, anything else as the formula as
    written. The trigger is one method with kinds (record on saving, record from a rule, by hand); the schedule is not
    in the document and therefore not in the summary. Conditions of `if` and `repeat` stand below the sentence as
    “Exact condition”, like those of the selection; in the log of an instance (`stepTexts()`) inside the sentence, in
    the assistants’ dock and in the dialog of a button behind the sentence (`SummaryText::inline()`). Newly named: the
    title of a notification, the entries of a task, the deadline of `task.create`, record and parameters of a
    subprocess and of `process.start`, the record given by `record`, a deviating error handling,
    `schedule.preview: skip`, the fields of an export, what `report.update` and `menu.update` change. In runs and
    processes every line starts with a capital; rules stay one sentence “When … then …”, now with values in plain
    text. “Is started by hand.” is left out in the start dialog and in a proposal of the assistant (`lines(...,
    manualStart: false)`). The fallback takes the label of the command from the registry. No migration, no new
    permission, plugin API unchanged.
100. **The assistant for processes works in the process form like those for runs and rules; the three share one
    base, and the lists have "Create with assistant"** (15 December 2026, B-051 P6b.2a,
    EdElling/SAFT-XT-planung#282, PROCESSES.md §12, §15; WORKFLOWS.md §9 guard rails 1, 6, 8, 10;
    CONFIG_PERSPECTIVE.md §8 guard rails 3 and 5; addendum to no. 69, 81 and 99). Decided (go on 15 December 2026, all
    questions as recommended) and implemented on 15 December 2026; P6b.2 is split into P6b.2a (this) and P6b.2b
    (reviewing requests in the conversation, explaining for runs):
    1. **Button and permission:** "Create process" and "Edit process" have the **Assistant** button with the dock
       from no. 67. It needs `processes.assistant` (**AI assistant: Automation**), the permission of the page and the
       main switch; no new permission, model and usage under `AiPurpose::Processes`.
    2. **One base for three assistants:** asking, waiting for "Apply" and applying live once in `LoopFormAssistant`
       (`ask()`, `pending()`, `apply()`); an assistant only says where its draft lives and what it looks like as a
       document (`draft()`, `store()`, `meta()`, `document()`, `lines()`). Likewise the page: `AssistsWithAgentLoop`
       has `askLoop()`, `fillApplied()` and the snapshot for undo; the page names what follows after filling
       (`loopDocumentChanged()`). `AssistantTurnWork` picks the profile via `LoopFormAssistant::PROFILES`
       (`processes`, `rules`, `flows`). The assistants for runs and rules behave as before.
    3. **Turn and tools:** profile `FlowFormProfile` (context `{assistant: flows, subject}`, data level 0). Tools:
       `draft_trigger` (new; kinds from `TriggerForm`, WORKFLOWS §9 no. 1), `draft_params`, `draft_step` (all blocks
       of P3 and the commands from `ProcessFormat::PROCESS_COMMANDS`, no. 8), `draft_check`, `app_objects` (reports,
       templates, work types of the app; with them the P4 commands), plus `schema`, `validate`, `ask_user`. No
       `draft_select`: in processes the selection is a step. Each tool returns the result of the `ProcessValidator`
       (no. 6); the error "no steps" is dropped while the process is empty. The system text names the roles of the
       app and the keys of its other processes.
    4. **Trial run:** `draft_check` tries up to the first wait point or to the end, without saving and without
       notifying. There is none (`trial_skipped`) for a trigger "record" and for a required parameter without a
       default: the model does not choose a record. The model only learns error codes.
    5. **One process per page:** the draft (`assistant_sessions.draft`, kept like a run via `RunProposal`) starts
       with the process in the form. The assistant describes a second process; it calls an existing one as `call`.
       The unchanged template of "Create process" counts as an empty process, so that its example step does not stay.
    6. **Apply:** puts the process into the JSON, with the derived effect; the block editor follows from it (no. 99,
       one state, CONFIG §8 no. 5) and the checker keeps reporting references (no. 98, CONFIG §8 no. 3). When
       creating, it fills empty name and description. **Undo** restores JSON, form, name and description. Below the
       draft SAFT shows check, warnings, trial run and the summary in sentences without AI (`SummaryText::inline()`,
       WORKFLOWS §9 no. 10). The AI never saves and never approves.
    7. **Explain:** on request the assistant explains the process and changes nothing.
    8. **Schedule:** is not part of the document (no. 99, addendum). The assistant builds a start by hand and points
       to the task type "Start process" after approval.
    9. **"Create with assistant":** the lists of rules, runs and processes have a second button next to "Create"
       (`CreateWithAssistantAction`) that opens "Create" with the dock open (`?assistant=1`). Visible to those who
       may create for all, have the permission in an app and find a configured AI.
    *Why:* processes are the most demanding kind; who does not want to think in blocks describes them. The base
    first, because a third assistant would otherwise have been the third copy of asking and applying. The second
    button makes the way "from words" visible without changing "Create".
    *Consequence:* new classes `FlowFormAssistant`, `FlowFormProfile`, `DraftTriggerTool`,
    `CreateWithAssistantAction`, trait `AssistsProcess`; `AgentContext::isFlowForm()`;
    `DraftTool::checkedWhileBuilding()`; texts `processes.ui.flow_form_assistant.*`, `assistant.chat.create_with`,
    `assistant_chat.tools.draft_trigger`. From the AI trial: the format reads fields only one link deep; the assistant
    says so and stops instead of guessing. A rule as a request from the Assistant · Data is B-286
    (EdElling/SAFT-XT-planung#283, later). No migration, no new permission, no new read site, no new `.env`
    variable, plugin API unchanged.
    *Addendum B-288* (15 December 2026, EdElling/SAFT-XT-planung#287): item 9 is revoked. The second button in the
    lists was redundant: "Create" leads to the same page, and on creating the dock is open anyway (`open`, as long as
    there is no saved subject). `CreateWithAssistantAction`, the parameter `?assistant=1` (`assistantForced`) and the
    text `assistant.chat.create_with` are removed; like apps, letterheads and reports the lists have only "Create".

101. **On request the administration reviews a request "for everyone" in a conversation; the assistant reads and
    explains, it cannot decide** (15 December 2026, B-051 P6b.2b, EdElling/SAFT-XT-planung#284, PROCESSES.md §11,
    §15; WORKFLOWS.md §9 guard rails 7, 9, 10; CONFIG_PERSPECTIVE.md §8 guard rails 3, 5, 7; addendum to no. 66, 69,
    83 and 100). Decided (go on 15 December 2026, all questions as recommended) and implemented on 15 December 2026;
    this completes P6b.2:
    1. **Place:** the view page of the personal run, where "Accept request" and "Decline request" are (no. 66). The
       button **Assistant** opens the dock of no. 67 titled "Assistant: review request". Not the page of the copy:
       there the decision has been made, and the assistant for runs helps there (no. 69).
    2. **Who:** whoever may decide on the request (`ProcessRequests::canDecide()`, i.e. *Processes: manage* in the
       app, WORKFLOWS §9 no. 7) and has `processes.assistant`, with a configured AI. The owner does not get it for
       their own request. No new permission.
    3. **A profile without a draft:** `ProcessReviewProfile` (context `{assistant: process_review, subject,
       version}`, design mode, data level 0, model "Automation") is a fourth entry in `LoopFormAssistant::PROFILES`;
       the turn is the work `AssistantTurnWork` as in no. 100. The service `ProcessReviewAssistant` has no draft:
       `pending()` is always false, there is no "Apply" into an editor and no "Undo". The subject is the **frozen
       version** of the request (`request_version`); the profile reads it anew in every turn and only while the
       person may decide.
    4. **What the model sees:** the document of the requested version, name and description of the run, the version
       number, the state of the request, whether the run was saved from a run of the assistant, and the note of the
       applicant. **Not:** who made the request, start values, instances, log, records and counts (no. 53, 55, 62).
       The note, name, description and texts inside the run are marked as data in the system text, never as
       instructions; in the AI trial the assistant did not follow an instruction in the note and named it as part of
       the request. The privacy sentence in the dock names the note explicitly because it is free text by another
       person.
    5. **Tools:** `schema`, `validate`, `ask_user` and new `request_reply`. No draft tool, no trial run (it would run
       with the rights of the reviewer instead of the applicant) and none that accepts or declines. `request_reply`
       only stores a text in `assistant_sessions.draft` (`{type: process_review, reply}`).
    6. **The person decides:** when the assistant has stored a reason, the button **Use as reason** appears below the
       answer. It opens the dialog "Decline request" with the text (`mountAction('request_decline', ['reply' => …])`,
       `fillForm` from the arguments); the person changes and confirms. Accepting and declining happen only via
       `ProcessRequests` with the buttons of the page (no. 66).
    7. **Lines by SAFT** below the last answer, for the person only (`ProcessReviewAssistant::requestLines()`):
       check as a run for everyone, the derived effect, sensitive steps (`ProcessService::risky()`, `CommandRisk`,
       no. 91), "Matches N records now with your rights" (only without parameters; the applicant may have other row
       rights), the limit and the summary in sentences (`SummaryText::inline()`, CONFIG §8 no. 5).
    8. **First question as a button:** the empty dock shows "Explain the request"; only this click or a question of
       one's own sends anything to the model.
    9. **After the decision** the conversation stays readable; a note replaces the input, and `review()` refuses new
       questions. A new request with another version starts a new conversation (`latestFor()` compares `subject` and
       `version`).
    10. **Limit `max_records`:** it stays in the copy for everyone and is merely no longer mandatory there (no. 51);
        system text and the line by SAFT say so.
    *Why:* whoever reviews a request did not build the run and otherwise reads JSON and a summary. In a conversation
    the person asks what the run does and what would differ for everyone, without a model taking part in the
    decision: a person with the permission carries it (no. 49, 66). A profile of its own instead of the assistant for
    runs, because nothing may be changed here and other data is involved (the note of another person). The tool
    `request_reply` instead of "take the whole answer", because the reason would otherwise contain the intro and
    remarks of the assistant.
    *Consequence:* new classes `ProcessReviewProfile`, `ProcessReviewAssistant`, `RequestReplyTool`, trait
    `ReviewsProcessRequest` (on `ViewProcessDefinition`, overrides availability, question and view of
    `AssistsWithAgentLoop`); `AgentContext::isProcessReview()`; the dock knows `starter`, `reply` and `closed`; texts
    `processes.ui.review_assistant.*`, `assistant_chat.tools.request_reply`. Plus the addenda: copy for everyone with
    derived effect (no. 66), explaining runs (no. 69), hint "reason no longer applies" (no. 83). No migration, no new
    permission, no new read site, no new `.env` variable, plugin API unchanged.
102. **Field names in the change log are those at the time of the entry; undo maps them via the field history**
    (15 December 2026, B-284, EdElling/SAFT-XT-planung#278; CONFIG_PERSPECTIVE.md §8 guard rails 3 and 7;
    supplements no. 28, 50 and 98). Finding from no. 98: if a field was renamed after a run, process or bulk edit,
    undo silently skipped it. Decided (go 15 December 2026) and implemented:
    1. **Mapping by the identity of the field, derived from the log.** Creating, renaming and deleting a field are in
       the change log (`CustomField`, `HasAuditLog`), and the running number of the entries orders them exactly
       against the entries of the records. `FieldNameHistory::since()` rewinds these entries from today's state;
       `resolve()` says which field (id) carried a name at the time of an entry and what it is called today.
    2. **One place translates:** `UndoLog::logged()` returns old and new values under today's field names.
       Classifying, comparing, journal and abort work unchanged. `BulkUndo` translates the field names of its header
       the same way (relative to the first entry of the run) and records the header of the undo under today's names,
       so that undoing the undo is right as well.
    3. **Never silently:** a field that no longer exists (`gone`) or is inactive (`inactive`) drops out and is named,
       as `table.field` with the reason: in the confirmation (bulk edit, instance), in the result message and in the
       result under `lost_fields` (`undo_result` of the instance, `result` of the header and of the job). It is named
       for records that are changed or restored or were changed only in such fields ("not in the log", still counted
       as skipped). Computed fields drop out without a message as before (B-142 P1b.2).
    4. **Never into the wrong field:** a new field with the old name (after renaming or deleting) is a different
       field and is not written. If the entries of the fields are missing (log switched off or pruned), a safety net
       applies: a field younger than the entry of the record is never the one meant.
    5. **Neighbouring cases:** a changed field type keeps the previous behaviour (value still fits: goes back;
       differs: "changed since"; invalid: check with reason). Tables cannot be renamed. The records of a table
       deleted since count as "no longer exists"; the job no longer fails on it, the rest goes back.
    *Why:* the log is an audit and is not rewritten; carrying names along on rename would mean exactly that and would
    not help with "deleted and created again". Writing field ids into every entry would change the format and leave
    existing entries behind. The field history is already in the log, applies retroactively and needs no second
    bookkeeping (CONFIG_PERSPECTIVE guard rail 3: reported, not guessed).
    *Consequence:* new class `App\DynamicData\Undo\FieldNameHistory`; `UndoLog::logged()` with `lost`, plus
    `UndoLog::lost()` and `lostNotes()`; `BulkUndo::lostFields()` replaces `droppedFields()`; texts
    `work.bulk.undo.lost.gone` and `.inactive` replace `work.bulk.undo.dropped`. Undo thus depends on the log entries
    of the fields as on those of the records (same retention). No migration, no changed log format, no new read
    site, no new permission, plugin API unchanged.
103. **A view is not a permission; its "read-only" applies in the write path** (15 December 2026, B-265/E1 and E2,
    EdElling/SAFT-XT-planung#246; ROW_ACCESS.md §12, MASKS.md §11 guardrails 1, 2, 3 and 7, CONFIG_PERSPECTIVE.md
    §8 guardrails 3, 4, 5 and 7). Field-level permissions remain deferred (decision of 12 December 2026). Instead,
    the view of a "data table" menu entry gets its own form. Decided (go 15 December 2026) and implemented:
    1. **Format:** besides `columns`, `menus.view_config` gets the lists `form` (fields in the form) and
       `read_only` (of these, read-only), as field IDs. Without `form` the table designer's default applies; with
       `form` the view is **restricted** and the lists apply explicitly (a new field only enters the form once it is
       selected). Required fields are always in the form; a read-only required field that SAFT does not fill
       itself (`RecordChecker::hasDefault`, formula, number sequence) is entered when creating and fixed afterwards.
       No property on field or table, no layout, width or condition (MASKS guardrail 1).
    2. **One place resolves the view per person:** `DataView::resolve(User, CustomTable, ?view)`. Super admins
       (`User::isSuperAdmin()`) and whoever manages the table (`custom_tables.update` in its app) always get the full
       form. `?view=` only counts if the entry is active and visible to the person (`Menu::visibleFor()`: permission
       and "hide in role", the actual binding to roles); otherwise it is ignored. Without a valid `?view=`: a
       visible unrestricted entry → default; only restricted ones → their union (in the form what is in one of
       them; read-only what is editable in none); none, but the table has restricted entries → everything
       read-only, without new, copy and edit; the table has none → unchanged. Neither a shortened address nor a
       link from the bell or history gets past the view.
    3. **One form builder:** `DynamicFormBuilder` takes the view, leaves out fields it does not show and locks
       read-only ones (not dehydrated, lock with hint). Plugins' `DataTable::formFields()` stays without a view.
    4. **Enforced in the write path:** `WriteOptions::inView()` carries the resolved view; `ViewWriteGuard` checks at
       the start of the before phase what the caller has set (non-empty values when creating, changed values when
       updating) and rejects fields outside the editable part with `BusinessRuleException`
       `dynamic.view_read_only`. What SAFT sets afterwards (defaults, copies, number sequences, rules, plugins,
       formulas) is not affected; `nested()` and the options of rules carry no view. Delete and restore check no
       view.
    5. **Paths from the view:** new, edit and copy on the data page (copy like new in the view: only the editable
       fields of the original, child records untouched), plus "undo" in the history (fields the view does not show
       as editable are read-only there, `HistoryUndo` with view). A rule button is not restricted: it takes no input from
       the person, it writes what the rule sets. Bulk edit and import (E2) take only the editable fields:
       `DataView::lockedNames()` goes into the work's parameters as `locked` (`BulkRecordsWork` rejects a change of a
       locked field, `RecordImportWork` skips its column, the template leaves it out); a bulk edit that set a locked
       field is not undone in the view (`BulkUndoActions::fitsView`). If everything is read-only, both are missing.
       Detail tables are other tables and know no view. Export keeps following the list's
       columns.
    6. **`saft-app/1`:** the menu entry's `data` target carries `form` and `read_only` as field keys, only for a
       restricted view; export, installation (also as a copy, fields mapped) and the comparison on update go via the
       target. An older SAFT version ignores the keys (the view is not restricted there). Renaming a field changes
       nothing (IDs), a deleted one drops out as with `columns`; the menu entry is listed as a usage of the table.
    *Why:* a role × field matrix would be a second permission system next to table and row permissions and would have
    to cover export, reports, documents, history and assistant as well. A view is named honestly: it controls what a
    person enters on the data page, and the write path upholds that even against a crafted request. It does not
    protect against reading; confidential data belongs in its own 1:1 detail table with its own table permission
    and row permissions (administrator guide). The central resolution is where later field permissions
    ("confidential" on the field with one permission per table) can connect place by place.
    *Consequence:* `DataView` with `resolve()`, `form`/`read_only` and `blocked()`; `WriteOptions::$view`,
    `inView()`; new class `App\DynamicData\Write\ViewWriteGuard`; `DynamicFormBuilder::components(…, $view)`;
    data page actions, `RecordCopier` and `HistoryUndo` with view; menu editor with "Own form" (single column). No migration, no
    new permission, no new read site, plugin API unchanged (`WriteOptions` is not in the ApiManifest).
104. **Starting by hand at the record is a property of the trigger; person and choice list are parameter types**
    (16 December 2026, B-272/W1, EdElling/SAFT-XT-planung#288 and #257, plus B-236 #210; WORKFLOWS.md §3 and §9
    guardrails 1 to 4 and 7, CONFIG_PERSPECTIVE.md §8, MASKS.md §11 guardrail 4). Decided (go 16 December 2026) and
    implemented:
    1. **`trigger.manual`:** A process for a record (`trigger.on = record`) with `manual: true` can be started by hand
       at the record: "Start workflow" in the row, in the "Workflows" dialog and as a bulk action. Without `events` it
       starts only this way or through a rule; with `events` both. No helper rule, no dialog on the rule button
       (guardrail 2). The dialog shows the summary and builds the parameters from `ParamInputs`; with several
       processes the person chooses first. One place starts: `ProcessService::startManually()` (origin `manual`, the
       record in `record_table_id`/`record_key`, one instance per record along the same path as the start on saving).
       Records where the process is already running and records the starting person cannot see (row access,
       deleted) are skipped and counted.
       *Addendum* (1 January 2027, decision of the user): The row only shows "Workflows"; starting happens in its dialog.
       Two icons with similar names looked redundant, and in the dialog the person sees what is already running before
       starting. The bulk action stays.
    2. **Permission:** `ProcessPermissions::canStartForRecord()` = permission `processes.run.<key>` plus read access
       to the table (active, not a personal process, not a connected table). No new permission; the group permission
       from W4 joins at this place (guardrail 7).
    3. **Limit:** at most `processes.manual_start_max` records per click (`config/processes.php`, 50, no `.env`
       variable); more is rejected with `processes.manual_too_many`.
    4. **Parameter type `person`:** the value is a person's ID, a number in formulas, their name in the placeholder
       `{{param(x)}}`. Only active members of the app who may read the record are allowed (table permission and, as
       that person via `App\Auth\AsPerson`, their row access); otherwise a task would arise that nobody sees. One place
       checks: `App\Processes\PersonChoices` (choice in the dialog with search, at most 50 hits) and
       `ProcessService::params()` at every start (dialog, task, sub-process) with app, table and record as context. No
       default (a fixed person would be a role); a schedule skips a process with a required "person" parameter. In
       the block editor a "person" parameter is offered as recipient next to the fields of type person
       (`BlockHost::personParams()`).
    5. **Choice list (B-236):** A parameter of type `text` carries either `options` (fixed values, as text or
       `{value, label}` with a label per language) or `options_of: {table, field}` (the options of a select field,
       labels in the person's language). The validator requires unique values or a select field of a table of the
       app and a default from the list; the start rejects any other value (`processes.errors.param_option`).
       `options_of` is an object so that renaming the table or field updates the reference like any other. The
       suggestions on saving (B-228) set `options_of` for a value from a select field. Multiple choice stays out until
       the formula language knows lists.
    6. **"Workflows" section at the record:** a dialog in the row and in the record, only for tables with processes
       for a record. It reads via `record_table_id`/`record_key` (index, migration 167): running instances with
       status, assignees and a link to the task, below them the last ten finished ones with their result (for an
       approval the decision and comment). Whoever reads the record sees it; links to the instance and the task only
       with the existing permissions. **Withdraw** is cancel (`ProcessService::cancel()`) with the existing
       permissions: the starting person and whoever monitors or manages (WORKFLOWS question 3).
    7. **Loading without extra queries:** `App\Processes\TableDefinitions` reads the rules and processes of a table in
       one query per request; rule buttons, "Start workflow" and "Workflows" share it. The dialog's content is built
       only when it opens.
    *Why:* The one-off occasion on a standard pattern (WORKFLOWS §3) needs no new mechanism but a start at the place of
    the occasion. On the trigger the start stays a property of the approved process with declared effect; a helper
    rule would be a second object to maintain, export and authorise. Checking the person belongs to the parameters
    because every path to a start needs it.
    *Consequence:* `ProcessFormat::MANUAL_START`, `PERSON_PARAM`, `OPTIONS`, `OPTIONS_OF`; new classes
    `App\Processes\ParamOptions`, `PersonChoices`, `TableDefinitions`, `App\Auth\AsPerson` (also for personal rules),
    `App\DynamicData\Ui\ProcessStartActions`, `RecordWorkflows`; `ProcessTriggers::manual()`,
    `ProcessService::params()` with context; toggle in the trigger of the block editor, choice list in the parameter;
    the assistant tools `draft_trigger` and `draft_params` know both. Migration 167 (index), one new read site
    (`PersonChoices`, scope `person`), no new permission, plugin API unchanged.

105. **Specific people as recipients: `to.users` with IDs, checked in one place, dropping out is a note, not in the app
    package** (16.12.2026, B-262, EdElling/SAFT-XT-planung#243, RULES.md §6; WORKFLOWS.md §9 guardrails 7 and 12,
    CONFIG_PERSPECTIVE.md §8 guardrails 3, 4 and 7, MASKS.md §11 guardrail 4; addendum to no. 82, 97 and 104).
    Decided (go 16.12.2026) and implemented:
    1. **Format:** The recipient object `to` of `notify`, `mail`, `task.create` and `human` gets `users`, a list of
       person IDs (positive, no duplicates, at most 20), in rules, runs and processes. It combines with `starter`,
       `role` and `user`; the commands form the union. For tasks the people are a pool like a role; "all" or "in turn"
       remain B-277 (`to` stays an object). Personal definitions and assistant proposals do not know `users`. This is
       the first time a person is named in the document (deviation from no. 104 item 4 "no default", which applies to
       parameters).
    2. **One place:** `App\Processes\FixedRecipients` checks via `PersonChoices::allows()` without a record: active,
       member of the app, read access to the table the block works on (base table of the rule, table of the hits or of
       the process, otherwise none). Choice in the form, the check's note and sending ask the same place. No new
       permission.
    3. **Row access:** is checked for no kind of recipient, as before for role and person field. A check only for
       fixed people would be inconsistent, one for all a change in behaviour of existing definitions; it is B-291
       (EdElling/SAFT-XT-planung#291).
       (Implemented 30.12.2026, see no. 113.)
    4. **Dropping out is a note, not an error** (deviation from the issue): errors with a code are only the form
       (`processes.users_invalid`, `users_max`, `users_assistant`). An inactive, deleted or departed person without
       sight of the table is reported by the check as the warning `processes.recipient_gone` and is silently left out
       when sending. An error would invalidate the approval via `ProcessApproval::problem()` and stop every rule naming
       the person. If nobody remains for `mail` or `task.create`, the command fails as for an empty role (replaced by
       no. 115).
    5. **Interface:** "Specific people" as a searchable multiple choice next to "Role" and "Person from field" in
       `NotifyFields` (thus in rule, run, block editor and `human`) and `MailFields`, built by
       `ParamInputs::peopleSelect()` like the parameter type "person"; people who dropped out stay visible as "Name (no
       longer selectable)" until someone removes them. `RuleSummary` and `ProcessSummary` name the people; the summary
       goes to no model.
    6. **Assistants (data level 0):** only the person in the form chooses people. `rule_step` and `draft_step` reject
       new IDs (`FixedRecipients::added()`); keeping and removing works. The model sees IDs without names.
    7. **App package (guardrail 4):** IDs only apply in one installation. `DefinitionAutomations::item()` leaves
       `to.users` out, the export dialog names the definitions concerned; installing takes over none (not even from a
       package that names some); updating puts the people of the installation back per block `id`, and the comparison
       sees no difference. Rejected: matching by email (personal data in the package, hitting someone else) and
       refusing the export.
    *Why:* A fixed person is the common case "to Ms X", so far covered only by a one-person role or a personal rule.
    Checking in one place keeps choice, note and sending the same; dropping out as a note prevents a departure from
    stopping flows.
    *Consequence:* New class `App\Processes\FixedRecipients`; `ProcessFormat::TO`, `users` in `MAIL_TO` and
    `RuleFormat::NOTIFY_TO`; `PartValues::users()`/`userIds()`; `NotifyFields::peopleSelect()`,
    `ParamInputs::peopleSelect()`, `ProcessSummary::people()`, `DefinitionAutomations::withPeople()`. No migration, no
    new permission, no new read site, no new `.env` variable, plugin API unchanged. Follow-up issues B-291 (row access
    for all recipients) and B-292 (usages of a person, EdElling/SAFT-XT-planung#292; implemented, see no. 114).
106. **Supplied patterns: templates in code, one copy per table as an ordinary process, task kind `confirm`**
    (16.12.2026, B-272/W2, EdElling/SAFT-XT-planung#293, WORKFLOWS.md §3.2 item 4 and §3.6; WORKFLOWS.md §9
    guardrails 3, 5, 7, 8, 9 and 12, CONFIG_PERSPECTIVE.md §8 guardrails 3, 4 and 7, MASKS.md §11 guardrails 6 and 7;
    addendum to no. 88, 97 and 104). Decided (go 16.12.2026) and implemented:
    1. **Patterns in code:** four classes under `App\Processes\Patterns` (request approval, request information,
       remind me, acknowledge), registered in `config('processes.patterns')`, with key and version. Their texts are in
       `lang/*/process_patterns.php`; the copy carries name, description, titles and parameters per available
       language. A pattern produces a complete `saft-process/1` document (`trigger.on: record` with `manual: true`,
       parameters, steps, effect from `derivedEffect()`) that the validator accepts without errors or warnings.
    2. **Enabling = copy:** `ProcessPatterns::enable()` creates an ordinary `ProcessDefinition` of kind `process` (key
       `<pattern>_<table>`, further ones with `_2` …), grants `processes.run.<key>` to the chosen roles (only with
       `roles.update`, via `GrantablePermissions`) and, if wanted, approves it right away via `ProcessApproval`
       (default on). If approval fails because of the person's rights, an inactive draft remains and the message names
       the reason (state as a note, not an error). Permission: *Processes: manage* in the app, no new permission. Not
       for connected or inactive tables.
    3. **One dialog in two places:** "Enable pattern" in *Automation › Processes* (with app and table) and in the
       table designer (the page's table), built from existing building blocks (`AppSelect`, `TranslatableInputs`,
       summary `ProcessSummary`).
    4. **Responsible:** a person at start (parameter `person`, no. 104) or a role of the app; "acknowledge" only to a
       role, "remind me" to the person who started. `to` stays an object (guardrail 12); a copy carries no person IDs.
    5. **Origin without coupling:** `process_definitions.pattern` and `pattern_version` (migration 168) record the
       origin. If the pattern is newer than the copy, the page shows a note; the copy never changes silently (taking
       over: B-295). A second copy for the same table is allowed but needs a different name.
    6. **Task kind `confirm`:** next to `approve` and `input`, result `{comment}`, in "My tasks" only "Noted". It does
       not count as an approval: `holdPoints()` still counts only `approve`.
    7. **No status field** (guardrail 5): the result lives in the instance, in the "Workflows" section and in the
       message to the person who started.
    8. **App packages** carry concrete copies under `automations` without origin; patterns from packages and plugins
       are B-296. The music school (1.14) ships "Request approval" for invoices and "Remind me" for students.
    9. **Assistant:** knows `confirm` when drafting but does not propose patterns; that belongs to P6b.3.
    *Why:* common flows without JSON and without the block editor, and still nothing second: the copy is a process like
    any other, with validator, approval, permissions, summary and export. Templates in code stay translated and tested;
    the copy decouples them from later versions.
    *Consequence:* new classes `App\Processes\Patterns\*`, `EnablePatternAction`; `HumanTask::CONFIRM`,
    `ProcessFormat::CONFIRM_RESULT`; migration 168; `lang/*/process_patterns.php`. No new read site, no new permission,
    no new `.env` variable, plugin API unchanged. The log of an instance without steps shows "No steps yet". Follow-up
    issues B-293 (`saft_min` by components, EdElling/SAFT-XT-planung#294), B-294 (permission comparison in the change
    plan, #295), B-295 (take over a newer version, #296), B-296 (patterns from packages and plugins, #297).
107. **Groups of runs and processes, "Automation" page with tiles, views "Start" and "Needs attention"**
    (16.12.2026, B-273/W3, EdElling/SAFT-XT-planung#298, WORKFLOWS.md §5 and §6; WORKFLOWS.md §9 guardrails 7, 8 and 9,
    CONFIG_PERSPECTIVE.md §8 guardrails 2, 3, 4 and 7, MASKS.md §11 guardrails 6 and 7; addendum to no. 90, 97 and 98).
    Decided (go 16.12.2026) and implemented:
    1. **Group as its own object kind:** table `process_groups` (UUID, app, name and description per language, order;
       migration 169) and `process_definitions.process_group_id` (at most one group, set to `null` when the group is
       deleted). The column is kind-neutral; in W3 only runs and processes get a group, rules do not (WORKFLOWS
       question 4). The model drops the group of personal definitions and groups of another app on save. Deleting a
       group keeps the definitions running (they move to "Other") and logs the change per definition.
    2. **Maintenance without a new permission:** resource "Groups" without a menu entry, reached through the page's
       "Groups" button; *Processes: manage* in the group's app (`ProcessGroupPolicy`). The "Group" field sits in the
       first section of the "Run" and "Process" forms (`ProcessGroupSelect`, only groups of the app), with column and
       filter in both lists.
    3. **Tiles as a building block:** `App\Processes\Overview\AutomationTiles` returns an `AutomationBoard` with one
       section per group (empty ones are left out), "Other" and "My automations", plus "Needs me" (open tasks, waiting
       previews). An `AutomationTile` carries the button by state (Start, Open preview, Running, Edit, none for
       processes per record). A fixed number of queries, independent of the number of definitions. Page, dashboard card
       (`AutomationStartWidget`) and later a start page (B-279) use the same block (CONFIG_PERSPECTIVE guardrail 2).
    4. **Permissions in one place (guardrail 7):** a tile shows what `ProcessPermissions::canStart` or `owns` allows;
       counts and last instance only from `instanceScope`. On the page, managers also see inactive and unapproved
       definitions as dimmed tiles with "Edit" (user decision at the GUI review); the dashboard shows only what can be
       started. The menu entry follows `ProcessPermissions::seesOverview()`. No new permission.
    5. **"Automation" page:** `AutomationPage` as entry "Overview" at the top of the "Automation" menu (migration 170),
       following the current app (`CurrentApp`). Tab "Start" for everyone, "Needs attention" (`AutomationAttention`,
       `AutomationMonitor`) for those who manage or monitor: failures and rules with errors in the last 7 days (fixed in
       code), held instances, invalid approvals, open requests (these and the rules for managers only), at most 5 entries
       per section and "Show all" into the filtered "Monitoring" list (new filter "Run or process"). The lists per kind
       stay (WORKFLOWS §5 "Placement").
    6. **App package (guardrail 8, MASKS guardrail 7):** part `automation_groups` (key, name, description, order) and
       attribute `group` on an automation, both with the "automations" part. Validation, installation, copy (new keys,
       `group` mapped along), comparison and update (object kind `automation_group`, before the automations). A package
       with groups requires `saft_min` 0.19.0. The music school (1.15) ships "Invoicing" and "Payments".
    7. **Group permission left to W4:** whether a start permission per group adds to the permission per definition or
       can withdraw it (WORKFLOWS question 5) is decided in W4; `canStart` stays the one place where it is added.
    *Why:* many runs and processes need an order by topic instead of by technique; the page answers "what can I start"
    and "where must I act" without replacing the lists. As a building block it stays usable for dashboard and start page.
    *Consequence:* new classes `ProcessGroup`, `ProcessGroupPolicy`, `ProcessGroupResource`, `ProcessGroupSelect`,
    `App\Processes\Overview\*`, `AutomationPage`, `AutomationStartWidget`, `AutomationMonitor`; migrations 169 and 170;
    `lang/*/automation.php`. No new read site, no new permission, no new `.env` variable, plugin API unchanged.
108. **Start permission per group, maintenance from both sides, matrix "Who may do what"**
    (16 December 2026, B-273/W4, EdElling/SAFT-XT-planung#299, WORKFLOWS.md §6; WORKFLOWS.md §9 guard rails 7, 8, 9
    and 12, CONFIG_PERSPECTIVE.md §8 guard rails 2, 3, 4 and 7, MASKS.md §11 guard rails 6 and 7; addendum to nos. 60,
    90, 97, 98 and 107). Decided (go 16 December 2026) and implemented:
    1. **Additive (WORKFLOWS question 5):** a person may start a run or process if they have *Processes: manage*, the
       permission per definition `processes.run.<key>` or the permission of its group `processes.group.<uuid>` – each in
       the app of the definition (no. 60). A definition cannot withdraw the inherited permission. The decision is made
       only in `ProcessPermissions::canStart`/`canStartForRecord` via `startSource()` (`StartSource::Manage`, `Direct`,
       `Group`); tiles, lists, dashboard, start at the record and assistant tools keep asking this place. Personal
       definitions stay with `owns`.
    2. **The key of the group permission is the group's UUID,** not its name: renaming does not change the permission,
       the label in the role form ("Start group: <name>") follows the name. `ProcessGroup::saved` creates the
       permission, `deleted` removes it including its assignment to roles; the delete confirmation names the affected
       roles. A migration (171) creates the permission for existing groups. `ProcessGroupKeys` (scoped) keeps the UUIDs
       per request so the number of queries stays fixed.
    3. **Maintenance from both sides:** the field "Allowed to start: roles" (`StartRolesField`) is in the forms "Run",
       "Process" (permission per definition) and "Group" (group permission). It writes the same permissions as the role
       form, via `StartRoles::sync()`: only roles of the app, only with *Roles: edit*, only what `GrantablePermissions`
       allows (the group permission only for groups of the same app), then `ApprovalWatch::role()`. Without *Roles:
       edit* the form shows the roles as text only. Run and process name the roles allowed via the group below it.
       Personal definitions do not have the field.
    4. **Matrix "Who may do what"** (`AutomationRights`, page `AutomationRightsPage`, slug `automation/rights`, button
       on *Automation › Overview*): per app rows by groups, "Other" and "Buttons on records", columns the roles of the
       app. A cell shows the start permission distinguishably (per definition, via the group, via *Processes: manage*)
       and the responsibility in tasks (`human … to.role`, `ProcessFormat::taskRoles()`); beside it the declared effect
       of the approved version. Read only; checking stays with "View as role". Visible with *Processes: manage*,
       *Processes: monitor* or *Roles: view* in the app. Profiles and directly granted permissions are not in the matrix
       (footnote). Fixed number of queries.
    5. **Rules without a group (WORKFLOWS question 4):** rules get no group; rules with a button appear in the matrix
       in their own section "Buttons on records", rules without a button not at all (nobody starts them).
    6. **App package (guard rail 8, MASKS guard rail 7):** the group permission travels in the roles' permissions
       (`processes.group.<key>`, list sorted). The validator requires a group of the package; the export leaves out
       permissions of foreign groups; a copy moves the permission to the new group keys; removing an app deletes its
       groups with their permission. Musikschule 1.16 grants the start permissions of the role "Musikschule" via the
       groups "Invoicing" and "Payments", only "Remind me" stays per definition; `saft_min` stays 0.19.0. The
       comparison of permissions in the change plan (permissions of an existing role) comes with B-294 (#295).
    7. **Readable effect:** the label of an effect falls back to the command's label in the `CommandRegistry` when
       `processes.ui.commands.*` has none of its own (before, the technical name was shown).
    *Why:* with many definitions the permission per definition becomes confusing; an additive group permission keeps
    the check simple (no negation, no order) and in one place. Maintenance at the object saves the detour via the role
    form without building a second permission system; the matrix shows what is otherwise spread over many roles.
    *Consequence:* new classes `StartSource`, `StartRoles`, `ProcessGroupKeys`, `StartRolesField`,
    `App\Processes\Overview\AutomationRights`, `AutomationRightsPage`; migration 171; `lang/*/automation.php`. New
    permission per group (`processes.group.<uuid>`, app-scoped via the prefix `processes.`), no new read site, no new
    `.env` variable, plugin API unchanged.
109. **`app.saft_min` from one table component → version** (17.12.2026, B-293, EdElling/SAFT-XT-planung#294;
     WORKFLOWS.md §9 guardrails 7 and 8, CONFIG_PERSPECTIVE.md §8 guardrail 7, MASKS.md §11 guardrail 7; addendum to
     no. 40, 97, 103 to 108). Decided (go 17.12.2026) and implemented:
     1. **One table in one place:** `App\Apps\Definition\SaftMinimum::SINCE` names for each component the SAFT version
        that introduced it. `saft_min` is the highest version of the components used; without any, the entry is
        missing as before. The individual constants `AppDefinition::SAFT_MIN_*` and their if checks are gone.
     2. **Rule for future components:** Every component of `saft-app/1` or `saft-process/1` that an older version
        rejects **or misreads** (silently skips) gets an entry. What the export drops (`to.users`, B-262; origin of a
        pattern, no. 106) needs none.
     3. **Detected by structure, not by text:** `SaftMinimum::features()` reads the finished definition (field type
        `user`, `row_access` with `me()`/`has_role()`, `automations`, `automation_groups`, `form` in a menu item's
        target); components of a process document are reported by `ProcessFormat::features()` – also in nested blocks
        and in the inputs of a task.
     4. **As of v0.19.0:** `trigger.manual`, parameter type `person` and choice list `options`/`options_of` (W1,
        B-236), task kind `confirm` (W2), groups with their group permission (W3/W4) and – user decision – the form of a
        view (`form`/`read_only`, B-265): v0.18.0 skips these keys and would make the view writable.
     5. **What this installation understands:** `SaftMinimum::understood()` is the maximum of `saft.version` and the
        table, so this version accepts its own package even before `saft.version` is raised for the release. The
        validator rejects a higher `saft_min` (`apps.definition.errors.saft_min`); installing and updating already show
        this as a blocker without steps – no new message.
     *Why:* Until now every new component had to be added by hand in two places (export and `understoodVersion()`);
     forgotten components made older installations reject automations or lose restrictions. One table makes the rule
     checkable.
     *Consequence:* New class `SaftMinimum`, `ProcessFormat::features()`; Musikschule 1.16 stays at 0.19.0 (groups).
     No migration, no new permission, no new read site, no new `.env` variable, no GUI change, plugin API unchanged.
110. **A task names its record with `record`; it takes precedence over the record at that point** (17.12.2026,
     B-298/E1, EdElling/SAFT-XT-planung#302, stage 1 of #301; WORKFLOWS.md §9 guardrail 12, CONFIG_PERSPECTIVE.md §8,
     MASKS.md §11 guardrail 7, BUSINESS_PROCESSES.md section 12; addendum to no. 88 and 109). Decided (go 17.12.2026)
     and implemented:
     1. **Key `record`** on the block `human` and on the command `task.create`, in runs and processes: an expression as
        with `wait` and `call` (`param(x)` of type “record” or `@name` of an earlier step); the table follows from the
        expression, there is no separate key `table`. `to` stays an object (guardrail 12). Rules know neither
        parameters nor variables and refuse `record` as an unknown key; there the task stays with the record of the
        rule.
     2. **Precedence:** `record` wins over the hit or the record of the process (`ProcessFlow::taskRecord()`, one place
        for `human` and `task.create`). If the expression is empty at run time (optional parameter), the task is
        created without a record; the piece does not fail, because the record is only a link.
     3. **Rights in one place:** visibility and link check read permission and row access as before via
        `HumanTasks::recordLabel()` (`RecordChoices::labelOf()`); no new read site. Fixed people (`to.users`, no. 105)
        must see the table of the task's record, in the validator (warning `recipient_gone`) as when the task is
        created.
     4. **Validator:** if the expression yields no record of a table, that is an error at `….record`
        (`invalid_value`).
     5. **User interface:** in the block editor the field “For which record” on “Task for people” and “Task for …”
        (choice of parameters of type “record” and `@name`, empty = the record at that point); the summary adds “For
        the record …”. On the page of a task the record is a recognisable link below the text and opens in a new tab,
        so that the task stays open to carry on. The label of a step in the block editor is up to 160 characters long
        (before 80).
     6. **Assistants:** the data assistant (one-off processes) and the process assistant set `record` when a task is
        about one particular record (system text, description of `draft_step`).
     7. **`saft_min` (no. 109):** component `task_record` → 0.19.0, detected in `ProcessFormat::features()`; v0.18.0
        refuses the key.
     *Why:* tasks from one-off processes named the record only in the title; whoever worked on them had to look for it,
     although the outcome often requires a change to it. An expression as with `wait` and `call` keeps one way of
     writing “which record”.
     *Consequence:* `ProcessFormat::HUMAN_KEYS`/`TASK_KEYS` with `record`, `ProcessFlow::taskRecord()`. No migration, no
     new permission, no new read site, no new `.env` variable; plugin API unchanged (the process format is not in the
     ApiManifest, `task.create` already knew `record`). Showing or changing data at the task remains stage 2 of #301
     (concept first, do not anticipate the station “task” of business processes).
111. **Step “Automation” in “Design app”: copies of the patterns and groups, inactive and without approval; plans of the
     steps from the current state** (17.12.2026, B-051 P6b.3a, EdElling/SAFT-XT-planung#305, stage 1 of #285;
     APPS.md §7.1.3, PROCESSES.md §15; WORKFLOWS.md §9 guardrails 8 and 11, CONFIG_PERSPECTIVE.md §8, MASKS.md §11
     guardrail 7, BUSINESS_PROCESSES.md section 12; addendum to no. 71, 97, 106 and 107). Decided (go 17.12.2026, all
     recommendations) and implemented:
     1. **Step 6 “Automation”** after *Roles* and before *Document templates* (`AutomationStep`,
        `AppAutomationProfile`), an entry in `DesignSteps::STEPS`/`PROFILES` like the others (no. 71). Permission as by
        hand: `processes.manage` (plus `assistant.design`). At most 12 entries per proposal.
     2. **Copies of the patterns** (no. 106, tool `pattern_set`): pattern, table of the app (active, not connected),
        responsible role of the app, person chosen at start or starting person, deadline 1 to 365 days, group and a
        short description by the assistant in the person's language. `ProcessPatterns::document()` builds the
        document, the `ProcessValidator` checks it; errors are problems of the draft. Name from the pattern (with “(2)”
        if copies exist), technical key `<pattern>_<table>`, made unique as when copying by hand.
     3. **Origin after applying:** `DesignsAutomations::applied()` sets `pattern` and `pattern_version` on the newly
        created definitions; the format `saft-app/1` is unchanged (no new feature, `saft_min` untouched).
     4. **Groups** (no. 107, tool `group_set`): new, or an existing one by its name in any language: rename,
        description, order, and move existing runs and processes into it by technical key. Rules have no group.
        `AppPartAssistant` translates new and renamed groups and the descriptions of the copies when applying
        (`DraftTranslator`); if translation fails, the person's text stands in all languages.
     5. **Only permitted plan steps** (`allows()`): `automation` only created, or the group as its only change;
        `automation_group` created, or name, description, order changed. Never approve, activate, deactivate, delete,
        change the content of existing rules, runs and processes or grant start rights; that stays with the person on
        the page of the process or in the role form.
     6. **State with automations:** a step that is `DesignsAutomations` builds the app definition with all parts and
        the automations in their **latest** version (`DefinitionAutomations::export(latest)`, as when updating, no. 97
        point 6); the other steps keep `designParts()` (no. 97 point 7).
     7. **Plan from the current state:** the steps after the data model plan with
        `ChangePlanner::plan(…, fromCurrent: true)`: the base is the current state instead of the package baseline.
        Otherwise a locally changed value that the step sets back to the package value (e.g. a process back into its
        package group) counted as a local adjustment and dropped out of the plan.
     8. **Preview:** every row names the kind (run, process), copies their key facts (start, responsible, deadline,
        group, “inactive, without approval”) and, collapsible, “What the process does” in sentences from
        `ProcessSummary::lines()`. The plan names name and kind, with equal names also the technical key.
     9. **Language of the instructions:** the permission “Processes: manage” and the word “approve” are in the
        person's language in the instructions, so the assistant names them as the interface does; for a general question
        it first suggests patterns per table and lets the person choose (no. 71 point 8).
     *Why:* patterns and groups are finished, checked building blocks; the assistant only chooses table, responsible
     and group instead of writing processes freely, and nothing takes effect without the person (no. 49). Planning from
     the current state shows what the step really changes; the package baseline stays reserved for updating.
     *Consequence:* new classes `AutomationStep`, `DesignsAutomations`, `AppAutomationProfile` and the tools
     `pattern_set`, `pattern_remove`, `group_set`, `group_remove`; `ChangePlanner::plan()` with `fromCurrent`,
     `DraftTranslator` translates groups and descriptions of automations. No migration, no new permission, no new read
     site, no new `.env` variable, plugin API unchanged. Open: rules, runs and processes from words and start rights per
     role in this step (P6b.3b, B-302, EdElling/SAFT-XT-planung#306).
     *Addendum* (17.12.2026, No. 112): Point 5 holds with two extensions: new rules, runs and processes from words, and
     start rights added to roles.
112. **Step “Automation”: rules, runs and processes from words in the open piece, start rights per role only added**
     (17.12.2026, B-051 P6b.3b, EdElling/SAFT-XT-planung#306, stage 2 of #285; APPS.md §7.1.3, PROCESSES.md §15;
     WORKFLOWS.md §9 guardrails 1, 3, 7, 8, 9, 11 and 12, CONFIG_PERSPECTIVE.md §8 guardrails 3, 4 and 7, MASKS.md §11
     guardrails 4, 6 and 7, BUSINESS_PROCESSES.md section 12 points 3 and 5; addendum to No. 60, 69, 81, 100, 108 and
     111). Decided (go 17.12.2026, all recommendations) and implemented:
     1. **One open piece (“workbench”):** `automation_open` opens a new rule, run or process or an entry of the draft;
        the piece is kept in the draft of the session under `piece`. While it is open, the **existing draft tools** of
        the form assistants work on it (rules `rule_trigger`, `rule_step`, `rule_check`, No. 81; runs `draft_select`,
        `draft_params`, `draft_step`, `draft_check`, No. 69; processes `draft_trigger`, `draft_params`, `draft_step`,
        `draft_check`, `app_objects`, No. 100; plus `validate`). `RunProposal` and `RuleDraft` then read and write their
        draft in the piece. The tools ask `AgentContext::draftKind()`; `AgentContext::of()` reads the kind of the open
        piece so that the next request gets exactly the tools of that kind.
     2. **One text source for the formats:** the description of rule, run and process is a set of static methods of
        `RuleFormProfile`, `ProcessFormProfile` and `FlowFormProfile`; the form assistants and the step use the same
        lines (the instructions of the form assistants are unchanged character for character). All three formats are
        in the cached part of the step's instructions, the open piece uncached with the draft.
     3. **Taken over checked:** `automation_take` checks like the page of the definition (`RunProposal::formCheck`,
        `RuleDraft::formCheck`, i.e. `ProcessValidator` with derived effect); errors stop it, warnings go along. The key
        is made from the name (transliterated in the language of the person, free in the installation). `merge()`
        checks the entry again with the same validator.
     4. **Entry** `{type: rule|run|process, name, definition, group}` becomes an automation in the part `automations`:
        new, inactive, without approval (No. 49, 97), origin “from words” only until applied. Not possible and reported
        as a problem: an existing key (the step does not change what exists, point 5 of No. 111 holds), fixed persons
        `to.users` (they do not travel, No. 105), a group on a rule, a `call` outside the definitions of the app. Name and
        description are in the language of the person; `DraftTranslator` translates them when applying.
     5. **Start rights** `{type: start_right, role, automation | group}`: `processes.run.<key>` for a run, process or
        rule with a button, also for a new one in the draft, or `processes.group.<uuid>` for a group. `merge()` adds the
        right to the permissions of the role in the definition, sorted and without duplicates (B-294).
     6. **Only with *Roles: edit*** (`StartRoles::grantable()`, No. 108): without it the tools
        `start_right_set`/`start_right_remove` are missing and such an entry is a problem. When proposing: only roles of
        the app, an existing target only through `GrantablePermissions` (No. 60). When applying (`authorize()`):
        *Roles: edit* and every added right through `GrantablePermissions`, unless it belongs to a definition or group
        the same plan creates (the executor creates automations before roles).
     7. **`allows()` stays narrow:** for roles only a change whose only attribute is `permissions` and which only adds
        rights starting with `processes.run.` or `processes.group.`; nothing removed, no role created, no other right.
        Removing stays with the matrix, the role form and “May start”.
     8. **State as a note** (lesson of B-262): if the role already has the right, there is no plan step; if it has no
        members, the row says so. Neither stops the proposal.
     9. **Limits:** at most 12 entries, of them at most 3 rules, runs and processes from words. A start right approves
        nothing; a new definition starts only after its approval.
     *Why:* the same tools and validators as on the pages of the definitions keep format and rules in one place; one
     piece at a time keeps the tool list and the instructions small. Start rights are rights of roles: they follow the
     same limits as the role form and “May start” and are checked again when applying.
     *Consequence:* new tools `automation_open`, `automation_take`, `automation_remove`, `start_right_set`,
     `start_right_remove`; `AgentContext::draftKind()`; formats as static methods of the three form profiles.
     `saft-app/1` unchanged (rules, runs, processes and start rights existed; no entry in `SaftMinimum::SINCE`). No
     migration, no new permission, no new read site, no new `.env` variable, plugin API unchanged.
     *Addendum (30.12.2026, B-304, EdElling/SAFT-XT-planung#308):* On point 3: if the person names a key, the
     assistant passes it as `key` to `automation_take`. It is used when it is valid as in the form of the definition
     and free in the installation and in the draft; otherwise the key from the name (or the entry's current one)
     stays, and `key_problem` gives the reason. An entry of the draft can be renamed later this way; start rights and
     groups of the draft follow. Keys of created definitions stay fixed.
113. **Recipients only with sight of the record, for every kind of recipient; whoever has none drops out without an
     error** (30.12.2026, B-291, EdElling/SAFT-XT-planung#291, RULES.md §6; replaces point 3 of no. 105, addendum to
     nos. 88 and 91). Decided (go 30.12.2026) and implemented:
     1. **One check for all:** the starting or triggering person, role, person from a field and specific people, in
        rules, runs and processes. Checked as the recipient: read permission on the table and row access, with their
        real roles even under “view as role”.
     2. **Which records:** the hit, the record of the process or the triggering one, plus every record that title or
        text names via `param(x).field` or `@name.field`. No check without a record. A record in the recycle bin counts;
        a permanently deleted one is only seen by those without a restriction.
     3. **Nobody left is not an error:** `notify` and `mail` return `withheld` (number, no names). An error of `mail`
        would block saving in a rule. The log of a run and the trial run of a rule show the number; rules keep no log
        per action in operation, and that stays so.
     4. **Tasks are always created.** For them only their own record counts, because it already decides who sees them
        (no. 88). Bell and reminder go to assigned people with sight; if nobody sees it, to the process managers.
        If nobody is assigned at all, no. 115 applies.
     5. **Not checked:** free addresses, values of linked records and aggregates in the text, attachments, and calls by
        plugins via `Saft::command()`.
     *Why:* title and text carry values via placeholders; until now they could reach people to whom row access denies
     the record. A check for some kinds of recipients only would be inconsistent.
     *Consequence:* existing definitions may reach fewer people. New class `App\Processes\RecipientSight` (read site
     with scope person), `CommandContext::$about`, `ProcessExpressions::recordsIn()`, `ProcessScope::recordBehind()`.
     One query per person and record only when their roles restrict the table. No migration, no new permission, no new
     `.env` variable, plugin API unchanged.
114. **Usages of a person as a fixed recipient: show and point out, block nothing** (31.12.2026, B-292,
     EdElling/SAFT-XT-planung#292, RULES.md §6; CONFIG_PERSPECTIVE.md §8 guardrails 3 and 7, WORKFLOWS.md §9
     guardrail 7; addendum to nos. 98 and 105). Decided (go 30.12.2026) and implemented:
     1. **Tab "Used in" on the user:** rules, runs and processes for everyone that name the person via `to.users`, also
        drafts and versions with open instances; with command, "only recipient" and "receives nothing". Personal
        definitions name nobody and do not count.
     2. **Note before dropping out:** when switching off "Active", deleting (single and bulk), deleting permanently and
        removing from a role, there only if the person really drops out. SAFT reports changed roles in the user form
        after saving. It also says when a rule will stop saving afterwards.
     3. **No block:** a departure must not fail because of a flow that user administration may not change.
     4. **Name and link only with permission:** *Processes: manage* of the app, for runs and processes also *monitor*.
        Otherwise app and number. The tab "Members" of a role only names flows of its own app.
     5. **Collected on demand** from the documents, like no. 98, no second index: the validators report blocks with
        `to.users`; only documents containing one of the people are read.
     *Why:* since no. 105 dropping out is a note in the check result of the definition; whoever edits the account did not
     see it.
     *Consequence:* New classes `PersonUsage`, `PersonPlace`, `PersonUsageHint`, `AutomationText`,
     `PersonUsagesRelationManager`; `ProcessUsages::ofPeople()`, `ProcessReferences::people()`,
     `ProcessPermissions::seesPersonUsage()`. Names of accounts in the recycle bin stay readable in note and choice. No
     migration, no new permission, no new `.env` variable, plugin API unchanged. Follow-up issues: replace a person
     (B-306, #310), a rule without a recipient stops saving (B-307, #311; implemented, see no. 115), personal rules and runs on deletion (B-308,
     #312).
115. **No recipient left stops nothing: messages and emails are dropped, tasks are created anyway, the managers are told**
     (31.12.2026, B-307, EdElling/SAFT-XT-planung#311, RULES.md §6; WORKFLOWS.md §9 guardrails 7 and 12,
     CONFIG_PERSPECTIVE.md §8 guardrails 1 and 7; replaces no. 88 item 3 and no. 105 item 4 for the case “nobody left”,
     addendum to no. 91, 113 and 114). Decided (go 31.12.2026) and implemented:
     1. **For every kind of recipient**, in rules, runs and processes: fixed people who dropped out, an empty role, an
        empty person field.
     2. **`notify` and `mail` are dropped without an error**, with `recipients: 0`. Not as `withheld`: that means “may not
        see the record” and would be wrong here. Log and trial run say “there is no recipient”.
     3. **Tasks (`human`, `task.create`) are always created**, without assignees with the bell “Task without a recipient”
        to the process managers, who can complete them. An instance keeps its version; a person who dropped out could not
        be replaced there, so an error would be final. With a role, whoever gets it later sees the task.
     4. **Who is told:** for `notify` and `mail` the bell rings for the managers if the definition names a role or fixed
        people, after the commit and at most once in 24 hours per block. An empty field (person, address) is a matter of
        the data and reports nothing. One-off instances of the assistant have no definition; there the log shows it.
     5. **Errors that stay:** an invalid address; in runs and processes an email naming only an empty address (so the hit
        stays visible in the log), in rules it is dropped; direct calls via `Saft::command()`.
     6. **Notes on the user (no. 114):** the sentence that records can no longer be saved and `PersonPlace::$blocksSaving`
        are gone; the note “No recipient will be left” says what happens.
     *Why:* a person leaving must stop neither the saving of a table nor running processes. A silent drop would go
     unnoticed; hence the notice to those who can change the automation.
     *Consequence:* `CommandContext::direct()`, `ProcessStepMessage::noRecipient()`,
     `ProcessNotices::withoutRecipient()`, `HumanTasks::open(assigneeRequired:)`. No migration, no new permission, no new
     `.env` variable, plugin API unchanged. A permanent list “recipient missing” stays B-306 (#310).
116. **Personal rules and runs follow the account: in the trash they rest, only permanent deletion removes them**
     (31.12.2026, B-308, EdElling/SAFT-XT-planung#312, RULES.md §4.1, PROCESSES.md §5.4 and §8.5; WORKFLOWS.md §9
     guardrail 7, CONFIG_PERSPECTIVE.md §8 guardrail 7; replaces no. 82 item 6, addendum to no. 51). Decided (go
     31.12.2026) and implemented:
     1. **Trash and inactive are the same:** personal rules and runs rest, schedules are skipped with a reason. After
        restoring everything applies again without anybody switching anything on.
     2. **Permanent deletion** removes rules and runs with their versions and schedule, cancels open instances and lets
        open requests “for everyone” lapse, in one transaction with the account. Instances, their steps and the activity
        log remain, as do copies for everyone that came from a request.
     3. **A running personal instance stops** (`paused`) if its owner is inactive or deleted or has lost *Own
        automations*; this is checked before every piece. Only the owner can resume it, until it expires. After waiting
        for a work the instance acts as its owner again.
     4. **Notes before deleting, restoring and deleting permanently**, single and bulk, state only the number, never names
        or contents. Nothing is blocked. Where the owner is shown, they appear as “Name (deleted)” while in the trash.
     5. **Orphans from earlier versions** are deleted by migration 172. Criterion: no owner, and the valid version was
        never approved; for definitions for everyone only the approval sets the valid version, so they are never affected.
        If somebody has saved a newer version since, it stays as an inactive draft.
     *Why:* deleting an account can be undone, losing its rules could not. Runs behaved differently from rules and stayed
     behind without an owner after permanent deletion, as if they were for everyone. Without a person no row access
     applies; a personal run must therefore never keep working without its owner.
     *Consequence:* new classes `PersonalAutomations` and `PersonalAutomationHint`, `ProcessDefinition::ownerName()`,
     `ProcessService::abandon()`, migration 172 (not reversible). No new permission, no new `.env` variable, plugin API
     unchanged. Follow-up issues: unshared reports on permanent deletion (B-309, #313), other works that keep running
     without a person (B-310, #314).

117. **Scope and origin are separate: “Run once” from the editor without AI** (31 December 2026, B-275/E1,
     EdElling/SAFT-XT-planung#260, WORKFLOWS.md section 4 and §9 guardrail 10, PROCESSES.md §11; addendum to nos. 50, 65, 95 and 96).
     Decided (go 31 December 2026) and implemented:
     1. **Scope and origin:** an instance that carries its definition itself is one-time (`ProcessInstance::isAdHoc()`).
        Where it comes from is its origin (`fromAssistant()`): from the assistant (`assistant:<uuid>`) or by hand from the
        editor (`process:<uuid>`). Everything tied to being one-time asks for the scope; only permission, run ID and texts
        ask for the origin.
     2. **Permission:** “Run once” needs *Own automations* in the app, checked on creation, on approval and before every
        piece. *Processes: manage* alone is not enough, nor is the permission of the assistant.
     3. **The same path as a proposal:** validator in mode `proposal`, trial run, approval with limits, at most 24 hours,
        work as the person. Notifications and tasks go only to them, emails never to roles, specific people or written
        addresses. The only difference (`once`): parameters of every type, because the person enters them in the dialog.
     4. **From the editor, without saving:** the state in the editor applies. `OneOffDocument` removes what only a saved
        definition needs (effect, schedule, limits, preview), and the dialog names it. The editor stays open, the approval
        opens in a new tab.
     5. **Reasons at the line:** if it is not possible, the dialog marks the sentence of the summary concerned and states
        reason and remedy in words below it. The texts of the validator stay for the assistant and mention JSON.
     6. **One list:** the tab is called “One-time” and holds both origins, with a column and filter “Origin”. “Kind” only
        says run or process. The state `proposed` is called “Waiting for approval”.
     *Why:* a one-time flow needed the AI so far, although the engine only needs a definition. A separate path with its own
     rules would have described the same limits a second time. The permission follows acting with one's own rights, not
     managing other people's flows.
     *Consequence:* `ProcessService::proposeOnce()`, `OneOffDocument`, `RunsOnce`, `ProcessPermissions::canRunOnce()`,
     `AdHocActor::OWN_RIGHTS`, `ProcessSummary::lines(…, paths: true)`. No migration, no new permission, no new `.env`
     variable, plugin API unchanged. Scope in all lists and retention: no. 118 (E2); personal processes as a separate
     issue.

118. **The scope is visible everywhere, one-time instances have a retention period** (31 December 2026, B-275/E2,
     EdElling/SAFT-XT-planung#260, WORKFLOWS.md section 4 and §9 guardrail 10, PROCESSES.md §11; addendum to nos. 65, 87 and 117).
     Decided (go 31 December 2026) and implemented:
     1. **One place for the scope:** `App\Processes\Validity` determines one-time, personal or for everyone, for instances and
        definitions. Column and filter “Scope” (`ValidityColumn`) are in the monitoring and in the lists of runs, processes
        and rules; there they replace the filters “Personal runs” and “Personal rules”.
     2. **Instance page:** every instance states scope and origin; “Started by” is dropped because it was the origin.
     3. **Deleted definition:** an instance whose definition was deleted is not one-time, and SAFT no longer knows its scope.
        It is called “Deleted definition”, the filter finds it under “Definition deleted”.
     4. **Retention:** the task type `process_prune` deletes one-time instances of both origins: never approved ones 30 days,
        executed ones 365 days after they end, after an undo counted from the undo. Both periods are parameters of the task
        and independent of `activity_prune`. Shipped switched on, daily at 03:55, without a person.
     5. **A sequence only as a whole:** its latest end counts and, as soon as one member was approved, the longer period. Open
        instances, proposals before approval and instances an undo is working on stay.
     6. **What stays:** changed data, change log, to-dos from `task.create`, subprocesses and the personal run saved from it.
        That run states the date of saving from the log entry `saved_from`; the card in the chat says that the execution no
        longer exists.
     7. **Search:** monitoring and “One-time” search name, person and message.
     *Why:* every question to the assistant can leave an instance nobody opens again. A period tied to the undo alone would
     have kept never approved ones for a year; a sequence without its first run could no longer be undone. Instances with a
     definition stay, because they document an established flow.
     *Consequence:* `Validity`, `ValidityColumn`, `OneOffPruner`, `ProcessPruneTask`, migration 173 (only the system task). No
     new permission, no new `.env` variable, plugin API unchanged. The first run after an update also covers existing
     instances (sysadmin guide). Follow-up issue: undoing subprocesses of a one-time process (B-312, #316).

119. **Personal and one-time flows read fields of the master record with the person's rights, the post-filter of a
     selection reads like its pre-filter** (1 January 2027, B-259, EdElling/SAFT-XT-planung#238, FORMULA_SPEC §16, §17;
     settles no. 79 item 4, addendum to no. 45, 52 and 63). Decided (go on 1 January 2027) and implemented:
     1. **Table permission:** If a person acts (personal run, one-time execution, assistant proposal), `link.field` only
        reads tables they may *view*. Otherwise SAFT rejects the formula (`processes.errors.link_table`). The same
        applies to every table in `param(x).link.field`.
     2. **Invisible master record per hit:** In values, `if`, placeholders and recipients the hit fails
        (`processes.link_record`), and `on_error` decides as for any error. This deliberately differs from the bulk edit
        (no. 45, empty there). An empty link stays empty, the recycle bin counts.
     3. **In a selection it counts as empty**, in the post-filter as in the pre-filter: no hit, no error.
     4. **Post-filter without a person:** Runs for everyone and rules read the master record without row access. The
        validator derives `record.search` of the table, also in `record.update_where`, `record.create_each` and for the
        children of a rule. Summaries over children stay blocked for persons (B-210); the validator now reports them on
        saving.
     5. **When it is checked:** in the editor and on saving, on start, proposal and approval, by schedule with the owner's
        rights, and on every read. The acting person is passed to the validator explicitly (`actor`); without one, such
        as for usages and renaming, it only checks the structure.
     6. **Assistant:** The linked table counts towards `reads`. If it is personal, its threshold applies (no. 62). The
        model sees the formula, codes and counts, no values.
     7. **Formula editor:** In personal runs it only offers master records of visible tables. The addition “follows its
        changes” now only appears for calculated fields, because every other place reads the value once.
     *Why:* Treating something the person merely cannot see as “empty” would clear a field or take the wrong branch; in a
     selection it only matches less. Until now the post-filter read with the rights of whoever was logged in, in rules
     too: the same rule matched different records depending on who saved.
     *Consequence:* Runs and rules already approved whose post-filter reads a master record need `record.search` in the
     effect and a new approval. `ProcessScope` (`actor`, `sees()`, `assertSees()`), `BulkFormula::masters()` with
     `asPerson` and one read site each for `person` and `system`. No entry in `SaftMinimum`: such a post-filter cannot be
     recognised from the structure alone; an older version reports it as a check note when installing. No migration, no
     new permission, no new `.env` variable, plugin API unchanged. Open: derive reading of child tables in summaries as
     an effect (B-313, #317).

120. **The flow diagram is the summary as a picture, its state comes from log and position** (1 January 2027, B-287,
     EdElling/SAFT-XT-planung#286, WORKFLOWS §5; addendum to no. 99 and 107). Decided (go and interface acceptance on
     1 January 2027) and implemented:
     1. **One wording:** `ProcessSummary::tree()` returns the block tree with sentences; the lines of the summary are built
        from the same tree. The diagram has no sentences of its own, only labels such as “Yes”, “No” and states.
     2. **HTML and CSS from the server**, no mermaid, no JavaScript. The tree without jumps needs no layout engine, and the
        sentences stay readable, wrap, and are accessible to screen readers.
     3. **Where:** viewing and editing runs and processes, collapsed below the summary, following the editor while editing;
        on the instance page open above the log. Not in the start dialog, in proposals and for rules: the sentences are
        enough there. A proposal not yet approved has not run anything and shows no diagram.
     4. **State per step:** the last line of the log, in a repetition only that of the last pass; errors of earlier attempts
        no longer count. The position names the current step. The log names the failed one, because the position then points
        to the start of the piece that was rolled back.
     5. **For each hit** there are counts instead of a state, counted by hits, not by lines. A single failed hit turns the
        loop red, even if the run is “Done”. An `if` inside does not log and stays without a state.
     6. **Version and rights:** An instance shows the definition it runs with. Whoever may see the instance sees the diagram;
        it names no records.
     *Why:* A second wording would drift apart as soon as a block is added. Extra log lines just for the diagram would
     enlarge every run; what the log does not say therefore stays visibly without a state.
     *Consequence:* `App\Processes\Diagram\FlowDiagram`, `InstanceProgress`, Livewire component `ProcessFlowDiagram` (polls
     every 3 seconds while something is running). No migration, no new permission, no new `.env` variable, no new
     dependency, no new read site on records, plugin API unchanged.

121. **A comparison means the same everywhere: data view and reports filter through `Comparison`** (1 January 2027, B-208,
     EdElling/SAFT-XT-planung#156; addendum to no. 42 and 73). Decided (go and interface acceptance on 1 January 2027) and
     implemented:
     1. **One place:** `App\Reports\Comparison` defines what an operator matches on numbers and dates and how it reads as a
        sentence. `ReportQuery`, `ReportDescriber` and the filter of the data view (`ComparisonFilter`) call it. The
        operators are in `DefinitionResolver::OPERATORS`, the terms in `reports.operators`.
     2. **“Does not equal” includes empty values**; dates do not have this operator. Date and time compare whole days,
        periods from today apply anew with every query, also in a saved filter.
     3. **Integer columns only receive integers.** Fractions and values out of range are converted to an equivalent
        condition first (“greater than 2.5” becomes “from 3”, “equals 2.5” matches nothing). Otherwise PostgreSQL rejected
        them with an error, in reports as well.
     4. **The default is “between” without a state of its own:** the operator is stored in the key `content`, which
        previously held only “empty/filled”; without it, `from` and `until` apply. Filters saved earlier apply unchanged.
     5. **Unknown input does not restrict:** the state comes from session, database or browser. An invalid operator or value
        is skipped instead of blocking the list with an error; the chip shows what is in effect.
     *Why:* Two implementations of the same term drifted apart; the error with fractions was fixed in the data view but not
     in reports (CONFIG_PERSPECTIVE §8 no. 5, one mechanism).
     *Consequence:* The data view still filters dates with `whereDate`, because it also queries connected databases; the
     period itself comes from `Comparison::period()`. No migration, no new permission, no new `.env` variable, no new read
     site, plugin API unchanged.
122. **Frozen columns are a personal count, offsets are measured by the browser** (2 January 2027, B-257,
     EdElling/SAFT-XT-planung#234). Decided (go and UI acceptance 2 January 2027) and implemented:
     1. **A count (0 to 3) is stored, not a column name:** the visible columns are counted from the left. The number is not
        a reference to a field; renaming, deleting and reordering need no follow-up. The checkbox column is frozen along
        with them and does not count.
     2. **Same entry as column selection and order:** key `_pinned` in `user_table_columns.columns`, per person, table and
        menu entry. “Reset” in the column menu and “Reset view” set it to 0.
     3. **The server only outputs the count** (`data-saft-pinned`, trait `PinsTableColumns`). A script measures the header
        cells and sets the offsets as CSS variables; the cells stay in place with `position: sticky` in the existing
        scroll area. Column widths depend on the content and are not known on the server.
     4. **Limits only affect the display:** at most 60% of the visible width, below 768 pixels at most one column. The
        stored count remains.
     5. **Keyboard focus is never covered:** if a focused cell lies behind the frozen columns, the script moves the scroll
        area, but only with visible focus, so that nothing shifts when clicking.
     *Why:* Filament has no frozen columns. A second, fixed table next to the first would have had to duplicate row
     heights, selection and reading order.
     *Consequence:* Applies to the data view and detail tables, not to the administration lists and not to reports; row
     actions on the right are not frozen. The export is unchanged. A default per menu entry is B-314
     (EdElling/SAFT-XT-planung#318). No migration, no new permission, no new `.env` variable, no new read site, plugin API
     unchanged.
123. **Web addresses are a field type of their own that behaves like text** (2 January 2027, B-254,
     EdElling/SAFT-XT-planung#231). Decided (go and UI acceptance 2 January 2027) and implemented:
     1. **Type `url`, stored as text** (500 characters by default). `valueType()` is text as for number sequences; search,
        filters, sorting, formulas, rules, row permissions and export treat the address like single-line text.
     2. **One place decides what is a link:** `App\Support\WebAddress`. Only `http` and `https` are allowed; local paths
        and network drives, other schemes, spaces, control and invisible characters and addresses with credentials are
        rejected. `RecordChecker` and the form use the same check and the same messages.
     3. **The output checks every value again.** `UrlLink` builds the link for all displays; a value that was stored past
        the check appears as text, never as a link.
     4. **The link text belongs to the field,** as `{language: text}` in `options.link_text` (no. 36). It is display only;
        search, filters and export use the address.
     5. **Changing from text** only works if all values of records that are not deleted are safe addresses; otherwise the
        message gives the number and the records. Copying into a URL field only works from a URL field.
     *Why:* A switch “show as link” on the text field would have made the display depend on a check that can be switched
     off. The existing “URL” check of the text field allows more schemes and is too weak for output as a link; it stays
     unchanged so that stored values remain valid.
     *Consequence:* In reports the first column that is not an address leads to the record; if there is none, an icon of its
     own stands in front. App packages with such a field require SAFT 0.20.0 (no. 109). Connected tables are B-315
     (EdElling/SAFT-XT-planung#319). No migration, no new permission, no new `.env` variable; one new justified read site
     (check when changing the type). Plugin API unchanged: validation rules from plugins (`FieldRule::TYPES`) are not
     available for the type.
