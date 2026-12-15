# SAFT XT

**English** · [Deutsch](README.de.md)

Modular, metadata-driven database application framework built on Laravel 13, FilamentPHP v5 and PostgreSQL, MySQL or MariaDB.

Business applications are configured instead of programmed: tables, reports, permissions, documents and automation
(runs, rules, processes) are created in the interface, on request with the help of AI assistants, and travel as an app
from one installation to the next. Plugins add what configuration cannot.

**Manuals:**

- [Overview](docs/manual/README.md) 
- [User guide](docs/manual/USER_GUIDE.md)
- [Administrator guide](docs/manual/ADMIN_GUIDE.md)
- [FAQ](docs/manual/FAQ.md)
- [System administration](docs/manual/SYSADMIN_GUIDE.md)
- [Developer guide for plugins and core](docs/manual/DEVELOPER_GUIDE.md)
- [Architecture](docs/ARCHITECTURE.md) (layers, write path, permissions, extension points, decisions)
- [Project in numbers](METRICS.md) (lines of code, files, tests, manuals, dependencies)
  

## Features

### Tables and data
- **Table designer:** create your own tables and fields in the interface (schema `app_data`), with safe structure
  changes; field types from text, number, date and select list to relations, files and **users**; required and unique
  checks, validation rules per field and table; **computed fields** with formulas, also sums over child records and
  fields of the master record; “copy from” the parent record; field description per language as help text; data model
  as a diagram; tab **“Used in”** shows where a table appears in reports, menus, roles, plugins and other tables
- **Number sequences:** formatted document numbers such as `R-2026-0042` with a pattern, restart per year or month,
  fiscal year and a counter per group (e.g. per document type) – never duplicated, never reused
- **Data maintenance:** lists with search, filter (also “empty / filled” and “me”), sorting, paging and column
  selection, including the system columns created/updated at and by; master-detail cascade across several levels;
  preview of related records; recycle bin with restore
- **One write path:** every record is saved in one transaction with all checks, numbers, computed fields and the log
  entry; if someone else saved the record in the meantime, SAFT says so instead of overwriting (optimistic locking)
- **Bulk edit:** change many selected records at once – set, clear, calculate (± × ÷, per cent, rounding), replace
  text or apply a formula – with preview, “check only”, all or nothing, and **undo** of a whole bulk edit; delete,
  restore and export the selection
- **History per record** with field labels and readable values; **undo a single change** field by field
- **Import:** create a new table from an Excel or CSV file; **import data per table** (empty template, checked like
  manual entry, all or nothing), enabled per table and with its own permission
- **Export** of the current view or the selection as Excel or CSV, enabled per table and with its own permission
- **Number format per person:** as the language, automatic by browser, or Switzerland (1'234.50)

### Formulas
- **One formula language** for computed fields, bulk edit, reports, row access, number sequences and automation –
  specified in `FORMULA_SPEC.md` and tested for identical results in PHP and in SQL on PostgreSQL, MySQL and MariaDB
- **Formula editor** at every formula input: building blocks (fields, functions, explanations) and a live check that
  shows the result type; date functions, rounding and fields of linked records
- **AI help in the formula editor** (optional): “formula from words” and “explain formula”

### Reports
- **Report editor** with drag and drop: lists, groupings, cross tables and key figures across linked tables, with
  filters and multi-level sorting; values of child records as a list in one column; live preview while editing
- **Charts:** bar, line and pie chart, and a **timeline (Gantt)** for lists
- **Formulas:** calculated values, calculated columns and figures from values (e.g. budget per publication)
- Share reports, add them to the menu and the dashboard; **table links** connect tables without foreign keys, also
  across databases; **data snapshots** of external tables for fast reports

### Automation
- **Runs:** process a set of records in one go, e.g. a dunning or invoice run – selection by a formula condition,
  start dialog with parameters, preview with deselection, progress page, cancel and resume; a finished run can be
  **undone** as a whole; start by hand or on a **schedule**
- **Rules:** “when … and … then” on saving a record – before saving reject or set values, after saving create or
  change records and notify people, in the same transaction; rules as **buttons** in the data view; chains with a depth
  limit and cycle detection; log of the last executions
- **Processes:** sequences that last longer than one step – wait for a point in time, for a record or for a person;
  **“My tasks”** for approvals and inputs; repeat, sub-processes, start by hand, from a rule or on a schedule;
  monitoring with pause, resume, cancel and “repeat step”
- **Commands** as building blocks of runs, rules and processes: create, change and delete records (also whole sets),
  create documents and send them, send e-mails, run reports as a file, attach files, export and import data, start
  jobs, create reports and menu entries – also from plugins
- **Safe by construction:** definitions are checked, versioned and **approved** before they run; trial run without
  effects; each run acts with the permissions and row access of the person; approval is re-checked when roles,
  permissions or the data model change; limits such as “at most this many e-mails”
- **Forms instead of JSON:** runs and rules are edited in a form made of building blocks; the definition
  (`saft-process/1`) stays visible as JSON
- **Personal automations:** people with the right save their own runs for themselves, without approval, and can
  request them “for everyone”; a personal rule notifies them when a record is created or changed
- **Part of the app package:** rules, runs and processes travel with the app definition (export, install, update);
  the music school demo ships with a dunning run, an invoice run and processes for following up invoices

### AI assistance (optional)
- **Help assistant:** questions about using SAFT, answered from the manuals with references to the matching sections
- **Assistant · Data:** chat that answers questions about the data of an app with counts and statistics, with the
  permissions and row access of the person; result cards link to the matching records; it **proposes runs and
  processes** from the conversation, checks them with a trial run and waits for the person's approval with limits
- **Design app:** an app in steps – business concept, data model, reports, menus, roles, document templates and test
  data; each proposal is reviewed and applied as an app update with a backup beforehand
- **Assistants in the editors:** table designer, report editor, document templates, runs and rules – a chat docked
  beside the form; questions are answered with buttons, proposals are checked like any input and applied with *Apply*
- **Data protection:** the models see the data model, never records (rows, names, texts); Assistant · Data also gets
  figures about the records the person may see (counts and statistics such as sum, smallest and largest value), and
  nothing else; for tables marked as **personal data** even these are restricted: small counts only as “fewer than n”,
  no statistics taken from single values; every request and tool call is in the activity log; token budget per session
  and daily limit
- **Providers:** Anthropic, Amazon Bedrock or Google Vertex AI; model per assistant, encrypted API key, connection
  test; without a configured model, SAFT works completely without AI

### External databases
- **Database connections** to PostgreSQL, MySQL, MariaDB and **Microsoft SQL Server** – with connection test,
  encrypted password, TLS and read-only mode
- **Table connector:** link tables and views of external databases one by one or in bulk and use them like designer
  tables (menu, permissions, list, details, export, reports); foreign keys become relations, CHECK constraints become
  validation rules; writing can be enabled per table; comparison with the database schema

### Permissions and sign-in
- **Permissions:** roles with function permissions and table permissions (spatie/laravel-permission); “view as role”,
  also as a specific person, to check permissions
- **Row access:** per role and table a formula decides which records a role sees and which it may change, e.g.
  `teacher = user()` – applied everywhere records are read or written: lists, reports, export, documents, import,
  bulk edit, automation and plugins
- **Delegated administration per app:** roles belong to an app and grant only its rights; app administrators manage
  roles and members of their app; **profiles** hold the rights that are not tied to an app
- **Sign-in:** local, single sign-on (Microsoft Entra ID, SAML 2.0) or both; role mapping, single logout, emergency
  sign-in; two-factor authentication; logout after inactivity with a warning
- **Dynamic menu** from the database, filtered by permissions, including menu entries for data tables with their own
  column selection
- **Activity log** for all changes, sign-ins, sign-outs, exports, imports, automations and AI requests
  (spatie/laravel-activitylog)

### Operations
- **Jobs:** everything that takes longer than a request – export, import, document batches, bulk edits, snapshots,
  runs – works in resumable steps with a progress page, “My jobs” and a notification when finished; no queue worker
  needed (driven by the browser, the scheduler or, optionally, a queue)
- **Scheduled tasks:** refresh data snapshots, back up apps, start runs and processes, clean up logs and sessions –
  with run log and notification on failure; **web cron** for hosting without a cron service
- **Backup and restore per app:** backups of an app's data on a schedule and before every update; restore one app to
  a backup with a preview, without touching the other apps; full database backup by command (`php artisan db:backup`)
- **Dashboard** with role-dependent widgets, e.g. own reports, recent changes and the state of the scheduled tasks
- **Global settings:** display name and colour scheme (branding), languages, AI models, mail server with “Check
  connection”, web cron; personal settings such as language, number format and contrast mode under “My settings”
- **Central error handling:** database, validation and rule errors appear as an understandable message instead of a
  technical error (or as a uniform JSON structure)
- **Databases for SAFT itself:** PostgreSQL, MySQL or MariaDB

### Apps and documents
- **Apps:** tables, reports, menus, roles, tasks, document templates, automations and a manual form an app; export it
  as a file and install it in another installation, e.g. from test to production – with preview and diagram, also as
  a copy with a new prefix; updating compares with what is there and shows a plan
- **Letterhead for PDF documents:** letterhead as a PDF background (first and following pages) or header with logo,
  house font, house colours, margins, address field for window envelopes (left or right) and sender – for the
  installation and per app; PDF/A-3b for archiving
- **Document templates:** HTML with placeholders per app and base table (fields, relations, child tables as items,
  formats), with code editor, field picker, live PDF preview and check; starting points letter, invoice and data
  sheet; they travel with the app definition, the letterhead does not
- **Creating documents:** icon in a record's row – download the PDF and store it write-protected as a new version in
  the file field, with checksum (SHA-256) in the change log; for several selected records at once as one PDF for
  printing or as a ZIP; **send by email** (individually with editable text or per record, own permission); **QR bill**
  (payment part with receipt to the SIX standard, RF or QR reference, creditor from the letterhead); optionally also
  as a **Word file** (DOCX) for editing; in runs and processes as a command

### Languages and manuals
- **User interface** in German, English, French and Italian, selectable per person – including menus, table and field
  names; active languages and default language per installation, one fallback chain for missing translations (more
  languages via `config/locales.php`); German texts in Swiss spelling
- **Online manuals in four languages:** user guide, FAQ and administrator guide with screenshots, right in the
  application; system administration and developer guide in German and English; an app can bring its own manual

### Extensibility
- **Plugins:** own pages and business functions as Composer packages, without changing the core – with permissions,
  menu suggestions and a stable, versioned interface: data access with permissions, row access and validation rules,
  events on saving, buttons and bulk actions in data views, own jobs and own **commands** for automation; protection
  of the tables and fields they need; managed under **Administration › Application › Plugins**, example plugins
  “Lager-Umbuchung”, “Lager-Tafel”, “CH-Prüfungen” and “Musikschule: Planung”
  ([developer guide](docs/manual/DEVELOPER_GUIDE.md))
- **Plugins also extend the dashboard and table designer:** own tiles, formula functions for computed fields (e.g.
  rounding to 5 centimes) and validation rules for fields (e.g. AHV number, IBAN)
- **For developers and AI agents:** plugin scaffold (`saft:make-plugin`), check before delivery
  (`saft:plugins --check`), test base and **developer context** (rules, API reference and schema of the business tables
  as files, e.g. for Claude Code or Cursor)

## Requirements

- PHP 8.4+ with the extensions `pdo_pgsql` or `pdo_mysql`, `intl`, `zip`, `openssl`, `gd`, `bcmath`, `dom`
- Composer
- PostgreSQL 16+ (the database user must be allowed to create schemas) **or** MySQL 8.0.16+ (the user also needs
  rights on the database `<DB>_app_data` for the tables of the table designer); chosen with `DB_CONNECTION` and the
  blocks `PGSQL_*` / `MYSQL_*` in `.env`

## Installation

Step-by-step guides: [development machine](docs/manual/INSTALL_DEVELOPMENT.md) ·
[production server](docs/manual/INSTALL_PRODUCTION.md). In short:

```bash
composer install
cp .env.example .env          # fill in DB_* and ADMIN_*
php artisan key:generate
php artisan migrate
php artisan db:seed           # roles, permissions, menu, super admin (ADMIN_EMAIL/ADMIN_PASSWORD)
php artisan serve             # http://localhost:8000 -> /admin
```

Optional demo data (articles, customers, orders, order lines in the menu group "Shop (demo)", plus the shared
example report "Umsatz je Monat und Kategorie" (revenue per month and category) as a bar chart):

```bash
php artisan db:seed --class=DemoDataSeeder
```

Five more demos as tables in SAFT itself (without a database connection), each with its own menu group, data model and
example reports – the same data as the external demos:

```bash
php artisan db:seed --class=LagerDemoSeeder       # "Warehouse (demo)": suppliers, items, locations, stock, movements …
php artisan db:seed --class=VertriebDemoSeeder    # "Sales (demo)": customers, events, enquiries, orders – uses the warehouse items
php artisan db:seed --class=GitarrenshopDemoSeeder  # "Guitar shop (demo)": income and expenses with VAT, receipts, instalments, item images
php artisan db:seed --class=MusikschuleDemoSeeder   # "Music school (demo)": 21 tables from an app definition (AI app designer), courses, lessons, invoices
php artisan db:seed --class=ForschungDemoSeeder   # "Research (demo)": organisations, people, projects, publications …
```

On a production server (`APP_ENV=production`, e.g. Strato), add `--force`; otherwise Laravel asks for confirmation.

Optional external demo database for the database connections (schema `forschung` with persons, projects,
publications and organisations, on the same server as SAFT):

```bash
createdb -h 127.0.0.1 -U <user> SAFT2_ext
php artisan external-demo:install      # tables, data, read-only connection "Forschung (Demo)" and six linked tables
```

### Production

On a production server, install without the development packages and set `APP_ENV=production` in `.env`:

```bash
composer install --no-dev --optimize-autoloader
```

**This is security-relevant:** In every environment except `production`, Laravel Dusk registers the route
`/_dusk/login/{userId}`, which lets anyone sign in as any user without a password. Without the development packages
this route does not exist.

The demo data is not available there, because `DemoDataSeeder` needs the development package Faker. The tests also
only run with a full installation.

## Operations

| Task | Command |
|---|---|
| Force local sign-in (emergency exit) | `AUTH_FORCE_LOCAL=true` in `.env` |
| Set the sign-in mode from the console | `php artisan auth:mode local` |
| Compare the table designer with the database | `php artisan app-data:verify` |
| Back up the database (to `storage/backups`, files from file fields as a ZIP alongside) | `php artisan db:backup` |
| Back up the data of one app or of all apps (to `storage/backups/apps`) | `php artisan app:backup [app]` |
| Restore an app from a backup (`--dry-run` shows the preview only) | `php artisan app:restore <app> <file>` |
| Advance open jobs and run due tasks (called by the scheduler) | `php artisan schedule:run` |
| Clean up orphaned files from file fields (`--dry-run` only counts) | `php artisan files:prune` |
| Recalculate computed fields | `php artisan computed:recompute` |
| Compare linked tables with their external databases (`--apply` applies differences) | `php artisan table-connector:verify` |
| Change the maximum number of records per export (default 500,000, `0` = unlimited) | `APP_DATA_EXPORT_MAX_ROWS` in `.env` |
| Time zone and default language | `APP_TIMEZONE`, `APP_LOCALE` in `.env` |

A backup can be restored into a **new, empty** database (adjust the database name and file):

```bash
createdb -h 127.0.0.1 -U <user> SAFT2_restored
pg_restore -h 127.0.0.1 -U <user> --no-owner -d SAFT2_restored storage/backups/<file>.dump
```

With MySQL, the `.sql` file contains the main database and `…_app_data` under their original names
(`mysql -h 127.0.0.1 -u <user> -p < storage/backups/<file>.sql`); for other names, adjust the `CREATE DATABASE` and
`USE` lines first.

The files from file fields and the documents' letterhead are in the ZIP file with the same name and `_files.zip`; unzip it after restoring the
database: `unzip storage/backups/<file>_files.zip -d storage/app/private`.

Backups contain all data and stay outside the repository. Keep an additional copy outside this machine.

## Tests

The tests run against a separate PostgreSQL database `SAFT2_test` and the external test database `SAFT2_ext_test`
(see `phpunit.xml`; the tests create the schema `forschung` there themselves). `composer test:mysql` runs the same
tests against MySQL (`phpunit.mysql.xml`, database `SAFT2_test` on the MySQL server), `composer test:mariadb` against
MariaDB (`phpunit.mariadb.xml`); the tests for MySQL as an
external source use `SAFT2_ext_test` there and are skipped if no MySQL server is reachable:

```bash
createdb -h 127.0.0.1 -U <user> SAFT2_test
createdb -h 127.0.0.1 -U <user> SAFT2_ext_test
php artisan test
```

### Browser tests (Laravel Dusk)

The browser tests run headless against their own server (port 8010) and the database `SAFT2_dusk`.
**Every test empties this database.** `tests/DuskTestCase.php` therefore aborts as soon as any other database would
be used. Do not use `php artisan dusk`: it temporarily swaps the `.env`.

One-time setup:

```bash
createdb -h 127.0.0.1 -U <user> SAFT2_dusk
createdb -h 127.0.0.1 -U <user> SAFT2_ext_dusk
npx @puppeteer/browsers install chrome@stable --path ~/.cache/saft-dusk
npx @puppeteer/browsers install chromedriver@stable --path ~/.cache/saft-dusk
npm install   # axe-core for the contrast check (WCAG)
```

Also copy the template `.env.browser.example` to `.env.browser` (not in the repository), enter the credentials
`PGSQL_*` and run `php artisan key:generate --env=browser`.

Run:

```bash
composer test:browser          # SAFT on PostgreSQL
composer test:browser:mysql    # the same tests with SAFT on MySQL
composer test:browser:mariadb  # the same tests with SAFT on MariaDB
```

**MySQL:** On the MySQL server, create the database `SAFT2_dusk` (SAFT creates `SAFT2_dusk_app_data` itself; the user
needs rights on both), copy `.env.browser-mysql.example` to `.env.browser-mysql`, enter the credentials `MYSQL_*` and
`PGSQL_*` and run `php artisan key:generate --env=browser-mysql`. The external test database of the table connector
(`SAFT2_ext_dusk`) stays on PostgreSQL.

**MariaDB:** create the databases `SAFT2_dusk` and `SAFT2_dusk_app_data` on the MariaDB server and give the user rights
on them, copy `.env.browser-mariadb.example` to `.env.browser-mariadb`, enter the credentials `MARIADB_*` and
`PGSQL_*` and run `php artisan key:generate --env=browser-mariadb`.

**When do they run?** The complete suite (about half an hour per database) runs immediately before a release is
published, on all three databases – most easily on GitHub (see below). After changes, the affected test or test class
is enough, e.g. `vendor/bin/phpunit -c phpunit.dusk.xml tests/Browser/ListTest.php`.

### Tests on GitHub Actions

The pipeline `.github/workflows/tests.yml` runs **only on demand**, never automatically on a push: on GitHub under
**Actions → Tests → Run workflow** or on the console:

```bash
gh workflow run tests.yml                                         # default: feature and browser tests, all three databases
gh workflow run tests.yml -f suites=feature -f databases=mariadb  # only a part
gh workflow run tests.yml -f sqlserver=true                       # also SQL Server as an external source
gh run watch                                                      # follow the progress
```

Each test type and database runs as its own job, all in parallel; PostgreSQL, MySQL and MariaDB (and SQL Server on
request) are throwaway containers with test passwords from the workflow file, no secrets are needed. On failures,
screenshots, browser console and Laravel log are attached to the run as an artifact (`gh run download <run>`);
`gh run rerun <run> --failed` reruns only the failed jobs. A complete run takes about 145 minutes of compute time
(for private repositories within GitHub's quota), the feature tests alone about 25.

Screenshots of failed tests are stored in `tests/Browser/screenshots`.

### Screenshots for the user manual

The figures in the user manual are created with the same tools, in English and German:

```bash
composer manual:screenshots
```

The command uses the browser test setup and also empties `SAFT2_dusk`. The images are written to
`docs/manual/images/<language>/`; details are in Appendix A of the system administration guide.

## Development

Architecture and working rules for further development are in [CLAUDE.md](CLAUDE.md). Figures on the size of the project (lines of code, files, feature and browser tests) are in [METRICS.md](METRICS.md).

## License

SAFT XT is licensed under the **PolyForm Noncommercial License 1.0.0**. The text in
[LICENSE](LICENSE) is binding; in short:

- **Permitted, free of charge:** use for noncommercial purposes – personal use (research, study, testing, hobby
  projects) and use by charitable organisations, educational institutions, public research organisations, public
  safety or health organisations, environmental protection organisations and government institutions; viewing,
  changing and passing on the source code for these purposes.
- **Required:** anyone receiving a copy also receives the licence text (or its URL) and the line beginning with
  `Required Notice:` from [LICENSE](LICENSE).
- **Only with a separate written licence:** any commercial use, including internal use in companies, sale or
  distribution for a fee and operation as a paid service. Contact: see [LICENSE](LICENSE).
- **No warranty and no liability**, as far as the law allows.

Third-party components keep their own licences, listed in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

**Predecessor SAFT2:** the predecessor project SAFT2 (versions up to 2.8.0) was published under a different licence
(EULA). It is withdrawn, no longer supported and must not be used; use SAFT XT instead.

**Licence text:** [PolyForm Noncommercial 1.0.0](https://polyformproject.org/licenses/noncommercial/1.0.0#changes-and-new-works-license) on the PolyForm Project website.
